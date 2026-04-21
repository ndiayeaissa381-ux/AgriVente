<?php
// Configuration principale de l'application
define('APP_NAME', 'AgriVente');
define('APP_VERSION', '2.0.0');
define('APP_URL', 'http://localhost/agrivente/');
define('APP_PATH', __DIR__ . '/..');

// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'agrivente_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Configuration des sessions
define('SESSION_LIFETIME', 86400); // 24 heures
define('SESSION_PATH', '/');
define('SESSION_DOMAIN', '');

// Configuration des fichiers
define('UPLOAD_PATH', APP_PATH . '/assets/images/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'webp']);

// Configuration de l'application
define('DEBUG_MODE', true);
define('TIMEZONE', 'Africa/Dakar');

// Configuration email
define('SMTP_HOST', 'localhost');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', '');
define('SMTP_PASSWORD', '');
define('SMTP_FROM_EMAIL', 'noreply@agrivente.sn');
define('SMTP_FROM_NAME', APP_NAME);

// Configuration des paiements
define('ORANGE_MONEY_API_KEY', '');
define('WAVE_API_KEY', '');

// Initialisation
date_default_timezone_set(TIMEZONE);
ini_set('display_errors', DEBUG_MODE ? 1 : 0);
ini_set('display_startup_errors', DEBUG_MODE ? 1 : 0);
error_reporting(DEBUG_MODE ? E_ALL : 0);

// Constantes de sécurité
define('HASH_ALGO', PASSWORD_DEFAULT);
define('HASH_OPTIONS', ['cost' => 12]);

// Messages flash
define('FLASH_SUCCESS', 'success');
define('FLASH_ERROR', 'error');
define('FLASH_WARNING', 'warning');
define('FLASH_INFO', 'info');
?>
