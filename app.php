<?php
session_start();
require_once 'config/database.php';

// Obtener configuración del banner
try {
    $banner_config = $pdo->query("SELECT * FROM banner_config WHERE id = 1")->fetch();
    if (!$banner_config) {
        // Configuración predeterminada si no existe
        $banner_config = [
            'velocidad' => 3000,
            'delay_inicio' => 0,
            'numero_imagenes' => 5,
            'activo' => true
        ];
    }
} catch(PDOException $e) {
    $banner_config = [
        'velocidad' => 3000,
        'delay_inicio' => 0,
        'numero_imagenes' => 5,
        'activo' => true
    ];
}

// Obtener imágenes del banner desde la columna banner_url de peliculas
try {
    $banner_imagenes = $pdo->query("
        SELECT p.id_pelicula,
               p.titulo,
               p.genero,
               p.duracion_minutos,
               p.requisitos_edad,
               p.puntuacion,
               CONCAT('uploads/banners/', p.banner_url) as ruta_imagen
        FROM peliculas p 
        WHERE p.banner_url IS NOT NULL 
        AND p.banner_url != '' 
        AND p.banner_activo = 1
        ORDER BY p.id_pelicula 
        LIMIT " . (int)$banner_config['numero_imagenes']
    )->fetchAll();
    
} catch(PDOException $e) {
    $banner_imagenes = [];
}

// Obtener películas activas
try {
    $stmt = $pdo->query("SELECT * FROM peliculas WHERE activo = 'S' ORDER BY puntuacion DESC");
    $peliculas = $stmt->fetchAll();
} catch(PDOException $e) {
    $peliculas = [];
    $error = "Error al cargar cartelera: " . $e->getMessage();
}

// Obtener sesiones para hoy
try {
    $stmt = $pdo->query("SELECT s.*, p.titulo FROM sesiones s 
                        JOIN peliculas p ON s.id_pelicula = p.id_pelicula 
                        WHERE s.fecha_sesion = CURDATE() AND s.estado_sesion = 'PROGRAMADA'
                        ORDER BY s.hora_inicio LIMIT 6");
    $sesiones_hoy = $stmt->fetchAll();
} catch(PDOException $e) {
    $sesiones_hoy = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cine 2.0 - Tu experiencia cinematográfica</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
            height: 100%;
        }

        body {
            background: white;
            background-attachment: fixed;
            margin: 0;
            padding: 0;
        }
        
        /* Navbar con z-index superior */
        .navbar.fixed-top {
            z-index: 1050;
        }
        
        .hero-banner {
            height: 75vh;
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            overflow: hidden;
            z-index: 1;
        }
        
        .hero-content {
            display: none; /* Ocultamos el contenido de texto */
        }
        
        .hero-title {
            font-size: 4rem;
            font-weight: 900;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
            margin-bottom: 1.5rem;
            background: linear-gradient(45deg, #ffd700, #ffed4e);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .hero-subtitle {
            font-size: 1.5rem;
            font-weight: 300;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.5);
            margin-bottom: 2rem;
            opacity: 0.9;
        }
        
        .hero-buttons {
            gap: 1rem;
        }
        
        .btn-hero {
            padding: 1rem 2rem;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 50px;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        
        .btn-hero-primary {
            background: linear-gradient(45deg, #ff6b6b, #ee5a52);
            color: white;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.4);
        }
        
        .btn-hero-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(255, 107, 107, 0.6);
            color: white;
        }
        
        .btn-hero-outline {
            background: transparent;
            color: white;
            border-color: white;
        }
        
        .btn-hero-outline:hover {
            background: white;
            color: #333;
            transform: translateY(-2px);
        }
        
        .floating-elements {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            overflow: hidden;
        }
        
        .floating-icon {
            position: absolute;
            color: rgba(255, 255, 255, 0.1);
            animation: float 6s ease-in-out infinite;
        }
        
        .floating-icon:nth-child(1) { top: 20%; left: 10%; font-size: 3rem; animation-delay: 0s; }
        .floating-icon:nth-child(2) { top: 60%; right: 15%; font-size: 2rem; animation-delay: 2s; }
        .floating-icon:nth-child(3) { bottom: 30%; left: 20%; font-size: 2.5rem; animation-delay: 4s; }
        .floating-icon:nth-child(4) { top: 40%; right: 30%; font-size: 1.8rem; animation-delay: 1s; }
        .floating-icon:nth-child(5) { bottom: 20%; right: 10%; font-size: 2.2rem; animation-delay: 3s; }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(5deg); }
        }
        
        /* Hero Movies Background Carousel - Estilo Profesional */
        .hero-movies-background {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: 1;
        }
        
        .hero-carousel {
            position: relative;
            width: 100%;
            height: 100%;
        }
        
        .hero-movie-slide {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            transition: opacity 0.8s ease-in-out;
        }
        
        .hero-movie-slide.active {
            opacity: 1;
        }
        
        .hero-movie-slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            filter: brightness(0.7);
            transition: all 0.3s ease;
        }
        
        .hero-movie-slide:hover img {
            filter: brightness(0.9);
        }

  
        .movie-overlay-hero {
            position: absolute;
            bottom: 30px;
            left: 30px;
            color: white;
            z-index: 3;
            background: rgba(0,0,0,0.7);
            padding: 20px 30px;
            border-radius: 10px;
            backdrop-filter: blur(10px);
        }
        
        .movie-overlay-hero h3 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.8);
        }
        
        .movie-overlay-hero p {
            font-size: 1.2rem;
            opacity: 0.9;
            margin: 0;
            line-height: 1.4;
        }
        
        .movie-overlay-hero .fas.fa-shield-alt {
            margin-right: 5px;
            color: #ffc107 !important;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.8);
        }
        
        /* Hero Navigation Dots */
        .hero-dots {
            position: absolute;
            bottom: 20px;
            right: 30px;
            display: flex;
            gap: 12px;
            z-index: 4;
        }
        
        .hero-dot {
            width: 15px;
            height: 15px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.5);
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid rgba(255, 255, 255, 0.8);
        }
        
        .hero-dot.active,
        .hero-dot:hover {
            background: #ffd700;
            border-color: #ffd700;
            transform: scale(1.2);
            box-shadow: 0 0 10px rgba(255, 215, 0, 0.6);
        }
        
        /* Sección de Acciones Rápidas */
        .quick-actions-section {
            /* background: linear-gradient(135deg, rgba(248, 249, 250, 0.95) 0%, rgba(233, 236, 239, 0.95) 100%); */
            padding: 2rem 0 4rem 0;
            margin-top: 50vh;
            position: relative;
            z-index: 10;
        }
        
        .actions-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 2rem;
        }
        
        .action-buttons {
            gap: 1.5rem !important;
        }
        
        .btn-action {
            padding: 15px 30px;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 50px;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
            border: none;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .btn-action-primary {
            background: linear-gradient(45deg, #3498db, #2980b9);
            color: white;
        }
        
        .btn-action-primary:hover {
            background: linear-gradient(45deg, #2980b9, #1f618d);
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(52, 152, 219, 0.3);
            color: white;
        }
        
        .btn-action-secondary {
            background: linear-gradient(45deg, #e74c3c, #c0392b);
            color: white;
        }
        
        .btn-action-secondary:hover {
            background: linear-gradient(45deg, #c0392b, #a93226);
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(231, 76, 60, 0.3);
            color: white;
        }
        
        .btn-action-accent {
            background: linear-gradient(45deg, #f39c12, #e67e22);
            color: white;
        }
        
        .btn-action-accent:hover {
            background: linear-gradient(45deg, #e67e22, #d35400);
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(243, 156, 18, 0.3);
            color: white;
        }
        
        .main-content {
            background: white;
            border-radius: 30px 30px 0 0;
            margin-top: 0;
            margin-left: 3%;
            margin-right: 3%;
            position: relative;
            z-index: 5;
            box-shadow: 0 -10px 30px rgba(0,0,0,0.1);
        }
        
        .section-header {
            text-align: center;
            margin-bottom: 3rem;
            padding-top: 4rem;
        }
        
        .section-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 1rem;
            position: relative;
        }
        
        .section-title::after {
            content: '';
            display: block;
            width: 80px;
            height: 4px;
            background: linear-gradient(45deg, #ff6b6b, #ee5a52);
            margin: 1rem auto;
            border-radius: 2px;
        }
        
        .section-subtitle {
            font-size: 1.2rem;
            color: #7f8c8d;
            font-weight: 300;
        }
        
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
            height: 350px;
        }
        
        .poster-link-modern {
            display: block;
            width: 100%;
            height: 100%;
            position: relative;
            z-index: 2;
        }
        
        .poster-img-modern {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        
        .poster-link-modern:hover .poster-img-modern {
            transform: scale(1.1);
        }
        
        .rating-badge-modern {
            position: absolute;
            top: 15px;
            right: 15px;
            background: linear-gradient(45deg, #ffd700, #ffed4e);
            color: #333;
            padding: 0.5rem 0.8rem;
            border-radius: 25px;
            font-weight: 700;
            font-size: 0.9rem;
            z-index: 3;
            box-shadow: 0 4px 10px rgba(255, 215, 0, 0.3);
        }
        
        .genre-badge-modern {
            position: absolute;
            top: 15px;
            left: 15px;
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(10px);
            color: #333;
            padding: 0.4rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
            z-index: 3;
        }
        
        .movie-info-modern {
            padding: 1.5rem;
            text-align: center;
        }
        
        .movie-title-modern {
            font-size: 1.3rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 0.5rem;
            line-height: 1.3;
        }
        
        .movie-meta-modern {
            color: #7f8c8d;
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }
        
        .movie-actions-modern {
            display: flex;
            gap: 0.5rem;
            justify-content: center;
        }
        
        .btn-movie-modern {
            padding: 0.6rem 1.2rem;
            border-radius: 25px;
            font-weight: 600;
            font-size: 0.85rem;
            transition: all 0.3s ease;
            border: none;
            text-decoration: none;
        }
        
        .btn-details-modern {
            background: linear-gradient(45deg, #3498db, #2980b9);
            color: white;
        }
        
        .btn-details-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.4);
            color: white;
        }
        
        .btn-reserve-modern {
            background: linear-gradient(45deg, #e74c3c, #c0392b);
            color: white;
        }
        
        .btn-reserve-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.4);
            color: white;
        }
        
        .sessions-section {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 4rem 0;
            margin-top: 3rem;
        }
        
        .session-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 1rem;
            transition: transform 0.3s ease;
        }
        
        .session-card:hover {
            transform: translateY(-5px);
        }
        
        .cta-section {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            padding: 4rem 0;
            text-align: center;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            margin: 3rem 0;
        }
        
        .stat-card {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 2rem;
            text-align: center;
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        .stat-number {
            font-size: 3rem;
            font-weight: 900;
            color: #ffd700;
            display: block;
        }
        
        .stat-label {
            font-size: 1.1rem;
            opacity: 0.9;
            margin-top: 0.5rem;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top" style="background: rgba(0,0,0,0.9); backdrop-filter: blur(10px);">
        <div class="container">
            <a class="navbar-brand fw-bold" href="app.php" style="font-size: 1.5rem;">
                <i class="fas fa-film me-2" style="color: #ffd700;"></i>
                <span style="background: linear-gradient(45deg, #ffd700, #ffed4e); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">CINE 2.0</span>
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
    <?php if ($banner_config['activo'] && !empty($banner_imagenes)): ?>
    <section class="hero-banner">
        <!-- Background Movies Carousel -->
        <div class="hero-movies-background">
            <div class="hero-carousel">
                <?php foreach($banner_imagenes as $index => $banner_img): ?>
                <div class="hero-movie-slide <?= $index === 0 ? 'active' : '' ?>" 
                     <?= $banner_img['id_pelicula'] ? 'onclick="irAPelicula(' . $banner_img['id_pelicula'] . ')" style="cursor: pointer;"' : '' ?>>
                    <img src="<?= htmlspecialchars($banner_img['ruta_imagen']) ?>" 
                         alt="<?= htmlspecialchars($banner_img['titulo']) ?>">
                    <div class="movie-overlay-hero">
                        <h3><?= htmlspecialchars($banner_img['titulo']) ?></h3>
                        <?php if ($banner_img['id_pelicula']): ?>
                        <p>
                            <?php if (!empty($banner_img['requisitos_edad'])): ?>
                                <i class="fas fa-shield-alt me-1"></i><?= htmlspecialchars($banner_img['requisitos_edad']) ?>
                            <?php endif; ?>
                            <?php if (!empty($banner_img['genero'])): ?>
                                <?= !empty($banner_img['requisitos_edad']) ? ' • ' : '' ?><?= htmlspecialchars($banner_img['genero']) ?>
                            <?php endif; ?>
                            <?php if (!empty($banner_img['duracion_minutos'])): ?>
                                <?= (!empty($banner_img['requisitos_edad']) || !empty($banner_img['genero'])) ? ' • ' : '' ?><?= $banner_img['duracion_minutos'] ?>min
                            <?php endif; ?>
                            <?php if (!empty($banner_img['puntuacion'])): ?>
                                <?= (!empty($banner_img['requisitos_edad']) || !empty($banner_img['genero']) || !empty($banner_img['duracion_minutos'])) ? ' • ' : '' ?>⭐ <?= number_format($banner_img['puntuacion'], 1) ?>
                            <?php endif; ?>
                        </p>
                        <?php else: ?>
                        <p>Imagen promocional</p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Movie Navigation Dots -->
        <div class="hero-dots">
            <?php foreach($banner_imagenes as $index => $banner_img): ?>
            <span class="hero-dot <?= $index === 0 ? 'active' : '' ?>" data-slide="<?= $index ?>"></span>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- Sección de Acciones Rápidas -->
    <section class="quick-actions-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-8 text-center">
                    <div class="action-buttons d-flex flex-wrap justify-content-center gap-3">
                        <a href="cartelera.php" class="btn btn-action btn-action-primary">
                            <i class="fas fa-film me-2"></i>Ver Cartelera Completa
                        </a>
                        <a href="pages/sesiones.php" class="btn btn-action btn-action-secondary">
                            <i class="fas fa-clock me-2"></i>Consultar Horarios
                        </a>
                        <a href="pages/ofertas.php" class="btn btn-action btn-action-accent">
                            <i class="fas fa-tags me-2"></i>Ver Ofertas
                        </a>
                    </div>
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

    <!-- Ofertas Especiales -->
    <?php if (!empty($ofertas)): ?>
    <section class="py-5 bg-primary text-white">
        <div class="container">
            <div class="row mb-4">
                <div class="col">
                    <h2 class="text-center mb-0">
                        <i class="fas fa-percentage me-2"></i>Ofertas Especiales
                    </h2>
                    <p class="text-center opacity-75">No te pierdas nuestras promociones</p>
                </div>
            </div>
            
            <div class="row">
                <?php foreach($ofertas as $oferta): ?>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card bg-dark text-white h-100">
                        <div class="card-body">
                            <h5 class="card-title text-warning">
                                <i class="fas fa-gift me-2"></i><?= htmlspecialchars($oferta['titulo']) ?>
                            </h5>
                            <p class="card-text"><?= htmlspecialchars($oferta['descripcion']) ?></p>
                            <?php if ($oferta['codigo_promocional']): ?>
                            <div class="alert alert-warning py-2">
                                <strong>Código:</strong> 
                                <code class="text-dark"><?= htmlspecialchars($oferta['codigo_promocional']) ?></code>
                            </div>
                            <?php endif; ?>
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    Válido hasta: <?= date('d/m/Y', strtotime($oferta['fecha_fin'])) ?>
                                </small>
                                <span class="badge bg-success fs-6">
                                    <?php if ($oferta['tipo_descuento'] == 'PORCENTAJE'): ?>
                                        <?= $oferta['valor_descuento'] ?>% OFF
                                    <?php elseif ($oferta['tipo_descuento'] == 'FIJO'): ?>
                                        -€<?= $oferta['valor_descuento'] ?>
                                    <?php else: ?>
                                        <?= $oferta['valor_descuento'] ?> puntos
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Servicios -->
    <section class="py-5">
        <div class="container">
            <div class="row mb-5">
                <div class="col">
                    <h2 class="text-center mb-0">¿Por qué elegir Cine 2.0?</h2>
                    <p class="text-center text-muted">La mejor experiencia cinematográfica</p>
                </div>
            </div>
            
            <div class="row">
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="text-center">
                        <div class="service-icon mb-3">
                            <i class="fas fa-desktop fa-3x text-primary"></i>
                        </div>
                        <h4>Tecnología IMAX</h4>
                        <p class="text-muted">Disfruta de imagen y sonido de máxima calidad en nuestras salas IMAX.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="text-center">
                        <div class="service-icon mb-3">
                            <i class="fas fa-chair fa-3x text-warning"></i>
                        </div>
                        <h4>Butacas VIP</h4>
                        <p class="text-muted">Butacas reclinables de lujo para máximo confort durante la función.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="text-center">
                        <div class="service-icon mb-3">
                            <i class="fas fa-mobile-alt fa-3x text-success"></i>
                        </div>
                        <h4>Reserva Online</h4>
                        <p class="text-muted">Reserva tus entradas fácilmente desde casa y evita las colas.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="text-center">
                        <div class="service-icon mb-3">
                            <i class="fas fa-popcorn fa-3x text-danger"></i>
                        </div>
                        <h4>Snack Premium</h4>
                        <p class="text-muted">Palomitas gourmet, bebidas premium y dulces artesanales.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h5>
                        <i class="fas fa-film me-2"></i>Cine 2.0
                    </h5>
                    <p class="text-muted">
                        Tu destino para la mejor experiencia cinematográfica. 
                        Tecnología de vanguardia y comodidad incomparable.
                    </p>
                    <div class="social-links">
                        <a href="#" class="text-white me-3"><i class="fab fa-facebook fa-lg"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-twitter fa-lg"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-instagram fa-lg"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-youtube fa-lg"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-6 mb-4">
                    <h6>Enlaces Rápidos</h6>
                    <ul class="list-unstyled">
                        <li><a href="cartelera.php" class="text-muted">Cartelera</a></li>
                        <li><a href="pages/sesiones.php" class="text-muted">Sesiones</a></li>
                        <li><a href="pages/ofertas.php" class="text-muted">Ofertas</a></li>
                        <li><a href="pages/contacto.php" class="text-muted">Contacto</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-6 mb-4">
                    <h6>Información</h6>
                    <ul class="list-unstyled">
                        <li><a href="#" class="text-muted">Sobre Nosotros</a></li>
                        <li><a href="#" class="text-muted">Términos y Condiciones</a></li>
                        <li><a href="#" class="text-muted">Política de Privacidad</a></li>
                        <li><a href="#" class="text-muted">Preguntas Frecuentes</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 mb-4">
                    <h6>Administración</h6>
                    <ul class="list-unstyled">
                        <li><a href="login.php" class="text-muted" target="_blank">
                            <i class="fas fa-sign-in-alt me-2"></i>Acceso Administración
                        </a></li>
                        <li><a href="admin-dashboard.php" class="text-muted" target="_blank">
                            <i class="fas fa-tachometer-alt me-2"></i>Panel de Control
                        </a></li>
                    </ul>
                </div>
                <div class="col-lg-3 mb-4">
                    <h6></h6>Contacto</h6>
                    <div class="text-muted">
                        <p><i class="fas fa-map-marker-alt me-2"></i>Av. Principal 123, Madrid</p>
                        <p><i class="fas fa-phone me-2"></i>+34 91 555 0123</p>
                        <p><i class="fas fa-envelope me-2"></i>info@cine20.com</p>
                    </div>
                </div>
            </div>
            <hr class="my-4">
            <div class="row align-items-center">
                <div class="col-md-6 text-end">
                    <p class="mb-0 text-muted">&copy; 2024 Cine 2.0. Todos los derechos reservados.</p>
                </div>
                <div class="col-md-6 text-end">
                    <p class="mb-0 text-muted">
                        Desarrollado con ❤️ por el equipo de Cine 2.0
                        <span style="opacity: 0.3; font-size: 10px; cursor: pointer;" onclick="adminAccess()" title="Acceso administrativo alternativo">⚙️</span>
                    </p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
    <script>
        // Hero Movies Carousel
        document.addEventListener('DOMContentLoaded', function() {
            const slides = document.querySelectorAll('.hero-movie-slide');
            const dots = document.querySelectorAll('.hero-dot');
            let currentSlide = 0;
            
            function showSlide(index) {
                // Hide all slides
                slides.forEach(slide => slide.classList.remove('active'));
                dots.forEach(dot => dot.classList.remove('active'));
                
                // Show current slide
                if (slides[index]) {
                    slides[index].classList.add('active');
                    dots[index].classList.add('active');
                }
            }
            
            function nextSlide() {
                currentSlide = (currentSlide + 1) % slides.length;
                showSlide(currentSlide);
            }
            
            // Comenzar inmediatamente el carrusel
            if (slides.length > 1) {
                // Avanzar al siguiente slide después del delay configurado
                setTimeout(nextSlide, <?= $banner_config['delay_inicio'] ?>);
                // Auto-advance carousel con velocidad configurada
                setInterval(nextSlide, <?= $banner_config['velocidad'] ?>);
            }
            
            // Handle dot clicks
            dots.forEach((dot, index) => {
                dot.addEventListener('click', () => {
                    currentSlide = index;
                    showSlide(currentSlide);
                });
            });
        });
        
        // Función para ir a la página de la película
        function irAPelicula(idPelicula) {
            if (idPelicula) {
                window.location.href = `pelicula.php?id=${idPelicula}`;
            }
        }
        
        // Función de acceso administrativo secreto
        function adminAccess() {
            const choice = prompt(`🔐 Portal de Administración - Selecciona opción:
            
1 - Panel Principal
2 - Añadir Películas  
3 - Modificar Películas

Introduce el número (1-3):`);
            
            switch(choice) {
                case '1':
                    window.open('admin/index.php', '_blank');
                    break;
                case '2':
                    window.open('admin/admin-añadir.php', '_blank');
                    break;
                case '3':
                    window.open('admin/admin-modificar.php', '_blank');
                    break;
                default:
                    if (choice !== null) {
                        alert('❌ Opción no válida');
                    }
            }
        }
    </script>
</body>
</html>
