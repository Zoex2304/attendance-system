<?php
defined('BASEPATH') or exit('No direct script access allowed');

// Muat library phpseclib
use phpseclib3\Net\SSH2;
use phpseclib3\Crypt\PublicKeyLoader;

/**
 * Fungsi untuk membuat user sistem di server Ubuntu melalui SSH.
 *
 * @param string $username Nama user yang akan dibuat (misal: 'riski').
 * @param string $password Kata sandi untuk user baru.
 * @return bool|string True jika berhasil, pesan error jika gagal.
 */
function create_ubuntu_user($username, $password)
{
    // --- Konfigurasi ---
    $ssh_host = '192.168.100.36';
    $ssh_port = 22;
    $ssh_user = 'ci_automation'; // User yang kita buat di Langkah 1.1

    // Path ke kunci privat SSH di server Windows Anda.
    // Path ini sudah disesuaikan dengan output Anda.
    $private_key_path = 'C:/Users/User/.ssh/id_rsa';

    // --- Validasi Input ---
    // Sanitasi username untuk mencegah command injection.
    // Hanya izinkan huruf kecil, angka, dan underscore.
    if (!preg_match('/^[a-z0-9_]+$/', $username)) {
        log_message('error', 'Invalid username format attempted for Ubuntu user creation: ' . $username);
        return "Format nama pengguna tidak valid.";
    }

    // --- Proses SSH ---
    try {
        // Cek apakah file kunci privat ada dan bisa dibaca
        if (!is_readable($private_key_path)) {
            log_message('error', 'Private key file not found or not readable at: ' . $private_key_path);
            return 'File kunci privat SSH tidak ditemukan atau tidak bisa dibaca.';
        }

        $key = PublicKeyLoader::load(file_get_contents($private_key_path));

        $ssh = new SSH2($ssh_host, $ssh_port);

        // Login menggunakan kunci SSH
        if (!$ssh->login($ssh_user, $key)) {
            log_message('error', 'SSH login failed for user ' . $ssh_user . '. Check SSH key setup and permissions.');
            return 'Login SSH gagal. Pastikan kunci publik sudah benar di server Ubuntu.';
        }

        // 1. Perintah untuk membuat user dengan home directory
        $command_useradd = "sudo /usr/sbin/useradd -m " . escapeshellarg($username);
        $ssh->exec($command_useradd);

        // 2. Perintah untuk mengatur password
        // Menggunakan chpasswd lebih aman dan non-interaktif
        $command_chpasswd = "echo " . escapeshellarg($username . ':' . $password) . " | sudo /usr/sbin/chpasswd";
        $ssh->exec($command_chpasswd);

        // Verifikasi apakah user berhasil dibuat (opsional tapi bagus)
        $output = $ssh->exec("id -u " . escapeshellarg($username));
        if (trim($output) === '') {
            log_message('error', 'Failed to create Ubuntu user: ' . $username . '. Check sudo permissions for ci_automation.');
            return 'Gagal memverifikasi pembuatan user di server remote.';
        }

        log_message('debug', 'Successfully created Ubuntu user: ' . $username);
        return true;
    } catch (Exception $e) {
        log_message('error', 'SSH Exception for Ubuntu user creation: ' . $e->getMessage());
        return $e->getMessage();
    }
}
