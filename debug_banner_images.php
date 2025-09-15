<?php
require_once 'config/database.php';

echo "<h2>Debug Banner URLs y Imágenes</h2>";

try {
    // 1. Verificar qué URLs están configuradas
    echo "<h3>1. URLs de banner configuradas:</h3>";
    $stmt = $pdo->query("SELECT id_pelicula, titulo, banner_url FROM peliculas WHERE banner_url IS NOT NULL AND banner_url != ''");
    $peliculas_con_banner = $stmt->fetchAll();
    
    if (!empty($peliculas_con_banner)) {
        echo "<table border='1'>";
        echo "<tr><th>ID</th><th>Título</th><th>Banner URL</th><th>Estado</th></tr>";
        foreach($peliculas_con_banner as $pelicula) {
            echo "<tr>";
            echo "<td>{$pelicula['id_pelicula']}</td>";
            echo "<td>{$pelicula['titulo']}</td>";
            echo "<td>{$pelicula['banner_url']}</td>";
            
            // Verificar si la URL existe
            if (filter_var($pelicula['banner_url'], FILTER_VALIDATE_URL)) {
                echo "<td>✅ URL válida</td>";
            } else {
                // Puede ser una ruta local
                $ruta_local = $pelicula['banner_url'];
                if (file_exists($ruta_local)) {
                    echo "<td>✅ Archivo local existe</td>";
                } else {
                    echo "<td>❌ Archivo no encontrado</td>";
                }
            }
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "⚠️ No hay películas con banner_url configurado<br>";
    }
    
    echo "<hr>";
    
    // 2. Buscar archivos de banner disponibles
    echo "<h3>2. Archivos de banner disponibles:</h3>";
    $directorios_banner = [
        'uploads/banners/',
        'assets/img/banner/',
        'assets/img/banners/',
        'img/banners/',
        'images/banners/'
    ];
    
    $archivos_encontrados = [];
    foreach($directorios_banner as $dir) {
        if (is_dir($dir)) {
            echo "📁 Directorio encontrado: <strong>$dir</strong><br>";
            $files = scandir($dir);
            foreach ($files as $file) {
                if (in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp']) && 
                    $file !== '.' && $file !== '..') {
                    $archivos_encontrados[] = $dir . $file;
                    echo "🖼️ {$dir}{$file}<br>";
                }
            }
        } else {
            echo "❌ Directorio no existe: $dir<br>";
        }
    }
    
    if (empty($archivos_encontrados)) {
        echo "<br>⚠️ No se encontraron archivos de imagen en los directorios comunes.<br>";
        echo "Vamos a crear el directorio y agregar URLs de ejemplo...<br>";
        
        // Crear directorio si no existe
        $dir_banner = 'uploads/banners/';
        if (!is_dir($dir_banner)) {
            mkdir($dir_banner, 0777, true);
            echo "✅ Directorio $dir_banner creado<br>";
        }
        
        // Agregar URLs de ejemplo desde TMDB
        $urls_ejemplo = [
            "https://image.tmdb.org/t/p/original/xOMo8BRK7PfcJv9JCXyiHKHGljo.jpg", // Avatar
            "https://image.tmdb.org/t/p/original/s16H6tpK2utvwDtzZ8Qy4qm5Emw.jpg", // Spider-Man
            "https://image.tmdb.org/t/p/original/qmDpIHrmpJINaRKAfWQfftjCdyi.jpg", // Avengers
            "https://image.tmdb.org/t/p/original/7WsyChQLEftFiDOVTGkv3hFpyyt.jpg", // Inception
            "https://image.tmdb.org/t/p/original/uozb2VeD87YmhoUP1RrGWfzuCrr.jpg"  // The Matrix
        ];
        
        // Asignar URLs a las primeras películas
        $stmt = $pdo->query("SELECT id_pelicula, titulo FROM peliculas ORDER BY id_pelicula LIMIT 5");
        $primeras_peliculas = $stmt->fetchAll();
        
        echo "<h4>Configurando URLs de ejemplo:</h4>";
        foreach($primeras_peliculas as $index => $pelicula) {
            if (isset($urls_ejemplo[$index])) {
                $stmt = $pdo->prepare("UPDATE peliculas SET banner_url = ? WHERE id_pelicula = ?");
                $stmt->execute([$urls_ejemplo[$index], $pelicula['id_pelicula']]);
                echo "✅ {$pelicula['titulo']} -> {$urls_ejemplo[$index]}<br>";
            }
        }
    }
    
    echo "<hr>";
    
    // 3. Probar las URLs configuradas
    echo "<h3>3. Prueba de URLs configuradas:</h3>";
    $stmt = $pdo->query("SELECT id_pelicula, titulo, banner_url FROM peliculas WHERE banner_url IS NOT NULL AND banner_url != '' LIMIT 3");
    $test_peliculas = $stmt->fetchAll();
    
    foreach($test_peliculas as $pelicula) {
        echo "<div style='border: 1px solid #ccc; margin: 10px; padding: 10px;'>";
        echo "<h4>{$pelicula['titulo']}</h4>";
        echo "<p>URL: {$pelicula['banner_url']}</p>";
        echo "<img src='{$pelicula['banner_url']}' style='max-width: 300px; height: 150px; object-fit: cover;' onerror='this.style.display=\"none\"; this.nextSibling.style.display=\"block\";'>";
        echo "<div style='display: none; color: red;'>❌ Error al cargar imagen</div>";
        echo "</div>";
    }
    
} catch(PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
