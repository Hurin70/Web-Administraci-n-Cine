<?php
require_once 'config/database.php';
require_once 'auth/auth.php';

$auth = new AuthManager($pdo);
$auth->requireAuth();

$admin_data = $auth->getAdminData();

// Procesar formulario de nuevo cine
if ($_POST && isset($_POST['crear_cine'])) {
    try {
        $nombre = $_POST['nombre'];
        $direccion = $_POST['direccion'];
        $telefono = $_POST['telefono'];
        $email = $_POST['email'];
        $ciudad = $_POST['ciudad'];
        $codigo_postal = $_POST['codigo_postal'];
        
        $insertar = $pdo->prepare("
            INSERT INTO cines (nombre, direccion, telefono, email, ciudad, codigo_postal) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $insertar->execute([$nombre, $direccion, $telefono, $email, $ciudad, $codigo_postal]);
        $success = "✅ Cine creado exitosamente.";
        
    } catch (Exception $e) {
        $error = "❌ Error al crear el cine: " . $e->getMessage();
    }
}

// Procesar formulario de nueva sala
if ($_POST && isset($_POST['crear_sala'])) {
    try {
        $id_cine = $_POST['id_cine'];
        $nombre_sala = $_POST['nombre_sala'];
        $tipo_sala = $_POST['tipo_sala'];
        $filas_total = $_POST['filas_total'];
        $asientos_por_fila = $_POST['asientos_por_fila'];
        $precio_base = $_POST['precio_base'];
        
        $capacidad_total = $filas_total * $asientos_por_fila;
        
        $insertar = $pdo->prepare("
            INSERT INTO salas (id_cine, nombre_sala, tipo_sala, filas_total, asientos_por_fila, capacidad_total, precio_base) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        $insertar->execute([$id_cine, $nombre_sala, $tipo_sala, $filas_total, $asientos_por_fila, $capacidad_total, $precio_base]);
        $id_sala = $pdo->lastInsertId();
        
        // Generar butacas automáticamente
        $letras = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T'];
        
        for ($fila = 1; $fila <= $filas_total; $fila++) {
            for ($asiento = 1; $asiento <= $asientos_por_fila; $asiento++) {
                $letra_fila = $letras[$fila - 1] ?? chr(64 + $fila);
                $tipo_butaca = 'NOR';
                
                // Butacas VIP en filas centrales
                if ($fila >= ceil($filas_total * 0.4) && $fila <= ceil($filas_total * 0.7)) {
                    $tipo_butaca = 'VIP';
                }
                
                $insertar_butaca = $pdo->prepare("
                    INSERT INTO butacas (id_sala, fila, asiento, letra_fila, tipo_butaca, precio_extra) 
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                
                $precio_extra = $tipo_butaca === 'VIP' ? 2.50 : 0.00;
                $insertar_butaca->execute([$id_sala, $fila, $asiento, $letra_fila, $tipo_butaca, $precio_extra]);
            }
        }
        
        $success = "✅ Sala creada exitosamente con " . $capacidad_total . " butacas generadas automáticamente.";
        
    } catch (Exception $e) {
        $error = "❌ Error al crear la sala: " . $e->getMessage();
    }
}

// Obtener todos los cines
$cines = $pdo->query("
    SELECT c.*, COUNT(s.id_sala) as total_salas,
           COALESCE(SUM(s.capacidad_total), 0) as capacidad_total
    FROM cines c 
    LEFT JOIN salas s ON c.id_cine = s.id_cine AND s.activo = 'S'
    WHERE c.activo = 'S'
    GROUP BY c.id_cine
    ORDER BY c.nombre
");

// Obtener todas las salas
$salas = $pdo->query("
    SELECT s.*, c.nombre as nombre_cine,
           COUNT(b.id_butaca) as total_butacas,
           COUNT(CASE WHEN b.tipo_butaca = 'VIP' THEN 1 END) as butacas_vip
    FROM salas s
    JOIN cines c ON s.id_cine = c.id_cine
    LEFT JOIN butacas b ON s.id_sala = b.id_sala AND b.activo = 'S'
    WHERE s.activo = 'S' AND c.activo = 'S'
    GROUP BY s.id_sala
    ORDER BY c.nombre, s.nombre_sala
");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Cines y Salas - Admin Cine 2.0</title>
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
        
        .management-form {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .cinema-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #667eea;
        }
        
        .sala-badge {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 20px;
            padding: 0.3rem 0.8rem;
            margin: 0.2rem;
            display: inline-block;
            font-size: 0.85rem;
        }
        
        .tipo-imax { border-left-color: #ff6b6b; }
        .tipo-vip { border-left-color: #feca57; }
        .tipo-3d { border-left-color: #48dbfb; }
        .tipo-4dx { border-left-color: #ff9ff3; }
        .tipo-2d { border-left-color: #54a0ff; }
    </style>
</head>
<body>
    <div class="admin-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h2><i class="fas fa-building me-2"></i>Gestión de Cines y Salas</h2>
                    <p class="mb-0">Administrar ubicaciones y espacios de proyección</p>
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
            <!-- Formularios de creación -->
            <div class="col-md-6">
                <!-- Crear nuevo cine -->
                <div class="management-form">
                    <h4><i class="fas fa-plus-circle me-2"></i>Crear Nuevo Cine</h4>
                    
                    <form method="POST">
                        <div class="mb-3">
                            <label for="nombre" class="form-label">Nombre del Cine</label>
                            <input type="text" class="form-control" name="nombre" id="nombre" required>
                        </div>

                        <div class="mb-3">
                            <label for="direccion" class="form-label">Dirección</label>
                            <textarea class="form-control" name="direccion" id="direccion" rows="2" required></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="telefono" class="form-label">Teléfono</label>
                                    <input type="text" class="form-control" name="telefono" id="telefono">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" name="email" id="email">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label for="ciudad" class="form-label">Ciudad</label>
                                    <input type="text" class="form-control" name="ciudad" id="ciudad" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="codigo_postal" class="form-label">Código Postal</label>
                                    <input type="text" class="form-control" name="codigo_postal" id="codigo_postal">
                                </div>
                            </div>
                        </div>

                        <button type="submit" name="crear_cine" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Crear Cine
                        </button>
                    </form>
                </div>

                <!-- Crear nueva sala -->
                <div class="management-form">
                    <h4><i class="fas fa-plus-circle me-2"></i>Crear Nueva Sala</h4>
                    
                    <form method="POST">
                        <div class="mb-3">
                            <label for="id_cine_sala" class="form-label">Cine</label>
                            <select class="form-select" name="id_cine" id="id_cine_sala" required>
                                <option value="">Seleccionar cine...</option>
                                <?php 
                                $cines_select = $pdo->query("SELECT id_cine, nombre FROM cines WHERE activo = 'S' ORDER BY nombre");
                                while ($cine = $cines_select->fetch()): 
                                ?>
                                    <option value="<?php echo $cine['id_cine']; ?>">
                                        <?php echo htmlspecialchars($cine['nombre']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label for="nombre_sala" class="form-label">Nombre de la Sala</label>
                                    <input type="text" class="form-control" name="nombre_sala" id="nombre_sala" 
                                           placeholder="Ej: Sala IMAX 1" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="tipo_sala" class="form-label">Tipo</label>
                                    <select class="form-select" name="tipo_sala" id="tipo_sala" required>
                                        <option value="2D">2D</option>
                                        <option value="3D">3D</option>
                                        <option value="IMAX">IMAX</option>
                                        <option value="VIP">VIP</option>
                                        <option value="4DX">4DX</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="filas_total" class="form-label">Filas</label>
                                    <input type="number" class="form-control" name="filas_total" id="filas_total" 
                                           min="5" max="20" value="12" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="asientos_por_fila" class="form-label">Asientos por Fila</label>
                                    <input type="number" class="form-control" name="asientos_por_fila" id="asientos_por_fila" 
                                           min="10" max="30" value="20" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="precio_base" class="form-label">Precio Base</label>
                                    <input type="number" class="form-control" name="precio_base" id="precio_base" 
                                           step="0.01" min="0" value="8.50" required>
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-info">
                            <strong>Capacidad Total:</strong> <span id="capacidad_calculada">240</span> asientos
                            <br><small>Las butacas se generarán automáticamente al crear la sala</small>
                        </div>

                        <button type="submit" name="crear_sala" class="btn btn-success">
                            <i class="fas fa-save me-1"></i>Crear Sala con Butacas
                        </button>
                    </form>
                </div>
            </div>

            <!-- Lista de cines y salas existentes -->
            <div class="col-md-6">
                <div class="management-form">
                    <h4><i class="fas fa-list me-2"></i>Cines Existentes (<?php echo $cines->rowCount(); ?>)</h4>
                    
                    <?php if ($cines->rowCount() > 0): ?>
                        <?php while ($cine = $cines->fetch()): ?>
                            <div class="cinema-card">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h5 class="mb-1"><?php echo htmlspecialchars($cine['nombre']); ?></h5>
                                    <span class="badge bg-primary"><?php echo $cine['total_salas']; ?> salas</span>
                                </div>
                                
                                <p class="text-muted mb-2">
                                    <i class="fas fa-map-marker-alt me-1"></i>
                                    <?php echo htmlspecialchars($cine['direccion']); ?>, 
                                    <?php echo htmlspecialchars($cine['ciudad']); ?>
                                    <?php if ($cine['codigo_postal']): ?>
                                        (<?php echo $cine['codigo_postal']; ?>)
                                    <?php endif; ?>
                                </p>
                                
                                <?php if ($cine['telefono']): ?>
                                    <p class="mb-1">
                                        <i class="fas fa-phone me-1"></i>
                                        <?php echo htmlspecialchars($cine['telefono']); ?>
                                    </p>
                                <?php endif; ?>
                                
                                <?php if ($cine['email']): ?>
                                    <p class="mb-2">
                                        <i class="fas fa-envelope me-1"></i>
                                        <?php echo htmlspecialchars($cine['email']); ?>
                                    </p>
                                <?php endif; ?>
                                
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">
                                        <i class="fas fa-chair me-1"></i>
                                        Capacidad Total: <?php echo $cine['capacidad_total']; ?> asientos
                                    </small>
                                    <button class="btn btn-sm btn-outline-danger" 
                                            onclick="eliminarCine(<?php echo $cine['id_cine']; ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-building fa-3x mb-3"></i>
                            <p>No hay cines registrados</p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="management-form">
                    <h4><i class="fas fa-door-open me-2"></i>Salas Existentes (<?php echo $salas->rowCount(); ?>)</h4>
                    
                    <?php if ($salas->rowCount() > 0): ?>
                        <?php while ($sala = $salas->fetch()): ?>
                            <div class="sala-badge tipo-<?php echo strtolower($sala['tipo_sala']); ?>">
                                <strong><?php echo htmlspecialchars($sala['nombre_cine']); ?></strong> - 
                                <?php echo htmlspecialchars($sala['nombre_sala']); ?>
                                <span class="badge bg-secondary ms-2"><?php echo $sala['tipo_sala']; ?></span>
                                <br>
                                <small class="text-muted">
                                    <?php echo $sala['filas_total']; ?>x<?php echo $sala['asientos_por_fila']; ?> 
                                    (<?php echo $sala['total_butacas']; ?> asientos, 
                                    <?php echo $sala['butacas_vip']; ?> VIP) - 
                                    €<?php echo $sala['precio_base']; ?>
                                </small>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-door-open fa-3x mb-3"></i>
                            <p>No hay salas registradas</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Calcular capacidad total automáticamente
        document.getElementById('filas_total').addEventListener('input', calcularCapacidad);
        document.getElementById('asientos_por_fila').addEventListener('input', calcularCapacidad);

        function calcularCapacidad() {
            const filas = document.getElementById('filas_total').value || 0;
            const asientos = document.getElementById('asientos_por_fila').value || 0;
            const capacidad = filas * asientos;
            document.getElementById('capacidad_calculada').textContent = capacidad;
        }

        function eliminarCine(id) {
            if (confirm('¿Estás seguro de que deseas eliminar este cine?\nEsto también eliminará todas sus salas y butacas.')) {
                window.location.href = `eliminar-cine.php?id=${id}`;
            }
        }

        // Inicializar cálculo
        calcularCapacidad();
    </script>
</body>
</html>
