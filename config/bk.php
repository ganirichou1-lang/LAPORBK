<?php

return [
    'teacher' => [
        'name' => env('BK_TEACHER_NAME'),
        'email' => env('BK_TEACHER_EMAIL'),
        'password' => env('BK_TEACHER_PASSWORD'),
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
