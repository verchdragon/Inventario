<?php
include 'auth.php';
include 'layout.php';
include 'init.php';

$rol            = $_SESSION['rol'] ?? '';
$zona_id        = $_SESSION['zona_id'] ?? null;
$sucursal_id    = $_SESSION['sucursal_id'] ?? null;
$usuario_nombre = $_SESSION['nombre'] ?? '';

// Mes actual o seleccionado
$mes_filtro   = $_GET['mes'] ?? date('m');
$year_actual  = date('Y');

$meses = [
    '01' => 'Enero', '02' => 'Febrero', '03' => 'Marzo', '04' => 'Abril',
    '05' => 'Mayo', '06' => 'Junio', '07' => 'Julio', '08' => 'Agosto',
    '09' => 'Septiembre', '10' => 'Octubre', '11' => 'Noviembre', '12' => 'Diciembre'
];

// Base de la consulta
$where = "WHERE 1=1";

// Filtro de mes
if ($mes_filtro !== 'todos') {
    $where .= " AND MONTH(ts.fecha_reporte) = '$mes_filtro' AND YEAR(ts.fecha_reporte) = '$year_actual'";
}

// Filtro por rol
if ($rol === 'usuario' && $sucursal_id) {
    $where .= " AND ts.sucursal_id = $sucursal_id";
} elseif ($rol === 'supervisor' && $zona_id) {
    $where .= " AND (ts.sucursal_id IN (SELECT id FROM sucursales WHERE zona_id = $zona_id) OR ts.nombre_reporta = '$usuario_nombre')";
}

// Consulta principal
$query = "
    SELECT tipo_problema, s.nombre AS sucursal, descripcion, COUNT(*) AS total
    FROM tickets_soporte ts
    LEFT JOIN sucursales s ON ts.sucursal_id = s.id
    $where
    GROUP BY tipo_problema, s.nombre, descripcion
    ORDER BY tipo_problema, total DESC
";
$result = $conn->query($query);

// Procesar resultados
$datos = [];
while ($row = $result->fetch_assoc()) {
    $tipo = $row['tipo_problema'] ?: 'Sin Clasificar';
    $sucursal = $row['sucursal'] ?: 'Sin Sucursal';
    $descripcion = $row['descripcion'] ?: 'Sin Descripción';

    $datos[$tipo]['total'] = ($datos[$tipo]['total'] ?? 0) + $row['total'];
    $datos[$tipo]['sucursales'][$sucursal]['total'] = ($datos[$tipo]['sucursales'][$sucursal]['total'] ?? 0) + $row['total'];
    $datos[$tipo]['sucursales'][$sucursal]['detalles'][$descripcion] = ($datos[$tipo]['sucursales'][$sucursal]['detalles'][$descripcion] ?? 0) + $row['total'];
}

// Conteo total para estadística general
$total_tickets = array_sum(array_column($datos, 'total'));
?>

<div class="container mt-4">
    <h2 class="text-primary mb-4">📊 Estadísticas Generales de Tickets</h2>

    <!-- Filtro de mes -->
    <form method="GET" class="mb-4 d-flex align-items-center">
        <label class="me-2 fw-bold">Mes:</label>
        <select name="mes" class="form-select w-auto me-2" onchange="this.form.submit()">
            <option value="todos" <?= ($mes_filtro === 'todos') ? 'selected' : '' ?>>Todos</option>
            <?php foreach ($meses as $num => $nombre): ?>
                <option value="<?= $num ?>" <?= ($mes_filtro === $num) ? 'selected' : '' ?>>
                    <?= $nombre ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>

    <!-- Estadística general -->
    <div class="alert alert-primary fw-bold shadow-sm">
        Total de tickets registrados <?= ($mes_filtro !== 'todos') ? "en " . $meses[$mes_filtro] : "en todos los meses" ?>:
        <span class="text-dark fs-5"> <?= $total_tickets ?> </span>
    </div>

    <?php if (empty($datos)): ?>
        <div class="alert alert-warning">No hay reportes disponibles para el mes seleccionado.</div>
    <?php endif; ?>

    <?php foreach ($datos as $tipo => $info): ?>
        <div class="card mb-4 border-dark shadow">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0"><?= strtoupper($tipo) ?> (Total: <?= $info['total'] ?>)</h5>
            </div>
            <div class="card-body bg-light">
                <?php foreach ($info['sucursales'] as $sucursal => $suc_data): ?>
                    <div class="mb-3">
                        <h6 class="text-primary">
                            🏢 <?= $sucursal ?> - <span class="badge bg-primary"><?= $suc_data['total'] ?> tickets</span>
                        </h6>
                        <ul class="list-group">
                            <?php foreach ($suc_data['detalles'] as $detalle => $cantidad): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <?= $detalle ?>
                                    <span class="badge bg-secondary rounded-pill"><?= $cantidad ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Alertas de éxito con SweetAlert -->
<?php if (isset($_GET['alerta']) && $_GET['alerta'] === 'ok'): ?>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        Swal.fire({
            icon: 'success',
            title: 'Consulta generada',
            text: 'Las estadísticas se han cargado correctamente.',
            showConfirmButton: false,
            timer: 2000
        });
    </script>
<?php endif; ?>

<?php include 'footer.php'; ?>
<?php $conn->close(); ?>
