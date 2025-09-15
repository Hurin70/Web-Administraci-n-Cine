<?php
require_once 'config/database.php';
require_once 'auth/auth.php';

$auth = new AuthManager($pdo);
$auth->requireAuth();

$admin_data = $auth->getAdminData();

// Obtener reservas con detalles
$reservas = $pdo->query("
    SELECT r.*, 
           u.nombre, u.apellidos, u.email,
           p.titulo,
           s.fecha_sesion, s.hora_inicio,
           c.nombre as nombre_cine,
           sa.nombre_sala,
           COUNT(dr.id_detalle) as total_butacas_reservadas
    FROM reservas r
    JOIN usuarios u ON r.id_usuario = u.id_usuario
    JOIN sesiones s ON r.id_sesion = s.id_sesion
    JOIN peliculas p ON s.id_pelicula = p.id_pelicula
    JOIN salas sa ON s.id_sala = sa.id_sala
    JOIN cines c ON sa.id_cine = c.id_cine
    LEFT JOIN detalle_reservas dr ON r.id_reserva = dr.id_reserva
    WHERE r.fecha_reserva >= DATE_SUB(CURRENT_DATE(), INTERVAL 30 DAY)
    GROUP BY r.id_reserva
    ORDER BY r.fecha_reserva DESC
");

// Estadísticas de reservas
$stats_hoy = $pdo->query("
    SELECT COUNT(*) as reservas_hoy, 
           COALESCE(SUM(precio_final), 0) as ingresos_hoy
    FROM reservas 
    WHERE DATE(fecha_reserva) = CURDATE()
")->fetch();

$stats_semana = $pdo->query("
    SELECT COUNT(*) as reservas_semana, 
           COALESCE(SUM(precio_final), 0) as ingresos_semana
    FROM reservas 
    WHERE fecha_reserva >= DATE_SUB(CURRENT_DATE(), INTERVAL 7 DAY)
")->fetch();

$stats_mes = $pdo->query("
    SELECT COUNT(*) as reservas_mes, 
           COALESCE(SUM(precio_final), 0) as ingresos_mes
    FROM reservas 
    WHERE MONTH(fecha_reserva) = MONTH(CURRENT_DATE()) 
    AND YEAR(fecha_reserva) = YEAR(CURRENT_DATE())
")->fetch();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Reservas - Admin Cine 2.0</title>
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
        
        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 1rem;
            border-left: 4px solid #667eea;
            transition: transform 0.2s ease;
        }
        
        .stats-card:hover {
            transform: translateY(-2px);
        }
        
        .reservations-table {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .reservation-status {
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .status-confirmada { background: #d1edff; color: #0984e3; }
        .status-pagada { background: #d4edda; color: #155724; }
        .status-cancelada { background: #f8d7da; color: #721c24; }
        .status-pendiente { background: #fff3cd; color: #856404; }
        
        .price-highlight {
            font-weight: 700;
            color: #27ae60;
        }
    </style>
</head>
<body>
    <div class="admin-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h2><i class="fas fa-ticket-alt me-2"></i>Gestión de Reservas</h2>
                    <p class="mb-0">Seguimiento de ventas y reservas del sistema</p>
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
        <!-- Estadísticas -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2"><i class="fas fa-calendar-day me-2"></i>Hoy</h6>
                            <h3 class="mb-1"><?php echo $stats_hoy['reservas_hoy']; ?></h3>
                            <p class="price-highlight mb-0">€<?php echo number_format($stats_hoy['ingresos_hoy'], 2); ?></p>
                        </div>
                        <div class="text-end">
                            <i class="fas fa-chart-line fa-2x text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2"><i class="fas fa-calendar-week me-2"></i>Esta Semana</h6>
                            <h3 class="mb-1"><?php echo $stats_semana['reservas_semana']; ?></h3>
                            <p class="price-highlight mb-0">€<?php echo number_format($stats_semana['ingresos_semana'], 2); ?></p>
                        </div>
                        <div class="text-end">
                            <i class="fas fa-chart-bar fa-2x text-success"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2"><i class="fas fa-calendar-alt me-2"></i>Este Mes</h6>
                            <h3 class="mb-1"><?php echo $stats_mes['reservas_mes']; ?></h3>
                            <p class="price-highlight mb-0">€<?php echo number_format($stats_mes['ingresos_mes'], 2); ?></p>
                        </div>
                        <div class="text-end">
                            <i class="fas fa-chart-pie fa-2x text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabla de reservas -->
        <div class="reservations-table">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4><i class="fas fa-list me-2"></i>Reservas Recientes (<?php echo $reservas->rowCount(); ?>)</h4>
                <div class="btn-group">
                    <button class="btn btn-outline-primary btn-sm" onclick="filtrarReservas('hoy')">Hoy</button>
                    <button class="btn btn-outline-primary btn-sm" onclick="filtrarReservas('semana')">Semana</button>
                    <button class="btn btn-outline-primary btn-sm" onclick="filtrarReservas('mes')">Mes</button>
                    <button class="btn btn-outline-secondary btn-sm" onclick="filtrarReservas('todas')">Todas</button>
                </div>
            </div>
            
            <?php if ($reservas->rowCount() > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover" id="reservasTable">
                        <thead class="table-light">
                            <tr>
                                <th>Código</th>
                                <th>Cliente</th>
                                <th>Película</th>
                                <th>Sesión</th>
                                <th>Cine/Sala</th>
                                <th>Butacas</th>
                                <th>Total</th>
                                <th>Estado</th>
                                <th>Fecha Reserva</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($reserva = $reservas->fetch()): ?>
                            <tr>
                                <td>
                                    <strong class="text-primary"><?php echo $reserva['codigo_reserva']; ?></strong>
                                </td>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($reserva['nombre'] . ' ' . $reserva['apellidos']); ?></strong>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($reserva['email']); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <div class="text-truncate" style="max-width: 150px;" 
                                         title="<?php echo htmlspecialchars($reserva['titulo']); ?>">
                                        <?php echo htmlspecialchars($reserva['titulo']); ?>
                                    </div>
                                </td>
                                <td>
                                    <div>
                                        <strong><?php echo date('d/m/Y', strtotime($reserva['fecha_sesion'])); ?></strong>
                                        <br><small><?php echo date('H:i', strtotime($reserva['hora_inicio'])); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <div>
                                        <small class="text-muted"><?php echo htmlspecialchars($reserva['nombre_cine']); ?></small>
                                        <br><strong><?php echo htmlspecialchars($reserva['nombre_sala']); ?></strong>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?php echo $reserva['total_butacas'] ?? $reserva['total_butacas_reservadas']; ?></span>
                                </td>
                                <td>
                                    <div>
                                        <?php if ($reserva['descuento_aplicado'] > 0): ?>
                                            <small class="text-decoration-line-through text-muted">€<?php echo number_format($reserva['precio_total'], 2); ?></small><br>
                                        <?php endif; ?>
                                        <strong class="price-highlight">€<?php echo number_format($reserva['precio_final'], 2); ?></strong>
                                        <?php if ($reserva['descuento_aplicado'] > 0): ?>
                                            <br><small class="text-success">(-€<?php echo number_format($reserva['descuento_aplicado'], 2); ?>)</small>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="reservation-status status-confirmada">
                                        Confirmada
                                    </span>
                                </td>
                                <td>
                                    <small><?php echo date('d/m/Y H:i', strtotime($reserva['fecha_reserva'])); ?></small>
                                </td>
                                <td>
                                    <div class="btn-group-vertical">
                                        <button class="btn btn-sm btn-outline-info" 
                                                onclick="verDetalles(<?php echo $reserva['id_reserva']; ?>)" 
                                                title="Ver detalles">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" 
                                                onclick="cancelarReserva(<?php echo $reserva['id_reserva']; ?>)" 
                                                title="Cancelar reserva">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center text-muted py-5">
                    <i class="fas fa-ticket-alt fa-3x mb-3"></i>
                    <h5>No hay reservas registradas</h5>
                    <p>Las reservas aparecerán aquí cuando los usuarios hagan compras</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal para detalles de reserva -->
    <div class="modal fade" id="detallesModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detalles de Reserva</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="detallesContent">
                    <div class="text-center">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Cargando...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function filtrarReservas(periodo) {
            // Implementar filtrado por JavaScript o recargar página con parámetros
            const tabla = document.getElementById('reservasTable');
            const filas = tabla.getElementsByTagName('tbody')[0].getElementsByTagName('tr');
            const hoy = new Date();
            
            for (let fila of filas) {
                const fechaTexto = fila.cells[8].textContent;
                const fechaReserva = new Date(fechaTexto.split(' ')[0].split('/').reverse().join('-'));
                let mostrar = true;
                
                switch(periodo) {
                    case 'hoy':
                        mostrar = fechaReserva.toDateString() === hoy.toDateString();
                        break;
                    case 'semana':
                        const semanaAtras = new Date(hoy.getTime() - 7 * 24 * 60 * 60 * 1000);
                        mostrar = fechaReserva >= semanaAtras;
                        break;
                    case 'mes':
                        mostrar = fechaReserva.getMonth() === hoy.getMonth() && 
                                fechaReserva.getFullYear() === hoy.getFullYear();
                        break;
                    case 'todas':
                        mostrar = true;
                        break;
                }
                
                fila.style.display = mostrar ? '' : 'none';
            }
        }
        
        function verDetalles(idReserva) {
            // Cargar detalles via AJAX
            const modal = new bootstrap.Modal(document.getElementById('detallesModal'));
            modal.show();
            
            fetch(`detalles-reserva.php?id=${idReserva}`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('detallesContent').innerHTML = html;
                })
                .catch(error => {
                    document.getElementById('detallesContent').innerHTML = 
                        '<div class="alert alert-danger">Error al cargar los detalles</div>';
                });
        }
        
        function cancelarReserva(idReserva) {
            if (confirm('¿Estás seguro de que deseas cancelar esta reserva?')) {
                window.location.href = `cancelar-reserva.php?id=${idReserva}`;
            }
        }
    </script>
</body>
</html>
