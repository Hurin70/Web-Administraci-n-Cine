<?php
require_once 'config/database.php';
require_once 'auth/auth.php';

$auth = new AuthManager($pdo);
$auth->requireAuth();

$admin_data = $auth->getAdminData();

// Crear tabla de configuración si no existe
$pdo->exec("CREATE TABLE IF NOT EXISTS banner_config (
    id INT PRIMARY KEY AUTO_INCREMENT,
    velocidad INT DEFAULT 3000,
    delay_inicio INT DEFAULT 0,
    numero_imagenes INT DEFAULT 5,
    activo BOOLEAN DEFAULT TRUE,
    fecha_modificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

// Insertar configuración predeterminada si no existe
$config_exists = $pdo->query("SELECT COUNT(*) as count FROM banner_config")->fetch()['count'];
if ($config_exists == 0) {
    $pdo->exec("INSERT INTO banner_config (velocidad, delay_inicio, numero_imagenes) VALUES (3000, 0, 5)");
}

// Procesar formularios
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'actualizar_config':
                $velocidad = (int)$_POST['velocidad'];
                $delay_inicio = (int)$_POST['delay_inicio'];
                $numero_imagenes = (int)$_POST['numero_imagenes'];
                $activo = isset($_POST['activo']) ? 1 : 0;
                
                $stmt = $pdo->prepare("UPDATE banner_config SET velocidad = ?, delay_inicio = ?, numero_imagenes = ?, activo = ? WHERE id = 1");
                $stmt->execute([$velocidad, $delay_inicio, $numero_imagenes, $activo]);
                $mensaje = "Configuración actualizada correctamente";
                break;
                
            case 'actualizar_banner_url':
                $id_pelicula = (int)$_POST['id_pelicula'];
                $banner_url = $_POST['banner_url'];
                
                $stmt = $pdo->prepare("UPDATE peliculas SET banner_url = ? WHERE id_pelicula = ?");
                $stmt->execute([$banner_url, $id_pelicula]);
                $mensaje = "Banner URL actualizada correctamente";
                break;
                
            case 'limpiar_banner_url':
                $id_pelicula = (int)$_POST['id_pelicula'];
                
                $stmt = $pdo->prepare("UPDATE peliculas SET banner_url = NULL WHERE id_pelicula = ?");
                $stmt->execute([$id_pelicula]);
                $mensaje = "Banner URL eliminada correctamente";
                break;
                
            case 'toggle_banner_activo':
                $id_pelicula = (int)$_POST['id_pelicula'];
                $estado = (int)$_POST['estado'];
                
                $stmt = $pdo->prepare("UPDATE peliculas SET banner_activo = ? WHERE id_pelicula = ?");
                $stmt->execute([$estado, $id_pelicula]);
                
                // Respuesta AJAX
                if (isset($_POST['ajax'])) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true, 'estado' => $estado]);
                    exit();
                }
                $mensaje = "Estado de banner actualizado correctamente";
                break;
        }
    }
}

// Obtener configuración actual
$config = $pdo->query("SELECT * FROM banner_config WHERE id = 1")->fetch();

// Obtener todas las películas con sus banner_url
$peliculas = $pdo->query("
    SELECT id_pelicula, titulo, banner_url, genero, duracion_minutos, requisitos_edad, puntuacion, banner_activo
    FROM peliculas 
    ORDER BY titulo
")->fetchAll();

// Contar películas con banner configurado
$peliculas_con_banner = $pdo->query("
    SELECT COUNT(*) as count 
    FROM peliculas 
    WHERE banner_url IS NOT NULL AND banner_url != ''
")->fetch()['count'];

// Logout
if (isset($_GET['logout'])) {
    $auth->logout();
    header('Location: login.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Controlador de Banner - Administración Cine 2.0</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .admin-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 3rem 0;
            margin-bottom: 2rem;
        }
        
        .admin-header h2 {
            margin-bottom: 0.5rem;
            font-weight: 600;
        }
        
        .admin-header p {
            opacity: 0.9;
            margin-bottom: 0;
        }
        
        .admin-header .btn {
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: 8px;
        }
        
        .admin-header .btn-outline-light:hover {
            background-color: rgba(255,255,255,0.2);
            border-color: rgba(255,255,255,0.5);
        }
        
        .banner-preview {
            height: 200px;
            background-size: cover;
            background-position: center;
            border-radius: 10px;
            position: relative;
            margin-bottom: 1rem;
        }
        
        .banner-controls {
            position: absolute;
            top: 10px;
            right: 10px;
        }
        
        .config-card {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .imagen-item {
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
            background: white;
        }
        
        .drag-handle {
            cursor: move;
            color: #6c757d;
        }
    </style>
</head>
<body>
    <!-- Header de Administración -->
    <div class="admin-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h2><i class="fas fa-images me-2"></i>Controlador de Banner</h2>
                    <p class="mb-0">Gestiona las imágenes, velocidad y configuración del banner principal</p>
                </div>
                <div class="col-md-6 text-end">
                    <span class="me-3">Bienvenido, <?= htmlspecialchars($admin_data['nombre'] ?? 'Administrador') ?></span>
                    <a href="admin-dashboard.php" class="btn btn-outline-light me-2">
                        <i class="fas fa-arrow-left me-1"></i>Dashboard
                    </a>
                    <a href="?logout=1" class="btn btn-light">
                        <i class="fas fa-sign-out-alt me-1"></i>Cerrar Sesión
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <?php if (isset($mensaje)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($mensaje ?? '') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Configuración General -->
        <div class="config-card">
            <h3><i class="fas fa-cog me-2"></i>Configuración General del Banner</h3>
            <form method="POST">
                <input type="hidden" name="action" value="actualizar_config">
                <div class="row">
                    <div class="col-md-3">
                        <label class="form-label">Velocidad (ms)</label>
                        <input type="number" name="velocidad" class="form-control" value="<?= $config['velocidad'] ?>" min="1000" max="10000" step="500">
                        <small class="text-muted">Tiempo entre transiciones</small>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Delay de Inicio (ms)</label>
                        <input type="number" name="delay_inicio" class="form-control" value="<?= $config['delay_inicio'] ?>" min="0" max="5000" step="100">
                        <small class="text-muted">Tiempo antes de iniciar</small>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Número de Imágenes</label>
                        <input type="number" name="numero_imagenes" class="form-control" value="<?= $config['numero_imagenes'] ?>" min="1" max="20">
                        <small class="text-muted">Máximo de imágenes a mostrar</small>
                    </div>
                    <div class="col-md-3">
                        <div class="form-check mt-4">
                            <input type="checkbox" name="activo" class="form-check-input" <?= $config['activo'] ? 'checked' : '' ?>>
                            <label class="form-check-label">Banner Activo</label>
                        </div>
                        <button type="submit" class="btn btn-primary mt-2">
                            <i class="fas fa-save me-2"></i>Guardar Configuración
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Vista Previa del Banner -->
        <div class="config-card">
            <h3><i class="fas fa-eye me-2"></i>Vista Previa del Banner</h3>
            <div id="banner-preview" class="banner-preview">
                <div class="banner-controls">
                    <button class="btn btn-sm btn-light" onclick="togglePreview()">
                        <i class="fas fa-play" id="play-icon"></i>
                    </button>
                </div>
            </div>
            <p class="text-muted">Vista previa del banner con la configuración actual</p>
        </div>

        <!-- Gestión de Banner URLs -->
        <div class="config-card">
            <h3><i class="fas fa-images me-2"></i>Gestión de Banner URLs</h3>
            
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                <strong>Gestión de banners:</strong> Configura las URLs de las imágenes de banner directamente en cada película.
                <br>Películas con banner configurado: <strong><?= $peliculas_con_banner ?></strong>
            </div>
            
            <!-- Lista de películas con sus banner_url -->
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Película</th>
                            <th>Banner URL Actual</th>
                            <th>Vista Previa</th>
                            <th>Activo</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($peliculas as $pelicula): ?>
                        <tr>
                            <td><?= $pelicula['id_pelicula'] ?></td>
                            <td>
                                <strong><?= htmlspecialchars($pelicula['titulo'] ?? '') ?></strong>
                                <br>
                                <small class="text-muted">
                                    <?= htmlspecialchars($pelicula['genero'] ?? '') ?> • 
                                    <?= $pelicula['duracion_minutos'] ?? 0 ?> min • 
                                    <?= htmlspecialchars($pelicula['requisitos_edad'] ?? '') ?>
                                </small>
                            </td>
                            <td>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="action" value="actualizar_banner_url">
                                    <input type="hidden" name="id_pelicula" value="<?= $pelicula['id_pelicula'] ?>">
                                    <div class="input-group input-group-sm">
                                        <input type="url" 
                                               name="banner_url" 
                                               class="form-control" 
                                               value="<?= htmlspecialchars($pelicula['banner_url'] ?? '') ?>"
                                               placeholder="https://ejemplo.com/imagen.jpg">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save"></i>
                                        </button>
                                    </div>
                                </form>
                            </td>
                            <td>
                                <?php if (!empty($pelicula['banner_url'])): ?>
                                    <?php 
                                    // Construir la ruta correcta para la vista previa
                                    $ruta_preview = '';
                                    if (filter_var($pelicula['banner_url'], FILTER_VALIDATE_URL)) {
                                        // Es una URL completa
                                        $ruta_preview = $pelicula['banner_url'];
                                    } else {
                                        // Es un nombre de archivo, construir ruta local
                                        $ruta_preview = 'uploads/banners/' . $pelicula['banner_url'];
                                    }
                                    ?>
                                    <img src="<?= htmlspecialchars($ruta_preview ?? '') ?>" 
                                         alt="Banner preview" 
                                         class="img-thumbnail" 
                                         style="width: 80px; height: 45px; object-fit: cover;"
                                         onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iODAiIGhlaWdodD0iNDUiIHZpZXdCb3g9IjAgMCA4MCA0NSIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iODAiIGhlaWdodD0iNDUiIGZpbGw9IiNmOGY5ZmEiLz48cGF0aCBkPSJNMzAgMjBMMzUgMjVMMzAgMzBWMjBaIiBmaWxsPSIjNmM3NTdkIi8+PC9zdmc+'">
                                <?php else: ?>
                                    <span class="text-muted">Sin imagen</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($pelicula['banner_url'])): ?>
                                    <!-- Toggle de activar/desactivar banner -->
                                    <button type="button" 
                                            class="btn btn-sm <?= $pelicula['banner_activo'] ? 'btn-success' : 'btn-secondary' ?>"
                                            onclick="toggleBannerActivo(<?= $pelicula['id_pelicula'] ?>, <?= $pelicula['banner_activo'] ? 0 : 1 ?>)"
                                            title="<?= $pelicula['banner_activo'] ? 'Ocultar del banner' : 'Mostrar en banner' ?>">
                                        <i class="fas <?= $pelicula['banner_activo'] ? 'fa-eye' : 'fa-eye-slash' ?>"></i>
                                        <?= $pelicula['banner_activo'] ? 'Visible' : 'Oculto' ?>
                                    </button>
                                <?php else: ?>
                                    <span class="text-muted">Sin banner</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($pelicula['banner_url'])): ?>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="limpiar_banner_url">
                                        <input type="hidden" name="id_pelicula" value="<?= $pelicula['id_pelicula'] ?>">
                                        <button type="submit" 
                                                class="btn btn-sm btn-danger" 
                                                onclick="return confirm('¿Eliminar banner URL?')"
                                                title="Eliminar banner URL">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Logout -->
        <div class="text-end mt-4">
            <a href="?logout=1" class="btn btn-outline-danger">
                <i class="fas fa-sign-out-alt me-2"></i>Cerrar Sesión
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Vista previa del banner
        let previewRunning = false;
        let previewInterval;
        const bannerImages = <?= json_encode(array_filter(array_map(function($pelicula) { 
            if (empty($pelicula['banner_url']) || !$pelicula['banner_activo']) return null;
            // Si es una URL completa, usarla tal como está
            if (filter_var($pelicula['banner_url'], FILTER_VALIDATE_URL)) {
                return $pelicula['banner_url'];
            }
            // Si es un nombre de archivo, construir la ruta
            return 'uploads/banners/' . $pelicula['banner_url'];
        }, $peliculas), function($url) { 
            return !empty($url); 
        })) ?>;
        let currentImageIndex = 0;

        function togglePreview() {
            const preview = document.getElementById('banner-preview');
            const playIcon = document.getElementById('play-icon');
            
            if (!previewRunning) {
                startPreview();
                playIcon.className = 'fas fa-pause';
                previewRunning = true;
            } else {
                stopPreview();
                playIcon.className = 'fas fa-play';
                previewRunning = false;
            }
        }

        function startPreview() {
            if (bannerImages.length === 0) return;
            
            const preview = document.getElementById('banner-preview');
            const velocidad = <?= $config['velocidad'] ?>;
            
            function showNextImage() {
                if (bannerImages[currentImageIndex]) {
                    preview.style.backgroundImage = `url('${bannerImages[currentImageIndex]}')`;
                }
                currentImageIndex = (currentImageIndex + 1) % bannerImages.length;
            }
            
            showNextImage();
            previewInterval = setInterval(showNextImage, velocidad);
        }

        function stopPreview() {
            if (previewInterval) {
                clearInterval(previewInterval);
            }
        }

        // Auto-actualizar vista previa al cambiar configuración
        document.querySelectorAll('input[name="velocidad"], input[name="activo"]').forEach(input => {
            input.addEventListener('change', function() {
                if (previewRunning) {
                    stopPreview();
                    setTimeout(startPreview, 100);
                }
            });
        });
        
        // Función para mostrar mensajes toast
        function showToast(mensaje, tipo = 'success') {
            const toast = document.createElement('div');
            toast.className = `alert alert-${tipo === 'error' ? 'danger' : 'success'} position-fixed`;
            toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999; max-width: 300px;';
            toast.innerHTML = `
                <i class="fas fa-${tipo === 'error' ? 'times-circle' : 'check-circle'} me-2"></i>
                ${mensaje}
                <button type="button" class="btn-close" onclick="this.parentElement.remove()"></button>
            `;
            document.body.appendChild(toast);
            
            // Auto-eliminar después de 3 segundos
            setTimeout(() => {
                if (toast.parentElement) {
                    toast.remove();
                }
            }, 3000);
        }
        
        // Función para toggle de banner activo
        function toggleBannerActivo(idPelicula, nuevoEstado) {
            const formData = new FormData();
            formData.append('action', 'toggle_banner_activo');
            formData.append('id_pelicula', idPelicula);
            formData.append('estado', nuevoEstado);
            formData.append('ajax', '1');
            
            fetch('admin-banner.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Actualizar el botón
                    const button = event.target.closest('button');
                    const icon = button.querySelector('i');
                    
                    if (data.estado == 1) {
                        button.className = 'btn btn-sm btn-success';
                        button.title = 'Ocultar del banner';
                        icon.className = 'fas fa-eye';
                        button.innerHTML = '<i class="fas fa-eye"></i> Visible';
                        button.onclick = () => toggleBannerActivo(idPelicula, 0);
                        showToast('Banner activado correctamente');
                    } else {
                        button.className = 'btn btn-sm btn-secondary';
                        button.title = 'Mostrar en banner';
                        icon.className = 'fas fa-eye-slash';
                        button.innerHTML = '<i class="fas fa-eye-slash"></i> Oculto';
                        button.onclick = () => toggleBannerActivo(idPelicula, 1);
                        showToast('Banner desactivado correctamente');
                    }
                } else {
                    showToast('Error al actualizar el banner', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('Error de conexión', 'error');
            });
        }
    </script>
</body>
</html>