<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Integrasi API SISRI / SIAKAD
    |--------------------------------------------------------------------------
    |
    | Seluruh URL, kredensial, endpoint, dan pemetaan field berasal dari
    | environment agar tidak ada kontrak eksternal yang di-hardcode.
    |
    */

    'base_url' => env('SIAKAD_BASE_URL'),

    'token' => env('SIAKAD_API_TOKEN'),

    'auth_scheme' => env('SIAKAD_AUTH_SCHEME', 'bearer'),

    'auth_header' => env('SIAKAD_AUTH_HEADER', 'Authorization'),

    'timeout' => (int) env('SIAKAD_TIMEOUT', 10),

    'connect_timeout' => (int) env('SIAKAD_CONNECT_TIMEOUT', 5),

    'response_data_key' => env('SIAKAD_RESPONSE_DATA_KEY', 'data'),

    'endpoints' => [
        'mahasiswa' => env('SIAKAD_ENDPOINT_MAHASISWA'),
        'dosen' => env('SIAKAD_ENDPOINT_DOSEN'),
        'registrasi_akademik' => env('SIAKAD_ENDPOINT_REGISTRASI_AKADEMIK'),
    ],

    'field_map' => [
        'mahasiswa' => [
            'nim' => env('SIAKAD_FIELD_MAHASISWA_NIM', 'nim'),
            'email' => env('SIAKAD_FIELD_MAHASISWA_EMAIL', 'email'),
            'name' => env('SIAKAD_FIELD_MAHASISWA_NAME', 'name'),
            'program_studi' => env('SIAKAD_FIELD_MAHASISWA_PRODI', 'program_studi'),
            'angkatan' => env('SIAKAD_FIELD_MAHASISWA_ANGKATAN', 'angkatan'),
            'status_registrasi' => env('SIAKAD_FIELD_MAHASISWA_STATUS', 'status_registrasi'),
        ],
        'dosen' => [
            'nidn' => env('SIAKAD_FIELD_DOSEN_NIDN', 'nidn'),
            'email' => env('SIAKAD_FIELD_DOSEN_EMAIL', 'email'),
            'name' => env('SIAKAD_FIELD_DOSEN_NAME', 'name'),
        ],
        'registrasi_akademik' => [
            'nim' => env('SIAKAD_FIELD_REGISTRASI_NIM', 'nim'),
            'email' => env('SIAKAD_FIELD_REGISTRASI_EMAIL', 'email'),
            'status_registrasi' => env('SIAKAD_FIELD_REGISTRASI_STATUS', 'status_registrasi'),
        ],
    ],
];
