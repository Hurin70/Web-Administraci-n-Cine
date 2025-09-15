<?php
session_start();
require_once '../config/database.php';

// Obtener cines disponibles
$cines = $pdo->query("SELECT * FROM cines WHERE activo = 'S' ORDER BY nombre")->fetchAll();

// Variables de filtro
$cine_seleccionado = $_GET['cine'] ?? '';
$fecha_seleccionada = $_GET['fecha'] ?? date('Y-m-d');

// Obtener películas con sesiones para el cine y fecha seleccionados
$sesiones_query = "
    SELECT DISTINCT p.id_pelicula, p.titulo, p.sinopsis, p.duracion_minutos, 
           p.clasificacion, p.poster_url, p.puntuacion, p.genero, p.año_estreno
    FROM peliculas p
    JOIN sesiones s ON p.id_pelicula = s.id_pelicula
    JOIN salas sa ON s.id_sala = sa.id_sala
    JOIN cines c ON sa.id_cine = c.id_cine
    WHERE p.activo = 'S' 
    AND s.estado_sesion = 'PROGRAMADA'
    AND s.fecha_sesion = ?
    " . ($cine_seleccionado ? "AND c.id_cine = ?" : "") . "
    ORDER BY p.titulo
";

$params = [$fecha_seleccionada];
if ($cine_seleccionado) {
    $params[] = $cine_seleccionado;
}

$peliculas = $pdo->prepare($sesiones_query);
$peliculas->execute($params);
$peliculas = $peliculas->fetchAll();

// Función para obtener sesiones de una película específica
function obtenerSesionesPelicula($pdo, $id_pelicula, $fecha, $cine_id = null) {
    $query = "
        SELECT s.id_sesion, s.hora_inicio, s.hora_fin, s.precio_sesion, s.idioma, s.formato,
               sa.nombre_sala, sa.tipo_sala, c.nombre as nombre_cine,
               s.butacas_disponibles, sa.capacidad_total
        FROM sesiones s
        JOIN salas sa ON s.id_sala = sa.id_sala
        JOIN cines c ON sa.id_cine = c.id_cine
        WHERE s.id_pelicula = ? 
        AND s.fecha_sesion = ?
        AND s.estado_sesion = 'PROGRAMADA'
        " . ($cine_id ? "AND c.id_cine = ?" : "") . "
        ORDER BY s.hora_inicio
    ";
    
    $params = [$id_pelicula, $fecha];
    if ($cine_id) {
        $params[] = $cine_id;
    }
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Función para formatear duración
function formatearDuracion($minutos) {
    $horas = floor($minutos / 60);
    $mins = $minutos % 60;
    return $horas > 0 ? "{$horas}h {$mins}min" : "{$mins}min";
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sesiones - Cine 2.0</title>
    <meta name="description" content="Consulta los horarios y sesiones disponibles en nuestros cines.">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../assets/css/style.css" rel="stylesheet">
    
    <style>
        body {
            padding-top: 76px;
            background: #f8f9fa;
        }
        
        .hero-sesiones {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 3rem 0;
        }
        
        .filter-section {
            background: #f8f9fa;
            padding: 2rem 0;
            border-bottom: 2px solid #e9ecef;
        }
        
        .kinepolis-movie-card {
            background: white;
            border-radius: 0;
            margin-bottom: 1px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border-left: 4px solid transparent;
            transition: border-left-color 0.3s ease;
            padding: 20px;
        }
        
        .kinepolis-movie-card:hover {
            border-left-color: #e74c3c;
        }
        
        .kinepolis-poster {
            width: 120px;
            height: 170px;
            object-fit: cover;
            border-radius: 6px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
            cursor: pointer;
            transition: box-shadow 0.3s ease;
        }
        
        .movie-poster-container {
            position: relative;
            display: inline-block;
        }
        
        .poster-link-kinepolis {
            display: block;
            transition: transform 0.3s ease;
        }
        
        .poster-link-kinepolis:hover {
            transform: scale(1.02);
        }
        
        .poster-link-kinepolis:hover .kinepolis-poster {
            box-shadow: 0 4px 15px rgba(0,0,0,0.25);
        }
        
        .movie-rating-badge {
            position: absolute;
            bottom: -8px;
            left: -8px;
            background: #fff;
            color: #333;
            border: 2px solid #e74c3c;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        .movie-content {
            padding-left: 30px;
        }
        
        .movie-header {
            margin-bottom: 25px;
        }
        
        .movie-title {
            color: #2c3e50;
            font-size: 1.4rem;
            font-weight: 700;
            margin-bottom: 8px;
            line-height: 1.2;
        }
        
        .movie-meta {
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        
        .movie-meta .duration,
        .movie-meta .genre {
            margin-right: 15px;
        }
        
        .sessions-list {
            border-left: 3px solid #ecf0f1;
            padding-left: 0;
        }
        
        .session-row {
            display: flex;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #f8f9fa;
        }
        
        .session-row:last-child {
            border-bottom: none;
        }
        
        .session-info {
            flex: 0 0 200px;
            padding-right: 20px;
        }
        
        .version-text {
            color: #3498db;
            font-size: 0.9rem;
            font-weight: 500;
            display: block;
            margin-bottom: 5px;
        }
        
        .sala-info-kinepolis {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .sala-name {
            color: #7f8c8d;
            font-size: 0.85rem;
        }
        
        .format-icon {
            color: #3498db;
            font-size: 0.9rem;
        }
        
        .imax-badge {
            background: #2c3e50;
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: bold;
        }
        
        .format-badge-4dx {
            background: #e74c3c;
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: bold;
        }
        
        .session-times {
            flex: 1;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        
        .time-btn {
            background: #e74c3c;
            color: white;
            border: none;
            border-radius: 4px;
            padding: 8px 16px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.2s ease;
            min-width: 65px;
        }
        
        .time-btn:hover {
            background: #c0392b;
            transform: translateY(-1px);
        }
        
        .time-btn.sold-out {
            background: #bdc3c7;
            color: #7f8c8d;
            cursor: not-allowed;
        }
        
        .time-btn.sold-out:hover {
            background: #bdc3c7;
            transform: none;
        }
        
        .no-sessions {
            padding: 20px;
            text-align: center;
            color: #7f8c8d;
            font-style: italic;
        }
        
        .custom-select {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 0.75rem 1rem;
            font-weight: 500;
        }
        
        .custom-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .date-nav {
            background: white;
            border-radius: 15px;
            padding: 1rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .date-btn {
            background: transparent;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            margin: 0.25rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .date-btn.active {
            background: #667eea;
            border-color: #667eea;
            color: white;
        }
        
        .date-btn:hover {
            border-color: #667eea;
            color: #667eea;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="../app.php">
                <i class="fas fa-film me-2"></i>CINE 2.0
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="../app.php">Inicio</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../cartelera.php">Cartelera</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="sesiones.php">Sesiones</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="ofertas.php">Ofertas</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <?php if (isset($_SESSION['usuario_id'])): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user me-1"></i><?= htmlspecialchars($_SESSION['usuario_nombre']) ?>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="perfil.php">Mi Perfil</a></li>
                                <li><a class="dropdown-item" href="mis_reservas.php">Mis Reservas</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php">Cerrar Sesión</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">
                                <i class="fas fa-sign-in-alt me-1"></i>Iniciar Sesión
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="registro.php">Registrarse</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-sesiones">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="display-5 fw-bold mb-3">Horarios y Sesiones</h1>
                    <p class="lead mb-0">Encuentra los horarios perfectos para disfrutar de tus películas favoritas</p>
                </div>
                <div class="col-md-4 text-end">
                    <i class="fas fa-clock" style="font-size: 5rem; opacity: 0.3;"></i>
                </div>
            </div>
        </div>
    </section>

    <!-- Filtros -->
    <section class="filter-section">
        <div class="container">
            <form method="GET" id="filtrosForm">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label for="cine" class="form-label fw-bold">
                            <i class="fas fa-building me-2"></i>Selecciona tu Cine
                        </label>
                        <select name="cine" id="cine" class="form-select custom-select">
                            <option value="">Todos los cines</option>
                            <?php foreach ($cines as $cine): ?>
                                <option value="<?php echo $cine['id_cine']; ?>" 
                                        <?php echo $cine_seleccionado == $cine['id_cine'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cine['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-4">
                        <label for="fecha" class="form-label fw-bold">
                            <i class="fas fa-calendar me-2"></i>Selecciona la Fecha
                        </label>
                        <input type="date" name="fecha" id="fecha" class="form-control custom-select" 
                               value="<?php echo $fecha_seleccionada; ?>" 
                               min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary btn-lg w-100">
                            <i class="fas fa-search me-2"></i>Buscar Sesiones
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </section>

    <!-- Navegación de fechas rápida -->
    <section class="py-3">
        <div class="container">
            <div class="date-nav">
                <div class="row g-2">
                    <div class="col-12 mb-2">
                        <small class="text-muted fw-bold">Fechas Rápidas:</small>
                    </div>
                    <?php 
                    for ($i = 0; $i < 7; $i++) {
                        $fecha = date('Y-m-d', strtotime("+$i days"));
                        $fecha_texto = $i == 0 ? 'Hoy' : ($i == 1 ? 'Mañana' : ucfirst(date('D j', strtotime($fecha))));
                        $active = $fecha == $fecha_seleccionada ? 'active' : '';
                    ?>
                        <div class="col-auto">
                            <button type="button" class="date-btn <?php echo $active; ?>" 
                                    onclick="cambiarFecha('<?php echo $fecha; ?>')">
                                <?php echo $fecha_texto; ?>
                                <br><small><?php echo date('d/m', strtotime($fecha)); ?></small>
                            </button>
                        </div>
                    <?php } ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Sesiones -->
    <section class="py-4">
        <div class="container">
            <?php if (!empty($peliculas)): ?>
                <?php foreach ($peliculas as $pelicula): ?>
                    <?php $sesiones = obtenerSesionesPelicula($pdo, $pelicula['id_pelicula'], $fecha_seleccionada, $cine_seleccionado); ?>
                    
                    <div class="kinepolis-movie-card">
                        <div class="row">
                            <div class="col-3">
                                <div class="movie-poster-container">
                                    <a href="../pelicula.php?id=<?php echo $pelicula['id_pelicula']; ?>" class="poster-link-kinepolis">
                                        <img src="../uploads/posters/<?php echo $pelicula['poster_url'] ?: 'no-poster.jpg'; ?>" 
                                             class="kinepolis-poster" 
                                             alt="<?php echo htmlspecialchars($pelicula['titulo']); ?>"
                                             onerror="this.src='../assets/images/no-poster.svg'">
                                    </a>>
                                    
                                    <div class="movie-rating-badge">
                                        <?php echo $pelicula['clasificacion']; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-9">
                                <div class="movie-content">
                                    <div class="movie-header">
                                        <h4 class="movie-title"><?php echo htmlspecialchars($pelicula['titulo']); ?></h4>
                                        <div class="movie-meta">
                                            <span class="duration"><?php echo formatearDuracion($pelicula['duracion_minutos']); ?></span>
                                            <span class="genre"><?php echo htmlspecialchars($pelicula['genero']); ?></span>
                                        </div>
                                    </div>
                                    
                                    <?php if (!empty($sesiones)): ?>
                                        <?php 
                                        // Agrupar sesiones por sala y idioma
                                        $sesiones_agrupadas = [];
                                        foreach ($sesiones as $sesion) {
                                            $key = $sesion['nombre_sala'] . '|' . $sesion['idioma'] . '|' . $sesion['formato'];
                                            $sesiones_agrupadas[$key][] = $sesion;
                                        }
                                        ?>
                                        
                                        <div class="sessions-list">
                                            <?php foreach ($sesiones_agrupadas as $grupo_key => $grupo_sesiones): ?>
                                                <?php 
                                                $grupo_info = explode('|', $grupo_key);
                                                $sala = $grupo_info[0];
                                                $idioma = $grupo_info[1];
                                                $formato = $grupo_info[2];
                                                ?>
                                                
                                                <div class="session-row">
                                                    <div class="session-info">
                                                        <span class="version-text">Versión <?php echo $idioma == 'ESP' ? 'español' : strtolower($idioma); ?></span>
                                                        <div class="sala-info-kinepolis">
                                                            <span class="sala-name"><?php echo htmlspecialchars($sala); ?></span>
                                                            <?php if ($formato == '3D'): ?>
                                                                <i class="fas fa-cube format-icon" title="3D"></i>
                                                            <?php elseif ($formato == 'IMAX'): ?>
                                                                <div class="imax-badge">IMAX</div>
                                                            <?php elseif ($formato == '4DX'): ?>
                                                                <div class="format-badge-4dx">4DX</div>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="session-times">
                                                        <?php foreach ($grupo_sesiones as $sesion): ?>
                                                            <button class="time-btn <?php echo $sesion['butacas_disponibles'] == 0 ? 'sold-out' : ''; ?>" 
                                                                    onclick="reservarSesion(<?php echo $sesion['id_sesion']; ?>)"
                                                                    <?php echo $sesion['butacas_disponibles'] == 0 ? 'disabled' : ''; ?>>
                                                                <?php echo date('H:i', strtotime($sesion['hora_inicio'])); ?>
                                                            </button>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="no-sessions">
                                            <span class="text-muted">No hay sesiones disponibles para esta fecha</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-film text-muted" style="font-size: 5rem;"></i>
                    <h3 class="text-muted mt-4">No hay sesiones disponibles</h3>
                    <p class="text-muted">Para los filtros seleccionados. Prueba con otra fecha o cine.</p>
                    <a href="sesiones.php" class="btn btn-primary">
                        <i class="fas fa-refresh me-2"></i>Ver todas las sesiones
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-light py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5><i class="fas fa-film me-2"></i>CINE 2.0</h5>
                    <p class="mb-0">La mejor experiencia cinematográfica</p>
                </div>
                <div class="col-md-6 text-end">
                    <a href="../app.php" class="btn btn-outline-light">
                        <i class="fas fa-home me-1"></i>Volver al inicio
                    </a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function cambiarFecha(fecha) {
            const urlParams = new URLSearchParams(window.location.search);
            urlParams.set('fecha', fecha);
            window.location.href = 'sesiones.php?' + urlParams.toString();
        }
        
        function reservarSesion(idSesion) {
            window.location.href = `../reserva.php?sesion=${idSesion}`;
        }
        
        // Auto-submit al cambiar filtros
        document.getElementById('cine').addEventListener('change', function() {
            document.getElementById('filtrosForm').submit();
        });
        
        document.getElementById('fecha').addEventListener('change', function() {
            document.getElementById('filtrosForm').submit();
        });
    </script>
</body>
</html>
