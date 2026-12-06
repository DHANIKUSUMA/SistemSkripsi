<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Urutan Fase Progres Skripsi (PB-07)
    |--------------------------------------------------------------------------
    |
    | Repository belum menetapkan bobot persentase akademik per fase,
    | sehingga setiap fase memiliki bobot proporsional yang sama
    | (jumlah fase selesai / total fase terkonfigurasi * 100).
    |
    */

    'phases' => [
        [
            'key' => 'penetapan_pembimbing',
            'label' => 'Penetapan Pembimbing',
            'description' => 'Memiliki penetapan dosen pembimbing skripsi.',
        ],
        [
            'key' => 'bimbingan_dan_draf',
            'label' => 'Bimbingan & ACC Draf',
            'description' => 'Melakukan bimbingan rutin dan memperoleh ACC draf revisi.',
        ],
        [
            'key' => 'acc_seminar_proposal',
            'label' => 'ACC Seminar Proposal',
            'description' => 'Memperoleh persetujuan dosen pembimbing untuk seminar proposal.',
        ],
        [
            'key' => 'acc_sidang',
            'label' => 'ACC Sidang Skripsi',
            'description' => 'Memperoleh persetujuan dosen pembimbing untuk sidang skripsi.',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Ambang Batas Auto-Flagging Inaktivitas (PB-08)
    |--------------------------------------------------------------------------
    |
    | Default proposal:
    | - 0 s.d. 13 hari: Aktif
    | - 14 s.d. 29 hari: Peringatan
    | - >= 30 hari: Pasif
    |
    */

    'inactivity' => [
        'warning_days' => 14,
        'passive_days' => 30,
    ],

    /*
    |--------------------------------------------------------------------------
    | Saluran Pengiriman Notifikasi (PB-09)
    |--------------------------------------------------------------------------
    */

    'notifications' => [
        'mail_enabled' => (bool) env('SKRIPSI_MAIL_NOTIFICATIONS_ENABLED', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Sesi Laboratorium Kampus (PB-10)
    |--------------------------------------------------------------------------
    */

    'lab_sessions' => [
        'min_verified_sessions' => (int) env('SKRIPSI_MIN_LAB_SESSIONS', 5),
    ],
];
