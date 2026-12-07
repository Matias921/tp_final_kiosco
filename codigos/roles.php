<?php
/**
 * ====================================================================
 * ARCHIVO: roles.php
 * OBJETIVO: Administración integral de Roles (tabla ROL) y Usuarios
 *           (tabla USUARIO). Permite crear, modificar y eliminar roles
 *           dinámicos desde la base de datos, y gestionar operadores
 *           con todas las protecciones de seguridad del proyecto VB6.
 * ACCESO: Exclusivo rol 'admin'.
 * ====================================================================
 */

session_start();
require_once 'conexion.php';

// ====================================================================
// 1. CONTROL DE ACCESO / SEGURIDAD:
// ====================================================================
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$mensaje = isset($_GET['msg']) ? trim($_GET['msg']) : '';
$error   = isset($_GET['err']) ? trim($_GET['err']) : '';

// ====================================================================
// 2. PROCESAMIENTO: GUARDAR (CREAR O MODIFICAR) ROL
// ====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'guardar_rol') {
    $id_rol     = intval($_POST['id_rol'] ?? 0);
    $nombre_rol = strtolower(trim($_POST['nombre_rol'] ?? ''));

    if (empty($nombre_rol)) {
        $error = "Ingresá el nombre del rol.";
    } else {
        // Verificar duplicado
        $chk = $conn->prepare("SELECT id_rol FROM rol WHERE LOWER(nombre_rol) = ? AND id_rol <> ?");
        $chk->bind_param("si", $nombre_rol, $id_rol);
        $chk->execute();
        $dup = $chk->get_result()->num_rows > 0;
        $chk->close();

        if ($dup) {
            $error = "El rol '" . $nombre_rol . "' ya existe.";
        } elseif ($id_rol === 0) {
            try {
                $stmt = $conn->prepare("INSERT INTO rol (nombre_rol) VALUES (?)");
                $stmt->bind_param("s", $nombre_rol);
                $stmt->execute();
                $stmt->close();
                $mensaje = "Rol '" . $nombre_rol . "' creado con éxito.";
            } catch (mysqli_sql_exception $e) {
                $error = "Error al crear el rol: " . $e->getMessage();
            }
        } else {
            // Obtener nombre anterior
            $stAnt = $conn->prepare("SELECT nombre_rol FROM rol WHERE id_rol = ?");
            $stAnt->bind_param("i", $id_rol);
            $stAnt->execute();
            $rowAnt = $stAnt->get_result()->fetch_assoc();
            $stAnt->close();

            if (!$rowAnt) {
                $error = "Rol no encontrado.";
            } elseif (strtolower($rowAnt['nombre_rol']) === 'admin' && $nombre_rol !== 'admin') {
                $error = "No se puede cambiar el nombre del rol principal 'admin'.";
            } else {
                $ant = $rowAnt['nombre_rol'];
                try {
                    $stmt = $conn->prepare("UPDATE rol SET nombre_rol = ? WHERE id_rol = ?");
                    $stmt->bind_param("si", $nombre_rol, $id_rol);
                    $stmt->execute();
                    $stmt->close();
                    // Actualizar en cascada los usuarios que tenían el nombre anterior del rol
                    $stUpdU = $conn->prepare("UPDATE usuario SET rol = ? WHERE LOWER(rol) = LOWER(?)");
                    $stUpdU->bind_param("ss", $nombre_rol, $ant);
                    $stUpdU->execute();
                    $stUpdU->close();
                    $mensaje = "Rol modificado con éxito.";
                } catch (mysqli_sql_exception $e) {
                    $error = "Error al modificar el rol: " . $e->getMessage();
                }
            }
        }
    }
}

// ====================================================================
// 3. PROCESAMIENTO: ELIMINAR ROL (POST)
// ====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'eliminar_rol') {
    $id_rol = intval($_POST['id_rol'] ?? 0);

    $stR = $conn->prepare("SELECT nombre_rol FROM rol WHERE id_rol = ?");
    $stR->bind_param("i", $id_rol);
    $stR->execute();
    $rowR = $stR->get_result()->fetch_assoc();
    $stR->close();

    if (!$rowR) {
        $error = "Rol no encontrado.";
    } elseif (strtolower($rowR['nombre_rol']) === 'admin') {
        $error = "No se puede eliminar el rol principal 'admin'.";
    } else {
        $rolNom = $rowR['nombre_rol'];
        $stUso = $conn->prepare("SELECT COUNT(*) AS total FROM usuario WHERE LOWER(rol) = LOWER(?)");
        $stUso->bind_param("s", $rolNom);
        $stUso->execute();
        $usos = intval($stUso->get_result()->fetch_assoc()['total']);
        $stUso->close();

        if ($usos > 0) {
            $error = "No se puede eliminar el rol '" . $rolNom . "' porque tiene " . $usos . " usuario(s) asignado(s).";
        } else {
            $stDel = $conn->prepare("DELETE FROM rol WHERE id_rol = ?");
            $stDel->bind_param("i", $id_rol);
            if ($stDel->execute()) {
                $mensaje = "Rol eliminado correctamente.";
            } else {
                $error = "Error al eliminar el rol: " . $conn->error;
            }
            $stDel->close();
        }
    }
}

// ====================================================================
// 4. PROCESAMIENTO: GUARDAR (CREAR O MODIFICAR) USUARIO
// ====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'guardar_usuario') {
    $id_usuario = intval($_POST['id_usuario'] ?? 0);
    $nombre     = trim($_POST['nombre'] ?? '');
    $usuario    = trim($_POST['usuario'] ?? '');
    $password   = trim($_POST['password'] ?? '');
    $rol        = strtolower(trim($_POST['rol'] ?? ''));

    if (empty($nombre) || empty($usuario) || empty($password) || empty($rol)) {
        $error = "Por favor completá todos los campos (Nombre, Usuario, Contraseña y Rol).";
    } else {
        // Verificar que el rol exista en la tabla ROL
        $stRolOk = $conn->prepare("SELECT id_rol FROM rol WHERE LOWER(nombre_rol) = ?");
        $stRolOk->bind_param("s", $rol);
        $stRolOk->execute();
        $rolExiste = $stRolOk->get_result()->num_rows > 0;
        $stRolOk->close();

        // Verificar usuario duplicado
        $chkU = $conn->prepare("SELECT id_usuario FROM usuario WHERE usuario = ? AND id_usuario <> ?");
        $chkU->bind_param("si", $usuario, $id_usuario);
        $chkU->execute();
        $usuDup = $chkU->get_result()->num_rows > 0;
        $chkU->close();

        if (!$rolExiste) {
            $error = "El rol seleccionado no existe en la base de datos.";
        } elseif ($usuDup) {
            $error = "El nombre de usuario '" . $usuario . "' ya está registrado. Por favor elegí otro.";
        } elseif ($id_usuario === 0) {
            try {
                $stmt = $conn->prepare("INSERT INTO usuario (nombre, usuario, password, rol) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $nombre, $usuario, $password, $rol);
                $stmt->execute();
                $stmt->close();
                $mensaje = "Usuario agregado con éxito.";
            } catch (mysqli_sql_exception $e) {
                $error = "Error al agregar el usuario: " . $e->getMessage();
            }
        } else {
            // Evitar dejar el sistema sin administradores al cambiar el rol
            $stAct = $conn->prepare("SELECT rol FROM usuario WHERE id_usuario = ?");
            $stAct->bind_param("i", $id_usuario);
            $stAct->execute();
            $rowAct = $stAct->get_result()->fetch_assoc();
            $stAct->close();

            $bloqueoAdmin = false;
            if ($rowAct && strtolower($rowAct['rol']) === 'admin' && $rol !== 'admin') {
                $cantAdmins = intval($conn->query("SELECT COUNT(*) AS total FROM usuario WHERE LOWER(rol) = 'admin'")->fetch_assoc()['total']);
                if ($cantAdmins <= 1) {
                    $bloqueoAdmin = true;
                }
            }

            if ($bloqueoAdmin) {
                $error = "No se puede cambiar el rol del único Administrador del sistema.";
            } else {
                try {
                    $stmt = $conn->prepare("UPDATE usuario SET nombre = ?, usuario = ?, password = ?, rol = ? WHERE id_usuario = ?");
                    $stmt->bind_param("ssssi", $nombre, $usuario, $password, $rol, $id_usuario);
                    $stmt->execute();
                    $stmt->close();
                    // Si modificó su propio usuario en sesión, actualizar variables de sesión
                    if (isset($_SESSION['id_usuario']) && intval($_SESSION['id_usuario']) === $id_usuario) {
                        $_SESSION['nombre'] = $nombre;
                        $_SESSION['rol']    = $rol;
                    }
                    $mensaje = "Datos del usuario actualizados con éxito.";
                } catch (mysqli_sql_exception $e) {
                    $error = "Error al actualizar el usuario: " . $e->getMessage();
                }
            }
        }
    }
}

// ====================================================================
// 5. PROCESAMIENTO: ELIMINAR USUARIO (POST)
// ====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'eliminar_usuario') {
    $id_usuario = intval($_POST['id_usuario'] ?? 0);

    if (isset($_SESSION['id_usuario']) && intval($_SESSION['id_usuario']) === $id_usuario) {
        $error = "No podés eliminar el usuario con el que tenés la sesión iniciada actualmente.";
    } else {
        $stU = $conn->prepare("SELECT rol FROM usuario WHERE id_usuario = ?");
        $stU->bind_param("i", $id_usuario);
        $stU->execute();
        $rowU = $stU->get_result()->fetch_assoc();
        $stU->close();

        if (!$rowU) {
            $error = "Usuario no encontrado.";
        } else {
            $esUltimoAdmin = false;
            if (strtolower($rowU['rol']) === 'admin') {
                $cantAdmins = intval($conn->query("SELECT COUNT(*) AS total FROM usuario WHERE LOWER(rol) = 'admin'")->fetch_assoc()['total']);
                if ($cantAdmins <= 1) {
                    $esUltimoAdmin = true;
                }
            }

            if ($esUltimoAdmin) {
                $error = "No se puede eliminar el único usuario Administrador del sistema.";
            } else {
                $stDel = $conn->prepare("DELETE FROM usuario WHERE id_usuario = ?");
                $stDel->bind_param("i", $id_usuario);
                if ($stDel->execute()) {
                    $mensaje = "Usuario eliminado correctamente.";
                } else {
                    $error = "Error al eliminar el usuario: " . $conn->error;
                }
                $stDel->close();
            }
        }
    }
}

// ====================================================================
// 6. CONSULTAS PARA LA VISTA (ROLES Y USUARIOS DESDE LA BASE DE DATOS)
// ====================================================================
$roles_res = $conn->query("SELECT id_rol, nombre_rol FROM rol ORDER BY nombre_rol ASC");
$lista_roles = [];
while ($r = $roles_res->fetch_assoc()) {
    $lista_roles[] = $r;
}

$usuarios_res = $conn->query("SELECT id_usuario, nombre, usuario, password, rol FROM usuario ORDER BY id_usuario ASC");

// Si se solicitó editar un rol o un usuario por GET, precargar sus datos
$rol_edit = null;
if (isset($_GET['editar_rol'])) {
    $id_er = intval($_GET['editar_rol']);
    foreach ($lista_roles as $r) {
        if (intval($r['id_rol']) === $id_er) {
            $rol_edit = $r;
            break;
        }
    }
}

$usu_edit = null;
if (isset($_GET['editar_usuario'])) {
    $id_eu = intval($_GET['editar_usuario']);
    $stEu = $conn->prepare("SELECT id_usuario, nombre, usuario, password, rol FROM usuario WHERE id_usuario = ?");
    $stEu->bind_param("i", $id_eu);
    $stEu->execute();
    $usu_edit = $stEu->get_result()->fetch_assoc();
    $stEu->close();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración de Roles y Usuarios - Quiosco</title>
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
        /* ESTRUCTURA DE 3 PANELES (ROLES, FORM USUARIO, LISTA USUARIOS)        */
        /* ==================================================================== */
        .grid-roles { display: grid; grid-template-columns: 1fr 1.1fr 1.8fr; gap: 20px; align-items: start; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); margin-bottom: 20px; }
        h2, h3 { margin-top: 0; color: #2c3e50; }

        /* Formularios */
        label { display: block; margin-bottom: 4px; font-weight: bold; color: #555; font-size: 0.9em; }
        input, select { width: 100%; padding: 8px 10px; margin-bottom: 12px; border: 1px solid #ccc; border-radius: 5px; box-sizing: border-box; }
        .btn-group { display: flex; gap: 8px; }
        button { padding: 10px 14px; border: none; border-radius: 5px; font-weight: bold; cursor: pointer; color: white; }
        .btn-primary { background: #2980b9; flex: 1; }
        .btn-primary:hover { background: #1f618d; }
        .btn-green { background: #27ae60; flex: 1; }
        .btn-green:hover { background: #219150; }
        .btn-clear { background: #95a5a6; text-decoration: none; color: white; padding: 10px 14px; border-radius: 5px; font-weight: bold; font-size: 0.9em; display: inline-flex; align-items: center; }
        .btn-clear:hover { background: #7f8c8d; }

        /* Tablas */
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { padding: 8px 10px; border-bottom: 1px solid #ddd; text-align: left; font-size: 0.9em; }
        th { background: #f8f9fa; }
        .badge-rol { display: inline-block; background: #eef2f7; color: #2c3e50; padding: 3px 8px; border-radius: 4px; font-weight: bold; font-size: 0.85em; }
        .btn-edit { color: #2980b9; text-decoration: none; font-weight: bold; margin-right: 8px; }
        .btn-edit:hover { text-decoration: underline; }
        .btn-del-inline { background: none; color: #d63031; padding: 0; font-size: 0.95em; font-weight: bold; cursor: pointer; }
        .btn-del-inline:hover { text-decoration: underline; }
        .form-inline { display: inline; }

        /* Mensajes */
        .msg { padding: 10px; border-radius: 5px; margin-bottom: 15px; font-weight: bold; }
        .msg-ok { background: #d4edda; color: #155724; }
        .msg-err { background: #f8d7da; color: #721c24; }

        @media (max-width: 1100px) {
            .grid-roles { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

    <!-- Barra de Navegación Superior -->
    <div class="nav">
        <div>
            <strong> Administración de Roles y Usuarios</strong> | <?php echo htmlspecialchars($_SESSION['nombre']); ?>
        </div>
        <div class="nav-buttons">
            <a href="index.php" class="btn-nav"> Menú Admin</a>
            <a href="logout.php" class="btn-nav btn-logout">Cerrar Sesión</a>
        </div>
    </div>

    <?php if (!empty($mensaje)): ?>
        <div class="msg msg-ok"><?php echo htmlspecialchars($mensaje); ?></div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="msg msg-err"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="grid-roles">

        <!-- PANEL 1: ADMINISTRAR ROLES (TABLA ROL) -->
        <div class="card">
            <h3> Administrar Roles</h3>
            <form method="POST" action="roles.php">
                <input type="hidden" name="accion" value="guardar_rol">
                <input type="hidden" name="id_rol" value="<?php echo $rol_edit ? intval($rol_edit['id_rol']) : 0; ?>">

                <label for="nombre_rol">Nombre del Rol:</label>
                <input type="text" id="nombre_rol" name="nombre_rol"
                       value="<?php echo $rol_edit ? htmlspecialchars($rol_edit['nombre_rol']) : ''; ?>"
                       placeholder="Ej: supervisor, repositor" required>

                <div class="btn-group">
                    <button type="submit" class="btn-primary">
                        <?php echo $rol_edit ? 'Guardar Cambios' : 'Agregar Rol'; ?>
                    </button>
                    <a href="roles.php" class="btn-clear">Limpiar</a>
                </div>
            </form>

            <h4 style="margin: 18px 0 6px 0; color:#555; font-size:0.9em;">Roles Activos en Base de Datos:</h4>
            <table>
                <thead>
                    <tr>
                        <th>Rol</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lista_roles as $r): ?>
                        <tr>
                            <td><span class="badge-rol"><?php echo htmlspecialchars($r['nombre_rol']); ?></span></td>
                            <td>
                                <a href="roles.php?editar_rol=<?php echo $r['id_rol']; ?>" class="btn-edit">Modificar</a>
                                <form method="POST" action="roles.php" class="form-inline"
                                      onsubmit="return confirm('¿Seguro que deseas eliminar el rol \'<?php echo htmlspecialchars($r['nombre_rol'], ENT_QUOTES); ?>\'?');">
                                    <input type="hidden" name="accion" value="eliminar_rol">
                                    <input type="hidden" name="id_rol" value="<?php echo $r['id_rol']; ?>">
                                    <button type="submit" class="btn-del-inline">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- PANEL 2: AGREGAR / MODIFICAR USUARIO -->
        <div class="card">
            <h3> <?php echo $usu_edit ? 'Modificar Usuario' : 'Agregar / Modificar Usuario'; ?></h3>
            <form method="POST" action="roles.php">
                <input type="hidden" name="accion" value="guardar_usuario">
                <input type="hidden" name="id_usuario" value="<?php echo $usu_edit ? intval($usu_edit['id_usuario']) : 0; ?>">

                <label for="nombre">Nombre Completo:</label>
                <input type="text" id="nombre" name="nombre"
                       value="<?php echo $usu_edit ? htmlspecialchars($usu_edit['nombre']) : ''; ?>"
                       placeholder="Ej: Juan Pérez" required>

                <label for="usuario">Usuario (Login):</label>
                <input type="text" id="usuario" name="usuario"
                       value="<?php echo $usu_edit ? htmlspecialchars($usu_edit['usuario']) : ''; ?>"
                       placeholder="Ej: jperez" required autocomplete="off">

                <label for="password">Contraseña:</label>
                <input type="text" id="password" name="password"
                       value="<?php echo $usu_edit ? htmlspecialchars($usu_edit['password']) : ''; ?>"
                       placeholder="Contraseña de acceso" required autocomplete="off">

                <label for="rol">Rol Asignado:</label>
                <select id="rol" name="rol" required>
                    <option value="">-- Seleccionar Rol --</option>
                    <?php foreach ($lista_roles as $r): ?>
                        <?php $sel = ($usu_edit && strtolower($usu_edit['rol']) === strtolower($r['nombre_rol'])) ? 'selected' : ''; ?>
                        <option value="<?php echo htmlspecialchars($r['nombre_rol']); ?>" <?php echo $sel; ?>>
                            <?php echo htmlspecialchars($r['nombre_rol']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <div class="btn-group">
                    <button type="submit" class="btn-green">
                        <?php echo $usu_edit ? 'Guardar Cambios' : 'Agregar Usuario'; ?>
                    </button>
                    <a href="roles.php" class="btn-clear">Limpiar</a>
                </div>
            </form>
        </div>

        <!-- PANEL 3: USUARIOS, CONTRASEÑAS Y ROLES ACTIVOS -->
        <div class="card">
            <h3> Usuarios, Contraseñas y Roles Activos</h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Usuario</th>
                        <th>Contraseña</th>
                        <th>Rol</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($u = $usuarios_res->fetch_assoc()): ?>
                        <tr>
                            <td>#<?php echo $u['id_usuario']; ?></td>
                            <td><strong><?php echo htmlspecialchars($u['nombre']); ?></strong></td>
                            <td><?php echo htmlspecialchars($u['usuario']); ?></td>
                            <td><?php echo htmlspecialchars($u['password']); ?></td>
                            <td><span class="badge-rol"><?php echo htmlspecialchars($u['rol']); ?></span></td>
                            <td>
                                <a href="roles.php?editar_usuario=<?php echo $u['id_usuario']; ?>" class="btn-edit">Modificar</a>
                                <form method="POST" action="roles.php" class="form-inline"
                                      onsubmit="return confirm('¿Seguro que deseas eliminar al usuario \'<?php echo htmlspecialchars($u['usuario'], ENT_QUOTES); ?>\'?');">
                                    <input type="hidden" name="accion" value="eliminar_usuario">
                                    <input type="hidden" name="id_usuario" value="<?php echo $u['id_usuario']; ?>">
                                    <button type="submit" class="btn-del-inline">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    </div>

</body>
</html>
