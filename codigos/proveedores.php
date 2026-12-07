<?php
/**
 * ====================================================================
 * ARCHIVO: proveedores.php
 * OBJETIVO: Administración de Proveedores (distribuidoras con sus teléfonos)
 *           y Categorías de productos para clasificación en el quiosco,
 *           con buscadores en tiempo real por nombre en ambos listados.
 * ACCESO: Roles 'almacen' y 'admin'.
 * ====================================================================
 */

session_start();
require_once 'conexion.php';

// ====================================================================
// CONTROL DE ACCESO / SEGURIDAD:
// Solo permite el ingreso a usuarios autorizados de almacén o admin.
// ====================================================================
if (!isset($_SESSION['rol']) || ($_SESSION['rol'] !== 'almacen' && $_SESSION['rol'] !== 'admin')) {
    header("Location: login.php");
    exit();
}

$mensaje = '';
$error = '';

// ====================================================================
// 1. PROCESAMIENTO: ALTA DE NUEVO PROVEEDOR (POST)
// ====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'crear_proveedor') {
    $nombre_prov = trim($_POST['nombre_proveedor']);
    $telefono    = trim($_POST['telefono']);

    if (!empty($nombre_prov)) {
        try {
            $stmt = $conn->prepare("INSERT INTO proveedor (nombre_proveedor, telefono) VALUES (?, ?)");
            $stmt->bind_param("ss", $nombre_prov, $telefono);
            $stmt->execute();
            $stmt->close();
            $mensaje = "¡Proveedor agregado con éxito!";
        } catch (mysqli_sql_exception $e) {
            $error = "Error al guardar el proveedor: " . $e->getMessage();
        }
    } else {
        $error = "El nombre del proveedor es obligatorio.";
    }
}

// ====================================================================
// 2. PROCESAMIENTO: ALTA DE NUEVA CATEGORÍA (POST)
// ====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'crear_categoria') {
    $nombre_cat = trim($_POST['nombre_categoria']);

    if (!empty($nombre_cat)) {
        try {
            $stmt = $conn->prepare("INSERT INTO categoria (nombre) VALUES (?)");
            $stmt->bind_param("s", $nombre_cat);
            $stmt->execute();
            $stmt->close();
            $mensaje = "¡Categoría agregada con éxito!";
        } catch (mysqli_sql_exception $e) {
            $error = "Error al guardar la categoría: " . $e->getMessage();
        }
    } else {
        $error = "El nombre de la categoría es obligatorio.";
    }
}

// ====================================================================
// 3. CONSULTAS: LISTADOS ACTUALES DE PROVEEDORES Y CATEGORÍAS
// ====================================================================
$proveedores = $conn->query("SELECT * FROM proveedor ORDER BY nombre_proveedor ASC");
$categorias  = $conn->query("SELECT * FROM categoria ORDER BY nombre ASC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proveedores y Categorías - Quiosco</title>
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
        /* ESTRUCTURA (GRILLA) Y TARJETAS BLANCAS                               */
        /* ==================================================================== */
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; } /* Dos columnas del mismo ancho */
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); margin-bottom: 20px; }
        h2, h3 { margin-top: 0; color: #2c3e50; }

        /* ==================================================================== */
        /* FORMULARIOS (INPUTS Y SELECTS) Y BOTONES                             */
        /* ==================================================================== */
        label { display: block; margin-bottom: 5px; font-weight: bold; color: #555; font-size: 0.9em; }
        input { width: 100%; padding: 8px 10px; margin-bottom: 12px; border: 1px solid #ccc; border-radius: 5px; box-sizing: border-box; }
        button { width: 100%; padding: 10px; background: #2980b9; color: white; border: none; border-radius: 5px; font-weight: bold; cursor: pointer; }
        button:hover { background: #1f618d; }

        /* ==================================================================== */
        /* TABLA DE PROVEEDORES Y CATEGORÍAS                                    */
        /* ==================================================================== */
        .tabla-scroll { max-height: 400px; overflow-y: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { padding: 8px 10px; border-bottom: 1px solid #ddd; text-align: left; font-size: 0.9em; }
        th { background: #f8f9fa; position: sticky; top: 0; }

        /* Mensajes de Alerta */
        .msg { padding: 10px; border-radius: 5px; margin-bottom: 15px; font-weight: bold; }
        .msg-ok { background: #d4edda; color: #155724; }
        .msg-err { background: #f8d7da; color: #721c24; }
        .sin-resultados { text-align: center; color: #888; padding: 15px; display: none; font-size: 0.9em; }
    </style>
</head>
<body>

    <!-- Barra de Navegación Superior -->
    <div class="nav">
        <div>
            <strong> Gestión de Proveedores y Categorías</strong> | <?php echo htmlspecialchars($_SESSION['nombre']); ?>
        </div>
        <div class="nav-buttons">
            <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
                <a href="index.php" class="btn-nav"> Menú Admin</a>
            <?php endif; ?>
            <a href="productos.php" class="btn-nav"> Volver al Inventario</a>
            <a href="logout.php" class="btn-nav btn-logout">Cerrar Sesión</a>
        </div>
    </div>

    <!-- Notificaciones de estado -->
    <?php if (!empty($mensaje)): ?>
        <div class="msg msg-ok"><?php echo htmlspecialchars($mensaje); ?></div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="msg msg-err"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="grid">
        <!-- Columna 1: GESTIÓN DE PROVEEDORES -->
        <div>
            <!-- Formulario para registrar un proveedor -->
            <div class="card">
                <h3> Agregar Nuevo Proveedor</h3>
                <form method="POST">
                    <input type="hidden" name="accion" value="crear_proveedor">
                    <label>Nombre del Proveedor / Distribuidora:</label>
                    <input type="text" name="nombre_proveedor" placeholder="Ej: Lays Argentina" required>

                    <label>Teléfono o Contacto:</label>
                    <input type="text" name="telefono" placeholder="Ej: 11-4433-2211">

                    <button type="submit">Guardar Proveedor</button>
                </form>
            </div>

            <!-- Tabla de Proveedores registrados con buscador por nombre -->
            <div class="card">
                <h3> Lista de Proveedores</h3>
                <label for="buscar_prov">Buscar Proveedor:</label>
                <input type="text" id="buscar_prov" placeholder="Escribí el nombre del proveedor..." autocomplete="off">

                <div class="tabla-scroll">
                    <table id="tabla_prov">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Proveedor</th>
                                <th>Teléfono</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($pr = $proveedores->fetch_assoc()): ?>
                                <tr data-nombre="<?php echo htmlspecialchars(mb_strtolower($pr['nombre_proveedor'], 'UTF-8')); ?>">
                                    <td>#<?php echo $pr['id_proveedor']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($pr['nombre_proveedor']); ?></strong></td>
                                    <td> <?php echo !empty($pr['telefono']) ? htmlspecialchars($pr['telefono']) : 'Sin teléfono'; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    <p id="sin_prov" class="sin-resultados">No se encontraron proveedores con ese nombre.</p>
                </div>
            </div>
        </div>

        <!-- Columna 2: GESTIÓN DE CATEGORÍAS -->
        <div>
            <!-- Formulario para registrar una categoría -->
            <div class="card">
                <h3> Agregar Nueva Categoría</h3>
                <form method="POST">
                    <input type="hidden" name="accion" value="crear_categoria">
                    <label>Nombre de la Categoría:</label>
                    <input type="text" name="nombre_categoria" placeholder="Ej: Lácteos / Panadería" required>

                    <button type="submit" style="background:#27ae60;">Guardar Categoría</button>
                </form>
            </div>

            <!-- Tabla de Categorías registradas con buscador por nombre -->
            <div class="card">
                <h3> Categorías Disponibles</h3>
                <label for="buscar_cat">Buscar Categoría:</label>
                <input type="text" id="buscar_cat" placeholder="Escribí el nombre de la categoría..." autocomplete="off">

                <div class="tabla-scroll">
                    <table id="tabla_cat">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre de Categoría</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($cat = $categorias->fetch_assoc()): ?>
                                <tr data-nombre="<?php echo htmlspecialchars(mb_strtolower($cat['nombre'], 'UTF-8')); ?>">
                                    <td>#<?php echo $cat['id_categoria']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($cat['nombre']); ?></strong></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    <p id="sin_cat" class="sin-resultados">No se encontraron categorías con ese nombre.</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        function activarBuscador(inputId, tablaId, vacioId) {
            const input = document.getElementById(inputId);
            const filas = document.querySelectorAll('#' + tablaId + ' tbody tr[data-nombre]');
            const vacio = document.getElementById(vacioId);
            input.addEventListener('input', function () {
                const q = input.value.trim().toLowerCase();
                let visibles = 0;
                filas.forEach(function (f) {
                    const ok = f.dataset.nombre.includes(q);
                    f.style.display = ok ? '' : 'none';
                    if (ok) visibles++;
                });
                vacio.style.display = (filas.length > 0 && visibles === 0) ? 'block' : 'none';
            });
        }
        activarBuscador('buscar_prov', 'tabla_prov', 'sin_prov');
        activarBuscador('buscar_cat', 'tabla_cat', 'sin_cat');
    </script>

</body>
</html>
