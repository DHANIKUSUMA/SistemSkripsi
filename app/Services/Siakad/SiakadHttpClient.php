<?php

namespace App\Services\Siakad;

use App\Services\Siakad\Contracts\SiakadClientInterface;
use App\Services\Siakad\Exceptions\SiakadAuthenticationException;
use App\Services\Siakad\Exceptions\SiakadConfigurationException;
use App\Services\Siakad\Exceptions\SiakadConnectionException;
use App\Services\Siakad\Exceptions\SiakadInvalidResponseException;
use App\Services\Siakad\Exceptions\SiakadNotFoundException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SiakadHttpClient implements SiakadClientInterface
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        private readonly array $config,
        private readonly SiakadPayloadMapper $mapper,
    ) {}

    public function fetchMahasiswaProfiles(?string $identifier = null): array
    {
        $rows = $this->requestRecords('mahasiswa', $identifier);

        return array_map(
            fn (array $row) => $this->mapper->mapMahasiswa($row),
            $rows
        );
    }

    public function fetchDosenProfiles(?string $identifier = null): array
    {
        $rows = $this->requestRecords('dosen', $identifier);

        return array_map(
            fn (array $row) => $this->mapper->mapDosen($row),
            $rows
        );
    }

    public function fetchAcademicRegistrations(?string $identifier = null): array
    {
        $rows = $this->requestRecords('registrasi_akademik', $identifier);

        return array_map(
            fn (array $row) => $this->mapper->mapAcademicRegistration($row),
            $rows
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function requestRecords(string $endpointKey, ?string $identifier): array
    {
        $baseUrl = trim((string) ($this->config['base_url'] ?? ''));
        $token = trim((string) ($this->config['token'] ?? ''));
        $endpointPath = trim((string) ($this->config['endpoints'][$endpointKey] ?? ''));

        if ($baseUrl === '' || ! filter_var($baseUrl, FILTER_VALIDATE_URL)) {
            throw new SiakadConfigurationException(
                'Base URL layanan SISRI/SIAKAD belum dikonfigurasi dengan benar.'
            );
        }

        if ($token === '') {
            throw new SiakadConfigurationException(
                'Kredensial token layanan SISRI/SIAKAD belum dikonfigurasi.'
            );
        }

        if ($endpointPath === '') {
            throw new SiakadConfigurationException(
                "Endpoint SISRI/SIAKAD untuk '{$endpointKey}' belum dikonfigurasi."
            );
        }

        $cleanIdentifier = $identifier !== null ? trim($identifier) : null;
        $query = [];

        if ($cleanIdentifier !== null && $cleanIdentifier !== '') {
            if (str_contains($endpointPath, '{identifier}')) {
                $endpointPath = str_replace('{identifier}', rawurlencode($cleanIdentifier), $endpointPath);
            } else {
                $query['identifier'] = $cleanIdentifier;
            }
        }

        $url = rtrim($baseUrl, '/').'/'.ltrim($endpointPath, '/');

        try {
            $response = $this->buildRequest($token)->get($url, $query);
        } catch (ConnectionException $exception) {
            Log::warning('Koneksi ke layanan SISRI/SIAKAD gagal atau timeout.', [
                'endpoint_key' => $endpointKey,
                'has_identifier' => $cleanIdentifier !== null && $cleanIdentifier !== '',
                'error' => $this->sanitizeSensitiveText($exception->getMessage(), $token),
            ]);

            throw new SiakadConnectionException(
                'Koneksi ke layanan SISRI/SIAKAD gagal atau melebihi batas waktu.',
                $exception
            );
        }

        $status = $response->status();

        if ($status === 401 || $status === 403) {
            Log::warning('Autentikasi layanan SISRI/SIAKAD ditolak.', [
                'endpoint_key' => $endpointKey,
                'http_status' => $status,
            ]);

            throw new SiakadAuthenticationException(
                'Kredensial layanan SISRI/SIAKAD tidak valid atau tidak memiliki izin.',
                $status
            );
        }

        if ($status === 404) {
            throw new SiakadNotFoundException(
                'Data tidak ditemukan pada layanan SISRI/SIAKAD.'
            );
        }

        if ($response->failed()) {
            Log::warning('Layanan SISRI/SIAKAD mengembalikan HTTP error.', [
                'endpoint_key' => $endpointKey,
                'http_status' => $status,
            ]);

            throw new SiakadInvalidResponseException(
                "Layanan SISRI/SIAKAD mengembalikan status HTTP {$status}.",
                $status
            );
        }

        $decoded = $response->json();

        if (! is_array($decoded)) {
            throw new SiakadInvalidResponseException(
                'Format JSON respons layanan SISRI/SIAKAD tidak valid.',
                $status
            );
        }

        return $this->extractRecordList($decoded, $status);
    }

    private function buildRequest(string $token): PendingRequest
    {
        $timeout = max(1, (int) ($this->config['timeout'] ?? 10));
        $connectTimeout = max(1, (int) ($this->config['connect_timeout'] ?? 5));
        $scheme = strtolower(trim((string) ($this->config['auth_scheme'] ?? 'bearer')));
        $authHeader = trim((string) ($this->config['auth_header'] ?? 'Authorization'));

        $request = Http::acceptJson()
            ->timeout($timeout)
            ->connectTimeout($connectTimeout);

        if ($scheme === 'header' && $authHeader !== '') {
            return $request->withHeaders([
                $authHeader => $token,
            ]);
        }

        return $request->withToken($token);
    }

    /**
     * @param  array<mixed>  $decoded
     * @return list<array<string, mixed>>
     */
    private function extractRecordList(array $decoded, int $status): array
    {
        $dataKey = trim((string) ($this->config['response_data_key'] ?? 'data'));
        $payload = $decoded;

        if ($dataKey !== '' && array_key_exists($dataKey, $decoded)) {
            $payload = $decoded[$dataKey];
        }

        if ($payload === [] || $payload === null) {
            return [];
        }

        if (! is_array($payload)) {
            throw new SiakadInvalidResponseException(
                'Struktur payload respons layanan SISRI/SIAKAD tidak valid.',
                $status
            );
        }

        if (! array_is_list($payload)) {
            return [$payload];
        }

        $records = [];

        foreach ($payload as $item) {
            if (! is_array($item)) {
                throw new SiakadInvalidResponseException(
                    'Elemen data pada respons layanan SISRI/SIAKAD tidak valid.',
                    $status
                );
            }

            $records[] = $item;
        }

        return $records;
    }

    private function sanitizeSensitiveText(string $message, string $token): string
    {
        if ($token === '') {
            return $message;
        }

        return str_replace($token, '[REDACTED]', $message);
    }
}
