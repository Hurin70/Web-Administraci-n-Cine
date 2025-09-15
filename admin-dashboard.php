<?php
require_once 'config/database.php';
require_once 'auth/auth.php';

$auth = new AuthManager($pdo);
$auth->requireAuth();

$admin_data = $auth->getAdminData();

// Obtener estadísticas
$stats = [];

// Total de películas
$result = $pdo->query("SELECT COUNT(*) as total FROM peliculas");
$stats['peliculas'] = $result->fetch()['total'];

// Total de sesiones
$result = $pdo->query("SELECT COUNT(*) as total FROM sesiones");
$stats['sesiones'] = $result->fetch()['total'];

// Total de butacas
$result = $pdo->query("SELECT COUNT(*) as total FROM butacas");
$stats['butacas'] = $result->fetch()['total'];

// Reservas del mes
$result = $pdo->query("SELECT COUNT(*) as total FROM reservas WHERE MONTH(fecha_reserva) = MONTH(CURRENT_DATE()) AND YEAR(fecha_reserva) = YEAR(CURRENT_DATE())");
$stats['reservas_mes'] = $result->fetch()['total'];

// Todas las películas
$todas_peliculas = $pdo->query("SELECT id_pelicula as id, titulo, fecha_estreno, activo as estado, puntuacion, precio_entrada FROM peliculas ORDER BY fecha_estreno DESC");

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
    <title>Dashboard - Administración Cine 2.0</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .admin-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 0;
            margin-bottom: 2rem;
        }
        
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            transition: transform 0.3s ease;
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
        }
        
        .stats-card i {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            opacity: 0.8;
        }
        
        .admin-nav {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .admin-nav a {
            display: block;
            padding: 0.75rem 1rem;
            color: #495057;
            text-decoration: none;
            border-radius: 8px;
            margin-bottom: 0.5rem;
            transition: all 0.3s ease;
        }
        
        .admin-nav a:hover {
            background: #f8f9fa;
            color: #667eea;
            transform: translateX(5px);
        }
        
        .recent-movies {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            max-height: 600px;
            overflow-y: auto;
        }
        
        .table td {
            vertical-align: middle;
        }
        
        .btn-group-sm .btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
        
        .table-responsive {
            border-radius: 8px;
        }
        
        .table thead th {
            border-bottom: 2px solid #dee2e6;
            font-weight: 600;
            background: #f8f9fa;
        }
        
        .table tbody tr:hover {
            background-color: #f8f9fa;
            transform: scale(1.01);
            transition: all 0.2s ease;
        }
    </style>
</head>
<body>
    <div class="admin-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h2><i class="fas fa-tachometer-alt me-2"></i>Dashboard de Administración</h2>
                    <p class="mb-0">Bienvenido, <?php echo htmlspecialchars($admin_data['nombre']); ?></p>
                </div>
                <div class="col-md-6 text-end">
                    <a href="app.php" class="btn btn-outline-light me-2">
                        <i class="fas fa-home me-1"></i>Sitio Web
                    </a>
                    <a href="?logout=1" class="btn btn-light">
                        <i class="fas fa-sign-out-alt me-1"></i>Cerrar Sesión
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Estadísticas -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="stats-card">
                    <i class="fas fa-film"></i>
                    <h3><?php echo $stats['peliculas']; ?></h3>
                    <p class="mb-0">Películas</p>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stats-card">
                    <i class="fas fa-clock"></i>
                    <h3><?php echo $stats['sesiones']; ?></h3>
                    <p class="mb-0">Sesiones</p>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stats-card">
                    <i class="fas fa-chair"></i>
                    <h3><?php echo $stats['butacas']; ?></h3>
                    <p class="mb-0">Butacas</p>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stats-card">
                    <i class="fas fa-ticket-alt"></i>
                    <h3><?php echo $stats['reservas_mes']; ?></h3>
                    <p class="mb-0">Reservas (Mes)</p>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Navegación de Administración -->
            <div class="col-md-4 mb-4">
                <div class="admin-nav">
                    <h5 class="mb-3"><i class="fas fa-cogs me-2"></i>Herramientas de Administración</h5>
                    
                    <a href="admin/admin-añadir.php">
                        <i class="fas fa-film me-2"></i>Gestionar Películas
                    </a>
                    
                    <a href="admin-sesiones.php">
                        <i class="fas fa-clock me-2"></i>Gestionar Sesiones y Horarios
                    </a>
                    
                    <a href="admin-cines.php">
                        <i class="fas fa-building me-2"></i>Gestionar Cines y Salas
                    </a>
                    
                    <a href="admin-reservas.php">
                        <i class="fas fa-ticket-alt me-2"></i>Ver Reservas
                    </a>
                    
                    <a href="admin-banner.php">
                        <i class="fas fa-images me-2"></i>Controlador de Banner
                    </a>
                    
                    <a href="admin-modificar.php">
                        <i class="fas fa-edit me-2"></i>Modificar Película
                    </a>
                    
                    <a href="admin-crear.php">
                        <i class="fas fa-plus me-2"></i>Crear Nueva Película
                    </a>
                    
                    <a href="admin-borrar.php">
                        <i class="fas fa-trash me-2"></i>Eliminar Película
                    </a>
                </div>
            </div>

            <!-- Todas las Películas -->
            <div class="col-md-8 mb-4">
                <div class="recent-movies">
                    <h5 class="mb-3"><i class="fas fa-film me-2"></i>Gestión de Películas (<?php echo $todas_peliculas->rowCount(); ?> películas)</h5>
                    
                    <?php if ($todas_peliculas->rowCount() > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Título</th>
                                        <th>Fecha Estreno</th>
                                        <th>Puntuación</th>
                                        <th>Precio</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($pelicula = $todas_peliculas->fetch()): ?>
                                    <tr>
                                        <td><strong>#<?php echo $pelicula['id']; ?></strong></td>
                                        <td>
                                            <div class="text-truncate" style="max-width: 200px;" title="<?php echo htmlspecialchars($pelicula['titulo']); ?>">
                                                <?php echo htmlspecialchars($pelicula['titulo']); ?>
                                            </div>
                                        </td>
                                        <td><?php echo date('d/m/Y', strtotime($pelicula['fecha_estreno'])); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $pelicula['puntuacion'] >= 8 ? 'success' : ($pelicula['puntuacion'] >= 6 ? 'warning' : 'danger'); ?>">
                                                ⭐ <?php echo number_format($pelicula['puntuacion'], 1); ?>
                                            </span>
                                        </td>
                                        <td><strong><?php echo number_format($pelicula['precio_entrada'], 2); ?>€</strong></td>
                                        <td>
                                            <span class="badge bg-<?php echo $pelicula['estado'] == 'S' ? 'success' : 'secondary'; ?>">
                                                <?php echo $pelicula['estado'] == 'S' ? 'Activa' : 'Inactiva'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <a href="admin/admin-modificar.php?edit=<?php echo $pelicula['id']; ?>" 
                                                   class="btn btn-outline-primary" title="Modificar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="../app.php#pelicula-<?php echo $pelicula['id']; ?>" 
                                                   class="btn btn-outline-info" title="Ver en web" target="_blank">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Resumen rápido -->
                        <div class="mt-3 p-3 bg-light rounded">
                            <div class="row text-center">
                                <?php 
                                // Reiniciar el cursor para estadísticas
                                $todas_peliculas = $pdo->query("SELECT activo, puntuacion FROM peliculas");
                                $activas = 0;
                                $inactivas = 0;
                                $puntuacion_alta = 0;
                                while ($p = $todas_peliculas->fetch()) {
                                    if ($p['activo'] == 'S') $activas++;
                                    else $inactivas++;
                                    if ($p['puntuacion'] >= 8) $puntuacion_alta++;
                                }
                                ?>
                                <div class="col-4">
                                    <h6 class="text-success mb-1"><?php echo $activas; ?></h6>
                                    <small class="text-muted">Activas</small>
                                </div>
                                <div class="col-4">
                                    <h6 class="text-secondary mb-1"><?php echo $inactivas; ?></h6>
                                    <small class="text-muted">Inactivas</small>
                                </div>
                                <div class="col-4">
                                    <h6 class="text-warning mb-1"><?php echo $puntuacion_alta; ?></h6>
                                    <small class="text-muted">⭐ Alta Puntuación</small>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-film text-muted" style="font-size: 3rem;"></i>
                            <p class="text-muted mt-3">No hay películas registradas.</p>
                            <a href="admin/admin-añadir.php" class="btn btn-primary">
                                <i class="fas fa-plus me-1"></i>Añadir Primera Película
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
