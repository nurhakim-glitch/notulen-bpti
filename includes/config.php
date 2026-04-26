<?php
declare(strict_types=1);

const APP_NAME = 'Notulen BPTI';
const APP_FULL_NAME = 'Sistem Notulen Rapat - Biro Pengembangan Teknologi Informasi';
const APP_ORG = 'Universitas Darunnajah';
const APP_VERSION = '1.0.0';

define('BASE_PATH', dirname(__DIR__));
define('DATA_PATH', BASE_PATH . '/data');
define('DB_PATH', DATA_PATH . '/notulen.sqlite');

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_name('NOTULEN_BPTI_SID');
    session_start();
}
