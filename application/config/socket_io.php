<?php
defined('BASEPATH') or exit('No direct script access allowed');

// --- PENGATURAN URL DINAMIS ---

// [MODIFIKASI] URL Server Socket.IO diarahkan secara eksplisit ke alamat ngrok.
// Alamat ini adalah alamat PUBLIK yang diberikan oleh ngrok untuk server Socket.IO Anda di Kali Linux.
// PASTIKAN untuk mengganti URL ini jika alamat ngrok Anda berubah.
$config['socket_server_url'] = 'https://autovoid.cyou';

/*
// --- LOGIKA LAMA (DINONAKTIFKAN) ---
// Logika lama di bawah ini tidak akan berfungsi dengan ngrok karena klien
// perlu mengetahui URL publik, bukan URL lokal.

// Mendeteksi host yang digunakan untuk mengakses halaman
$http_host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'myproject.local';

// Jika diakses dari HP menggunakan IP, gunakan IP tersebut.
// Jika diakses dari laptop menggunakan nama domain, gunakan nama domain.
if ($http_host === '192.168.100.24') {
    $config['socket_server_url'] = 'https://192.168.100.24:3000';
} else {
    // Default untuk akses dari laptop
    $config['socket_server_url'] = 'https://myproject.local:3000';
}
*/


// --- SISA KONFIGURASI (TIDAK PERLU DIUBAH) ---

// Enable/disable Socket.IO integration
$config['socket_enabled'] = TRUE;

// Socket.IO server settings for PHP emitter
$config['socket_server'] = array(
    'host' => '127.0.0.1',      // ✅ hindari 'localhost' (bisa resolve ke IPv6)
    'port' => 3000,
    'path' => '/socket.io',
    'timeout' => 5,
    'verify_ssl' => FALSE      // ✅ jika HTTPS pakai cert self-signed
);


// Enable/disable Socket.IO debug mode
$config['socket_debug'] = ENVIRONMENT !== 'production';

// Auto-connect pages - updated to reference new controller endpoints
$config['auto_connect_pages'] = array(
    'teacher/attendance/generate_qr_code',
    'teacher/schedules/view',
    'student/attendance/scan',
    'student/attendance/code'
);

// Room prefix for schedule rooms - updated from 'session-' to 'schedule-'
$config['room_prefix'] = 'schedule-';
