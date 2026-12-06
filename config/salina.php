<?php

return [
    'kuota_default' => 5,

    /*
     | Template jadwal mingguan. Dipakai oleh `php artisan salina:generate-jadwal`.
     | hari: ISO (1 = Senin ... 7 = Minggu).
     */
    'template_jadwal' => [
        ['dokter' => 'dr. Dini Rahayu', 'layanan' => 'Poli umum', 'lokasi' => 'Ruang periksa 1',
            'hari' => [1, 2, 3, 4, 5, 6], 'mulai' => '09:00', 'selesai' => '12:00', 'durasi' => 30, 'kuota' => 5],
        ['dokter' => 'dr. Bagas Prakoso', 'layanan' => 'Poli umum', 'lokasi' => 'Ruang periksa 1',
            'hari' => [1, 2, 3, 4, 5, 6], 'mulai' => '13:00', 'selesai' => '16:00', 'durasi' => 30, 'kuota' => 5],
        ['dokter' => 'drg. Maya Santoso', 'layanan' => 'Poli gigi', 'lokasi' => 'Ruang periksa 2',
            'hari' => [1, 2, 3, 4, 5, 6], 'mulai' => '08:00', 'selesai' => '12:00', 'durasi' => 30, 'kuota' => 4],
        ['dokter' => 'dr. Sinta Maharani, Sp.OG', 'layanan' => 'Kesehatan ibu & anak', 'lokasi' => 'Ruang periksa 3',
            'hari' => [1, 2, 3, 4, 5], 'mulai' => '08:00', 'selesai' => '12:00', 'durasi' => 30, 'kuota' => 4],
    ],
];
