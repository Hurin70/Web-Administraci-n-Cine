<?php
session_start();
require_once '../auth/auth.php';

// Verificar autenticación
verificar_autenticacion();

header('Content-Type: application/json');

// Verificar que es una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

// Verificar que se subió un archivo
if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['error' => 'No se subió ningún archivo o hubo un error']);
    exit;
}

$file = $_FILES['file'];
$tipo = $_POST['tipo'] ?? 'poster'; // 'poster' o 'banner'

// Validar tipo de archivo
$allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
if (!in_array($file['type'], $allowed_types)) {
    http_response_code(400);
    echo json_encode(['error' => 'Tipo de archivo no permitido. Solo se permiten: JPG, PNG, WEBP']);
    exit;
}

// Validar tamaño (máximo 5MB)
$max_size = 5 * 1024 * 1024; // 5MB
if ($file['size'] > $max_size) {
    http_response_code(400);
    echo json_encode(['error' => 'El archivo es demasiado grande. Máximo 5MB']);
    exit;
}

// Generar nombre único para el archivo
$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = '';

if ($tipo === 'poster') {
    $filename = 'poster_' . time() . '_' . uniqid() . '.' . $extension;
    $upload_dir = '../uploads/posters/';
} else if ($tipo === 'banner') {
    $filename = 'BAN_' . time() . '_' . uniqid() . '.' . $extension;
    $upload_dir = '../uploads/banners/';
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Tipo de archivo no válido']);
    exit;
}

// Crear directorio si no existe
if (!is_dir($upload_dir)) {
    if (!mkdir($upload_dir, 0755, true)) {
        http_response_code(500);
        echo json_encode(['error' => 'No se pudo crear el directorio de subida']);
        exit;
    }
}

// Mover archivo subido
$upload_path = $upload_dir . $filename;
if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
    http_response_code(500);
    echo json_encode(['error' => 'Error al subir el archivo']);
    exit;
}

// Devolver respuesta exitosa
echo json_encode([
    'success' => true,
    'filename' => $filename,
    'url' => ($tipo === 'poster' ? 'uploads/posters/' : 'uploads/banners/') . $filename,
    'full_url' => '../' . ($tipo === 'poster' ? 'uploads/posters/' : 'uploads/banners/') . $filename,
    'size' => round($file['size'] / 1024, 2) . ' KB'
]);
?>
