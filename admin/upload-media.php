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

// Verificar que se recibió un archivo
if (!isset($_FILES['media_file'])) {
    http_response_code(400);
    echo json_encode(['error' => 'No se recibió ningún archivo']);
    exit;
}

$file = $_FILES['media_file'];
$tipo = $_POST['tipo'] ?? ''; // 'video' o 'audio'

// Validar tipo
if (!in_array($tipo, ['video', 'audio'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Tipo de archivo no válido']);
    exit;
}

// Configuración según tipo
if ($tipo === 'video') {
    $allowedTypes = ['video/mp4', 'video/webm', 'video/avi', 'video/mov'];
    $maxSize = 100 * 1024 * 1024; // 100MB
    $uploadDir = '../uploads/video/';
    $extensions = ['mp4', 'webm', 'avi', 'mov'];
} else {
    $allowedTypes = ['audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/ogg'];
    $maxSize = 20 * 1024 * 1024; // 20MB
    $uploadDir = '../uploads/audio/';
    $extensions = ['mp3', 'wav', 'ogg', 'm4a'];
}

// Verificar errores de subida
if ($file['error'] !== UPLOAD_ERR_OK) {
    $errorMessages = [
        UPLOAD_ERR_INI_SIZE => 'El archivo excede el tamaño máximo permitido por el servidor',
        UPLOAD_ERR_FORM_SIZE => 'El archivo excede el tamaño máximo del formulario',
        UPLOAD_ERR_PARTIAL => 'El archivo se subió parcialmente',
        UPLOAD_ERR_NO_FILE => 'No se subió ningún archivo',
        UPLOAD_ERR_NO_TMP_DIR => 'Falta la carpeta temporal',
        UPLOAD_ERR_CANT_WRITE => 'Error al escribir el archivo',
        UPLOAD_ERR_EXTENSION => 'Subida detenida por extensión'
    ];
    
    $message = $errorMessages[$file['error']] ?? 'Error desconocido al subir archivo';
    http_response_code(400);
    echo json_encode(['error' => $message]);
    exit;
}

// Verificar tamaño
if ($file['size'] > $maxSize) {
    http_response_code(400);
    echo json_encode(['error' => "El archivo excede el tamaño máximo de " . ($maxSize / 1024 / 1024) . "MB"]);
    exit;
}

// Verificar tipo MIME
if (!in_array($file['type'], $allowedTypes)) {
    http_response_code(400);
    echo json_encode(['error' => 'Tipo de archivo no permitido para ' . $tipo]);
    exit;
}

// Verificar extensión
$extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($extension, $extensions)) {
    http_response_code(400);
    echo json_encode(['error' => 'Extensión de archivo no válida']);
    exit;
}

// Crear directorio si no existe
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0755, true)) {
        http_response_code(500);
        echo json_encode(['error' => 'No se pudo crear el directorio de destino']);
        exit;
    }
}

// Generar nombre único para el archivo
$timestamp = time();
$sanitizedName = preg_replace('/[^a-zA-Z0-9._-]/', '', pathinfo($file['name'], PATHINFO_FILENAME));
$filename = $tipo . '_' . $timestamp . '_' . $sanitizedName . '.' . $extension;

$destination = $uploadDir . $filename;

// Mover el archivo
if (move_uploaded_file($file['tmp_name'], $destination)) {
    echo json_encode([
        'success' => true,
        'filename' => $filename,
        'original_name' => $file['name'],
        'size' => $file['size'],
        'type' => $tipo,
        'url' => 'uploads/' . $tipo . '/' . $filename
    ]);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Error al guardar el archivo']);
}
?>
