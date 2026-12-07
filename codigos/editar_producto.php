<?php
/**
 * ====================================================================
 * ARCHIVO: editar_producto.php
 * OBJETIVO: Formulario para modificar datos de un producto existente:
 *           nombre, código de barras, precio, stock actual, stock mínimo
 *           de alerta, categoría asignada y proveedor.
 * ACCESO: Roles 'almacen' y 'admin'.
 * ====================================================================
 */

session_start();
require_once 'conexion.php';

// ====================================================================
// CONTROL DE ACCESO / SEGURIDAD:
// Solo permite el ingreso a usuarios con rol 'almacen' o 'admin'.
// ====================================================================
if (!isset($_SESSION['rol']) || ($_SESSION['rol'] !== 'almacen' && $_SESSION['rol'] !== 'admin')) {
    header("Location: login.php");
    exit();
}

// Obtener el ID del producto desde el parámetro GET de la URL
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$error = '';

// ====================================================================
// PROCESAMIENTO: ACTUALIZAR DATOS DEL PRODUCTO (POST):
// ====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre       = trim($_POST['nombre']);
    $precio       = floatval($_POST['precio']);
    $stock        = intval($_POST['stock']);
    $stock_minimo = intval($_POST['stock_minimo'] ?? 5);
    $id_categoria = intval($_POST['id_categoria']);
    $id_proveedor = intval($_POST['id_proveedor']);
    $codigo_barra = trim($_POST['codigo_barra']);

    // Verificar que el código de barras no lo use otro producto
    $chk = $conn->prepare("SELECT COUNT(*) AS c FROM producto WHERE codigo_barra = ? AND id_producto <> ?");
    $chk->bind_param("si", $codigo_barra, $id);
    $chk->execute();
    $duplicado = intval($chk->get_result()->fetch_assoc()['c']) > 0;
    $chk->close();

    // Validaciones de negocio
    if ($precio <= 0) {
        $error = "El precio debe ser mayor a cero.";
    } elseif ($stock < 0) {
        $error = "El stock actual no puede ser negativo.";
    } elseif ($stock_minimo < 0) {
        $error = "El stock mínimo debe ser un número igual o mayor a cero.";
    } elseif (empty($nombre) || empty($codigo_barra) || $id_categoria <= 0 || $id_proveedor <= 0) {
        $error = "Todos los campos son obligatorios.";
    } elseif ($duplicado) {
        $error = "Ese código de barras ya está asignado a otro producto.";
    } else {
        // Ejecución de la sentencia UPDATE preparada
        try {
            $stmt = $conn->prepare("UPDATE producto SET nombre=?, precio=?, stock=?, stock_minimo=?, id_categoria=?, id_proveedor=?, codigo_barra=? WHERE id_producto=?");
            $stmt->bind_param("sdiiiisi", $nombre, $precio, $stock, $stock_minimo, $id_categoria, $id_proveedor, $codigo_barra, $id);
            $stmt->execute();
            $stmt->close();
            // Redirigir al inventario con mensaje de confirmación
            header("Location: productos.php?msg=" . urlencode("Producto actualizado con éxito."));
            exit();
        } catch (mysqli_sql_exception $e) {
            $error = "Error al actualizar: " . $e->getMessage();
        }
    }
}

// ====================================================================
// CONSULTA: CARGAR INFORMACIÓN ACTUAL DEL PRODUCTO A EDITAR:
// Solo productos activos (los eliminados se recuperan desde su pantalla).
// ====================================================================
$stmt = $conn->prepare("SELECT * FROM producto WHERE id_producto = ? AND stock >= 0");
$stmt->bind_param("i", $id);
$stmt->execute();
$prod = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Si no existe un producto activo con ese ID, redirigir con mensaje de error
if (!$prod) {
    header("Location: productos.php?err=" . urlencode("Producto no encontrado."));
    exit();
}

// Si hubo error de validación, mostrar en el formulario lo que escribió el usuario
if (!empty($error)) {
    $prod = array_merge($prod, [
        'nombre' => $nombre, 'codigo_barra' => $codigo_barra, 'precio' => $precio,
        'stock' => $stock, 'stock_minimo' => $stock_minimo,
        'id_categoria' => $id_categoria, 'id_proveedor' => $id_proveedor
    ]);
}

// Cargar opciones para los menús desplegables de Categorías y Proveedores
$categorias  = $conn->query("SELECT id_categoria, nombre FROM categoria ORDER BY nombre ASC");
$proveedores = $conn->query("SELECT id_proveedor, nombre_proveedor FROM proveedor ORDER BY nombre_proveedor ASC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Producto - Quiosco</title>
    <style>
        /* ==================================================================== */
        /* CONFIGURACIÓN GENERAL DEL CUERPO                                     */
        /* ==================================================================== */
        body { font-family: Arial, sans-serif; background: #f4f6f9; padding: 30px; display: flex; justify-content: center; }

        /* ==================================================================== */
        /* TARJETA DEL FORMULARIO CENTRAL                                       */
        /* ==================================================================== */
        .card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); width: 420px; }
        h2 { margin-top: 0; color: #2c3e50; }

        /* ==================================================================== */
        /* ETIQUETAS, CAMPOS Y DESPLEGABLES                                     */
        /* ==================================================================== */
        label { display: block; margin-bottom: 5px; font-weight: bold; color: #555; }
        input, select { width: 100%; padding: 8px; margin-bottom: 12px; border: 1px solid #ccc; border-radius: 5px; box-sizing: border-box; }
        .fila-doble { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }

        /* ==================================================================== */
        /* BOTONES                                                              */
        /* ==================================================================== */
        .btn-save { width: 100%; padding: 10px; background: #2980b9; color: white; border: none; border-radius: 5px; font-weight: bold; cursor: pointer; }
        .btn-save:hover { background: #1f618d; }
        .btn-back { display: block; text-align: center; margin-top: 10px; color: #7f8c8d; text-decoration: none; }

        /* ==================================================================== */
        /* MENSAJE DE ERROR DE VALIDACIÓN                                       */
        /* ==================================================================== */
        .error { background: #f8d7da; color: #721c24; padding: 8px; border-radius: 4px; margin-bottom: 10px; }
        .ayuda { font-size: 0.8em; color: #888; margin: -6px 0 12px 0; }
    </style>
</head>
<body>
    <div class="card">
        <h2> Editar Producto</h2>

        <?php if (!empty($error)): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Formulario precargado con los valores actuales del producto -->
        <form method="POST">
            <label>Nombre del Producto:</label>
            <input type="text" name="nombre" value="<?php echo htmlspecialchars($prod['nombre'] ?? ''); ?>" required>

            <label>Código de Barras:</label>
            <input type="text" name="codigo_barra" value="<?php echo htmlspecialchars($prod['codigo_barra'] ?? ''); ?>" required>

            <label>Precio Unitario ($):</label>
            <input type="number" step="0.01" min="0.01" name="precio" value="<?php echo $prod['precio']; ?>" required>

            <div class="fila-doble">
                <div>
                    <label>Stock Actual:</label>
                    <input type="number" min="0" name="stock" value="<?php echo $prod['stock']; ?>" required>
                </div>
                <div>
                    <label>Stock Mínimo (Alerta):</label>
                    <input type="number" min="0" name="stock_minimo" value="<?php echo isset($prod['stock_minimo']) ? $prod['stock_minimo'] : 5; ?>" required>
                </div>
            </div>
            <p class="ayuda">Cuando el stock actual llegue al mínimo, el inventario lo marcará como [BAJO].</p>

            <label>Categoría:</label>
            <select name="id_categoria" required>
                <?php while ($c = $categorias->fetch_assoc()): ?>
                    <option value="<?php echo $c['id_categoria']; ?>" <?php if ($c['id_categoria'] == $prod['id_categoria']) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($c['nombre']); ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label>Proveedor:</label>
            <select name="id_proveedor" required>
                <?php while ($pr = $proveedores->fetch_assoc()): ?>
                    <option value="<?php echo $pr['id_proveedor']; ?>" <?php if ($pr['id_proveedor'] == $prod['id_proveedor']) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($pr['nombre_proveedor']); ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <button type="submit" class="btn-save"> Guardar Cambios</button>
            <a href="productos.php" class="btn-back">Cancelar y Volver</a>
        </form>
    </div>
</body>
</html>
