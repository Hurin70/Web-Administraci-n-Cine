<?php
require_once 'config/database.php';

echo "<h3>Debug: Verificando datos de películas y sesiones</h3>";

// Verificar películas activas
echo "<h4>Películas activas:</h4>";
$peliculas = $pdo->query("SELECT id_pelicula, titulo, activo FROM peliculas WHERE activo = 'S'")->fetchAll();
echo "<p>Total películas activas: " . count($peliculas) . "</p>";
foreach ($peliculas as $p) {
    echo "<li>ID: {$p['id_pelicula']} - {$p['titulo']}</li>";
}

// Verificar sesiones
echo "<h4>Sesiones disponibles:</h4>";
$sesiones = $pdo->query("SELECT s.id_sesion, s.id_pelicula, s.fecha_sesion, s.hora_inicio, s.estado_sesion, p.titulo 
                        FROM sesiones s 
                        JOIN peliculas p ON s.id_pelicula = p.id_pelicula 
                        ORDER BY s.fecha_sesion")->fetchAll();
echo "<p>Total sesiones: " . count($sesiones) . "</p>";
foreach ($sesiones as $s) {
    $estado = ($s['fecha_sesion'] >= date('Y-m-d')) ? 'FUTURO' : 'PASADO';
    echo "<li>ID: {$s['id_sesion']} - {$s['titulo']} - {$s['fecha_sesion']} {$s['hora_inicio']} - Estado: {$s['estado_sesion']} - $estado</li>";
}

// Verificar consulta problemática
echo "<h4>Consulta de cartelera:</h4>";
$cartelera = $pdo->query("
    SELECT p.id_pelicula, p.titulo, 
           COUNT(DISTINCT s.id_sesion) as total_sesiones,
           COUNT(DISTINCT sa.id_cine) as total_cines,
           MIN(s.fecha_sesion) as proxima_sesion
    FROM peliculas p
    LEFT JOIN sesiones s ON p.id_pelicula = s.id_pelicula 
        AND s.fecha_sesion >= CURDATE() 
        AND s.estado_sesion = 'PROGRAMADA'
    LEFT JOIN salas sa ON s.id_sala = sa.id_sala
    WHERE p.activo = 'S'
    GROUP BY p.id_pelicula
    ORDER BY p.destacada DESC, p.puntuacion DESC
")->fetchAll();

echo "<p>Resultados de cartelera: " . count($cartelera) . "</p>";
foreach ($cartelera as $c) {
    echo "<li>{$c['titulo']} - Sesiones: {$c['total_sesiones']} - Cines: {$c['total_cines']} - Próxima: {$c['proxima_sesion']}</li>";
}

echo "<h4>Fecha actual del servidor:</h4>";
echo "<p>Fecha MySQL CURDATE(): " . $pdo->query("SELECT CURDATE() as fecha")->fetch()['fecha'] . "</p>";
echo "<p>Fecha PHP: " . date('Y-m-d') . "</p>";
?>
