<?php
declare(strict_types=1);

// Clave compartida con el ESP32 (constante API_KEY del sketch). Cámbiala.
define('API_KEY', 'CAMBIA_ESTA_CLAVE');

// Base de datos SQLite. Idealmente, ubícala fuera de la carpeta pública.
define('DB_PATH', __DIR__ . '/data/weather.db');

define('STATION_NAME', 'Estación meteorológica');
define('TIMEZONE', 'America/Bogota');
define('SEND_INTERVAL_S', 60);     // Debe coincidir con SEND_INTERVAL_MS / 1000
define('RETENTION_DAYS', 365);     // Registros más antiguos se eliminan solos

date_default_timezone_set(TIMEZONE);
