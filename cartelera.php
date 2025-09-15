<?php
session_start();
require_once 'config/database.php';

// Obtener todas las películas activas con información de sesiones
try {
    $stmt = $pdo->query("
        SELECT p.*, 
               COUNT(DISTINCT s.id_sesion) as total_sesiones,
               COUNT(DISTINCT sa.id_cine) as total_cines,
               MIN(s.fecha_sesion) as proxima_sesion,
               MIN(s.precio_sesion) as precio_min,
               MAX(s.precio_sesion) as precio_max
        FROM peliculas p
        LEFT JOIN sesiones s ON p.id_pelicula = s.id_pelicula 
            AND s.fecha_sesion >= CURDATE() 
            AND s.estado_sesion = 'PROGRAMADA'
        LEFT JOIN salas sa ON s.id_sala = sa.id_sala
        WHERE p.activo = 'S'
        GROUP BY p.id_pelicula
        ORDER BY p.destacada DESC, p.puntuacion DESC, p.fecha_estreno DESC
    ");
    $peliculas = $stmt->fetchAll();
} catch(PDOException $e) {
    $peliculas = [];
    $error = "Error al cargar cartelera: " . $e->getMessage();
}

// Función para generar estrellas
function generarEstrellas($puntuacion) {
    $estrellas = '';
    $puntuacion_redondeada = round($puntuacion * 2) / 2;
    
    for ($i = 1; $i <= 5; $i++) {
        if ($i <= $puntuacion_redondeada) {
            $estrellas .= '<i class="fas fa-star text-warning"></i>';
        } elseif ($i - 0.5 <= $puntuacion_redondeada) {
            $estrellas .= '<i class="fas fa-star-half-alt text-warning"></i>';
        } else {
            $estrellas .= '<i class="far fa-star text-warning"></i>';
        }
    }
    
    return $estrellas;
}

// Función para formatear duración
function formatearDuracion($minutos) {
    $horas = floor($minutos / 60);
    $mins = $minutos % 60;
    return $horas > 0 ? "{$horas}h {$mins}min" : "{$mins}min";
}

// Función para obtener próximas sesiones de una película
function obtenerProximasSesiones($pdo, $id_pelicula, $limite = 3) {
    // Validar que limite sea un entero
    $limite = (int) $limite;
    if ($limite <= 0) $limite = 3;
    
    $stmt = $pdo->prepare("
        SELECT s.fecha_sesion, s.hora_inicio, s.precio_sesion, s.idioma, s.formato,
               c.nombre as nombre_cine, sa.nombre_sala, sa.tipo_sala
        FROM sesiones s
        JOIN salas sa ON s.id_sala = sa.id_sala
        JOIN cines c ON sa.id_cine = c.id_cine
        WHERE s.id_pelicula = ? 
        AND s.fecha_sesion >= CURDATE() 
        AND s.estado_sesion = 'PROGRAMADA'
        ORDER BY s.fecha_sesion, s.hora_inicio
        LIMIT " . $limite
    );
    $stmt->execute([$id_pelicula]);
    return $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cartelera Completa - Cine 2.0</title>
    <meta name="description" content="Descubre todas las películas disponibles en Cine 2.0. La mejor selección cinematográfica.">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
    
    <style>
        .hero-cartelera {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 4rem 0;
        }
        
        .movie-grid-card {
            border: none;
            border-radius: 15px;
            overflow: visible;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            position: relative;
        }
        
        .movie-grid-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }
        
        .pelicula-item {
            margin-bottom: 3rem !important; /* Espacio extra para el desplegable */
        }
        
        .poster-container {
            position: relative;
            overflow: hidden;
        }
        
        .poster-link {
            display: block;
            width: 100%;
            height: 100%;
            text-decoration: none;
            position: relative;
            z-index: 2;
        }
        
        .poster-img {
            width: 100%;
            height: 350px;
            object-fit: cover;
            transition: transform 0.3s ease;
            cursor: pointer;
        }
        
        .poster-link:hover .poster-img {
            transform: scale(1.05);
        }
        
        .poster-link:focus {
            outline: 2px solid #667eea;
            outline-offset: 2px;
        }
        
        .movie-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(to bottom, transparent 0%, rgba(0,0,0,0.8) 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
            display: flex;
            align-items: end;
            padding: 1rem;
        }
        
        .movie-grid-card:hover .movie-overlay {
            opacity: 1;
        }
        
        .rating-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(0,0,0,0.8);
            color: white;
            padding: 0.5rem;
            border-radius: 25px;
            font-size: 0.9rem;
            z-index: 3;
            pointer-events: none;
        }
        
        .genre-badge {
            position: absolute;
            top: 10px;
            left: 10px;
            background: rgba(255,255,255,0.9);
            color: #333;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
            z-index: 3;
            pointer-events: none;
        }
        
        .filter-section {
            background: #f8f9fa;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        
        .filter-btn {
            margin: 0.25rem;
            border-radius: 25px;
            transition: all 0.3s ease;
        }
        
        .filter-btn.active {
            background: #667eea !important;
            border-color: #667eea !important;
            color: white !important;
        }
        
        .stats-section {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .session-info {
            background: rgba(102, 126, 234, 0.95);
            color: white;
            border-radius: 8px;
            padding: 0.75rem;
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            transform: translateY(-100%);
            opacity: 0;
            transition: all 0.3s ease;
            z-index: 10;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }
        
        .movie-grid-card:hover .session-info {
            transform: translateY(0);
            opacity: 1;
        }
        
        .session-mini {
            background: rgba(255, 255, 255, 0.15);
            border-radius: 4px;
            padding: 0.25rem 0.5rem;
            margin-bottom: 0.25rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .session-info .text-primary,
        .session-info .text-info,
        .session-info .text-success,
        .session-info .text-muted {
            color: rgba(255, 255, 255, 0.9) !important;
        }
        
        .session-info .text-dark {
            color: white !important;
        }
        
        .badge-format {
            background: rgba(255, 255, 255, 0.3);
            color: white;
            font-size: 0.7rem;
            padding: 0.1rem 0.3rem;
            border-radius: 3px;
        }
        
        .poster-container {
            position: relative;
            overflow: hidden;
            border-radius: 15px 15px 0 0;
        }
        
        .alert-sm {
            padding: 0.375rem 0.75rem;
            margin-bottom: 0.5rem;
            font-size: 0.8rem;
            line-height: 1.2;
        }
        
        .card-title {
            font-size: 1.1rem;
            line-height: 1.2;
        }
        
        .card-text {
            font-size: 0.85rem;
        }
    </style>
    <style>
        body {
            padding-top: 76px; /* Altura del navbar fijo */
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="app.php">
                <i class="fas fa-film me-2"></i>Cine 2.0
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="app.php">Inicio</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="cartelera.php">Cartelera</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="pages/sesiones.php">Sesiones</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="pages/ofertas.php">Ofertas</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <?php if (isset($_SESSION['usuario_id'])): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user me-1"></i><?= htmlspecialchars($_SESSION['usuario_nombre']) ?>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="pages/perfil.php">Mi Perfil</a></li>
                                <li><a class="dropdown-item" href="pages/mis_reservas.php">Mis Reservas</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="pages/logout.php">Cerrar Sesión</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="pages/login.php">
                                <i class="fas fa-sign-in-alt me-1"></i>Iniciar Sesión
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="pages/registro.php">Registrarse</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-cartelera">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <h1 class="display-4 fw-bold mb-3">
                        <i class="fas fa-film me-3"></i>Cartelera Completa
                    </h1>
                    <p class="lead mb-4">
                        Descubre todas las películas disponibles en nuestro cine. 
                        La mejor selección cinematográfica te espera.
                    </p>
                </div>
                <div class="col-lg-4 text-end">
                    <div class="stats-section">
                        <h3 class="text-primary mb-2"><?php echo count($peliculas); ?></h3>
                        <p class="mb-0">Películas en cartelera</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Filtros -->
    <section class="filter-section">
        <div class="container">
            <h5 class="mb-3">Filtrar por género:</h5>
            <div class="d-flex flex-wrap">
                <button class="btn btn-outline-primary filter-btn active" onclick="filtrarPeliculas('todos')">
                    Todas las películas
                </button>
                <?php
                // Obtener géneros únicos
                $generos = array_unique(array_column($peliculas, 'genero'));
                foreach ($generos as $genero):
                ?>
                <button class="btn btn-outline-primary filter-btn" onclick="filtrarPeliculas('<?php echo strtolower($genero); ?>')">
                    <?php echo htmlspecialchars($genero); ?>
                </button>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Grid de Películas -->
    <section class="py-5">
        <div class="container">
            <div class="row" id="peliculas-grid">
                <?php if (!empty($peliculas)): ?>
                    <?php foreach ($peliculas as $pelicula): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6 mb-4 pelicula-item" data-genero="<?php echo strtolower($pelicula['genero']); ?>">
                        <div class="card movie-grid-card h-100">
                            <div class="poster-container">
                                <a href="pelicula.php?id=<?php echo $pelicula['id_pelicula']; ?>" class="poster-link">
                                    <img src="uploads/posters/<?php echo $pelicula['poster_url'] ?: 'no-poster.jpg'; ?>" 
                                         class="poster-img" 
                                         alt="<?php echo htmlspecialchars($pelicula['titulo']); ?>"
                                         onerror="this.src='assets/images/no-poster.svg'">
                                </a>
                                
                                <!-- Rating Badge -->
                                <div class="rating-badge">
                                    <i class="fas fa-star text-warning"></i>
                                    <?php echo number_format($pelicula['puntuacion'], 1); ?>
                                </div>
                                
                                <!-- Genre Badge -->
                                <div class="genre-badge">
                                    <?php echo htmlspecialchars($pelicula['genero']); ?>
                                </div>
                                
                                <!-- Overlay -->
                                <div class="movie-overlay">
                                    <div class="w-100">
                                        <div class="d-grid gap-2">
                                            <a href="pelicula.php?id=<?php echo $pelicula['id_pelicula']; ?>" 
                                               class="btn btn-warning btn-sm">
                                                <i class="fas fa-info-circle me-1"></i>Ver Detalles
                                            </a>
                                            <a href="reserva.php?pelicula=<?php echo $pelicula['id_pelicula']; ?>" 
                                               class="btn btn-success btn-sm">
                                                <i class="fas fa-ticket-alt me-1"></i>Reservar Ahora
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                                            <div class="card-body p-3">
                                <h5 class="card-title mb-1"><?php echo htmlspecialchars($pelicula['titulo']); ?></h5>
                                
                                <div class="mb-1">
                                    <?php echo generarEstrellas($pelicula['puntuacion']); ?>
                                    <small class="text-muted ms-1">(<?php echo number_format($pelicula['puntuacion'], 1); ?>/10)</small>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <small class="text-muted">
                                        <i class="fas fa-clock me-1"></i><?php echo formatearDuracion($pelicula['duracion_minutos']); ?>
                                    </small>
                                    <small class="text-muted">
                                        <i class="fas fa-shield-alt me-1"></i><?php echo htmlspecialchars($pelicula['clasificacion']); ?>
                                    </small>
                                </div>
                                
                                <p class="card-text small mb-2" style="line-height: 1.3;"><?php echo substr($pelicula['sinopsis'], 0, 75); ?>...</p>
                                
                                <!-- Indicador compacto de disponibilidad -->
                                <?php if ($pelicula['total_sesiones'] > 0): ?>
                                    <div class="alert alert-success p-2 mb-2" style="font-size: 0.8rem;">
                                        <i class="fas fa-check-circle me-1"></i>
                                        <?php echo $pelicula['total_sesiones']; ?> sesiones • <?php echo $pelicula['total_cines']; ?> cines
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-warning p-2 mb-2" style="font-size: 0.8rem;">
                                        <i class="fas fa-calendar-times me-1"></i>Sin sesiones
                                    </div>
                                <?php endif; ?>
                                
                                <div class="d-flex justify-content-between align-items-end">
                                    <div>
                                        <div class="text-success fw-bold"><?php echo number_format($pelicula['precio_entrada'], 2); ?>€</div>
                                        <?php if ($pelicula['total_sesiones'] > 0 && $pelicula['precio_min'] != $pelicula['precio_max']): ?>
                                            <small class="text-muted"><?php echo number_format($pelicula['precio_min'], 2); ?>€ - <?php echo number_format($pelicula['precio_max'], 2); ?>€</small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-end">
                                        <small class="text-muted d-block"><?php echo $pelicula['año_estreno']; ?></small>
                                        <?php if ($pelicula['proxima_sesion']): ?>
                                            <small class="text-primary">Próx: <?php echo date('d/m', strtotime($pelicula['proxima_sesion'])); ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="text-center py-5">
                            <i class="fas fa-film text-muted" style="font-size: 4rem;"></i>
                            <h3 class="text-muted mt-3">No hay películas disponibles</h3>
                            <p class="text-muted">Próximamente tendremos nuevas películas en cartelera.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-6">
                    <h5>Cine 2.0</h5>
                    <p class="mb-0">La mejor experiencia cinematográfica</p>
                </div>
                <div class="col-lg-6 text-end">
                    <a href="app.php" class="btn btn-outline-light">
                        <i class="fas fa-home me-1"></i>Volver al inicio
                    </a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function filtrarPeliculas(genero) {
            const peliculaItems = document.querySelectorAll('.pelicula-item');
            const filterButtons = document.querySelectorAll('.filter-btn');
            
            // Actualizar botones activos
            filterButtons.forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');
            
            // Filtrar películas
            peliculaItems.forEach(item => {
                if (genero === 'todos' || item.dataset.genero === genero) {
                    item.style.display = 'block';
                    item.style.animation = 'fadeIn 0.5s ease';
                } else {
                    item.style.display = 'none';
                }
            });
        }
        
        // Animación CSS
        const style = document.createElement('style');
        style.textContent = `
            @keyframes fadeIn {
                from { opacity: 0; transform: translateY(20px); }
                to { opacity: 1; transform: translateY(0); }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>
