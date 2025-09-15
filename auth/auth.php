<?php
// session_start();

class AuthManager {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function login($usuario, $password) {
        // Hash de la contraseña para comparar con la BD
        $password_hash = hash('sha256', $password);
        
        $sql = "SELECT id, usuario, nombre_completo FROM usuarios_admin 
                WHERE usuario = ? AND password_hash = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$usuario, $password_hash]);
        
        if ($stmt->rowCount() === 1) {
            $admin = $stmt->fetch();
            
            // Guardar datos en sesión
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_usuario'] = $admin['usuario'];
            $_SESSION['admin_nombre'] = $admin['nombre_completo'];
            $_SESSION['admin_logged_in'] = true;
            
            // Actualizar último acceso
            $update_sql = "UPDATE usuarios_admin SET ultimo_acceso = NOW() WHERE id = ?";
            $update_stmt = $this->pdo->prepare($update_sql);
            $update_stmt->execute([$admin['id']]);
            
            return true;
        }
        
        return false;
    }
    
    public function logout() {
        session_destroy();
        return true;
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
    }
    
    public function getAdminData() {
        if ($this->isLoggedIn()) {
            return [
                'id' => $_SESSION['admin_id'],
                'usuario' => $_SESSION['admin_usuario'],
                'nombre' => $_SESSION['admin_nombre']
            ];
        }
        return null;
    }
    
    public function requireAuth() {
        if (!$this->isLoggedIn()) {
            header('Location: login.php');
            exit();
        }
    }
}

// Función para verificar autenticación en páginas de admin
function verificar_autenticacion() {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        header('Location: login.php');
        exit();
    }
}
?>
