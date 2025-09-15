<?php
// Funciones útiles para el sitio

function formatPrice($price) {
    return number_format($price, 2) . ' ' . CURRENCY;
}

function formatDuration($minutes) {
    $hours = floor($minutes / 60);
    $mins = $minutes % 60;
    return $hours . 'h ' . $mins . 'min';
}

function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function generateSlug($string) {
    return strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $string)));
}

function uploadFile($file, $path) {
    // Función para subir archivos
    // Implementar lógica de upload
}
?>
