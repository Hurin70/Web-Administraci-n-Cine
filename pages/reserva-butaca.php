<?php
// Página de reserva de butaca
require_once '../config/config.php';
require_once '../config/constants.php';
$page_title = 'Reservar Butacas';
include '../includes/header.php';
?>

<main class="booking-page">
    <div class="container">
        <h1>Reservar Butacas</h1>
        <div class="booking-form">
            <!-- Aquí irá el formulario de reserva -->
        </div>
    </div>
</main>

<script src="<?php echo SITE_URL; ?>/assets/js/booking.js"></script>
<?php include '../includes/footer.php'; ?>
