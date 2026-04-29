<?php
// /inventario/mod_equipos/exportar.php
session_start();
include __DIR__ . "/../core/auth.php";
include __DIR__ . "/../core/init.php"; // usa $conn

if (!in_array($_SESSION['rol'] ?? '', ['admin','super_admin'])) {
  http_response_code(403);
  echo "Acceso denegado";
  exit;
}

// Helpers para inspeccionar el esquema
function dbName(mysqli $conn): string {
  $r = $conn->query("SELECT DATABASE() AS db");
  return $r ? (string)$r->fetch_assoc()['db'] : '';
}
function tableExists(mysqli $conn, string $db, string $table): bool {
  $table = $conn->real_escape_string($table);
  $db    = $conn->real_escape_string($db);
  $q = $conn->query("SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA='{$db}' AND TABLE_NAME='{$table}' LIMIT 1");
  return $q && $q->num_rows > 0;
}
function columnExists(mysqli $conn, string $db, string $table, string $col): bool {
  $table = $conn->real_escape_string($table);
  $col   = $conn->real_escape_string($col);
  $db    = $conn->real_escape_string($db);
  $q = $conn->query("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='{$db}' AND TABLE_NAME='{$table}' AND COLUMN_NAME='{$col}' LIMIT 1");
  return $q && $q->num_rows > 0;
}

$db = dbName($conn);

// ¿Existen estas piezas?
$equipos_tiene_motivo     = columnExists($conn, $db, 'equipos', 'motivo_baja');
$equipos_tiene_sucursalid = columnExists($conn, $db, 'equipos', 'sucursal_id');

$t_hist_asig = tableExists($conn, $db, 'historial_asignaciones');
$ha_tiene_equipoid = $t_hist_asig && columnExists($conn, $db, 'historial_asignaciones', 'equipo_id');
$ha_tiene_motivo   = $t_hist_asig && columnExists($conn, $db, 'historial_asignaciones', 'motivo');
$ha_tiene_accion   = $t_hist_asig && columnExists($conn, $db, 'historial_asignaciones', 'accion');

$t_sucursales = tableExists($conn, $db, 'sucursales');
$suc_tiene_nombre = $t_sucursales && columnExists($conn, $db, 'sucursales', 'nombre');

// SELECT dinámico
$select = [
  "e.id",
  "e.familia",
  "e.sku",
  "e.descripcion",
  "e.marca",
  "e.modelo",
  "e.no_serie",
  "e.usuario",
  "e.asignado",
  "e.carta_responsiva",
  "e.eliminado"
];

// Sucursal (opcional)
$join = "";
if ($equipos_tiene_sucursalid && $t_sucursales && $suc_tiene_nombre) {
  $select[] = "s.nombre AS sucursal";
  $join    .= " LEFT JOIN sucursales s ON s.id = e.sucursal_id ";
} else {
  $select[] = "NULL AS sucursal";
}

// Motivo de baja
if ($equipos_tiene_motivo) {
  $select[] = "e.motivo_baja";
} elseif ($t_hist_asig && $ha_tiene_equipoid && $ha_tiene_motivo) {
  // Tomar el último motivo del historial del equipo (idealmente acción de BAJA/LIBERACION)
  if ($ha_tiene_accion) {
    $select[] = "(SELECT ha.motivo
                  FROM historial_asignaciones ha
                  WHERE ha.equipo_id = e.id
                    AND ha.accion IN ('BAJA','LIBERACION','LIBERACIÓN')
                  ORDER BY ha.id DESC
                  LIMIT 1) AS motivo_baja";
  } else {
    $select[] = "(SELECT ha.motivo
                  FROM historial_asignaciones ha
                  WHERE ha.equipo_id = e.id
                  ORDER BY ha.id DESC
                  LIMIT 1) AS motivo_baja";
  }
} else {
  $select[] = "NULL AS motivo_baja";
}

$sql = "SELECT " . implode(", ", $select) . "
        FROM equipos e
        {$join}
        ORDER BY e.id ASC";

$res = $conn->query($sql);
if (!$res) {
  http_response_code(500);
  echo "Error en consulta: " . $conn->error;
  exit;
}

// Nombre del archivo y headers
$filename = "equipos_" . date('Ymd_His') . ".xls";
if (ob_get_level()) { ob_end_clean(); }
header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");
echo "\xEF\xBB\xBF";
?>
<html>
<head><meta charset="UTF-8"></head>
<body>
<table border="1" cellspacing="0" cellpadding="4">
  <thead>
    <tr style="background:#f0f0f0;">
      <th>ID</th>
      <th>Familia</th>
      <th>SKU</th>
      <th>Descripción</th>
      <th>Marca</th>
      <th>Modelo</th>
      <th>No. Serie</th>
      <th>Usuario</th>
      <th>Asignado</th>
      <th>Carta Responsiva</th>
      <th>Eliminado</th>
      <th>Sucursal</th>
      <th>Motivo de Baja</th>
    </tr>
  </thead>
  <tbody>
<?php while ($row = $res->fetch_assoc()): ?>
    <tr>
      <td><?= (int)$row['id'] ?></td>
      <td><?= htmlspecialchars($row['familia'] ?? '') ?></td>
      <td><?= htmlspecialchars($row['sku'] ?? '') ?></td>
      <td><?= htmlspecialchars($row['descripcion'] ?? '') ?></td>
      <td><?= htmlspecialchars($row['marca'] ?? '') ?></td>
      <td><?= htmlspecialchars($row['modelo'] ?? '') ?></td>
      <td><?= htmlspecialchars($row['no_serie'] ?? '') ?></td>
      <td><?= htmlspecialchars($row['usuario'] ?? '') ?></td>
      <td><?= htmlspecialchars($row['asignado'] ?? '') ?></td>
      <td><?= htmlspecialchars($row['carta_responsiva'] ?? '') ?></td>
      <td><?= (int)($row['eliminado'] ?? 0) ?></td>
      <td><?= htmlspecialchars($row['sucursal'] ?? '') ?></td>
      <td><?= htmlspecialchars($row['motivo_baja'] ?? '') ?></td>
    </tr>
<?php endwhile; ?>
  </tbody>
</table>
</body>
</html>
<?php
exit;
