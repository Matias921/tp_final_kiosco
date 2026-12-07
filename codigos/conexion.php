<?php
/**
 * ====================================================================
 * ARCHIVO: conexion.php
 * OBJETIVO: Establecer y configurar la conexión con la base de datos
 *           MySQL (compatible con XAMPP local y hostings remotos).
 *           Toda la estructura y datos se importan desde db_tp_final_kiosco.sql.
 * ====================================================================
 */

// Parámetros de conexión a la base de datos
// (Al subir al host remoto, cambiá solo estos 4 valores por los de tu panel)
$servidor   = "localhost";           // Servidor de base de datos
$usuario    = "root";                // Usuario de MySQL
$password   = "Matias.2007";         // Contraseña de MySQL
$base_datos = "db_tp_final_kiosco";  // Nombre de la base de datos

// Creación de la instancia de conexión capturando excepciones de PHP 8+
try {
    $conn = new mysqli($servidor, $usuario, $password, $base_datos);
    $conn->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    die("Error de conexión a la base de datos: " . htmlspecialchars($e->getMessage()));
}

if ($conn->connect_error) {
    die("Error de conexión a la base de datos: " . htmlspecialchars($conn->connect_error));
}
?>
