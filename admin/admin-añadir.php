<?php
session_start();
require_once '../config/database.php';
require_once '../auth/auth.php';

// Verificar autenticación
verificar_autenticacion();

// Procesar formulario de nueva película
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'add_movie') {
    try {
        // Preparar datos
        $titulo = $_POST['titulo'];
        $titulo_original = $_POST['titulo_original'] ?: $titulo;
        $sinopsis = $_POST['sinopsis'];
        $genero = $_POST['genero'];
        $duracion = (int)$_POST['duracion_minutos'];
        $año = (int)$_POST['año_estreno'];
        $director = $_POST['director'];
        $reparto = $_POST['reparto'];
        $clasificacion = $_POST['clasificacion'];
        $idioma = $_POST['idioma_original'];
        $trailer_url = $_POST['trailer_url'];
        $trailer_file = $_POST['trailer_file'] ?? '';
        $poster_url = $_POST['poster_url'];
        $banner_url = $_POST['banner_url'];
        $audio_url = $_POST['audio_url'];
        $audio_file = $_POST['audio_file'] ?? '';
        $puntuacion = (float)$_POST['puntuacion'];
        $precio = (float)$_POST['precio_entrada'];
        $fecha_estreno = $_POST['fecha_estreno'];
        $fecha_fin = $_POST['fecha_fin'];
        $destacada = isset($_POST['destacada']) ? 'S' : 'N';
        
        // Insertar película
        $sql = "INSERT INTO peliculas (
            titulo, titulo_original, sinopsis, genero, duracion_minutos, año_estreno,
            director, reparto, clasificacion, idioma_original,
            trailer_url, trailer_file, poster_url, banner_url, audio_url, audio_file, puntuacion,
            precio_entrada, fecha_estreno, fecha_fin, destacada, activo
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'S'
        )";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $titulo, $titulo_original, $sinopsis, $genero, $duracion, $año,
            $director, $reparto, $clasificacion, $idioma,
            $trailer_url, $trailer_file, $poster_url, $banner_url, $audio_url, $audio_file, $puntuacion,
            $precio, $fecha_estreno, $fecha_fin, $destacada
        ]);
        
        $success = "¡Película '$titulo' añadida exitosamente! ID: " . $pdo->lastInsertId();
        
    } catch(PDOException $e) {
        $error = "Error al añadir película: " . $e->getMessage();
    }
}

// Obtener géneros existentes para sugerir
try {
    $stmt = $pdo->query("SELECT DISTINCT genero FROM peliculas WHERE activo = 'S' ORDER BY genero");
    $generos_existentes = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch(PDOException $e) {
    $generos_existentes = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎬 Añadir Película - Admin Cine 2.0</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        .admin-container { background: white; border-radius: 15px; box-shadow: 0 20px 40px rgba(0,0,0,0.1); }
        .preview-img { max-width: 200px; max-height: 300px; object-fit: cover; border-radius: 10px; }
        .banner-preview { max-width: 400px; max-height: 200px; object-fit: cover; border-radius: 10px; }
        .admin-header { background: linear-gradient(45deg, #ff6b6b, #ee5a24); color: white; border-radius: 15px 15px 0 0; }
        .form-floating > label { color: #6c757d; }
        .preview-section { background: #f8f9fa; border-radius: 10px; padding: 20px; margin: 10px 0; }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="admin-container">
                    <!-- Header -->
                    <div class="admin-header p-4">
                        <div class="row align-items-center">
                            <div class="col">
                                <h2 class="mb-0">
                                    <i class="fas fa-plus-circle me-3"></i>Añadir Nueva Película
                                </h2>
                                <p class="mb-0 opacity-75">Portal de administración - Gestión de cartelera</p>
                            </div>
                            <div class="col-auto">
                                <a href="../admin-dashboard.php" class="btn btn-light me-2">
                                    <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                                </a>
                                <a href="../app.php" class="btn btn-outline-light me-2">
                                    <i class="fas fa-home me-1"></i>Volver al Cine
                                </a>
                                <a href="admin-modificar.php" class="btn btn-warning me-2">
                                    <i class="fas fa-edit me-1"></i>Modificar Películas
                                </a>
                                <a href="../login.php?logout=1" class="btn btn-outline-light">
                                    <i class="fas fa-sign-out-alt me-1"></i>Cerrar Sesión
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Contenido -->
                    <div class="p-4">
                        <!-- Alertas -->
                        <?php if (isset($success)): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="fas fa-check-circle me-2"></i><?= $success ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="fas fa-exclamation-triangle me-2"></i><?= $error ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <!-- Formulario -->
                        <form method="POST" enctype="multipart/form-data" id="movieForm">
                            <input type="hidden" name="action" value="add_movie">
                            
                            <!-- Información Básica -->
                            <div class="card mb-4">
                                <div class="card-header bg-primary text-white">
                                    <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Información Básica</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-floating mb-3">
                                                <input type="text" class="form-control" id="titulo" name="titulo" required>
                                                <label for="titulo">Título *</label>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-floating mb-3">
                                                <input type="text" class="form-control" id="titulo_original" name="titulo_original">
                                                <label for="titulo_original">Título Original</label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-floating mb-3">
                                        <textarea class="form-control" id="sinopsis" name="sinopsis" style="height: 120px" required></textarea>
                                        <label for="sinopsis">Sinopsis *</label>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-floating mb-3">
                                                <input type="text" class="form-control" id="genero" name="genero" list="generos" required>
                                                <label for="genero">Género *</label>
                                                <datalist id="generos">
                                                    <?php foreach($generos_existentes as $genero): ?>
                                                        <option value="<?= htmlspecialchars($genero) ?>">
                                                    <?php endforeach; ?>
                                                    <option value="Acción">
                                                    <option value="Aventura">
                                                    <option value="Comedia">
                                                    <option value="Drama">
                                                    <option value="Terror">
                                                    <option value="Ciencia Ficción">
                                                    <option value="Fantasía">
                                                    <option value="Romance">
                                                    <option value="Suspense">
                                                    <option value="Animación">
                                                </datalist>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-floating mb-3">
                                                <input type="number" class="form-control" id="duracion_minutos" name="duracion_minutos" min="1" max="300" required>
                                                <label for="duracion_minutos">Duración (min) *</label>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-floating mb-3">
                                                <input type="number" class="form-control" id="año_estreno" name="año_estreno" min="1900" max="2030" required>
                                                <label for="año_estreno">Año de Estreno *</label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-floating mb-3">
                                                <input type="text" class="form-control" id="director" name="director">
                                                <label for="director">Director</label>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-floating mb-3">
                                                <select class="form-select" id="clasificacion" name="clasificacion" required>
                                                    <option value="">Seleccionar...</option>
                                                    <option value="APTA">Apta para todos los públicos</option>
                                                    <option value="+7">Mayores de 7 años</option>
                                                    <option value="+12">Mayores de 12 años</option>
                                                    <option value="+16">Mayores de 16 años</option>
                                                    <option value="+18">Mayores de 18 años</option>
                                                </select>
                                                <label for="clasificacion">Clasificación *</label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-floating mb-3">
                                        <textarea class="form-control" id="reparto" name="reparto" style="height: 80px"></textarea>
                                        <label for="reparto">Reparto Principal</label>
                                    </div>
                                </div>
                            </div>

                            <!-- Multimedia -->
                            <div class="card mb-4">
                                <div class="card-header bg-success text-white">
                                    <h5 class="mb-0"><i class="fas fa-images me-2"></i>Multimedia y Enlaces</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <!-- Poster -->
                                        <div class="col-md-4">
                                            <div class="form-floating mb-3">
                                                <input type="url" class="form-control" id="poster_url" name="poster_url" onchange="previewImage('poster_url', 'poster_preview')">
                                                <label for="poster_url">URL del Póster</label>
                                            </div>
                                            <div class="preview-section text-center">
                                                <h6><i class="fas fa-image me-2"></i>Vista Previa Póster</h6>
                                                <img id="poster_preview" class="preview-img" src="../assets/images/no-poster.svg" alt="Preview">
                                            </div>
                                        </div>

                                        <!-- Banner -->
                                        <div class="col-md-4">
                                            <div class="form-floating mb-3">
                                                <input type="url" class="form-control" id="banner_url" name="banner_url" onchange="previewImage('banner_url', 'banner_preview')">
                                                <label for="banner_url">URL del Banner</label>
                                            </div>
                                            <div class="preview-section text-center">
                                                <h6><i class="fas fa-panorama me-2"></i>Vista Previa Banner</h6>
                                                <img id="banner_preview" class="banner-preview" src="../assets/images/cinema-hero.svg" alt="Preview">
                                            </div>
                                        </div>

                                        <!-- Detalles adicionales -->
                                        <div class="col-md-4">
                                            <!-- Enlaces multimedia -->
                                            <div class="form-floating mb-3">
                                                <input type="url" class="form-control" id="trailer_url" name="trailer_url">
                                                <label for="trailer_url">URL del Tráiler (YouTube, etc.)</label>
                                            </div>
                                            <div class="form-floating mb-3">
                                                <input type="url" class="form-control" id="audio_url" name="audio_url">
                                                <label for="audio_url">URL del Audio (Spotify, etc.)</label>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Archivos locales multimedia -->
                                    <div class="row mt-4">
                                        <div class="col-12">
                                            <h6 class="text-primary mb-3">
                                                <i class="fas fa-upload me-2"></i>Archivos Locales Multimedia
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
                                                    <input type="hidden" id="trailer_file" name="trailer_file">
                                                    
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
                                                        <div id="trailer-preview" class="preview-container" style="display: none;">
                                                            <h6 class="text-info">Previsualización:</h6>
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
                                                    <input type="hidden" id="audio_file" name="audio_file">
                                                    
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
                                                        <div id="audio-preview" class="preview-container" style="display: none;">
                                                            <h6 class="text-info">Previsualización:</h6>
                                                            <audio width="100%" controls id="audio-preview-player"></audio>
                                                        </div>
                                                    </div>

                                                    <div id="audio-upload-status" class="mt-2"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Configuración -->
                            <div class="card mb-4">
                                <div class="card-header bg-warning text-dark">
                                    <h5 class="mb-0"><i class="fas fa-cogs me-2"></i>Configuración y Precios</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-3">
                                            <div class="form-floating mb-3">
                                                <input type="number" class="form-control" id="puntuacion" name="puntuacion" step="0.1" min="0" max="10" value="7.5">
                                                <label for="puntuacion">Puntuación (0-10)</label>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-floating mb-3">
                                                <input type="number" class="form-control" id="precio_entrada" name="precio_entrada" step="0.01" min="0" value="8.50">
                                                <label for="precio_entrada">Precio Base (€)</label>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-floating mb-3">
                                                <input type="date" class="form-control" id="fecha_estreno" name="fecha_estreno" value="<?= date('Y-m-d') ?>">
                                                <label for="fecha_estreno">Fecha Estreno</label>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-floating mb-3">
                                                <input type="date" class="form-control" id="fecha_fin" name="fecha_fin" value="<?= date('Y-m-d', strtotime('+3 months')) ?>">
                                                <label for="fecha_fin">Fecha Fin</label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-floating mb-3">
                                                <select class="form-select" id="idioma_original" name="idioma_original">
                                                    <option value="Español">Español</option>
                                                    <option value="Inglés">Inglés</option>
                                                    <option value="Francés">Francés</option>
                                                    <option value="Alemán">Alemán</option>
                                                    <option value="Italiano">Italiano</option>
                                                    <option value="Japonés">Japonés</option>
                                                    <option value="Coreano">Coreano</option>
                                                    <option value="Chino">Chino</option>
                                                </select>
                                                <label for="idioma_original">Idioma Original</label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="destacada" name="destacada">
                                        <label class="form-check-label" for="destacada">
                                            <i class="fas fa-star text-warning me-2"></i>Marcar como película destacada
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- Botones -->
                            <div class="row">
                                <div class="col-md-6">
                                    <button type="button" class="btn btn-outline-secondary w-100" onclick="resetForm()">
                                        <i class="fas fa-undo me-2"></i>Limpiar Formulario
                                    </button>
                                </div>
                                <div class="col-md-6">
                                    <button type="submit" class="btn btn-success w-100">
                                        <i class="fas fa-plus-circle me-2"></i>Añadir Película
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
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

        // Resetear formulario
        function resetForm() {
            if (confirm('¿Estás seguro de que quieres limpiar todos los campos?')) {
                document.getElementById('movieForm').reset();
                document.getElementById('poster_preview').src = '../assets/images/no-poster.svg';
                document.getElementById('banner_preview').src = '../assets/images/cinema-hero.svg';
            }
        }

        // Auto-rellenar año actual
        document.getElementById('año_estreno').value = new Date().getFullYear();

        // Validación en tiempo real
        document.getElementById('movieForm').addEventListener('submit', function(e) {
            const titulo = document.getElementById('titulo').value;
            const sinopsis = document.getElementById('sinopsis').value;
            const duracion = document.getElementById('duracion_minutos').value;
            
            if (!titulo || !sinopsis || !duracion) {
                e.preventDefault();
                alert('Por favor, completa todos los campos obligatorios marcados con *');
                return false;
            }
            
            return confirm('¿Confirmas que quieres añadir la película "' + titulo + '"?');
        });

        // Auto-completar título original
        document.getElementById('titulo').addEventListener('blur', function() {
            const tituloOriginal = document.getElementById('titulo_original');
            if (!tituloOriginal.value) {
                tituloOriginal.value = this.value;
            }
        });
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
                    document.getElementById(type + '_file').value = data.filename;
                    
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
