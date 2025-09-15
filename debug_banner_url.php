<?php
require_once 'config/database.php';

echo "<h2>Debug Banner con banner_url</h2>";

// Verificar si existe la columna banner_url
try {
    $stmt = $pdo->query("DESCRIBE peliculas");
    $columnas = $stmt->fetchAll();
    
    $banner_url_existe = false;
    foreach($columnas as $col) {
        if ($col['Field'] == 'banner_url') {
            $banner_url_existe = true;
            echo "✅ La columna 'banner_url' existe en la tabla peliculas<br>";
            echo "Tipo: {$col['Type']}<br>";
            echo "Null: {$col['Null']}<br><br>";
            break;
        }
    }
    
    if (!$banner_url_existe) {
        echo "❌ La columna 'banner_url' NO existe en la tabla peliculas<br>";
        echo "<h3>Columnas disponibles:</h3>";
        foreach($columnas as $col) {
            echo "- {$col['Field']} ({$col['Type']})<br>";
        }
    } else {
        // Mostrar películas con banner_url
        echo "<h3>Películas con banner_url:</h3>";
        $stmt = $pdo->query("
            SELECT id_pelicula, titulo, banner_url 
            FROM peliculas 
            WHERE banner_url IS NOT NULL AND banner_url != ''
            ORDER BY id_pelicula
        ");
        $peliculas_con_banner = $stmt->fetchAll();
        
        echo "Total de películas con banner: " . count($peliculas_con_banner) . "<br><br>";
        
        if (!empty($peliculas_con_banner)) {
            echo "<table border='1'>";
            echo "<tr><th>ID</th><th>Título</th><th>Banner URL</th></tr>";
            foreach($peliculas_con_banner as $pelicula) {
                echo "<tr>";
                echo "<td>{$pelicula['id_pelicula']}</td>";
                echo "<td>{$pelicula['titulo']}</td>";
                echo "<td>{$pelicula['banner_url']}</td>";
                echo "</tr>";
            }
            echo "</table><br>";
        } else {
            echo "❌ No hay películas con banner_url configurado<br>";
        }
        
        // Simular la consulta del banner
        echo "<h3>Consulta del Banner:</h3>";
        $banner_config = ['numero_imagenes' => 5];
        
        $banner_imagenes = $pdo->query("
            SELECT p.id_pelicula,
                   p.titulo,
                   p.genero,
                   p.duracion_minutos,
                   p.requisitos_edad,
                   p.puntuacion,
                   p.banner_url as ruta_imagen
            FROM peliculas p 
            WHERE p.banner_url IS NOT NULL 
            AND p.banner_url != '' 
            ORDER BY p.id_pelicula 
            LIMIT " . (int)$banner_config['numero_imagenes']
        )->fetchAll();
        
        echo "Imágenes para el banner: " . count($banner_imagenes) . "<br><br>";
        
        if (!empty($banner_imagenes)) {
            echo "<table border='1'>";
            echo "<tr><th>ID</th><th>Título</th><th>Género</th><th>Duración</th><th>Edad</th><th>Puntuación</th><th>Banner URL</th></tr>";
            foreach($banner_imagenes as $img) {
                echo "<tr>";
                echo "<td>{$img['id_pelicula']}</td>";
                echo "<td>{$img['titulo']}</td>";
                echo "<td>{$img['genero']}</td>";
                echo "<td>{$img['duracion_minutos']} min</td>";
                echo "<td>{$img['requisitos_edad']}</td>";
                echo "<td>{$img['puntuacion']}</td>";
                echo "<td>{$img['ruta_imagen']}</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
    }
    
} catch(PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
