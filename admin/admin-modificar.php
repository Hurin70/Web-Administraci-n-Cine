<?php
session_start();
require_once '../config/database.php';
require_once '../auth/auth.php';

// Verificar autenticación
verificar_autenticacion();

// Obtener película a editar
$pelicula_editando = null;
if (isset($_GET['edit'])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM peliculas WHERE id_pelicula = ?");
        $stmt->execute([$_GET['edit']]);
        $pelicula_editando = $stmt->fetch();
    } catch(PDOException $e) {
        $error = "Error al cargar película: " . $e->getMessage();
    }
}

// Procesar formulario de modificación
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'update_movie') {
    try {
        $id_pelicula = $_POST['id_pelicula'];
        
        // Preparar datos de actualización
        $sql = "UPDATE peliculas SET 
            titulo = ?, titulo_original = ?, sinopsis = ?, genero = ?, 
            duracion_minutos = ?, año_estreno = ?, director = ?, reparto = ?,
            clasificacion = ?, idioma_original = ?,
            trailer_url = ?, trailer_file = ?, poster_url = ?, banner_url = ?, 
            audio_url = ?, audio_file = ?,
            puntuacion = ?, precio_entrada = ?, fecha_estreno = ?, fecha_fin = ?,
            destacada = ?, activo = ?, fecha_actualizacion = CURRENT_TIMESTAMP
            WHERE id_pelicula = ?";
        
        $destacada = isset($_POST['destacada']) ? 'S' : 'N';
        $activo = isset($_POST['activo']) ? 'S' : 'N';
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $_POST['titulo'], $_POST['titulo_original'], $_POST['sinopsis'], $_POST['genero'],
            $_POST['duracion_minutos'], $_POST['año_estreno'], $_POST['director'], $_POST['reparto'],
            $_POST['clasificacion'], $_POST['idioma_original'],
            $_POST['trailer_url'], $_POST['trailer_file'], $_POST['poster_url'], $_POST['banner_url'], 
            $_POST['audio_url'], $_POST['audio_file'],
            $_POST['puntuacion'], $_POST['precio_entrada'], $_POST['fecha_estreno'], $_POST['fecha_fin'],
            $destacada, $activo, $id_pelicula
        ]);
        
        $success = "¡Película '{$_POST['titulo']}' actualizada exitosamente!";
        
        // Recargar datos actualizados
        $stmt = $pdo->prepare("SELECT * FROM peliculas WHERE id_pelicula = ?");
        $stmt->execute([$id_pelicula]);
        $pelicula_editando = $stmt->fetch();
        
    } catch(PDOException $e) {
        $error = "Error al actualizar película: " . $e->getMessage();
    }
}

// Procesar eliminación
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'delete_movie') {
    try {
        $id_pelicula = $_POST['id_pelicula'];
        $titulo = $_POST['titulo_confirmacion'];
        
        // Eliminación suave (marcar como inactiva)
        $stmt = $pdo->prepare("UPDATE peliculas SET activo = 'N' WHERE id_pelicula = ?");
        $stmt->execute([$id_pelicula]);
        
        $success = "¡Película '$titulo' eliminada exitosamente!";
        $pelicula_editando = null;
        
    } catch(PDOException $e) {
        $error = "Error al eliminar película: " . $e->getMessage();
    }
}

// Obtener todas las películas para el listado
try {
    $stmt = $pdo->query("SELECT id_pelicula, titulo, genero, año_estreno, destacada, activo, fecha_creacion, fecha_actualizacion FROM peliculas ORDER BY fecha_actualizacion DESC");
    $todas_peliculas = $stmt->fetchAll();
} catch(PDOException $e) {
    $todas_peliculas = [];
}

// Obtener estadísticas
try {
    $stmt = $pdo->query("SELECT 
        COUNT(*) as total,
        COUNT(CASE WHEN activo = 'S' THEN 1 END) as activas,
        COUNT(CASE WHEN destacada = 'S' THEN 1 END) as destacadas,
        COUNT(CASE WHEN fecha_estreno > CURDATE() THEN 1 END) as proximamente
        FROM peliculas");
    $stats = $stmt->fetch();
} catch(PDOException $e) {
    $stats = ['total' => 0, 'activas' => 0, 'destacadas' => 0, 'proximamente' => 0];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>✏️ Modificar Películas - Admin Cine 2.0</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #764ba2 0%, #667eea 100%); min-height: 100vh; }
        .admin-container { background: white; border-radius: 15px; box-shadow: 0 20px 40px rgba(0,0,0,0.1); }
        .preview-img { max-width: 150px; max-height: 200px; object-fit: cover; border-radius: 8px; }
        .banner-preview { max-width: 300px; max-height: 150px; object-fit: cover; border-radius: 8px; }
        .admin-header { background: linear-gradient(45deg, #667eea, #764ba2); color: white; border-radius: 15px 15px 0 0; }
        .movie-card { transition: all 0.3s ease; cursor: pointer; }
        .movie-card:hover { transform: translateY(-3px); box-shadow: 0 10px 25px rgba(0,0,0,0.15); }
        .movie-card.editing { border: 3px solid #007bff; }
        .stats-card { background: linear-gradient(45deg, #11998e, #38ef7d); color: white; border-radius: 10px; }
        .preview-section { background: #f8f9fa; border-radius: 8px; padding: 15px; margin: 8px 0; }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <!-- Header -->
        <div class="row mb-4">
            <div class="col">
                <div class="admin-container">
                    <div class="admin-header p-4">
                        <div class="row align-items-center">
                            <div class="col">
                                <h2 class="mb-0">
                                    <i class="fas fa-edit me-3"></i>Modificar Películas
                                </h2>
                                <p class="mb-0 opacity-75">Portal de administración - Gestión avanzada de cartelera</p>
                            </div>
                            <div class="col-auto">
                                <a href="../admin-dashboard.php" class="btn btn-light me-2">
                                    <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                                </a>
                                <a href="../app.php" class="btn btn-outline-light me-2">
                                    <i class="fas fa-home me-1"></i>Volver al Cine
                                </a>
                                <a href="admin-añadir.php" class="btn btn-success me-2">
                                    <i class="fas fa-plus me-1"></i>Añadir Película
                                </a>
                                <a href="../login.php?logout=1" class="btn btn-outline-light">
                                    <i class="fas fa-sign-out-alt me-1"></i>Cerrar Sesión
                                </a>
                            </div>
                        </div>
                        
                        <!-- Estadísticas -->
                        <div class="row mt-3">
                            <div class="col-md-3">
                                <div class="stats-card p-3 text-center">
                                    <h4 class="mb-0"><?= $stats['total'] ?></h4>
                                    <small>Total Películas</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stats-card p-3 text-center">
                                    <h4 class="mb-0"><?= $stats['activas'] ?></h4>
                                    <small>Activas</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stats-card p-3 text-center">
                                    <h4 class="mb-0"><?= $stats['destacadas'] ?></h4>
                                    <small>Destacadas</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stats-card p-3 text-center">
                                    <h4 class="mb-0"><?= $stats['proximamente'] ?></h4>
                                    <small>Próximamente</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Lista de Películas -->
            <div class="col-lg-4">
                <div class="admin-container">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Lista de Películas</h5>
                    </div>
                    <div class="card-body p-0" style="max-height: 600px; overflow-y: auto;">
                        <!-- Alertas -->
                        <?php if (isset($success)): ?>
                            <div class="alert alert-success alert-dismissible fade show m-3" role="alert">
                                <i class="fas fa-check-circle me-2"></i><?= $success ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger alert-dismissible fade show m-3" role="alert">
                                <i class="fas fa-exclamation-triangle me-2"></i><?= $error ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <!-- Filtro rápido -->
                        <div class="p-3 border-bottom">
                            <input type="text" class="form-control" id="filtro-peliculas" placeholder="🔍 Buscar película...">
                        </div>

                        <!-- Lista -->
                        <?php foreach($todas_peliculas as $peli): ?>
                        <div class="movie-card p-3 border-bottom pelicula-item <?= $pelicula_editando && $pelicula_editando['id_pelicula'] == $peli['id_pelicula'] ? 'editing' : '' ?>" 
                             data-titulo="<?= strtolower($peli['titulo']) ?>"
                             onclick="editarPelicula(<?= $peli['id_pelicula'] ?>)">
                            <div class="d-flex justify-content-between align-items-start">
                                <div class="flex-grow-1">
                                    <h6 class="mb-1"><?= htmlspecialchars($peli['titulo']) ?></h6>
                                    <small class="text-muted">
                                        <?= htmlspecialchars($peli['genero']) ?> • <?= $peli['año_estreno'] ?>
                                    </small>
                                    <div class="mt-1">
                                        <?php if ($peli['destacada'] == 'S'): ?>
                                            <span class="badge bg-warning text-dark">
                                                <i class="fas fa-star"></i> Destacada
                                            </span>
                                        <?php endif; ?>
                                        <span class="badge bg-<?= $peli['activo'] == 'S' ? 'success' : 'secondary' ?>">
                                            <?= $peli['activo'] == 'S' ? 'Activa' : 'Inactiva' ?>
                                        </span>
                                    </div>
                                </div>
                                <small class="text-muted">
                                    ID: <?= $peli['id_pelicula'] ?>
                                </small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Editor -->
            <div class="col-lg-8">
                <div class="admin-container">
                    <?php if ($pelicula_editando): ?>
                        <div class="card-header bg-warning text-dark">
                            <h5 class="mb-0">
                                <i class="fas fa-edit me-2"></i>Editando: <?= htmlspecialchars($pelicula_editando['titulo']) ?>
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" id="editForm">
                                <input type="hidden" name="action" value="update_movie">
                                <input type="hidden" name="id_pelicula" value="<?= $pelicula_editando['id_pelicula'] ?>">
                                
                                <!-- Tabs -->
                                <ul class="nav nav-tabs" id="editTabs" role="tablist">
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link active" id="basic-tab" data-bs-toggle="tab" data-bs-target="#basic" type="button">
                                            <i class="fas fa-info-circle me-1"></i>Básico
                                        </button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="multimedia-tab" data-bs-toggle="tab" data-bs-target="#multimedia" type="button">
                                            <i class="fas fa-images me-1"></i>Multimedia
                                        </button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="config-tab" data-bs-toggle="tab" data-bs-target="#config" type="button">
                                            <i class="fas fa-cogs me-1"></i>Configuración
                                        </button>
                                    </li>
                                </ul>

                                <div class="tab-content" id="editTabsContent">
                                    <!-- Información Básica -->
                                    <div class="tab-pane fade show active" id="basic" role="tabpanel">
                                        <div class="p-3">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-floating mb-3">
                                                        <input type="text" class="form-control" id="edit_titulo" name="titulo" value="<?= htmlspecialchars($pelicula_editando['titulo']) ?>" required>
                                                        <label for="edit_titulo">Título *</label>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-floating mb-3">
                                                        <input type="text" class="form-control" id="edit_titulo_original" name="titulo_original" value="<?= htmlspecialchars($pelicula_editando['titulo_original'] ?? '') ?>">
                                                        <label for="edit_titulo_original">Título Original</label>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="form-floating mb-3">
                                                <textarea class="form-control" id="edit_sinopsis" name="sinopsis" style="height: 100px" required><?= htmlspecialchars($pelicula_editando['sinopsis']) ?></textarea>
                                                <label for="edit_sinopsis">Sinopsis *</label>
                                            </div>

                                            <div class="row">
                                                <div class="col-md-4">
                                                    <div class="form-floating mb-3">
                                                        <input type="text" class="form-control" id="edit_genero" name="genero" value="<?= htmlspecialchars($pelicula_editando['genero']) ?>" required>
                                                        <label for="edit_genero">Género *</label>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-floating mb-3">
                                                        <input type="number" class="form-control" id="edit_duracion" name="duracion_minutos" value="<?= $pelicula_editando['duracion_minutos'] ?>" required>
                                                        <label for="edit_duracion">Duración (min) *</label>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-floating mb-3">
                                                        <input type="number" class="form-control" id="edit_año" name="año_estreno" value="<?= $pelicula_editando['año_estreno'] ?>" required>
                                                        <label for="edit_año">Año *</label>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-floating mb-3">
                                                        <input type="text" class="form-control" id="edit_director" name="director" value="<?= htmlspecialchars($pelicula_editando['director']) ?>">
                                                        <label for="edit_director">Director</label>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-floating mb-3">
                                                        <select class="form-select" id="edit_clasificacion" name="clasificacion" required>
                                                            <option value="APTA" <?= $pelicula_editando['clasificacion'] == 'APTA' ? 'selected' : '' ?>>Apta para todos</option>
                                                            <option value="+7" <?= $pelicula_editando['clasificacion'] == '+7' ? 'selected' : '' ?>>Mayores de 7 años</option>
                                                            <option value="+12" <?= $pelicula_editando['clasificacion'] == '+12' ? 'selected' : '' ?>>Mayores de 12 años</option>
                                                            <option value="+16" <?= $pelicula_editando['clasificacion'] == '+16' ? 'selected' : '' ?>>Mayores de 16 años</option>
                                                            <option value="+18" <?= $pelicula_editando['clasificacion'] == '+18' ? 'selected' : '' ?>>Mayores de 18 años</option>
                                                        </select>
                                                        <label for="edit_clasificacion">Clasificación *</label>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="form-floating mb-3">
                                                <textarea class="form-control" id="edit_reparto" name="reparto" style="height: 60px"><?= htmlspecialchars($pelicula_editando['reparto']) ?></textarea>
                                                <label for="edit_reparto">Reparto</label>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Multimedia -->
                                    <div class="tab-pane fade" id="multimedia" role="tabpanel">
                                        <div class="p-3">
                                            <div class="row">
                                                <!-- Póster -->
                                                <div class="col-md-6">
                                                    <div class="card">
                                                        <div class="card-header">
                                                            <h6 class="mb-0"><i class="fas fa-image me-2"></i>Póster</h6>
                                                        </div>
                                                        <div class="card-body">
                                                            <!-- Campo URL actual -->
                                                            <div class="form-floating mb-3">
                                                                <input type="text" class="form-control" id="edit_poster_url" name="poster_url" value="<?= htmlspecialchars($pelicula_editando['poster_url']) ?>" onchange="previewImage('edit_poster_url', 'edit_poster_preview')">
                                                                <label for="edit_poster_url">URL del Póster</label>
                                                            </div>
                                                            
                                                            <!-- Sistema de carga -->
                                                            <div class="upload-section mb-3">
                                                                <label class="form-label">Subir nuevo póster:</label>
                                                                <div class="input-group">
                                                                    <input type="file" class="form-control" id="poster_file" accept="image/*" onchange="uploadFile('poster_file', 'poster')">
                                                                    <button class="btn btn-outline-secondary" type="button" onclick="document.getElementById('poster_file').click()">
                                                                        <i class="fas fa-upload"></i>
                                                                    </button>
                                                                </div>
                                                                <div class="form-text">Formatos: JPG, PNG, WEBP (máx. 5MB)</div>
                                                            </div>
                                                            
                                                            <!-- Previsualización comparativa -->
                                                            <div class="comparison-preview">
                                                                <div class="row">
                                                                    <div class="col-6">
                                                                        <h6 class="text-center small text-muted">Actual</h6>
                                                                        <div class="preview-container">
                                                                            <img id="edit_poster_preview" 
                                                                                 class="preview-img current" 
                                                                                 src="../uploads/posters/<?= $pelicula_editando['poster_url'] ?: 'no-poster.jpg' ?>" 
                                                                                 alt="Póster actual"
                                                                                 onerror="this.src='../assets/images/no-poster.svg'">
                                                                        </div>
                                                                    </div>
                                                                    <div class="col-6">
                                                                        <h6 class="text-center small text-muted">Nueva</h6>
                                                                        <div class="preview-container">
                                                                            <img id="new_poster_preview" 
                                                                                 class="preview-img new" 
                                                                                 src="../assets/images/upload-placeholder.svg" 
                                                                                 alt="Nuevo póster"
                                                                                 style="display: none;">
                                                                            <div id="poster_upload_placeholder" class="upload-placeholder">
                                                                                <i class="fas fa-cloud-upload-alt fa-2x text-muted"></i>
                                                                                <p class="text-muted small mt-2">Sube un archivo para ver la previsualización</p>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            
                                                            <div id="poster_upload_status" class="mt-2"></div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- Banner -->
                                                <div class="col-md-6">
                                                    <div class="card">
                                                        <div class="card-header">
                                                            <h6 class="mb-0"><i class="fas fa-panorama me-2"></i>Banner</h6>
                                                        </div>
                                                        <div class="card-body">
                                                            <!-- Campo URL actual -->
                                                            <div class="form-floating mb-3">
                                                                <input type="text" class="form-control" id="edit_banner_url" name="banner_url" value="<?= htmlspecialchars($pelicula_editando['banner_url']) ?>" onchange="previewImage('edit_banner_url', 'edit_banner_preview')">
                                                                <label for="edit_banner_url">URL del Banner</label>
                                                            </div>
                                                            
                                                            <!-- Sistema de carga -->
                                                            <div class="upload-section mb-3">
                                                                <label class="form-label">Subir nuevo banner:</label>
                                                                <div class="input-group">
                                                                    <input type="file" class="form-control" id="banner_file" accept="image/*" onchange="uploadFile('banner_file', 'banner')">
                                                                    <button class="btn btn-outline-secondary" type="button" onclick="document.getElementById('banner_file').click()">
                                                                        <i class="fas fa-upload"></i>
                                                                    </button>
                                                                </div>
                                                                <div class="form-text">Formatos: JPG, PNG, WEBP (máx. 5MB)</div>
                                                            </div>
                                                            
                                                            <!-- Previsualización comparativa -->
                                                            <div class="comparison-preview">
                                                                <div class="row">
                                                                    <div class="col-6">
                                                                        <h6 class="text-center small text-muted">Actual</h6>
                                                                        <div class="preview-container">
                                                                            <img id="edit_banner_preview" 
                                                                                 class="banner-preview current" 
                                                                                 src="../uploads/banners/<?= $pelicula_editando['banner_url'] ?: 'no-banner.jpg' ?>" 
                                                                                 alt="Banner actual"
                                                                                 onerror="this.src='../assets/images/cinema-hero.svg'">
                                                                        </div>
                                                                    </div>
                                                                    <div class="col-6">
                                                                        <h6 class="text-center small text-muted">Nuevo</h6>
                                                                        <div class="preview-container">
                                                                            <img id="new_banner_preview" 
                                                                                 class="banner-preview new" 
                                                                                 src="../assets/images/upload-placeholder.svg" 
                                                                                 alt="Nuevo banner"
                                                                                 style="display: none;">
                                                                            <div id="banner_upload_placeholder" class="upload-placeholder">
                                                                                <i class="fas fa-cloud-upload-alt fa-2x text-muted"></i>
                                                                                <p class="text-muted small mt-2">Sube un archivo para ver la previsualización</p>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            
                                                            <div id="banner_upload_status" class="mt-2"></div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <!-- Enlaces multimedia -->
                                            <div class="row mt-3">
                                                <div class="col-md-6">
                                                    <div class="form-floating mb-3">
                                                        <input type="url" class="form-control" id="edit_trailer_url" name="trailer_url" value="<?= htmlspecialchars($pelicula_editando['trailer_url']) ?>">
                                                        <label for="edit_trailer_url">URL del Tráiler (YouTube, etc.)</label>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-floating mb-3">
                                                        <input type="url" class="form-control" id="edit_audio_url" name="audio_url" value="<?= htmlspecialchars($pelicula_editando['audio_url']) ?>">
                                                        <label for="edit_audio_url">URL del Audio (Spotify, etc.)</label>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Archivos locales -->
                                            <div class="row mt-4">
                                                <div class="col-12">
                                                    <h6 class="text-primary mb-3">
                                                        <i class="fas fa-upload me-2"></i>Archivos Locales
                                                    </h6>
                                                </div>
                                            </div>

                                            <div class="row">
                                                <!-- Tráiler local -->
                                                <div class="col-md-6">
                                                    <div class="card mb-3">
                                                        <div class="card-header bg-info text-white">
                                                            <i class="fas fa-video me-2"></i>Tráiler Local
                                                        </div>
                                                        <div class="card-body">
                                                            <input type="hidden" id="edit_trailer_file" name="trailer_file" value="<?= htmlspecialchars($pelicula_editando['trailer_file'] ?? '') ?>">
                                                            
                                                            <div class="upload-section">
                                                                <div class="mb-3">
                                                                    <input type="file" class="form-control" id="trailer-file-input" accept=".mp4,.webm,.avi,.mov">
                                                                    <div class="form-text">Formatos: MP4, WebM, AVI, MOV (máx. 100MB)</div>
                                                                </div>
                                                                <button type="button" class="btn btn-outline-primary btn-sm" onclick="uploadMedia('trailer')">
                                                                    <i class="fas fa-upload me-1"></i>Subir Tráiler
                                                                </button>
                                                            </div>

                                                            <div class="preview-section mt-3">
                                                                <?php if (!empty($pelicula_editando['trailer_file'])): ?>
                                                                    <div class="current-file">
                                                                        <h6 class="text-success">Archivo actual:</h6>
                                                                        <p class="mb-2"><?= htmlspecialchars($pelicula_editando['trailer_file']) ?></p>
                                                                        <video width="100%" height="200" controls>
                                                                            <source src="../uploads/video/<?= htmlspecialchars($pelicula_editando['trailer_file']) ?>" type="video/mp4">
                                                                        </video>
                                                                    </div>
                                                                <?php endif; ?>
                                                                
                                                                <div id="trailer-preview" class="preview-container mt-2" style="display: none;">
                                                                    <h6 class="text-info">Nuevo archivo:</h6>
                                                                    <video width="100%" height="200" controls id="trailer-preview-video"></video>
                                                                </div>
                                                            </div>

                                                            <div id="trailer-upload-status" class="mt-2"></div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- Audio local -->
                                                <div class="col-md-6">
                                                    <div class="card mb-3">
                                                        <div class="card-header bg-success text-white">
                                                            <i class="fas fa-music me-2"></i>Audio Local
                                                        </div>
                                                        <div class="card-body">
                                                            <input type="hidden" id="edit_audio_file" name="audio_file" value="<?= htmlspecialchars($pelicula_editando['audio_file'] ?? '') ?>">
                                                            
                                                            <div class="upload-section">
                                                                <div class="mb-3">
                                                                    <input type="file" class="form-control" id="audio-file-input" accept=".mp3,.wav,.ogg,.m4a">
                                                                    <div class="form-text">Formatos: MP3, WAV, OGG, M4A (máx. 20MB)</div>
                                                                </div>
                                                                <button type="button" class="btn btn-outline-success btn-sm" onclick="uploadMedia('audio')">
                                                                    <i class="fas fa-upload me-1"></i>Subir Audio
                                                                </button>
                                                            </div>

                                                            <div class="preview-section mt-3">
                                                                <?php if (!empty($pelicula_editando['audio_file'])): ?>
                                                                    <div class="current-file">
                                                                        <h6 class="text-success">Archivo actual:</h6>
                                                                        <p class="mb-2"><?= htmlspecialchars($pelicula_editando['audio_file']) ?></p>
                                                                        <audio width="100%" controls>
                                                                            <source src="../uploads/audio/<?= htmlspecialchars($pelicula_editando['audio_file']) ?>" type="audio/mpeg">
                                                                        </audio>
                                                                    </div>
                                                                <?php endif; ?>
                                                                
                                                                <div id="audio-preview" class="preview-container mt-2" style="display: none;">
                                                                    <h6 class="text-info">Nuevo archivo:</h6>
                                                                    <audio width="100%" controls id="audio-preview-player"></audio>
                                                                </div>
                                                            </div>

                                                            <div id="audio-upload-status" class="mt-2"></div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <?php if ($pelicula_editando['trailer_url']): ?>
                                            <div class="text-center mt-3">
                                                <a href="<?= htmlspecialchars($pelicula_editando['trailer_url']) ?>" target="_blank" class="btn btn-outline-primary">
                                                    <i class="fas fa-play me-1"></i>Ver Tráiler Actual (URL)
                                                </a>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <!-- Configuración -->
                                    <div class="tab-pane fade" id="config" role="tabpanel">
                                        <div class="p-3">
                                            <div class="row">
                                                <div class="col-md-3">
                                                    <div class="form-floating mb-3">
                                                        <input type="number" class="form-control" id="edit_puntuacion" name="puntuacion" step="0.1" min="0" max="10" value="<?= $pelicula_editando['puntuacion'] ?>">
                                                        <label for="edit_puntuacion">Puntuación</label>
                                                    </div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="form-floating mb-3">
                                                        <input type="number" class="form-control" id="edit_precio" name="precio_entrada" step="0.01" min="0" value="<?= $pelicula_editando['precio_entrada'] ?>">
                                                        <label for="edit_precio">Precio (€)</label>
                                                    </div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="form-floating mb-3">
                                                        <input type="date" class="form-control" id="edit_fecha_estreno" name="fecha_estreno" value="<?= $pelicula_editando['fecha_estreno'] ?>">
                                                        <label for="edit_fecha_estreno">Fecha Estreno</label>
                                                    </div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="form-floating mb-3">
                                                        <input type="date" class="form-control" id="edit_fecha_fin" name="fecha_fin" value="<?= $pelicula_editando['fecha_fin'] ?>">
                                                        <label for="edit_fecha_fin">Fecha Fin</label>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-floating mb-3">
                                                        <select class="form-select" id="edit_idioma" name="idioma_original">
                                                            <option value="Español" <?= $pelicula_editando['idioma_original'] == 'Español' ? 'selected' : '' ?>>Español</option>
                                                            <option value="Inglés" <?= $pelicula_editando['idioma_original'] == 'Inglés' ? 'selected' : '' ?>>Inglés</option>
                                                            <option value="Francés" <?= $pelicula_editando['idioma_original'] == 'Francés' ? 'selected' : '' ?>>Francés</option>
                                                            <option value="Alemán" <?= $pelicula_editando['idioma_original'] == 'Alemán' ? 'selected' : '' ?>>Alemán</option>
                                                            <option value="Italiano" <?= $pelicula_editando['idioma_original'] == 'Italiano' ? 'selected' : '' ?>>Italiano</option>
                                                            <option value="Japonés" <?= $pelicula_editando['idioma_original'] == 'Japonés' ? 'selected' : '' ?>>Japonés</option>
                                                        </select>
                                                        <label for="edit_idioma">Idioma Original</label>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-check form-switch mb-3">
                                                        <input class="form-check-input" type="checkbox" id="edit_destacada" name="destacada" <?= $pelicula_editando['destacada'] == 'S' ? 'checked' : '' ?>>
                                                        <label class="form-check-label" for="edit_destacada">
                                                            <i class="fas fa-star text-warning me-1"></i>Película destacada
                                                        </label>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-check form-switch mb-3">
                                                        <input class="form-check-input" type="checkbox" id="edit_activo" name="activo" <?= $pelicula_editando['activo'] == 'S' ? 'checked' : '' ?>>
                                                        <label class="form-check-label" for="edit_activo">
                                                            <i class="fas fa-eye text-success me-1"></i>Película activa
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Botones -->
                                <div class="card-footer">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <button type="button" class="btn btn-danger w-100" onclick="eliminarPelicula(<?= $pelicula_editando['id_pelicula'] ?>, '<?= htmlspecialchars($pelicula_editando['titulo']) ?>')">
                                                <i class="fas fa-trash me-2"></i>Eliminar
                                            </button>
                                        </div>
                                        <div class="col-md-4">
                                            <button type="button" class="btn btn-secondary w-100" onclick="window.location.reload()">
                                                <i class="fas fa-undo me-2"></i>Cancelar
                                            </button>
                                        </div>
                                        <div class="col-md-4">
                                            <button type="submit" class="btn btn-success w-100">
                                                <i class="fas fa-save me-2"></i>Guardar Cambios
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="card-body text-center py-5">
                            <i class="fas fa-mouse-pointer fa-3x text-muted mb-3"></i>
                            <h4 class="text-muted">Selecciona una película para editar</h4>
                            <p class="text-muted">Haz clic en cualquier película de la lista de la izquierda</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de confirmación de eliminación -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-exclamation-triangle me-2"></i>Confirmar Eliminación
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>¿Estás seguro de que quieres eliminar la película <strong id="titulo-eliminar"></strong>?</p>
                    <p class="text-muted">Esta acción marcará la película como inactiva. No se eliminará físicamente de la base de datos.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="delete_movie">
                        <input type="hidden" name="id_pelicula" id="id-eliminar">
                        <input type="hidden" name="titulo_confirmacion" id="titulo-confirmar">
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash me-2"></i>Eliminar Película
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Función para editar película
        function editarPelicula(id) {
            window.location.href = '?edit=' + id;
        }

        // Función para eliminar película
        function eliminarPelicula(id, titulo) {
            document.getElementById('titulo-eliminar').textContent = titulo;
            document.getElementById('id-eliminar').value = id;
            document.getElementById('titulo-confirmar').value = titulo;
            new bootstrap.Modal(document.getElementById('deleteModal')).show();
        }

        // Previsualizar imagen
        function previewImage(inputId, previewId) {
            const input = document.getElementById(inputId);
            const preview = document.getElementById(previewId);
            
            if (input.value) {
                preview.src = input.value;
                preview.onerror = function() {
                    this.src = inputId.includes('poster') ? '../assets/images/no-poster.svg' : '../assets/images/cinema-hero.svg';
                };
            }
        }

        // Filtro de películas
        document.getElementById('filtro-peliculas').addEventListener('input', function() {
            const filtro = this.value.toLowerCase();
            const peliculas = document.querySelectorAll('.pelicula-item');
            
            peliculas.forEach(function(peli) {
                const titulo = peli.getAttribute('data-titulo');
                if (titulo.includes(filtro)) {
                    peli.style.display = 'block';
                } else {
                    peli.style.display = 'none';
                }
            });
        });

        // Confirmación antes de guardar
        document.getElementById('editForm')?.addEventListener('submit', function(e) {
            const titulo = document.getElementById('edit_titulo').value;
            if (!confirm('¿Confirmas que quieres guardar los cambios en "' + titulo + '"?')) {
                e.preventDefault();
            }
        });

        // Función para subir archivos
        function uploadFile(inputId, tipo) {
            const input = document.getElementById(inputId);
            const file = input.files[0];
            
            if (!file) return;
            
            // Validar tipo de archivo
            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
            if (!allowedTypes.includes(file.type)) {
                showUploadStatus(tipo, 'error', 'Tipo de archivo no permitido. Solo se permiten: JPG, PNG, WEBP');
                input.value = '';
                return;
            }
            
            // Validar tamaño (5MB)
            if (file.size > 5 * 1024 * 1024) {
                showUploadStatus(tipo, 'error', 'El archivo es demasiado grande. Máximo 5MB');
                input.value = '';
                return;
            }
            
            // Mostrar loading
            showUploadStatus(tipo, 'loading', 'Subiendo archivo...');
            
            // Preparar FormData
            const formData = new FormData();
            formData.append('file', file);
            formData.append('tipo', tipo);
            
            // Realizar upload
            fetch('upload.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Actualizar previsualización
                    const newPreview = document.getElementById('new_' + tipo + '_preview');
                    const placeholder = document.getElementById(tipo + '_upload_placeholder');
                    const urlInput = document.getElementById('edit_' + tipo + '_url');
                    
                    newPreview.src = data.full_url;
                    newPreview.style.display = 'block';
                    placeholder.style.display = 'none';
                    
                    // Actualizar campo URL
                    urlInput.value = data.filename;
                    
                    showUploadStatus(tipo, 'success', 
                        `✅ Archivo subido: ${data.filename} (${data.size})`);
                } else {
                    showUploadStatus(tipo, 'error', data.error || 'Error al subir archivo');
                    input.value = '';
                }
            })
            .catch(error => {
                showUploadStatus(tipo, 'error', 'Error de conexión: ' + error.message);
                input.value = '';
            });
        }
        
        // Mostrar estado de subida
        function showUploadStatus(tipo, status, message) {
            const statusDiv = document.getElementById(tipo + '_upload_status');
            let className = '';
            let icon = '';
            
            switch(status) {
                case 'loading':
                    className = 'alert alert-info';
                    icon = '<i class="fas fa-spinner fa-spin me-2"></i>';
                    break;
                case 'success':
                    className = 'alert alert-success';
                    icon = '<i class="fas fa-check-circle me-2"></i>';
                    break;
                case 'error':
                    className = 'alert alert-danger';
                    icon = '<i class="fas fa-exclamation-triangle me-2"></i>';
                    break;
            }
            
            statusDiv.innerHTML = `<div class="${className} small">${icon}${message}</div>`;
            
            // Auto-hide después de 5 segundos (excepto errores)
            if (status !== 'error') {
                setTimeout(() => {
                    statusDiv.innerHTML = '';
                }, 5000);
            }
        }
        
        // Resetear previsualizaciones cuando se cambia de película
        function resetUploadPreviews() {
            ['poster', 'banner'].forEach(tipo => {
                const newPreview = document.getElementById('new_' + tipo + '_preview');
                const placeholder = document.getElementById(tipo + '_upload_placeholder');
                const statusDiv = document.getElementById(tipo + '_upload_status');
                
                if (newPreview) newPreview.style.display = 'none';
                if (placeholder) placeholder.style.display = 'block';
                if (statusDiv) statusDiv.innerHTML = '';
            });
        }
        
        // Llamar reset cuando se carga una nueva película
        <?php if ($pelicula_editando): ?>
        resetUploadPreviews();
        <?php endif; ?>
    </script>
    <!-- Scripts específicos para la subida de multimedia -->
    <script>
        // Función para subir archivos multimedia
        function uploadMedia(type) {
            const fileInput = document.getElementById(type + '-file-input');
            const file = fileInput.files[0];
            
            if (!file) {
                showStatus(type, 'Por favor selecciona un archivo', 'warning');
                return;
            }

            // Validación de tipo y tamaño
            const maxSize = type === 'trailer' ? 100 * 1024 * 1024 : 20 * 1024 * 1024; // 100MB para video, 20MB para audio
            
            if (file.size > maxSize) {
                const maxSizeMB = type === 'trailer' ? '100MB' : '20MB';
                showStatus(type, `El archivo es demasiado grande. Máximo: ${maxSizeMB}`, 'danger');
                return;
            }

            // Mostrar previsualización
            showPreview(type, file);

            // Crear FormData
            const formData = new FormData();
            formData.append('media_file', file);
            formData.append('media_type', type);

            // Mostrar progreso
            showStatus(type, 'Subiendo archivo...', 'info');

            // Enviar archivo
            fetch('upload-media.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Actualizar campo oculto
                    document.getElementById('edit_' + type + '_file').value = data.filename;
                    
                    showStatus(type, 'Archivo subido correctamente: ' + data.filename, 'success');
                    
                    // Opcional: limpiar input
                    fileInput.value = '';
                } else {
                    showStatus(type, 'Error: ' + data.message, 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showStatus(type, 'Error al subir el archivo', 'danger');
            });
        }

        // Función para mostrar estado de subida
        function showStatus(type, message, alertType) {
            const statusDiv = document.getElementById(type + '-upload-status');
            statusDiv.innerHTML = `
                <div class="alert alert-${alertType} alert-dismissible fade show" role="alert">
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
        }

        // Función para mostrar previsualización
        function showPreview(type, file) {
            const previewDiv = document.getElementById(type + '-preview');
            const url = URL.createObjectURL(file);
            
            if (type === 'trailer') {
                const video = document.getElementById('trailer-preview-video');
                video.src = url;
                previewDiv.style.display = 'block';
            } else if (type === 'audio') {
                const audio = document.getElementById('audio-preview-player');
                audio.src = url;
                previewDiv.style.display = 'block';
            }
        }

        // Limpiar URLs de objetos cuando se cierra la página
        window.addEventListener('beforeunload', function() {
            const trailerVideo = document.getElementById('trailer-preview-video');
            const audioPlayer = document.getElementById('audio-preview-player');
            
            if (trailerVideo && trailerVideo.src.startsWith('blob:')) {
                URL.revokeObjectURL(trailerVideo.src);
            }
            if (audioPlayer && audioPlayer.src.startsWith('blob:')) {
                URL.revokeObjectURL(audioPlayer.src);
            }
        });

        // Auto-preview cuando se selecciona archivo
        document.getElementById('trailer-file-input').addEventListener('change', function(e) {
            if (e.target.files[0]) {
                showPreview('trailer', e.target.files[0]);
            }
        });

        document.getElementById('audio-file-input').addEventListener('change', function(e) {
            if (e.target.files[0]) {
                showPreview('audio', e.target.files[0]);
            }
        });
    </script>

</body>
</html>
