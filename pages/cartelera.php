<?php
session_start();
require_once '../config/database.php';

// Obtener todas las películas activas
try {
    $stmt = $pdo->query("SELECT * FROM peliculas WHERE activo = 'S' ORDER BY puntuacion DESC");
    $peliculas = $stmt->fetchAll();
} catch(PDOException $e) {
    $peliculas = [];
    $error = "Error al cargar cartelera: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cartelera - Cine 2.0</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .poster-link-pages {
            display: block;
            transition: transform 0.3s ease;
        }
        
        .poster-link-pages:hover {
            transform: scale(1.02);
        }
        
        .poster-img-pages {
            cursor: pointer;
            transition: filter 0.3s ease;
        }
        
        .poster-link-pages:hover .poster-img-pages {
            filter: brightness(1.1);
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="../app.php">
                <i class="fas fa-film me-2"></i>Cine 2.0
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
                        <a class="nav-link active" href="cartelera.php">Cartelera</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="sesiones.php">Sesiones</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="#"><i class="fas fa-user me-1"></i>Mi Cuenta</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Header de Cartelera -->
    <section class="py-5 mt-5 bg-gradient text-white">
        <div class="container">
            <div class="row justify-content-center text-center">
                <div class="col-lg-8">
                    <h1 class="display-4 fw-bold mb-3">
                        <i class="fas fa-film me-3"></i>Cartelera Completa
                    </h1>
                    <p class="lead">Todas nuestras películas disponibles</p>
                    <p class="mb-0">Descubre las mejores historias en pantalla grande</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Cartelera Completa -->
    <section class="py-5">
        <div class="container">
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i><?= $error ?>
                </div>
            <?php endif; ?>

            <?php if (empty($peliculas)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-film fa-3x text-muted mb-3"></i>
                    <h3 class="text-muted">No hay películas disponibles</h3>
                    <p class="text-muted">Vuelve pronto para ver nuestras próximas funciones</p>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach($peliculas as $pelicula): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                        <div class="card movie-card h-100 shadow-sm">
                            <div class="position-relative">
                                <a href="pelicula.php?id=<?= $pelicula['id_pelicula'] ?>" class="poster-link-pages">
                                    <img src="../uploads/posters/<?= $pelicula['poster_url'] ?: 'no-poster.jpg' ?>" 
                                         class="card-img-top poster-img-pages" alt="<?= htmlspecialchars($pelicula['titulo']) ?>"
                                         style="height: 350px; object-fit: cover;"
                                         onerror="this.src='../assets/images/no-poster.svg'">
                                </a>
                                <div class="movie-overlay">
                                    <div class="movie-actions">
                                        <a href="pelicula.php?id=<?= $pelicula['id_pelicula'] ?>" 
                                           class="btn btn-warning btn-sm">
                                            <i class="fas fa-info-circle me-1"></i>Detalles
                                        </a>
                                        <a href="reservar.php?pelicula=<?= $pelicula['id_pelicula'] ?>" 
                                           class="btn btn-success btn-sm">
                                            <i class="fas fa-ticket-alt me-1"></i>Reservar
                                        </a>
                                    </div>
                                </div>
                                <?php if($pelicula['puntuacion'] >= 8.0): ?>
                                <span class="badge bg-warning position-absolute top-0 start-0 m-2">
                                    <i class="fas fa-star me-1"></i>Top
                                </span>
                                <?php endif; ?>
                            </div>
                            <div class="card-body">
                                <h6 class="card-title"><?= htmlspecialchars($pelicula['titulo']) ?></h6>
                                <p class="card-text text-muted small">
                                    <i class="fas fa-clock me-1"></i><?= $pelicula['duracion_minutos'] ?> min
                                    <span class="ms-2">
                                        <i class="fas fa-tag me-1"></i><?= htmlspecialchars($pelicula['clasificacion']) ?>
                                    </span>
                                </p>
                                <p class="card-text small"><?= substr($pelicula['sinopsis'], 0, 80) ?>...</p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="rating small">
                                        <i class="fas fa-star text-warning"></i>
                                        <span class="ms-1"><?= $pelicula['puntuacion'] ?></span>
                                    </div>
                                    <span class="text-success fw-bold small">
                                        €<?= number_format($pelicula['precio_entrada'], 2) ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5><i class="fas fa-film me-2"></i>Cine 2.0</h5>
                    <p class="mb-0">Tu experiencia cinematográfica de nueva generación</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="../admin/index.php" class="text-white text-decoration-none opacity-50">
                        <i class="fas fa-cog"></i>
                    </a>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/script.js"></script>
</body>
</html>
