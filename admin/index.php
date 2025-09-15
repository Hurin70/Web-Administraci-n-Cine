<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🔐 Portal de Administración - Cine 2.0</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .admin-portal {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.2);
            overflow: hidden;
        }
        .admin-header {
            background: linear-gradient(45deg, #ff6b6b, #ee5a24);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        .admin-card {
            transition: all 0.3s ease;
            border: none;
            border-radius: 15px;
            height: 100%;
            cursor: pointer;
        }
        .admin-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }
        .admin-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 2rem;
            color: white;
        }
        .add-icon { background: linear-gradient(45deg, #11998e, #38ef7d); }
        .edit-icon { background: linear-gradient(45deg, #667eea, #764ba2); }
        .home-icon { background: linear-gradient(45deg, #ff9a56, #ff6b6b); }
        .warning-text {
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.3);
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 2rem;
        }
        .floating-shapes {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: -1;
        }
        .shape {
            position: absolute;
            opacity: 0.1;
            animation: float 6s ease-in-out infinite;
        }
        .shape1 { top: 10%; left: 10%; animation-delay: 0s; }
        .shape2 { top: 20%; right: 10%; animation-delay: 2s; }
        .shape3 { bottom: 10%; left: 20%; animation-delay: 4s; }
        .shape4 { bottom: 20%; right: 20%; animation-delay: 1s; }
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }
    </style>
</head>
<body>
    <!-- Formas flotantes de fondo -->
    <div class="floating-shapes">
        <div class="shape shape1">
            <i class="fas fa-film fa-4x"></i>
        </div>
        <div class="shape shape2">
            <i class="fas fa-cog fa-3x"></i>
        </div>
        <div class="shape shape3">
            <i class="fas fa-star fa-5x"></i>
        </div>
        <div class="shape shape4">
            <i class="fas fa-ticket-alt fa-4x"></i>
        </div>
    </div>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="admin-portal">
                    <!-- Header -->
                    <div class="admin-header">
                        <h1 class="mb-3">
                            <i class="fas fa-crown me-3"></i>Portal de Administración
                        </h1>
                        <p class="mb-0 opacity-75">Cine 2.0 - Gestión Avanzada de Cartelera</p>
                        <div class="mt-3">
                            <span class="badge bg-light text-dark px-3 py-2">
                                <i class="fas fa-calendar me-1"></i><?= date('d/m/Y H:i') ?>
                            </span>
                        </div>
                    </div>

                    <!-- Contenido -->
                    <div class="p-5">
                        <!-- Advertencia de acceso -->
                        <div class="warning-text">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-shield-alt fa-2x text-warning me-3"></i>
                                <div>
                                    <h5 class="mb-1 text-warning">⚠️ Área Restringida</h5>
                                    <p class="mb-0 text-muted">Este portal está destinado únicamente a administradores autorizados. El acceso no autorizado está prohibido.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Opciones de administración -->
                        <div class="row g-4">
                            <!-- Añadir Películas -->
                            <div class="col-md-6">
                                <div class="card admin-card" onclick="window.location.href='admin-añadir.php'">
                                    <div class="card-body text-center p-4">
                                        <div class="admin-icon add-icon">
                                            <i class="fas fa-plus-circle"></i>
                                        </div>
                                        <h4 class="card-title text-success mb-3">Añadir Películas</h4>
                                        <p class="card-text text-muted mb-4">
                                            Agrega nuevas películas a la cartelera con previsualización 
                                            de pósters, banners y todos los detalles necesarios.
                                        </p>
                                        <div class="features">
                                            <small class="text-muted d-block">
                                                <i class="fas fa-check text-success me-1"></i>Previsualización de imágenes
                                            </small>
                                            <small class="text-muted d-block">
                                                <i class="fas fa-check text-success me-1"></i>Formulario completo
                                            </small>
                                            <small class="text-muted d-block">
                                                <i class="fas fa-check text-success me-1"></i>Validación automática
                                            </small>
                                        </div>
                                        <div class="mt-4">
                                            <span class="btn btn-success btn-sm">
                                                <i class="fas fa-arrow-right me-1"></i>Acceder
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Modificar Películas -->
                            <div class="col-md-6">
                                <div class="card admin-card" onclick="window.location.href='admin-modificar.php'">
                                    <div class="card-body text-center p-4">
                                        <div class="admin-icon edit-icon">
                                            <i class="fas fa-edit"></i>
                                        </div>
                                        <h4 class="card-title text-primary mb-3">Modificar Películas</h4>
                                        <p class="card-text text-muted mb-4">
                                            Edita o elimina películas existentes. Gestión completa 
                                            con vista previa de cambios y estadísticas.
                                        </p>
                                        <div class="features">
                                            <small class="text-muted d-block">
                                                <i class="fas fa-check text-primary me-1"></i>Editor por pestañas
                                            </small>
                                            <small class="text-muted d-block">
                                                <i class="fas fa-check text-primary me-1"></i>Lista filtrable
                                            </small>
                                            <small class="text-muted d-block">
                                                <i class="fas fa-check text-primary me-1"></i>Eliminación segura
                                            </small>
                                        </div>
                                        <div class="mt-4">
                                            <span class="btn btn-primary btn-sm">
                                                <i class="fas fa-arrow-right me-1"></i>Acceder
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Estadísticas rápidas -->
                        <div class="row mt-5">
                            <div class="col">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h6 class="card-title">
                                            <i class="fas fa-chart-bar me-2 text-info"></i>Estado del Sistema
                                        </h6>
                                        <div class="row text-center">
                                            <?php
                                            try {
                                                require_once '../config/database.php';
                                                
                                                // Estadísticas rápidas
                                                $stmt = $pdo->query("SELECT 
                                                    COUNT(*) as total_peliculas,
                                                    COUNT(CASE WHEN activo = 'S' THEN 1 END) as activas,
                                                    COUNT(CASE WHEN destacada = 'S' THEN 1 END) as destacadas
                                                    FROM peliculas");
                                                $stats = $stmt->fetch();
                                                
                                                $stmt = $pdo->query("SELECT COUNT(*) as total_sesiones FROM sesiones WHERE fecha_sesion >= CURDATE()");
                                                $sesiones = $stmt->fetch();
                                                
                                                $stmt = $pdo->query("SELECT COUNT(*) as total_butacas FROM butacas");
                                                $butacas = $stmt->fetch();
                                            } catch(PDOException $e) {
                                                $stats = ['total_peliculas' => 0, 'activas' => 0, 'destacadas' => 0];
                                                $sesiones = ['total_sesiones' => 0];
                                                $butacas = ['total_butacas' => 0];
                                            }
                                            ?>
                                            <div class="col-3">
                                                <div class="stat-item">
                                                    <h4 class="text-primary mb-0"><?= $stats['total_peliculas'] ?></h4>
                                                    <small class="text-muted">Películas Total</small>
                                                </div>
                                            </div>
                                            <div class="col-3">
                                                <div class="stat-item">
                                                    <h4 class="text-success mb-0"><?= $stats['activas'] ?></h4>
                                                    <small class="text-muted">Activas</small>
                                                </div>
                                            </div>
                                            <div class="col-3">
                                                <div class="stat-item">
                                                    <h4 class="text-warning mb-0"><?= $stats['destacadas'] ?></h4>
                                                    <small class="text-muted">Destacadas</small>
                                                </div>
                                            </div>
                                            <div class="col-3">
                                                <div class="stat-item">
                                                    <h4 class="text-info mb-0"><?= $sesiones['total_sesiones'] ?></h4>
                                                    <small class="text-muted">Sesiones</small>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="mt-3 text-center">
                                            <small class="text-muted">
                                                <i class="fas fa-chair me-1"></i><?= number_format($butacas['total_butacas']) ?> butacas generadas automáticamente
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Volver al sitio -->
                        <div class="text-center mt-5">
                            <div class="card admin-card" onclick="window.location.href='../app.php'">
                                <div class="card-body p-4">
                                    <div class="admin-icon home-icon">
                                        <i class="fas fa-home"></i>
                                    </div>
                                    <h5 class="card-title text-danger mb-2">Volver al Cine</h5>
                                    <p class="card-text text-muted mb-0">
                                        Regresar al sitio web principal del cine
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Efectos de hover mejorados
        document.querySelectorAll('.admin-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-10px) scale(1.02)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });

        // Confirmación de acceso
        function confirmarAcceso(url, tipo) {
            if (confirm(`¿Seguro que quieres acceder al portal de ${tipo}?`)) {
                window.location.href = url;
            }
        }

        // Animación de entrada
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.admin-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(30px)';
                
                setTimeout(() => {
                    card.style.transition = 'all 0.6s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 200);
            });
        });
    </script>
</body>
</html>
