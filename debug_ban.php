<?php
require_once 'config/database.php';

echo "<h2>Debug Tabla BAN</h2>";

// Verificar si existe la tabla ban
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'ban'");
    $tabla_existe = $stmt->fetch();
    
    if ($tabla_existe) {
        echo "✅ La tabla 'ban' existe<br><br>";
        
        // Mostrar estructura de la tabla
        echo "<h3>Estructura de la tabla:</h3>";
        $stmt = $pdo->query("DESCRIBE ban");
        $columnas = $stmt->fetchAll();
        
        echo "<table border='1'>";
        echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        foreach($columnas as $col) {
            echo "<tr>";
            echo "<td>{$col['Field']}</td>";
            echo "<td>{$col['Type']}</td>";
            echo "<td>{$col['Null']}</td>";
            echo "<td>{$col['Key']}</td>";
            echo "<td>{$col['Default']}</td>";
            echo "<td>{$col['Extra']}</td>";
            echo "</tr>";
        }
        echo "</table><br>";
        
        // Mostrar contenido de la tabla
        echo "<h3>Contenido de la tabla:</h3>";
        $stmt = $pdo->query("SELECT * FROM ban ORDER BY id");
        $registros = $stmt->fetchAll();
        
        echo "Total de registros: " . count($registros) . "<br><br>";
        
        if (!empty($registros)) {
            echo "<table border='1'>";
            // Cabeceras dinámicas
            echo "<tr>";
            foreach(array_keys($registros[0]) as $campo) {
                echo "<th>{$campo}</th>";
            }
            echo "</tr>";
            
            // Datos
            foreach($registros as $registro) {
                echo "<tr>";
                foreach($registro as $valor) {
                    echo "<td>" . htmlspecialchars($valor) . "</td>";
                }
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "❌ No hay registros en la tabla ban<br>";
        }
        
    } else {
        echo "❌ La tabla 'ban' no existe<br>";
        
        // Mostrar todas las tablas disponibles
        echo "<h3>Tablas disponibles:</h3>";
        $stmt = $pdo->query("SHOW TABLES");
        $tablas = $stmt->fetchAll();
        
        foreach($tablas as $tabla) {
            echo "- " . array_values($tabla)[0] . "<br>";
        }
    }
    
} catch(PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
