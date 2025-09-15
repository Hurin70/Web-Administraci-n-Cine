<?php
require_once 'config/database.php';
require_once 'auth/auth.php';

$auth = new AuthManager($pdo);
$auth->requireAuth();

$admin_data = $auth->getAdminData();

// Obtener todas las películas activas
$peliculas = $pdo->query("SELECT id_pelicula, titulo FROM peliculas WHERE activo = 'S' ORDER BY titulo");

// Obtener todos los cines y salas
$cines_salas = $pdo->query("
    SELECT c.id_cine, c.nombre as nombre_cine, s.id_sala, s.nombre_sala, s.tipo_sala, s.capacidad_total
    FROM cines c 
    JOIN salas s ON c.id_cine = s.id_cine 
    WHERE c.activo = 'S' AND s.activo = 'S' 
    ORDER BY c.nombre, s.nombre_sala
");

// Procesar formulario de nueva sesión
if ($_POST && isset($_POST['crear_sesion'])) {
    try {
        $id_pelicula = $_POST['id_pelicula'];
        $id_sala = $_POST['id_sala'];
        $fecha_sesion = $_POST['fecha_sesion'];
        $hora_inicio = $_POST['hora_inicio'];
        $duracion_minutos = $_POST['duracion_minutos'];
        $precio_sesion = $_POST['precio_sesion'];
        $idioma = $_POST['idioma'];
        $formato = $_POST['formato'];
        
        // Calcular hora fin
        $hora_fin = date('H:i:s', strtotime($hora_inicio) + ($duracion_minutos * 60));
        
        // Verificar disponibilidad de sala
        $verificar = $pdo->prepare("
            SELECT COUNT(*) as conflictos 
            FROM sesiones 
            WHERE id_sala = ? AND fecha_sesion = ? 
            AND (
                (hora_inicio <= ? AND hora_fin > ?) OR
                (hora_inicio < ? AND hora_fin >= ?) OR
                (hora_inicio >= ? AND hora_fin <= ?)
            )
        ");
        $verificar->execute([
            $id_sala, $fecha_sesion, 
            $hora_inicio, $hora_inicio,
            $hora_fin, $hora_fin,
            $hora_inicio, $hora_fin
        ]);
        
        $conflictos = $verificar->fetch()['conflictos'];
        
        if ($conflictos > 0) {
            $error = "⚠️ La sala ya está ocupada en ese horario. Por favor, selecciona otro horario.";
        } else {
            // Obtener capacidad de la sala
            $capacidad = $pdo->prepare("SELECT capacidad_total FROM salas WHERE id_sala = ?");
            $capacidad->execute([$id_sala]);
            $butacas_disponibles = $capacidad->fetch()['capacidad_total'];
            
            // Insertar nueva sesión
            $insertar = $pdo->prepare("
                INSERT INTO sesiones (id_pelicula, id_sala, fecha_sesion, hora_inicio, hora_fin, 
                                    precio_sesion, butacas_disponibles, idioma, formato) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $insertar->execute([
                $id_pelicula, $id_sala, $fecha_sesion, $hora_inicio, $hora_fin,
                $precio_sesion, $butacas_disponibles, $idioma, $formato
            ]);
            
            $success = "✅ Sesión creada exitosamente.";
        }
    } catch (Exception $e) {
        $error = "❌ Error al crear la sesión: " . $e->getMessage();
    }
}

// Obtener horarios disponibles para una sala y fecha específica (AJAX)
if (isset($_GET['verificar_horarios'])) {
    $id_sala = $_GET['id_sala'];
    $fecha = $_GET['fecha'];
    
    $ocupados = $pdo->prepare("
        SELECT hora_inicio, hora_fin, p.titulo 
        FROM sesiones s 
        JOIN peliculas p ON s.id_pelicula = p.id_pelicula
        WHERE s.id_sala = ? AND s.fecha_sesion = ?
        ORDER BY hora_inicio
    ");
    $ocupados->execute([$id_sala, $fecha]);
    
    header('Content-Type: application/json');
    echo json_encode($ocupados->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

// Obtener sesiones existentes
$sesiones = $pdo->query("
    SELECT s.*, p.titulo, c.nombre as nombre_cine, sa.nombre_sala, sa.tipo_sala
    FROM sesiones s
    JOIN peliculas p ON s.id_pelicula = p.id_pelicula
    JOIN salas sa ON s.id_sala = sa.id_sala
    JOIN cines c ON sa.id_cine = c.id_cine
    WHERE s.fecha_sesion >= CURDATE()
    ORDER BY s.fecha_sesion, s.hora_inicio
");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Sesiones - Admin Cine 2.0</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .admin-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        
        .session-form {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .schedule-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1rem;
            margin: 1rem 0;
        }
        
        .occupied-slot {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 5px;
            padding: 0.5rem;
            margin: 0.25rem 0;
            font-size: 0.9rem;
        }
        
        .available-message {
            background: #d1edff;
            border: 1px solid #74b9ff;
            border-radius: 5px;
            padding: 0.5rem;
            color: #0984e3;
        }
    </style>
</head>
<body>
    <div class="admin-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h2><i class="fas fa-clock me-2"></i>Gestión de Sesiones</h2>
                    <p class="mb-0">Administrar horarios y programación de películas</p>
                </div>
                <div class="col-md-6 text-end">
                    <a href="admin-dashboard.php" class="btn btn-outline-light me-2">
                        <i class="fas fa-arrow-left me-1"></i>Volver al Dashboard
                    </a>
                    <a href="?logout=1" class="btn btn-light">
                        <i class="fas fa-sign-out-alt me-1"></i>Cerrar Sesión
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Formulario para crear nueva sesión -->
            <div class="col-md-6">
                <div class="session-form">
                    <h4><i class="fas fa-plus-circle me-2"></i>Crear Nueva Sesión</h4>
                    
                    <form method="POST" id="sessionForm">
                        <div class="mb-3">
                            <label for="id_pelicula" class="form-label">Película</label>
                            <select class="form-select" name="id_pelicula" id="id_pelicula" required>
                                <option value="">Seleccionar película...</option>
                                <?php while ($pelicula = $peliculas->fetch()): ?>
                                    <option value="<?php echo $pelicula['id_pelicula']; ?>">
                                        <?php echo htmlspecialchars($pelicula['titulo']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="id_sala" class="form-label">Cine y Sala</label>
                            <select class="form-select" name="id_sala" id="id_sala" required>
                                <option value="">Seleccionar sala...</option>
                                <?php 
                                $cines_salas->execute();
                                while ($sala = $cines_salas->fetch()): 
                                ?>
                                    <option value="<?php echo $sala['id_sala']; ?>" 
                                            data-capacidad="<?php echo $sala['capacidad_total']; ?>">
                                        <?php echo htmlspecialchars($sala['nombre_cine']); ?> - 
                                        <?php echo htmlspecialchars($sala['nombre_sala']); ?> 
                                        (<?php echo $sala['tipo_sala']; ?> - <?php echo $sala['capacidad_total']; ?> asientos)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="fecha_sesion" class="form-label">Fecha</label>
                                    <input type="date" class="form-control" name="fecha_sesion" id="fecha_sesion" 
                                           min="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="hora_inicio" class="form-label">Hora de Inicio</label>
                                    <input type="time" class="form-control" name="hora_inicio" id="hora_inicio" required>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="duracion_minutos" class="form-label">Duración (minutos)</label>
                                    <input type="number" class="form-control" name="duracion_minutos" id="duracion_minutos" 
                                           min="60" max="300" value="120" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="precio_sesion" class="form-label">Precio</label>
                                    <input type="number" class="form-control" name="precio_sesion" id="precio_sesion" 
                                           step="0.01" min="0" value="8.50" required>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="idioma" class="form-label">Idioma</label>
                                    <select class="form-select" name="idioma" id="idioma" required>
                                        <option value="ESP">Español</option>
                                        <option value="VOSE">VOSE (Subtitulada)</option>
                                        <option value="VOEN">VOEN (Inglés Subtitulada)</option>
                                        <option value="DOBLADA">Doblada</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="formato" class="form-label">Formato</label>
                                    <select class="form-select" name="formato" id="formato" required>
                                        <option value="2D">2D</option>
                                        <option value="3D">3D</option>
                                        <option value="IMAX">IMAX</option>
                                        <option value="4DX">4DX</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Información de disponibilidad -->
                        <div id="availability-info" class="schedule-info" style="display: none;">
                            <h6><i class="fas fa-info-circle me-2"></i>Información de Disponibilidad</h6>
                            <div id="availability-content"></div>
                        </div>

                        <button type="submit" name="crear_sesion" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Crear Sesión
                        </button>
                    </form>
                </div>
            </div>

            <!-- Lista de sesiones existentes -->
            <div class="col-md-6">
                <div class="session-form">
                    <h4><i class="fas fa-list me-2"></i>Sesiones Programadas</h4>
                    
                    <?php if ($sesiones->rowCount() > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Hora</th>
                                        <th>Película</th>
                                        <th>Sala</th>
                                        <th>Disponibles</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($sesion = $sesiones->fetch()): ?>
                                    <tr>
                                        <td><?php echo date('d/m', strtotime($sesion['fecha_sesion'])); ?></td>
                                        <td><?php echo date('H:i', strtotime($sesion['hora_inicio'])); ?></td>
                                        <td>
                                            <div class="text-truncate" style="max-width: 120px;" 
                                                 title="<?php echo htmlspecialchars($sesion['titulo']); ?>">
                                                <?php echo htmlspecialchars($sesion['titulo']); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <small>
                                                <?php echo htmlspecialchars($sesion['nombre_sala']); ?><br>
                                                <span class="text-muted"><?php echo $sesion['tipo_sala']; ?></span>
                                            </small>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $sesion['butacas_disponibles'] > 50 ? 'success' : ($sesion['butacas_disponibles'] > 0 ? 'warning' : 'danger'); ?>">
                                                <?php echo $sesion['butacas_disponibles']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-danger" 
                                                    onclick="eliminarSesion(<?php echo $sesion['id_sesion']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-calendar-times fa-3x mb-3"></i>
                            <p>No hay sesiones programadas</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Verificar disponibilidad cuando cambie sala o fecha
        document.getElementById('id_sala').addEventListener('change', verificarDisponibilidad);
        document.getElementById('fecha_sesion').addEventListener('change', verificarDisponibilidad);
        document.getElementById('hora_inicio').addEventListener('change', verificarDisponibilidad);

        function verificarDisponibilidad() {
            const sala = document.getElementById('id_sala').value;
            const fecha = document.getElementById('fecha_sesion').value;
            
            if (sala && fecha) {
                fetch(`?verificar_horarios&id_sala=${sala}&fecha=${fecha}`)
                    .then(response => response.json())
                    .then(data => {
                        mostrarDisponibilidad(data);
                    })
                    .catch(error => {
                        console.error('Error:', error);
                    });
            }
        }

        function mostrarDisponibilidad(sesiones) {
            const infoDiv = document.getElementById('availability-info');
            const contentDiv = document.getElementById('availability-content');
            
            if (sesiones.length === 0) {
                contentDiv.innerHTML = '<div class="available-message"><i class="fas fa-check-circle me-2"></i>Sala completamente disponible para esta fecha</div>';
            } else {
                let html = '<div class="mb-2"><strong>Horarios ocupados:</strong></div>';
                sesiones.forEach(sesion => {
                    html += `<div class="occupied-slot">
                        <i class="fas fa-clock me-2"></i>${sesion.hora_inicio} - ${sesion.hora_fin}: 
                        <strong>${sesion.titulo}</strong>
                    </div>`;
                });
                contentDiv.innerHTML = html;
            }
            
            infoDiv.style.display = 'block';
        }

        function eliminarSesion(id) {
            if (confirm('¿Estás seguro de que deseas eliminar esta sesión?')) {
                window.location.href = `eliminar-sesion.php?id=${id}`;
            }
        }

        // Calcular y mostrar hora de fin automáticamente
        document.getElementById('duracion_minutos').addEventListener('input', calcularHoraFin);
        document.getElementById('hora_inicio').addEventListener('change', calcularHoraFin);

        function calcularHoraFin() {
            const horaInicio = document.getElementById('hora_inicio').value;
            const duracion = document.getElementById('duracion_minutos').value;
            
            if (horaInicio && duracion) {
                const inicio = new Date(`2000-01-01T${horaInicio}:00`);
                const fin = new Date(inicio.getTime() + (duracion * 60000));
                const horaFin = fin.toTimeString().substr(0, 5);
                
                // Mostrar hora de fin calculada
                let horaFinDisplay = document.getElementById('hora-fin-display');
                if (!horaFinDisplay) {
                    horaFinDisplay = document.createElement('small');
                    horaFinDisplay.id = 'hora-fin-display';
                    horaFinDisplay.className = 'text-muted';
                    document.getElementById('hora_inicio').parentNode.appendChild(horaFinDisplay);
                }
                horaFinDisplay.textContent = `Hora de fin: ${horaFin}`;
            }
        }
    </script>
</body>
</html>
