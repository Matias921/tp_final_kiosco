<?php
/**
 * ====================================================================
 * ARCHIVO: cierre_caja.php
 * OBJETIVO: Generar reportes contables consolidados y cierres de caja
 *           (diario, mensual, por rango de fechas o historial completo)
 *           para el Administrador, con acceso directo para reimprimir
 *           cada ticket individual o el informe general.
 * ACCESO: Exclusivo rol 'admin'.
 * ====================================================================
 */

session_start();
require_once 'conexion.php';

// ====================================================================
// CONTROL DE ACCESO / SEGURIDAD:
// Solo permite el ingreso al Administrador del sistema.
// ====================================================================
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// ====================================================================
// GESTIÓN DE FILTROS TEMPORALES:
// ====================================================================
$fecha_hoy    = date('Y-m-d');
$filtro_tipo  = isset($_GET['tipo']) ? $_GET['tipo'] : 'dia'; // 'dia', 'mes', 'rango' o 'todo'
$fecha_filtro = (isset($_GET['fecha']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['fecha'])) ? $_GET['fecha'] : $fecha_hoy;
$mes_filtro   = (isset($_GET['mes']) && preg_match('/^\d{4}-\d{2}$/', $_GET['mes'])) ? $_GET['mes'] : date('Y-m');
$fecha_desde  = (isset($_GET['desde']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['desde'])) ? $_GET['desde'] : $fecha_hoy;
$fecha_hasta  = (isset($_GET['hasta']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['hasta'])) ? $_GET['hasta'] : $fecha_hoy;

$where = "";
$types = "";
$params = [];

if ($filtro_tipo === 'dia') {
    $where = "WHERE DATE(v.fecha_hora) = ?";
    $types = "s";
    $params = [$fecha_filtro];
    $titulo_reporte = "Cierre Diario: " . date('d/m/Y', strtotime($fecha_filtro));
} elseif ($filtro_tipo === 'mes') {
    $where = "WHERE DATE_FORMAT(v.fecha_hora, '%Y-%m') = ?";
    $types = "s";
    $params = [$mes_filtro];
    $titulo_reporte = "Cierre Mensual: " . date('m/Y', strtotime($mes_filtro . "-01"));
} elseif ($filtro_tipo === 'rango') {
    if ($fecha_desde > $fecha_hasta) {
        $tmp = $fecha_desde;
        $fecha_desde = $fecha_hasta;
        $fecha_hasta = $tmp;
    }
    $where = "WHERE DATE(v.fecha_hora) BETWEEN ? AND ?";
    $types = "ss";
    $params = [$fecha_desde, $fecha_hasta];
    $titulo_reporte = "Cierre por Rango: " . date('d/m/Y', strtotime($fecha_desde)) . " al " . date('d/m/Y', strtotime($fecha_hasta));
} else {
    $where = "";
    $titulo_reporte = "Historial Completo de Facturas / Ventas";
}

// ====================================================================
// 1. CONSULTA: TOTALES GLOBALES DEL PERÍODO (CANTIDAD Y MONTO TOTAL)
// ====================================================================
$stmtTot = $conn->prepare("SELECT COUNT(*) AS total_ventas, COALESCE(SUM(total), 0) AS total_recaudado FROM venta v $where");
if ($types !== "") {
    $stmtTot->bind_param($types, ...$params);
}
$stmtTot->execute();
$totales = $stmtTot->get_result()->fetch_assoc();
$stmtTot->close();

// ====================================================================
// 2. CONSULTA: LISTADO DE VENTAS DEL PERÍODO
// ====================================================================
$stmtVen = $conn->prepare("SELECT v.id_venta, v.fecha_hora, v.total FROM venta v $where ORDER BY v.fecha_hora DESC");
if ($types !== "") {
    $stmtVen->bind_param($types, ...$params);
}
$stmtVen->execute();
$ventas = $stmtVen->get_result();

// ====================================================================
// 3. CONSULTA: OBTENER LOS PRODUCTOS ASOCIADOS A CADA VENTA
// ====================================================================
$ventasConDetalle = [];
$stmtDet = $conn->prepare("SELECT dv.cantidad, dv.subtotal, p.nombre, p.precio
                           FROM detalle_venta dv
                           INNER JOIN producto p ON dv.id_producto = p.id_producto
                           WHERE dv.id_venta = ?");
while ($row = $ventas->fetch_assoc()) {
    $id_v = intval($row['id_venta']);
    $stmtDet->bind_param("i", $id_v);
    $stmtDet->execute();
    $detallesRes = $stmtDet->get_result();
    $items = [];
    while ($d = $detallesRes->fetch_assoc()) {
        $items[] = $d;
    }
    $row['items'] = $items;
    $ventasConDetalle[] = $row;
}
$stmtDet->close();
$stmtVen->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cierre de Caja y Facturación - Quiosco</title>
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
        /* TARJETAS BLANCAS GENÉRICAS                                           */
        /* ==================================================================== */
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); margin-bottom: 20px; }

        /* ==================================================================== */
        /* FILTROS (BARRA DE BÚSQUEDA POR FECHA)                                */
        /* ==================================================================== */
        .filter-form { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; }
        label { font-weight: bold; color: #555; }
        input, select { padding: 8px 12px; border: 1px solid #ccc; border-radius: 5px; }

        /* Botones de acción en los filtros */
        .btn-filter { background: #2980b9; color: white; border: none; border-radius: 5px; padding: 8px 16px; font-weight: bold; cursor: pointer; }
        .btn-filter:hover { background: #1f618d; }
        .btn-all { background: #7f8c8d; color: white; text-decoration: none; border-radius: 5px; padding: 8px 14px; font-weight: bold; font-size: 0.9em; }
        .btn-all:hover { background: #636e72; }
        .btn-print { background: #27ae60; color: white; border: none; border-radius: 5px; padding: 8px 18px; font-weight: bold; cursor: pointer; font-size: 1em; }
        .btn-print:hover { background: #219150; }

        /* ==================================================================== */
        /* CAJAS DE RESUMEN (TOTALES DE RECAUDACIÓN)                            */
        /* ==================================================================== */
        .summary-box { display: flex; gap: 20px; margin-bottom: 20px; flex-wrap: wrap; }
        .summary-card { flex: 1; min-width: 200px; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.08); border-left: 5px solid #27ae60; }
        .summary-card h3 { margin: 0 0 5px 0; color: #7f8c8d; font-size: 0.95em; }
        .summary-card .number { font-size: 1.8em; font-weight: bold; color: #2c3e50; }

        /* ==================================================================== */
        /* TABLA DE FACTURAS EMITIDAS                                           */
        /* ==================================================================== */
        table { width: 100%; border-collapse: collapse; margin-top: 5px; }
        th, td { padding: 8px 10px; border-bottom: 1px solid #e1e2e6; text-align: left; }
        th { background: #f1f2f6; }
        td { vertical-align: top; }
        .text-right { text-align: right; }
        .btn-ticket { color: #2980b9; text-decoration: none; font-weight: bold; font-size: 0.9em; }
        .btn-ticket:hover { text-decoration: underline; }
        .detalle-lista { list-style: none; margin: 0; padding: 0; }
        .detalle-item { display: flex; justify-content: space-between; gap: 12px; padding: 2px 0; border-bottom: 1px dashed #eceff4; font-size: 0.9em; }
        .detalle-item:last-child { border-bottom: none; }
        .detalle-punit { color: #666; font-size: 0.9em; }
        .detalle-subt { color: #2c3e50; font-weight: bold; white-space: nowrap; }

        /* ==================================================================== */
        /* ESTILOS DE IMPRESIÓN (PARA CUANDO SE APRIETA CTRL+P O "IMPRIMIR")    */
        /* ==================================================================== */
        @media print {
            body { background: white; padding: 0; }
            .nav, .filter-card, .col-accion { display: none !important; } /* Oculta menú, filtros y botones al imprimir */
            .card, .summary-card { box-shadow: none !important; border: 1px solid #999 !important; }
            .summary-box { display: flex !important; }
            .print-only-title { display: block !important; }
            tr { page-break-inside: avoid; break-inside: avoid; }
            .detalle-item { display: flex !important; justify-content: space-between !important; }
        }

        /* Título que solo se ve en el papel impreso, oculto en la pantalla normal */
        .print-only-title { display: none; text-align: center; margin-bottom: 20px; }
    </style>
</head>
<body>

    <!-- Barra de Navegación Superior -->
    <div class="nav">
        <div>
            <strong> Cierre de Caja y Facturas</strong> | <?php echo htmlspecialchars($_SESSION['nombre']); ?>
        </div>
        <div class="nav-buttons">
            <a href="index.php" class="btn-nav"> Menú Admin</a>
            <a href="ventas.php" class="btn-nav"> Ir a Caja</a>
            <a href="logout.php" class="btn-nav btn-logout">Cerrar Sesión</a>
        </div>
    </div>

    <!-- Encabezado visible únicamente al momento de imprimir el documento -->
    <div class="print-only-title">
        <h1 style="margin:0;"> QUIOSCO - INFORME DE CIERRE DE CAJA</h1>
        <h3 style="margin:5px 0; color:#555;"><?php echo htmlspecialchars($titulo_reporte); ?></h3>
        <p style="font-size:0.85em; color:#777;">Generado el <?php echo date('d/m/Y H:i'); ?></p>
    </div>

    <!-- Filtros de fecha y Botón de Impresión -->
    <div class="card filter-card">
        <form method="GET" class="filter-form">
            <label>Tipo de Cierre:</label>
            <select name="tipo" onchange="this.form.submit()">
                <option value="dia" <?php if ($filtro_tipo === 'dia') echo 'selected'; ?>> Cierre Diario</option>
                <option value="mes" <?php if ($filtro_tipo === 'mes') echo 'selected'; ?>> Cierre Mensual</option>
                <option value="rango" <?php if ($filtro_tipo === 'rango') echo 'selected'; ?>> Rango de Fechas</option>
                <option value="todo" <?php if ($filtro_tipo === 'todo') echo 'selected'; ?>> Todo el Historial</option>
            </select>

            <?php if ($filtro_tipo === 'dia'): ?>
                <label>Fecha:</label>
                <input type="date" name="fecha" value="<?php echo htmlspecialchars($fecha_filtro); ?>">
            <?php elseif ($filtro_tipo === 'mes'): ?>
                <label>Mes:</label>
                <input type="month" name="mes" value="<?php echo htmlspecialchars($mes_filtro); ?>">
            <?php elseif ($filtro_tipo === 'rango'): ?>
                <label>Desde:</label>
                <input type="date" name="desde" value="<?php echo htmlspecialchars($fecha_desde); ?>">
                <label>Hasta:</label>
                <input type="date" name="hasta" value="<?php echo htmlspecialchars($fecha_hasta); ?>">
            <?php endif; ?>

            <button type="submit" class="btn-filter"> Filtrar</button>
            <a href="cierre_caja.php?tipo=todo" class="btn-all">Ver Todas</a>
            <button type="button" onclick="window.print()" class="btn-print" style="margin-left:auto;"> Imprimir Cierre / Comprobantes</button>
        </form>
    </div>

    <!-- Tarjetas de resumen del período -->
    <div class="summary-box">
        <div class="summary-card">
            <h3>TOTAL DE TICKETS / FACTURAS</h3>
            <div class="number"><?php echo $totales['total_ventas']; ?></div>
        </div>
        <div class="summary-card" style="border-left-color: #2980b9;">
            <h3>TOTAL RECAUDADO (CIERRE)</h3>
            <div class="number" style="color:#27ae60;">$<?php echo number_format($totales['total_recaudado'], 2); ?></div>
        </div>
    </div>

    <!-- Tabla compacta de facturas emitidas -->
    <div class="card">
        <h2> Resumen de Facturas Emitidas (<?php echo count($ventasConDetalle); ?>)</h2>

        <?php if (!empty($ventasConDetalle)): ?>
            <table>
                <thead>
                    <tr>
                        <th style="width: 11%;">N° Ticket</th>
                        <th style="width: 16%;">Fecha y Hora</th>
                        <th style="width: 50%;">Artículos Vendidos (P. Unitario y Subtotal)</th>
                        <th style="width: 13%; text-align:right;">Total ($)</th>
                        <th class="col-accion" style="width: 10%; text-align:center;">Comprobante</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ventasConDetalle as $v): ?>
                        <tr>
                            <td style="font-weight:bold;">#<?php echo str_pad($v['id_venta'], 5, '0', STR_PAD_LEFT); ?></td>
                            <td style="color:#555;"><?php echo date('d/m/Y H:i', strtotime($v['fecha_hora'])); ?></td>
                            <td style="color:#333;">
                                <ul class="detalle-lista">
                                    <?php foreach ($v['items'] as $it): ?>
                                        <?php $p_unit = ($it['cantidad'] > 0) ? ($it['subtotal'] / $it['cantidad']) : $it['precio']; ?>
                                        <li class="detalle-item">
                                            <span>
                                                <strong><?php echo $it['cantidad']; ?>x</strong>
                                                <?php echo htmlspecialchars($it['nombre']); ?>
                                                <span class="detalle-punit">($<?php echo number_format($p_unit, 2); ?> c/u)</span>
                                            </span>
                                            <span class="detalle-subt">Subt: $<?php echo number_format($it['subtotal'], 2); ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </td>
                            <td style="text-align:right; font-weight:bold; color:#27ae60;">
                                $<?php echo number_format($v['total'], 2); ?>
                            </td>
                            <td class="col-accion" style="text-align:center;">
                                <a href="ticket.php?id=<?php echo $v['id_venta']; ?>" class="btn-ticket">Ver Ticket</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="text-align:center; color:#888; padding:20px;">No se registraron ventas en el período seleccionado.</p>
        <?php endif; ?>
    </div>

</body>
</html>
