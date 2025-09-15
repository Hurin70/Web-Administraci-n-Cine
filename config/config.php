<?php
// Configuraciones generales del sitio
define('SITE_NAME', 'CinePlex');
define('SITE_URL', 'http://localhost/CINES/CINE%202.0');
define('ADMIN_EMAIL', 'admin@cineplex.com');

// Configuraciones de zona horaria
date_default_timezone_set('Europe/Madrid');

// Configuraciones de sesión
ini_set('session.cookie_lifetime', 3600);
session_start();
?>
