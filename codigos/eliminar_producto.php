<?php
/**
 * ====================================================================
 * ARCHIVO: eliminar_producto.php
 * OBJETIVO: Dar de baja un producto del inventario mediante BAJA LÓGICA
 *           (stock = -1), igual que en el proyecto VB6. El producto deja
 *           de verse en Caja e Inventario, conserva su historial de
 *           ventas y puede reinsertarse desde 'Productos Eliminados'.
 * ACCESO: Roles 'almacen' y 'admin'.
 * ====================================================================
 */

session_start();
require_once 'conexion.php';

// ====================================================================
// CONTROL DE ACCESO / SEGURIDAD:
// Solo permite ejecutar la eliminación a roles autorizados.
// ====================================================================
if (!isset($_SESSION['rol']) || ($_SESSION['rol'] !== 'almacen' && $_SESSION['rol'] !== 'admin')) {
    header("Location: login.php");
    exit();
}

// Validar que se haya enviado el parámetro ID por GET
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // ================================================================
    // BAJA LÓGICA: se marca el stock en -1 para ocultarlo del catálogo
    // activo sin romper los tickets y cierres de caja ya emitidos.
    // ================================================================
    $stmt = $conn->prepare("UPDATE producto SET stock = -1 WHERE id_producto = ? AND stock >= 0");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $afectados = $stmt->affected_rows;
    $stmt->close();

    if ($afectados > 0) {
        header("Location: productos.php?msg=" . urlencode("Producto enviado a 'Productos Eliminados'."));
    } else {
        header("Location: productos.php?err=" . urlencode("Producto no encontrado o ya eliminado."));
    }
    exit();
} else {
    // Si no se proporcionó un ID válido, redirigir al listado
    header("Location: productos.php");
    exit();
}
?>
