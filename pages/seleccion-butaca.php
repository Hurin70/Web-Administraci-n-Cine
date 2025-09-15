<?php
// Página de selección de butaca con mapa
require_once '../config/config.php';
require_once '../config/constants.php';
$page_title = 'Seleccionar Asientos';
include '../includes/header.php';
?>

<main class="seat-selection-page">
    <div class="container">
        <h1>Seleccionar Asientos</h1>
        <div class="cinema-layout">
            <div class="screen">PANTALLA</div>
            <div class="seats-map" id="seatsMap">
                <!-- Aquí irá el mapa de butacas -->
            </div>
            <div class="seat-legend">
                <div class="legend-item">
                    <span class="seat available"></span>
                    <span>Disponible</span>
                </div>
                <div class="legend-item">
                    <span class="seat selected"></span>
                    <span>Seleccionado</span>
                </div>
                <div class="legend-item">
                    <span class="seat occupied"></span>
                    <span>Ocupado</span>
                </div>
            </div>
        </div>
    </div>
</main>

<script src="<?php echo SITE_URL; ?>/assets/js/seat-selection.js"></script>
<?php include '../includes/footer.php'; ?>
