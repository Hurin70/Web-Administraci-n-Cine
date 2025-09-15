<?php
require_once 'config/database.php';

echo "<h2>Debug Completo del Banner</h2>";

// 1. Verificar si existe la columna banner_url
echo "<h3>1. Verificar estructura de tabla peliculas</h3>";
try {
    $stmt = $pdo->query("DESCRIBE peliculas");
    $columnas = $stmt->fetchAll();
    
    $banner_url_existe = false;
    echo "<table border='1'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Default</th></tr>";
    foreach($columnas as $col) {
        echo "<tr>";
        echo "<td>{$col['Field']}</td>";
        echo "<td>{$col['Type']}</td>";
        echo "<td>{$col['Null']}</td>";
        echo "<td>{$col['Default']}</td>";
        echo "</tr>";
        
        if ($col['Field'] == 'banner_url') {
            $banner_url_existe = true;
        }
    }
    echo "</table>";
    
    if (!$banner_url_existe) {
        echo "<br><strong style='color: red;'>❌ La columna 'banner_url' NO EXISTE en la tabla peliculas!</strong><br>";
        echo "Necesitamos crearla...<br>";
        
        // Crear la columna
        try {
            $pdo->exec("ALTER TABLE peliculas ADD COLUMN banner_url VARCHAR(500) NULL");
            echo "✅ Columna 'banner_url' creada exitosamente!<br>";
        } catch (Exception $e) {
            echo "❌ Error al crear columna: " . $e->getMessage() . "<br>";
        }
    } else {
        echo "<br>✅ La columna 'banner_url' SÍ existe.<br>";
    }
    
} catch(PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}

echo "<hr>";

// 2. Verificar configuración del banner
echo "<h3>2. Configuración del Banner</h3>";
try {
    $stmt = $pdo->query("SELECT * FROM banner_config LIMIT 1");
    $banner_config = $stmt->fetch();
    
    if (!$banner_config) {
        $banner_config = [
            'velocidad' => 3000,
            'delay_inicio' => 0,
            'numero_imagenes' => 5,
            'activo' => true
        ];
        echo "Usando configuración predeterminada<br>";
    }
    
    echo "Banner activo: <strong>" . ($banner_config['activo'] ? 'SÍ' : 'NO') . "</strong><br>";
    echo "Número de imágenes: <strong>" . $banner_config['numero_imagenes'] . "</strong><br>";
    
} catch(PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}

echo "<hr>";

// 3. Verificar datos de banner_url
echo "<h3>3. Películas con banner_url</h3>";
try {
    // Todas las películas
    $stmt = $pdo->query("SELECT id_pelicula, titulo, banner_url FROM peliculas ORDER BY id_pelicula");
    $todas_peliculas = $stmt->fetchAll();
    
    echo "Total de películas: " . count($todas_peliculas) . "<br>";
    
    // Películas con banner_url
    $stmt = $pdo->query("SELECT id_pelicula, titulo, banner_url FROM peliculas WHERE banner_url IS NOT NULL AND banner_url != '' ORDER BY id_pelicula");
    $con_banner = $stmt->fetchAll();
    
    echo "Películas con banner_url: " . count($con_banner) . "<br><br>";
    
    if (count($con_banner) > 0) {
        echo "<table border='1'>";
        echo "<tr><th>ID</th><th>Título</th><th>Banner URL</th></tr>";
        foreach($con_banner as $pelicula) {
            echo "<tr>";
            echo "<td>{$pelicula['id_pelicula']}</td>";
            echo "<td>{$pelicula['titulo']}</td>";
            echo "<td>{$pelicula['banner_url']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<strong style='color: orange;'>⚠️ No hay películas con banner_url configurado.</strong><br>";
        echo "Para probar, vamos a agregar una URL de ejemplo...<br>";
        
        // Agregar una URL de ejemplo a la primera película
        if (count($todas_peliculas) > 0) {
            $primera_pelicula = $todas_peliculas[0];
            $url_ejemplo = "https://image.tmdb.org/t/p/original/sample.jpg";
            
            try {
                $stmt = $pdo->prepare("UPDATE peliculas SET banner_url = ? WHERE id_pelicula = ?");
                $stmt->execute([$url_ejemplo, $primera_pelicula['id_pelicula']]);
                echo "✅ URL de ejemplo agregada a la película: {$primera_pelicula['titulo']}<br>";
            } catch (Exception $e) {
                echo "❌ Error al agregar URL: " . $e->getMessage() . "<br>";
            }
        }
    }
    
} catch(PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}

echo "<hr>";

// 4. Simular la consulta del banner (exacta de app.php)
echo "<h3>4. Consulta del Banner (simulación de app.php)</h3>";
try {
    $banner_config = $pdo->query("SELECT * FROM banner_config LIMIT 1")->fetch();
    if (!$banner_config) {
        $banner_config = ['numero_imagenes' => 5, 'activo' => true];
    }
    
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
    
    echo "Resultado de la consulta:<br>";
    echo "banner_config['activo']: " . ($banner_config['activo'] ? 'true' : 'false') . "<br>";
    echo "count(banner_imagenes): " . count($banner_imagenes) . "<br>";
    echo "Condición para mostrar banner: " . ($banner_config['activo'] && !empty($banner_imagenes) ? '✅ VERDADERO' : '❌ FALSO') . "<br><br>";
    
    if (!empty($banner_imagenes)) {
        echo "<strong>Imágenes que se mostrarían en el banner:</strong><br>";
        echo "<table border='1'>";
        echo "<tr><th>ID</th><th>Título</th><th>URL</th></tr>";
        foreach($banner_imagenes as $img) {
            echo "<tr>";
            echo "<td>{$img['id_pelicula']}</td>";
            echo "<td>{$img['titulo']}</td>";
            echo "<td>{$img['ruta_imagen']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch(PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
