<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * @function env
 * @param string $key The environment variable name
 * @param mixed $default Default value if variable doesn't exist
 * @return mixed
 */

$active_group = 'default';
$query_builder = TRUE;
// ini database yang ada di windows server
$db['default'] = array(
    'dsn'    => '',
    'hostname' => env('DB_HOSTNAME'),
    'username' => env('DB_USERNAME'),
    'password' => env('DB_PASSWORD'),
    'database' => env('DB_DATABASE'),
    'dbdriver' => env('DB_DRIVER'),
    'dbprefix' => '',
    'pconnect' => FALSE,
    'db_debug' => (ENVIRONMENT !== 'production'),
    'cache_on' => FALSE,
    'cachedir' => '',
    'char_set' => 'utf8',
    'dbcollat' => 'utf8_general_ci',
    'swap_pre' => '',
    'encrypt' => FALSE,
    'compress' => FALSE,
    'stricton' => FALSE,
    'failover' => array(),
    'save_queries' => TRUE
);
// ini database yang ada di ubuntu server
// ===================================================================
// KONFIGURASI BARU UNTUK KONEKSI KE DATABASE MAIL SERVER (mailserver)
// ===================================================================
$db['mailserver'] = array(
    'dsn'      => '',
    'hostname' => '192.168.100.36',       // GANTI DENGAN IP SERVER UBUNTU ANDA
    'username' => 'mailuser',             // User database yang dibuat untuk mail
    'password' => 'Zikri234mailserver',   // GANTI DENGAN PASSWORD 'mailuser' ANDA
    'database' => 'mailserver',
    'dbdriver' => 'mysqli',
    'dbprefix' => '',
    'pconnect' => FALSE,
    'db_debug' => (ENVIRONMENT !== 'production'),
    'cache_on' => FALSE,
    'cachedir' => '',
    'char_set' => 'utf8',
    'dbcollat' => 'utf8_general_ci',
    'swap_pre' => '',
    'encrypt'  => FALSE,
    'compress' => FALSE,
    'stricton' => FALSE,
    'failover' => array(),
    'save_queries' => TRUE
);
