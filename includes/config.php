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