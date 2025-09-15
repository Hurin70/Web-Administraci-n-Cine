<?php
require_once 'config/database.php';

echo "<h2>Debug Banner System</h2>";

// 1. Verificar configuración del banner
echo "<h3>1. Configuración del Banner</h3>";
try {
    $stmt = $pdo->query("SELECT * FROM banner_config LIMIT 1");
    $banner_config = $stmt->fetch();
    
    if ($banner_config) {
        echo "<pre>";
        print_r($banner_config);
        echo "</pre>";
    } else {
        echo "❌ No hay configuración de banner en la base de datos.<br>";
        echo "✅ Se usará configuración predeterminada: activo = true<br>";
    }
} catch(PDOException $e) {
    echo "❌ Error al obtener configuración: " . $e->getMessage() . "<br>";
}

// 2. Verificar imágenes en banner_imagenes
echo "<h3>2. Imágenes en banner_imagenes tabla</h3>";
try {
    $stmt = $pdo->query("SELECT * FROM banner_imagenes ORDER BY orden, id");
    $imagenes_db = $stmt->fetchAll();
    
    echo "Total de imágenes en DB: " . count($imagenes_db) . "<br>";
    if (!empty($imagenes_db)) {
        echo "<table border='1'>";
        echo "<tr><th>ID</th><th>Ruta</th><th>Activo</th><th>Orden</th><th>ID Película</th></tr>";
        foreach($imagenes_db as $img) {
            echo "<tr>";
            echo "<td>{$img['id']}</td>";
            echo "<td>{$img['ruta_imagen']}</td>";
            echo "<td>" . ($img['activo'] ? 'SÍ' : 'NO') . "</td>";
            echo "<td>{$img['orden']}</td>";
            echo "<td>{$img['id_pelicula']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "❌ No hay imágenes en la tabla banner_imagenes<br>";
    }
} catch(PDOException $e) {
    echo "❌ Error al obtener imágenes de DB: " . $e->getMessage() . "<br>";
}

// 3. Verificar archivos en directorio
echo "<h3>3. Archivos en directorio assets/img/banner/</h3>";
$banner_dir = 'assets/img/banner/';
if (is_dir($banner_dir)) {
    $files = array_filter(scandir($banner_dir), function($file) {
        return in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp']);
    });
    
    echo "Total de archivos de imagen: " . count($files) . "<br>";
    if (!empty($files)) {
        echo "<ul>";
        foreach($files as $file) {
            echo "<li>{$file}</li>";
        }
        echo "</ul>";
    }
} else {
    echo "❌ El directorio {$banner_dir} no existe<br>";
}

// 4. Simular la consulta del banner
echo "<h3>4. Consulta de Banner Actual</h3>";
try {
    // Configuración del banner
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
    
    echo "Banner activo: " . ($banner_config['activo'] ? 'SÍ' : 'NO') . "<br>";
    echo "Número de imágenes: " . $banner_config['numero_imagenes'] . "<br>";
    
    // Imágenes del banner
    $banner_imagenes = $pdo->query("
        SELECT bi.*, 
               COALESCE(p.titulo, 'Imagen del banner') as titulo, 
               p.id_pelicula,
               p.genero,
               p.duracion_minutos,
               p.requisitos_edad,
               p.puntuacion
        FROM banner_imagenes bi 
        LEFT JOIN peliculas p ON bi.id_pelicula = p.id_pelicula 
        WHERE bi.activo = TRUE 
        ORDER BY bi.orden, bi.id 
        LIMIT " . (int)$banner_config['numero_imagenes']
    )->fetchAll();
    
    echo "Imágenes activas encontradas: " . count($banner_imagenes) . "<br>";
    
    if (empty($banner_imagenes)) {
        echo "❌ No hay imágenes activas, intentando cargar desde directorio...<br>";
        
        // Código del sistema de directorio
        $banner_dir = 'assets/img/banner/';
        $temp_banner = [];
        
        if (is_dir($banner_dir)) {
            $files = array_filter(scandir($banner_dir), function($file) {
                return in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp']);
            });
            
            foreach($files as $file) {
                $temp_banner[] = [
                    'ruta_imagen' => $banner_dir . $file,
                    'titulo' => 'Imagen del banner',
                    'id_pelicula' => null
                ];
                
                if (count($temp_banner) >= $banner_config['numero_imagenes']) break;
            }
        }
        
        echo "Imágenes cargadas desde directorio: " . count($temp_banner) . "<br>";
        $banner_imagenes = $temp_banner;
    }
    
    echo "<br><strong>Condición final para mostrar banner:</strong><br>";
    echo "banner_config['activo']: " . ($banner_config['activo'] ? 'true' : 'false') . "<br>";
    echo "!empty(banner_imagenes): " . (!empty($banner_imagenes) ? 'true' : 'false') . "<br>";
    echo "<strong>Mostrar banner: " . ($banner_config['activo'] && !empty($banner_imagenes) ? '✅ SÍ' : '❌ NO') . "</strong><br>";
    
} catch(PDOException $e) {
    echo "❌ Error en consulta: " . $e->getMessage();
}
?>
