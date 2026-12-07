<?php
/**
 * ====================================================================
 * ARCHIVO: productos_eliminados.php
 * OBJETIVO: Mostrar los productos dados de baja lógica (stock < 0) con
 *           buscadores en tiempo real por Nombre y Código de Barras, y
 *           permitir reinsertarlos al inventario activo actualizando su
 *           precio, stock ingresado y stock mínimo de alerta.
 * ACCESO: Roles 'almacen' y 'admin'.
 * ====================================================================
 */

session_start();
require_once 'conexion.php';

// ====================================================================
// 1. CONTROL DE ACCESO / SEGURIDAD:
// ====================================================================
if (!isset($_SESSION['rol']) || ($_SESSION['rol'] !== 'almacen' && $_SESSION['rol'] !== 'admin')) {
    header("Location: login.php");
    exit();
}

$mensaje = '';
$error   = '';

// ====================================================================
// 2. PROCESAMIENTO: REINSERTAR PRODUCTO AL INVENTARIO (POST)
// ====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'reinsertar') {
    $id_producto  = intval($_POST['id_producto'] ?? 0);
    $precio       = floatval($_POST['precio'] ?? 0);
    $stock        = intval($_POST['stock'] ?? -1);
    $stock_minimo = intval($_POST['stock_minimo'] ?? 5);

    if ($id_producto <= 0) {
        $error = "Seleccioná un producto eliminado de la lista para reinsertarlo.";
    } elseif ($precio <= 0) {
        $error = "El precio debe ser un valor positivo mayor a cero.";
    } elseif ($stock < 0) {
        $error = "El nuevo stock debe ser un número igual o mayor a cero.";
    } elseif ($stock_minimo < 0) {
        $error = "El stock mínimo debe ser un número igual o mayor a cero.";
    } else {
        try {
            $stmt = $conn->prepare("UPDATE producto SET precio = ?, stock = ?, stock_minimo = ? WHERE id_producto = ? AND stock < 0");
            $stmt->bind_param("diii", $precio, $stock, $stock_minimo, $id_producto);
            $stmt->execute();
            $ok = $stmt->affected_rows > 0;
            $stmt->close();
            if ($ok) {
                $mensaje = "¡Producto reinsertado al inventario activo con éxito!";
            } else {
                $error = "No se pudo reinsertar el producto (verificá que siga eliminado).";
            }
        } catch (mysqli_sql_exception $e) {
            $error = "Error al reinsertar el producto: " . $e->getMessage();
        }
    }
}

// ====================================================================
// 3. CONSULTA: LISTADO DE PRODUCTOS ELIMINADOS (stock < 0)
// ====================================================================
$sql = "SELECT p.id_producto, p.nombre, p.codigo_barra, p.precio, p.stock_minimo,
               c.nombre AS categoria, pr.nombre_proveedor
        FROM producto p
        INNER JOIN categoria c ON p.id_categoria = c.id_categoria
        INNER JOIN proveedor pr ON p.id_proveedor = pr.id_proveedor
        WHERE p.stock < 0
        ORDER BY p.nombre ASC";
$eliminados = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Productos Eliminados - Quiosco</title>
    <style>
        /* ==================================================================== */
        /* CONFIGURACIÓN GENERAL DEL CUERPO Y FONDO DE PANTALLA                 */
        /* ==================================================================== */
        body { font-family: Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 20px; }

        /* ==================================================================== */
        /* BARRA DE NAVEGACIÓN SUPERIOR                                         */
        /* ==================================================================== */
        .nav { background: #2c3e50; color: white; padding: 12px 20px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px; }
        .nav-buttons { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .btn-nav { color: white; text-decoration: none; font-weight: bold; background: rgba(255,255,255,0.2); padding: 6px 12px; border-radius: 4px; font-size: 0.9em; }
        .btn-nav:hover { background: rgba(255,255,255,0.3); }
        .btn-logout { background: #d63031 !important; }
        .btn-logout:hover { background: #b71c1c !important; }

        /* ==================================================================== */
        /* TARJETAS BLANCAS Y FORMULARIOS                                       */
        /* ==================================================================== */
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); margin-bottom: 20px; }
        h2, h3 { margin-top: 0; color: #2c3e50; }
        label { display: block; margin-bottom: 4px; font-weight: bold; color: #555; font-size: 0.9em; }
        input { width: 100%; padding: 8px 10px; margin-bottom: 12px; border: 1px solid #ccc; border-radius: 5px; box-sizing: border-box; }

        /* Buscadores */
        .buscadores { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 8px; }
        .buscadores input { margin-bottom: 0; }

        /* Tabla de eliminados */
        .tabla-scroll { max-height: 420px; overflow-y: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 9px 10px; border-bottom: 1px solid #ddd; text-align: left; font-size: 0.9em; }
        th { background: #f8f9fa; position: sticky; top: 0; }
        tr.seleccionable { cursor: pointer; }
        tr.seleccionable:hover { background: #eef2f7; }
        tr.activa { background: #d6eaf8 !important; }

        /* Panel inferior de reinserción */
        .reinsertar-grid { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr 1.3fr; gap: 12px; align-items: end; }
        .prod-seleccionado { background: #eef2f7; padding: 9px 12px; border-radius: 5px; font-weight: bold; color: #2c3e50; margin-bottom: 12px; min-height: 19px; }
        .btn-reinsertar { width: 100%; padding: 10px; background: #27ae60; color: white; border: none; border-radius: 5px; font-weight: bold; cursor: pointer; margin-bottom: 12px; }
        .btn-reinsertar:hover { background: #219150; }
        .btn-sel { background: #2980b9; color: white; border: none; border-radius: 4px; padding: 5px 10px; font-weight: bold; cursor: pointer; font-size: 0.85em; }
        .btn-sel:hover { background: #1f618d; }

        /* Mensajes */
        .msg { padding: 10px; border-radius: 5px; margin-bottom: 15px; font-weight: bold; }
        .msg-ok { background: #d4edda; color: #155724; }
        .msg-err { background: #f8d7da; color: #721c24; }
        .sin-resultados { text-align: center; color: #888; padding: 20px; display: none; }

        @media (max-width: 900px) {
            .reinsertar-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

    <!-- Barra de Navegación Superior -->
    <div class="nav">
        <div>
            <strong> Productos Eliminados</strong> | <?php echo htmlspecialchars($_SESSION['nombre']); ?>
        </div>
        <div class="nav-buttons">
            <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
                <a href="index.php" class="btn-nav"> Menú Admin</a>
            <?php endif; ?>
            <a href="productos.php" class="btn-nav"> Volver al Inventario</a>
            <a href="logout.php" class="btn-nav btn-logout">Cerrar Sesión</a>
        </div>
    </div>

    <?php if (!empty($mensaje)): ?>
        <div class="msg msg-ok"><?php echo htmlspecialchars($mensaje); ?></div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="msg msg-err"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <!-- Listado superior con buscadores en tiempo real -->
    <div class="card">
        <h2> Listado de Productos Eliminados</h2>

        <div class="buscadores">
            <div>
                <label for="buscar_nombre">Buscar Nombre:</label>
                <input type="text" id="buscar_nombre" placeholder="Escribí parte del nombre..." autocomplete="off">
            </div>
            <div>
                <label for="buscar_codigo">Buscar Cód. Barra:</label>
                <input type="text" id="buscar_codigo" placeholder="Escaneá o escribí el código..." autocomplete="off">
            </div>
        </div>

        <div class="tabla-scroll">
            <table id="tabla_eliminados">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Cód. Barra</th>
                        <th>Categoría</th>
                        <th>Último Precio</th>
                        <th>Stock Mín.</th>
                        <th>Proveedor</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($eliminados && $eliminados->num_rows > 0): ?>
                        <?php while ($p = $eliminados->fetch_assoc()): ?>
                            <tr class="seleccionable"
                                data-id="<?php echo $p['id_producto']; ?>"
                                data-titulo="<?php echo htmlspecialchars($p['nombre'] ?? ''); ?>"
                                data-precio="<?php echo $p['precio']; ?>"
                                data-minimo="<?php echo isset($p['stock_minimo']) ? $p['stock_minimo'] : 5; ?>"
                                data-nombre="<?php echo htmlspecialchars(mb_strtolower($p['nombre'] ?? '', 'UTF-8')); ?>"
                                data-codigo="<?php echo htmlspecialchars(mb_strtolower($p['codigo_barra'] ?? '', 'UTF-8')); ?>">
                                <td><strong><?php echo htmlspecialchars($p['nombre'] ?? ''); ?></strong></td>
                                <td><?php echo htmlspecialchars($p['codigo_barra'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($p['categoria'] ?? ''); ?></td>
                                <td>$<?php echo number_format($p['precio'], 2); ?></td>
                                <td><?php echo isset($p['stock_minimo']) ? $p['stock_minimo'] : 5; ?> un.</td>
                                <td><?php echo htmlspecialchars($p['nombre_proveedor'] ?? ''); ?></td>
                                <td>
                                    <button type="button" class="btn-sel">Seleccionar</button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align:center; color:#888; padding:20px;">
                                No hay productos eliminados actualmente.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <p id="sin_resultados" class="sin-resultados">No se encontraron productos eliminados con ese criterio.</p>
        </div>
    </div>

    <!-- Panel inferior de reinserción -->
    <div class="card">
        <h3> Reinsertar Producto al Inventario</h3>
        <form method="POST" action="productos_eliminados.php">
            <input type="hidden" name="accion" value="reinsertar">
            <input type="hidden" name="id_producto" id="id_producto" value="0">

            <div class="reinsertar-grid">
                <div>
                    <label>Producto Seleccionado:</label>
                    <div id="lbl_seleccionado" class="prod-seleccionado">Seleccioná un producto de la lista superior...</div>
                </div>
                <div>
                    <label for="nuevo_precio">Precio Unitario ($):</label>
                    <input type="number" step="0.01" min="0.01" name="precio" id="nuevo_precio" placeholder="0.00" required>
                </div>
                <div>
                    <label for="nuevo_stock">Nuevo Stock Ingresado:</label>
                    <input type="number" min="0" name="stock" id="nuevo_stock" value="10" required>
                </div>
                <div>
                    <label for="nuevo_minimo">Stock Mínimo (Alerta):</label>
                    <input type="number" min="0" name="stock_minimo" id="nuevo_minimo" value="5" required>
                </div>
                <div>
                    <button type="submit" class="btn-reinsertar">Reinsertar al Inventario</button>
                </div>
            </div>
        </form>
    </div>

    <script>
        const inNombre = document.getElementById('buscar_nombre');
        const inCodigo = document.getElementById('buscar_codigo');
        const filas    = document.querySelectorAll('#tabla_eliminados tbody tr[data-id]');
        const sinRes   = document.getElementById('sin_resultados');

        const hidId    = document.getElementById('id_producto');
        const lblSel   = document.getElementById('lbl_seleccionado');
        const inPrecio = document.getElementById('nuevo_precio');
        const inStock  = document.getElementById('nuevo_stock');
        const inMinimo = document.getElementById('nuevo_minimo');

        filas.forEach(function (fila) {
            fila.addEventListener('click', function () {
                filas.forEach(function (r) { r.classList.remove('activa'); });
                fila.classList.add('activa');
                hidId.value      = fila.dataset.id;
                lblSel.textContent = fila.dataset.titulo;
                inPrecio.value   = fila.dataset.precio;
                inStock.value    = 10;
                inMinimo.value   = fila.dataset.minimo;
                inStock.focus();
            });
        });

        function filtrar() {
            const n = inNombre.value.trim().toLowerCase();
            const c = inCodigo.value.trim().toLowerCase();
            let visibles = 0;
            filas.forEach(function (f) {
                const ok = f.dataset.nombre.includes(n) && f.dataset.codigo.includes(c);
                f.style.display = ok ? '' : 'none';
                if (ok) visibles++;
            });
            sinRes.style.display = (filas.length > 0 && visibles === 0) ? 'block' : 'none';
        }
        inNombre.addEventListener('input', filtrar);
        inCodigo.addEventListener('input', filtrar);
    </script>

</body>
</html>
