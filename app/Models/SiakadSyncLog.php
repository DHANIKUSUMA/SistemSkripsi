<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiakadSyncLog extends Model
{
    public const VALID_SOURCES = ['siakad', 'sisri'];

    public const VALID_STATUSES = ['success', 'failed'];

    protected $table = 'siakad_sync_logs';

    protected $fillable = [
        'source',
        'sync_type',
        'status',
        'has_identifier',
        'processed_count',
        'created_count',
        'updated_count',
        'unchanged_count',
        'not_found_count',
        'conflict_count',
        'error_code',
        'summary_message',
        'warnings',
        'triggered_by_user_id',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'has_identifier' => 'boolean',
            'processed_count' => 'integer',
            'created_count' => 'integer',
            'updated_count' => 'integer',
            'unchanged_count' => 'integer',
            'not_found_count' => 'integer',
            'conflict_count' => 'integer',
            'warnings' => 'array',
            'occurred_at' => 'immutable_datetime',
        ];
    }

    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by_user_id');
    }

    public function sourceLabel(): string
    {
        return strtoupper($this->source);
    }

    public function syncTypeLabel(): string
    {
        return match ($this->sync_type) {
            'mahasiswa' => 'Profil Mahasiswa',
            'dosen' => 'Profil Dosen',
            'registrasi_akademik' => 'Status Registrasi Akademik',
            default => ucfirst(str_replace('_', ' ', $this->sync_type)),
        };
    }

    public static function resolveConfiguredSource(): string
    {
        $source = strtolower(trim((string) config('siakad.source', 'siakad')));

        return in_array($source, self::VALID_SOURCES, true) ? $source : 'siakad';
    }

    public static function sanitizeText(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }

        $sanitized = trim($text);

        if ($sanitized === '') {
            return null;
        }

        foreach ([
            trim((string) config('siakad.token', '')),
            trim((string) config('services.google.client_secret', '')),
        ] as $secret) {
            if ($secret !== '') {
                $sanitized = str_replace($secret, '[REDACTED]', $sanitized);
            }
        }

        $sanitized = preg_replace('/\b(Bearer|Basic)\s+[A-Za-z0-9\-._~+\/]+=*/i', '$1 [REDACTED]', $sanitized) ?? $sanitized;
        $sanitized = preg_replace('/\bAuthorization\s*[:=]\s*[^\s,;]+/i', 'Authorization: [REDACTED]', $sanitized) ?? $sanitized;
        $sanitized = preg_replace(
            '/\b(access_?token|api_?token|token|password|client_?secret|secret|api_?key)\b\s*[:=]\s*([^\s,;]+)/i',
            '$1=[REDACTED]',
            $sanitized
        ) ?? $sanitized;
        $sanitized = preg_replace('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', '[email-disamarkan]', $sanitized) ?? $sanitized;

        return $sanitized;
    }

    /**
     * @param  list<string>  $warnings
     * @return list<string>
     */
    public static function sanitizeWarnings(array $warnings): array
    {
        $sanitized = [];

        foreach ($warnings as $warning) {
            $clean = self::sanitizeText($warning);

            if ($clean !== null) {
                $sanitized[] = $clean;
            }
        }

        return $sanitized;
    }
}
