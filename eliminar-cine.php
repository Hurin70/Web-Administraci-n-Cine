<?php
require_once 'config/database.php';
require_once 'auth/auth.php';

$auth = new AuthManager($pdo);
$auth->requireAuth();

if (isset($_GET['id'])) {
    $id_cine = $_GET['id'];
    
    try {
        // Verificar si hay sesiones activas para este cine
        $verificar = $pdo->prepare("
            SELECT COUNT(*) as sesiones 
            FROM sesiones s 
            JOIN salas sa ON s.id_sala = sa.id_sala 
            WHERE sa.id_cine = ? AND s.fecha_sesion >= CURDATE()
        ");
        $verificar->execute([$id_cine]);
        $hay_sesiones = $verificar->fetch()['sesiones'] > 0;
        
        if ($hay_sesiones) {
            // Si hay sesiones activas, marcar como inactivo en lugar de eliminar
            $desactivar = $pdo->prepare("UPDATE cines SET activo = 'N' WHERE id_cine = ?");
            $desactivar->execute([$id_cine]);
            $mensaje = "Cine marcado como inactivo (tenía sesiones programadas)";
        } else {
            // Si no hay sesiones activas, eliminar completamente
            // Esto eliminará en cascada las salas y butacas
            $eliminar = $pdo->prepare("DELETE FROM cines WHERE id_cine = ?");
            $eliminar->execute([$id_cine]);
            $mensaje = "Cine eliminado exitosamente";
        }
        
        header("Location: admin-cines.php?success=" . urlencode($mensaje));
        exit();
        
    } catch (Exception $e) {
        header("Location: admin-cines.php?error=" . urlencode("Error al eliminar cine: " . $e->getMessage()));
        exit();
    }
} else {
    header("Location: admin-cines.php");
    exit();
}
?>
