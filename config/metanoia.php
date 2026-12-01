<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Pemetaan Portal ke Auth Guard
    |--------------------------------------------------------------------------
    |
    | Setiap segmen portal ({role}) dipetakan ke guard otentikasi masing-masing
    | (pengelola, bendahara, nasabah) tanpa kolom role di tabel database.
    |
    */
    'portals' => [
        'petugas' => 'petugas',
        'nasabah' => 'nasabah',
    ],

    /*
    |--------------------------------------------------------------------------
    | Label Tampilan Portal
    |--------------------------------------------------------------------------
    */
    'portal_labels' => [
        'petugas' => 'Petugas',
        'nasabah' => 'Nasabah',
    ],

    /*
    |--------------------------------------------------------------------------
    | Jabatan Petugas
    |--------------------------------------------------------------------------
    */
    'jabatan' => [
        'pengelola',
        'bendahara',
        'ketua',
    ],

    /*
    |--------------------------------------------------------------------------
    | Nama Field Telepon di Form
    |--------------------------------------------------------------------------
    */
    'phone_field' => 'telepon',

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi OTP (One-Time Password)
    |--------------------------------------------------------------------------
    |
    | - ttl: masa berlaku kode dalam detik (300 detik = 5 menit).
    | - max_attempts: batas toleransi percobaan kode salah sebelum hangus.
    | - resend_cooldown: jeda minimal sebelum boleh meminta kirim ulang (60 detik).
    | - max_failures_per_hour: batas toleransi salah verifikasi per jam sebelum akun terkunci.
    | - driver: driver pengiriman ('log' atau 'null').
    |
    */
    'otp' => [
        'ttl' => 300,
        'max_attempts' => 5,
        'resend_cooldown' => 60,
        'max_failures_per_hour' => 10, // Maksimal percobaan verifikasi salah per jam
        'driver' => env('OTP_DRIVER', 'log'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Penjualan ke BSI
    |--------------------------------------------------------------------------
    |
    | Batas minimum berat sampah terkumpul (kg) untuk pengangkutan ke BSI.
    |
    */
    'penjualan' => [
        'batas_minimum_kg' => 100,
    ],

    /*
    |--------------------------------------------------------------------------
    | Pembulatan & Pembagian Nilai Setoran
    |--------------------------------------------------------------------------
    |
    | Kelipatan pembulatan rupiah (default: 100).
    | Mode pembulatan: 'terdekat' (setengah ke atas / half-up).
    | Bagian nasabah default: 90% (sisanya 10% untuk BSSE).
    |
    */
    'pembulatan' => [
        'kelipatan' => 100,
        'mode' => 'terdekat',
    ],

    'setoran' => [
        'bagian_nasabah_persen' => (int) env('SETORAN_BAGIAN_NASABAH_PERSEN', 90),
    ],

    /*
    |--------------------------------------------------------------------------
    | Mode Pemotongan Saldo & Periode Penarikan
    |--------------------------------------------------------------------------
    |
    | Menentukan kapan saldo nasabah dipotong saat pengajuan penarikan:
    | - 'persetujuan' (default): saldo langsung dipotong saat pengajuan disetujui oleh Ketua.
    | - 'penyerahan': saldo dipotong saat uang diserahkan oleh Bendahara.
    | Periode penarikan: jeda minimal dalam bulan sejak tanggal pendaftaran nasabah.
    |
    */
    'penarikan' => [
        'potong_saldo_saat' => env('PENARIKAN_POTONG_SALDO_SAAT', 'persetujuan'),
        'periode_bulan' => (int) env('PENARIKAN_PERIODE_BULAN', 6),
    ],

    /*
    |--------------------------------------------------------------------------
    | Faktor Kondisi Harga & Kategori Berdasarkan Kode Produk
    |--------------------------------------------------------------------------
    |
    | Menghitung harga per kg berdasarkan kondisi sampah:
    | - sudah_dipilah (1.0 dari harga input)
    | - belum_dipilah (0.75 dari harga input)
    | - campuran (0.5 dari harga input)
    |
    | Menentukan kategori secara otomatis dari huruf pertama kode sampah.
    |
    */
    'harga' => [
        'faktor_kondisi' => [
            'sudah_dipilah' => 1.0,
            'belum_dipilah' => 0.75,
            'campuran' => 0.5,
        ],
    ],

    'kategori_dari_kode' => [
        'P' => 'Plastik',
        'K' => 'Kertas',
        'L' => 'Logam',
        'G' => 'Kaca',
        'lainnya' => 'Lainnya',
    ],
];
