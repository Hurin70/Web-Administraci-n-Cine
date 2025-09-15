<?php
require_once 'config/database.php';

echo "<h2>Agregar control de banner activo</h2>";

try {
    // Verificar si la columna banner_activo ya existe
    $stmt = $pdo->query("DESCRIBE peliculas");
    $columnas = $stmt->fetchAll();
    
    $banner_activo_existe = false;
    foreach($columnas as $col) {
        if ($col['Field'] == 'banner_activo') {
            $banner_activo_existe = true;
            break;
        }
    }
    
    if (!$banner_activo_existe) {
        echo "➕ Agregando columna banner_activo...<br>";
        $pdo->exec("ALTER TABLE peliculas ADD COLUMN banner_activo BOOLEAN DEFAULT TRUE");
        echo "✅ Columna banner_activo agregada exitosamente<br>";
        
        // Activar por defecto las películas que ya tienen banner_url
        $pdo->exec("UPDATE peliculas SET banner_activo = TRUE WHERE banner_url IS NOT NULL AND banner_url != ''");
        echo "✅ Películas con banner_url activadas por defecto<br>";
    } else {
        echo "✅ La columna banner_activo ya existe<br>";
    }
    
    // Mostrar el resultado
    echo "<h3>Estado actual:</h3>";
    $stmt = $pdo->query("SELECT id_pelicula, titulo, banner_url, banner_activo FROM peliculas WHERE banner_url IS NOT NULL AND banner_url != ''");
    $peliculas = $stmt->fetchAll();
    
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Título</th><th>Banner URL</th><th>Banner Activo</th></tr>";
    foreach($peliculas as $pelicula) {
        echo "<tr>";
        echo "<td>{$pelicula['id_pelicula']}</td>";
        echo "<td>{$pelicula['titulo']}</td>";
        echo "<td>{$pelicula['banner_url']}</td>";
        echo "<td>" . ($pelicula['banner_activo'] ? '✅ SÍ' : '❌ NO') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<br><p style='color: green;'>🎉 ¡Sistema de control de banner listo!</p>";
    
} catch(PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
