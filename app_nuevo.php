<?php
session_start();
require_once 'config/db.php';

try {
    // Obtener las películas destacadas (mejor puntuación)
    $stmt = $pdo->prepare("
        SELECT p.*, 
               COUNT(s.id_sesion) as total_sesiones,
               AVG(CASE WHEN v.puntuacion IS NOT NULL THEN v.puntuacion ELSE p.puntuacion END) as puntuacion
        FROM peliculas p
        LEFT JOIN sesiones s ON p.id_pelicula = s.id_pelicula
        LEFT JOIN valoraciones v ON p.id_pelicula = v.id_pelicula
        WHERE p.activa = 1 
        GROUP BY p.id_pelicula
        ORDER BY puntuacion DESC, total_sesiones DESC
    ");
    $stmt->execute();
    $peliculas = $stmt->fetchAll();

    // Obtener sesiones de hoy
    $stmt = $pdo->prepare("
        SELECT s.*, p.titulo, p.poster_url,
               (s.capacidad_sala - COALESCE(COUNT(r.id_reserva), 0)) as butacas_disponibles
        FROM sesiones s
        INNER JOIN peliculas p ON s.id_pelicula = p.id_pelicula
        LEFT JOIN reservas r ON s.id_sesion = r.id_sesion AND r.estado = 'confirmada'
        WHERE DATE(s.fecha_sesion) = CURDATE()
        AND s.fecha_sesion > NOW()
        GROUP BY s.id_sesion
        ORDER BY s.hora_inicio
        LIMIT 6
    ");
    $stmt->execute();
    $sesiones_hoy = $stmt->fetchAll();

    // Obtener ofertas activas
    $stmt = $pdo->prepare("
        SELECT * FROM ofertas 
        WHERE activa = 1 
        AND fecha_inicio <= CURDATE() 
        AND fecha_fin >= CURDATE()
        ORDER BY fecha_fin ASC
        LIMIT 3
    ");
    $stmt->execute();
    $ofertas = $stmt->fetchAll();

} catch (PDOException $e) {
    $error = "Error al cargar los datos: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cine 2.0 - La mejor experiencia cinematográfica</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <style>
        :root {
            --primary-color: #1a1a1a;
            --secondary-color: #ffd700;
            --accent-color: #e74c3c;
            --text-light: #ffffff;
            --text-dark: #333333;
            --gradient-main: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --gradient-hero: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            --gradient-card: linear-gradient(145deg, #f0f0f0 0%, #cacaca 100%);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            line-height: 1.6;
            overflow-x: hidden;
        }

        /* Hero Banner */
        .hero-banner {
            min-height: 100vh;
            background: var(--gradient-hero);
            position: relative;
            display: flex;
            align-items: center;
            overflow: hidden;
        }

        .hero-banner::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="50" cy="50" r="1" fill="%23ffffff" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            opacity: 0.3;
        }

        .floating-elements {
            position: absolute;
            width: 100%;
            height: 100%;
            overflow: hidden;
        }

        .floating-icon {
            position: absolute;
            color: rgba(255, 255, 255, 0.1);
            font-size: 2rem;
            animation: float 6s ease-in-out infinite;
        }

        .floating-icon:nth-child(1) { top: 20%; left: 10%; animation-delay: 0s; }
        .floating-icon:nth-child(2) { top: 60%; left: 80%; animation-delay: 1s; }
        .floating-icon:nth-child(3) { top: 30%; left: 70%; animation-delay: 2s; }
        .floating-icon:nth-child(4) { top: 80%; left: 20%; animation-delay: 3s; }
        .floating-icon:nth-child(5) { top: 15%; left: 50%; animation-delay: 4s; }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }

        .hero-content {
            text-align: center;
            position: relative;
            z-index: 2;
            color: white;
        }

        .hero-title {
            font-family: 'Cinzel', serif;
            font-size: 4.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            background: linear-gradient(45deg, #ffd700, #ffed4e);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            animation: glow 2s ease-in-out infinite alternate;
        }

        @keyframes glow {
            from { filter: drop-shadow(0 0 5px rgba(255, 215, 0, 0.5)); }
            to { filter: drop-shadow(0 0 20px rgba(255, 215, 0, 0.8)); }
        }

        .hero-subtitle {
            font-size: 1.5rem;
            margin-bottom: 2rem;
            opacity: 0.9;
            font-weight: 300;
        }

        .btn-hero {
            padding: 15px 35px;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 50px;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
            border: none;
            position: relative;
            overflow: hidden;
        }

        .btn-hero-primary {
            background: linear-gradient(45deg, #ffd700, #ffed4e);
            color: #1a1a1a;
        }

        .btn-hero-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(255, 215, 0, 0.4);
            color: #1a1a1a;
        }

        .btn-hero-outline {
            background: transparent;
            color: white;
            border: 2px solid #ffd700;
        }

        .btn-hero-outline:hover {
            background: #ffd700;
            color: #1a1a1a;
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(255, 215, 0, 0.3);
        }

        /* Main Content */
        .main-content {
            background: linear-gradient(180deg, #f8f9fa 0%, #e9ecef 100%);
            padding-top: 0;
        }

        /* Section Headers */
        .section-header {
            text-align: center;
            margin-bottom: 4rem;
            position: relative;
        }

        .section-title {
            font-family: 'Cinzel', serif;
            font-size: 3rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 1rem;
            position: relative;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: linear-gradient(45deg, #ff6b6b, #ee5a52);
            border-radius: 2px;
        }

        .section-subtitle {
            font-size: 1.2rem;
            color: #7f8c8d;
            font-weight: 300;
        }

        /* Modern Movie Cards */
        .movie-card-modern {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            margin-bottom: 2rem;
            overflow: hidden;
            border: none;
        }

        .movie-card-modern:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }

        .poster-container-modern {
            position: relative;
            overflow: hidden;
            border-radius: 20px 20px 0 0;
        }

        .poster-link-modern {
            display: block;
            position: relative;
        }

        .poster-img-modern {
            width: 100%;
            height: 400px;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .poster-link-modern:hover .poster-img-modern {
            transform: scale(1.05);
        }

        .rating-badge-modern {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(255, 215, 0, 0.9);
            color: #1a1a1a;
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
            backdrop-filter: blur(10px);
        }

        .genre-badge-modern {
            position: absolute;
            top: 15px;
            left: 15px;
            background: rgba(231, 76, 60, 0.9);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.8rem;
            backdrop-filter: blur(10px);
        }

        .movie-info-modern {
            padding: 2rem;
        }

        .movie-title-modern {
            font-family: 'Cinzel', serif;
            font-size: 1.4rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 1rem;
        }

        .movie-meta-modern {
            color: #7f8c8d;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }

        .movie-actions-modern {
            display: flex;
            gap: 10px;
        }

        .btn-movie-modern {
            flex: 1;
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: 500;
            transition: all 0.3s ease;
            border: none;
        }

        .btn-details-modern {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
        }

        .btn-details-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }

        .btn-reserve-modern {
            background: linear-gradient(45deg, #ffd700, #ffed4e);
            color: #1a1a1a;
        }

        .btn-reserve-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 215, 0, 0.4);
            color: #1a1a1a;
        }

        /* Sessions Section */
        .sessions-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 5rem 0;
            color: white;
        }

        .session-card {
            background: rgba(255, 255, 255, 0.1);
            padding: 1.5rem;
            border-radius: 15px;
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .session-card:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-5px);
        }

        /* CTA Section */
        .cta-section {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            padding: 5rem 0;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .cta-section::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="50" cy="50" r="1" fill="%23ffffff" opacity="0.05"/></svg>');
            animation: rotate 20s linear infinite;
        }

        @keyframes rotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }

        .stat-card {
            text-align: center;
            padding: 1rem;
        }

        .stat-number {
            display: block;
            font-size: 3rem;
            font-weight: 700;
            color: #ffd700;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: 1rem;
            opacity: 0.8;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 3rem;
            }
            
            .hero-subtitle {
                font-size: 1.2rem;
            }
            
            .section-title {
                font-size: 2.5rem;
            }
            
            .btn-hero {
                padding: 12px 25px;
                font-size: 1rem;
            }
        }

        /* Navbar Enhancements */
        .navbar {
            transition: all 0.3s ease;
            padding: 1rem 0;
        }

        .navbar.scrolled {
            background: rgba(0,0,0,0.95) !important;
            backdrop-filter: blur(20px);
            padding: 0.5rem 0;
        }

        .navbar-brand {
            font-family: 'Cinzel', serif;
        }

        /* Smooth transitions */
        * {
            transition: all 0.3s ease;
        }

        /* Fix movie overlay */
        .movie-overlay {
            pointer-events: none;
        }

        .movie-overlay:hover {
            pointer-events: auto;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top" style="background: rgba(0,0,0,0.9); backdrop-filter: blur(10px);">
        <div class="container">
            <a class="navbar-brand fw-bold" href="app.php" style="font-size: 1.5rem;">
                <i class="fas fa-film me-2" style="color: #ffd700;"></i>
                <span style="background: linear-gradient(45deg, #ffd700, #ffed4e); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent;">CINE 2.0</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active fw-semibold" href="app.php">
                            <i class="fas fa-home me-1"></i>Inicio
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold" href="cartelera.php">
                            <i class="fas fa-film me-1"></i>Cartelera
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold" href="pages/sesiones.php">
                            <i class="fas fa-clock me-1"></i>Sesiones
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold" href="pages/ofertas.php">
                            <i class="fas fa-tags me-1"></i>Ofertas
                        </a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <?php if (isset($_SESSION['usuario_id'])): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle fw-semibold" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user me-1"></i><?= htmlspecialchars($_SESSION['usuario_nombre']) ?>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="pages/perfil.php">
                                    <i class="fas fa-user-circle me-2"></i>Mi Perfil
                                </a></li>
                                <li><a class="dropdown-item" href="pages/mis_reservas.php">
                                    <i class="fas fa-ticket-alt me-2"></i>Mis Reservas
                                </a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="pages/logout.php">
                                    <i class="fas fa-sign-out-alt me-2"></i>Cerrar Sesión
                                </a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link fw-semibold" href="pages/login.php">
                                <i class="fas fa-sign-in-alt me-1"></i>Iniciar Sesión
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link fw-semibold" href="pages/registro.php">
                                <i class="fas fa-user-plus me-1"></i>Registrarse
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Banner -->
    <section class="hero-banner">
        <div class="floating-elements">
            <i class="fas fa-film floating-icon"></i>
            <i class="fas fa-video floating-icon"></i>
            <i class="fas fa-ticket-alt floating-icon"></i>
            <i class="fas fa-star floating-icon"></i>
            <i class="fas fa-camera floating-icon"></i>
        </div>
        
        <div class="container">
            <div class="hero-content">
                <h1 class="hero-title">CINE 2.0</h1>
                <p class="hero-subtitle">Vive la magia del cine como nunca antes</p>
                <div class="hero-buttons d-flex flex-wrap justify-content-center">
                    <a href="cartelera.php" class="btn btn-hero btn-hero-primary me-3 mb-2">
                        <i class="fas fa-film me-2"></i>Ver Cartelera
                    </a>
                    <a href="pages/sesiones.php" class="btn btn-hero btn-hero-outline mb-2">
                        <i class="fas fa-clock me-2"></i>Horarios
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Películas Destacadas -->
        <section class="py-5">
            <div class="container">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-star text-warning me-3"></i>Películas Destacadas
                    </h2>
                    <p class="section-subtitle">Las mejores películas en cartelera esperándote</p>
                </div>
                
                <div class="row">
                    <?php 
                    // Mostrar las mejores puntuadas como destacadas
                    $destacadas = array_slice($peliculas, 0, 6);
                    
                    foreach($destacadas as $pelicula): 
                    ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card movie-card-modern h-100">
                            <div class="poster-container-modern">
                                <a href="pelicula.php?id=<?= $pelicula['id_pelicula'] ?>" class="poster-link-modern">
                                    <img src="uploads/posters/<?= $pelicula['poster_url'] ?: 'no-poster.jpg' ?>" 
                                         class="poster-img-modern" alt="<?= htmlspecialchars($pelicula['titulo']) ?>"
                                         onerror="this.src='assets/images/no-poster.svg'">
                                </a>
                                
                                <!-- Rating Badge -->
                                <div class="rating-badge-modern">
                                    <i class="fas fa-star me-1"></i>
                                    <?= number_format($pelicula['puntuacion'], 1) ?>
                                </div>
                                
                                <!-- Genre Badge -->
                                <div class="genre-badge-modern">
                                    <?= htmlspecialchars($pelicula['genero']) ?>
                                </div>
                            </div>
                            
                            <div class="movie-info-modern">
                                <h5 class="movie-title-modern"><?= htmlspecialchars($pelicula['titulo']) ?></h5>
                                <div class="movie-meta-modern">
                                    <i class="fas fa-clock me-1"></i>
                                    <?= $pelicula['duracion_minutos'] ?> min • 
                                    <i class="fas fa-calendar me-1"></i>
                                    <?= $pelicula['año_estreno'] ?>
                                </div>
                                <div class="movie-actions-modern">
                                    <a href="pelicula.php?id=<?= $pelicula['id_pelicula'] ?>" 
                                       class="btn btn-movie-modern btn-details-modern">
                                        <i class="fas fa-info-circle me-1"></i>Detalles
                                    </a>
                                    <a href="reserva.php?pelicula=<?= $pelicula['id_pelicula'] ?>" 
                                       class="btn btn-movie-modern btn-reserve-modern">
                                        <i class="fas fa-ticket-alt me-1"></i>Reservar
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Sesiones de Hoy -->
        <?php if (!empty($sesiones_hoy)): ?>
        <section class="sessions-section">
            <div class="container">
                <div class="section-header">
                    <h2 class="section-title text-white">
                        <i class="fas fa-calendar-day me-3" style="color: #e74c3c;"></i>Sesiones de Hoy
                    </h2>
                    <p class="section-subtitle text-light">No te pierdas las funciones de hoy</p>
                </div>
                
                <div class="row">
                    <?php foreach($sesiones_hoy as $sesion): ?>
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="session-card">
                            <h6 class="fw-bold text-warning mb-2">
                                <i class="fas fa-film me-2"></i>
                                <?= htmlspecialchars($sesion['titulo']) ?>
                            </h6>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-light">
                                    <i class="fas fa-clock me-1"></i>
                                    <?= date('H:i', strtotime($sesion['hora_inicio'])) ?>
                                </span>
                                <span class="badge bg-success">
                                    <?= $sesion['butacas_disponibles'] ?> disponibles
                                </span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="text-center mt-4">
                    <a href="pages/sesiones.php" class="btn btn-hero btn-hero-primary">
                        <i class="fas fa-eye me-2"></i>Ver Todos los Horarios
                    </a>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- Call to Action -->
        <section class="cta-section">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-lg-8">
                        <h2 class="display-5 fw-bold mb-3">¿Listo para la experiencia perfecta?</h2>
                        <p class="lead mb-4">Reserva tu butaca y vive el cine como nunca antes. Salas premium, sonido envolvente y la mejor programación te esperan.</p>
                        
                        <div class="stats-grid">
                            <div class="stat-card">
                                <span class="stat-number"><?= count($peliculas) ?></span>
                                <span class="stat-label">Películas en Cartelera</span>
                            </div>
                            <div class="stat-card">
                                <span class="stat-number"><?= count($sesiones_hoy) ?></span>
                                <span class="stat-label">Sesiones Hoy</span>
                            </div>
                            <div class="stat-card">
                                <span class="stat-number">3</span>
                                <span class="stat-label">Cines Disponibles</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 text-center">
                        <i class="fas fa-film" style="font-size: 10rem; color: rgba(255,255,255,0.1);"></i>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-light py-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5 class="fw-bold mb-3">
                        <i class="fas fa-film me-2" style="color: #ffd700;"></i>
                        CINE 2.0
                    </h5>
                    <p class="mb-3">La mejor experiencia cinematográfica en la ciudad. Tecnología de vanguardia y el mejor entretenimiento.</p>
                    <div class="d-flex gap-3">
                        <a href="#" class="text-light">
                            <i class="fab fa-facebook fa-2x"></i>
                        </a>
                        <a href="#" class="text-light">
                            <i class="fab fa-instagram fa-2x"></i>
                        </a>
                        <a href="#" class="text-light">
                            <i class="fab fa-twitter fa-2x"></i>
                        </a>
                    </div>
                </div>
                <div class="col-md-3">
                    <h6 class="fw-bold mb-3">Enlaces Rápidos</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="cartelera.php" class="text-light text-decoration-none">Cartelera</a></li>
                        <li class="mb-2"><a href="pages/sesiones.php" class="text-light text-decoration-none">Horarios</a></li>
                        <li class="mb-2"><a href="pages/ofertas.php" class="text-light text-decoration-none">Ofertas</a></li>
                        <li class="mb-2"><a href="pages/contacto.php" class="text-light text-decoration-none">Contacto</a></li>
                    </ul>
                </div>
                <div class="col-md-3">
                    <h6 class="fw-bold mb-3">Contacto</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2">
                            <i class="fas fa-map-marker-alt me-2"></i>
                            Calle Principal 123
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-phone me-2"></i>
                            +34 123 456 789
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-envelope me-2"></i>
                            info@cine20.com
                        </li>
                    </ul>
                </div>
            </div>
            <hr class="my-4">
            <div class="text-center">
                <p class="mb-0">&copy; 2025 Cine 2.0. Todos los derechos reservados.</p>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script>
        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 100) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });

        // Fade in animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        // Apply fade in animation to elements
        document.querySelectorAll('.movie-card-modern, .session-card').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(20px)';
            el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            observer.observe(el);
        });
    </script>
</body>
</html>
