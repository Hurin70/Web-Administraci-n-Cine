<?php
// Página de detalle de película
require_once '../config/config.php';
require_once '../config/constants.php';
$page_title = 'Detalle de Película';
include '../includes/header.php';
?>

<main class="movie-detail-page">
    <div class="container">
        <div class="movie-detail">
            <!-- Aquí irá el detalle de la película -->
        </div>
    </div>
</main>

<script src="<?php echo SITE_URL; ?>/assets/js/movie-detail.js"></script>
<?php include '../includes/footer.php'; ?>
