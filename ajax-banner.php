<?php
require_once 'config/database.php';
require_once 'auth/auth.php';

// Solo para peticiones AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_imagen') {
    $auth = new AuthManager($pdo);
    $auth->requireAuth();
    
    try {
        $id_imagen = (int)$_POST['id_imagen'];
        $stmt = $pdo->prepare("UPDATE banner_imagenes SET activo = NOT activo WHERE id = ?");
        $stmt->execute([$id_imagen]);
        
        // Obtener el nuevo estado
        $stmt = $pdo->prepare("SELECT activo FROM banner_imagenes WHERE id = ?");
        $stmt->execute([$id_imagen]);
        $nuevo_estado = $stmt->fetch()['activo'];
        
        echo json_encode([
            'success' => true,
            'nuevo_estado' => $nuevo_estado,
            'mensaje' => 'Estado actualizado correctamente'
        ]);
    } catch(Exception $e) {
        echo json_encode([
            'success' => false,
            'mensaje' => 'Error al actualizar el estado'
        ]);
    }
    exit;
}

// Si no es AJAX, redirigir al admin-banner
header('Location: admin-banner.php');
exit;
?>
