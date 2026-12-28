<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('DB_HOST', 'localhost');
define('DB_NAME', 'bibliouniv');
define('DB_USER', 'root');
define('DB_PASS', '');

define('PRET_DUREE_JOURS', 14);
define('MAX_ACTIFS_ETUDIANT', 3);
define('UPLOAD_MAX_BYTES', 2 * 1024 * 1024); // 2 Mo
function getBookCoverUrl(?string $couverture): string
{
    $defaultUrl = '/BiblioUniv/assets/img/default-book.png';
    $filename = basename(trim((string) $couverture));

    if ($filename === '') {
        return $defaultUrl;
    }

    $diskPath = dirname(__DIR__) . '/assets/uploads/' . $filename;
    if (is_file($diskPath)) {
        return '/BiblioUniv/assets/uploads/' . rawurlencode($filename);
    }

    return $defaultUrl;
}