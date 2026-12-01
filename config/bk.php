<?php
// Berkas bk.php mengelola bagian config.

return [
    'teacher' => [
        'name' => env('BK_TEACHER_NAME'),
        'email' => env('BK_TEACHER_EMAIL'),
        'password' => env('BK_TEACHER_PASSWORD'),
    ],

    // Akun Pembimbing Siswa (pembimbing rayon) awal yang dibuat PembimbingSeeder.
    'mentor' => [
        'name' => env('BK_MENTOR_NAME'),
        'email' => env('BK_MENTOR_EMAIL'),
        'password' => env('BK_MENTOR_PASSWORD'),
        'rayon' => env('BK_MENTOR_RAYON'),
    ],

    // Identitas sekolah pada kop surat (alamat & telepon hanya dicetak bila diisi di .env).
    'school' => [
        'name' => env('BK_SCHOOL_NAME', 'SMK Wikrama Bogor'),
        'unit' => 'Layanan Bimbingan dan Konseling',
        'address' => env('BK_SCHOOL_ADDRESS'),
        'phone' => env('BK_SCHOOL_PHONE'),
        'city' => env('BK_SCHOOL_CITY', 'Bogor'),
    ],

    // Durasi satu sesi konsultasi (menit).
    'slot_minutes' => 30,

    // Jam mulai sesi yang dapat dipilih siswa (waktu sekolah).
    'slots' => ['08:00', '08:30', '09:00', '09:30', '10:00', '10:30', '11:00', '13:00', '13:30', '14:00', '14:30'],

    // Hari kerja (1 = Senin ... 7 = Minggu) yang boleh dipilih untuk konsultasi.
    'working_days' => [1, 2, 3, 4, 5],

    // Seberapa jauh ke depan jadwal boleh diajukan (hari).
    'booking_window_days' => 45,

    // Jeda evaluasi default setelah konsultasi selesai (hari).
    'default_evaluation_days' => 7,
];
