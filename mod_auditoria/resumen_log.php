<?php
// =======================================================
// resumen_log.php
// Devuelve resumen general de log_movimientos (JSON)
// =======================================================
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../core/init.php';

// Forzar cabecera JSON
header('Content-Type: application/json; charset=utf-8');

// Verificar tabla
$sqlTotal = "SELECT COUNT(*) AS total FROM log_movimientos";
$resTotal = $conn->query($sqlTotal);
$total = ($resTotal && $resTotal->num_rows > 0) ? (int)$resTotal->fetch_assoc()['total'] : 0;

// Última acción registrada
$sqlUltima = "SELECT accion, fecha FROM log_movimientos ORDER BY fecha DESC LIMIT 1";
$resUltima = $conn->query($sqlUltima);
if ($resUltima && $resUltima->num_rows > 0) {
  $rowUltima = $resUltima->fetch_assoc();
  $ultima_accion = $rowUltima['accion'] . ' (' . date('d/m/Y H:i', strtotime($rowUltima['fecha'])) . ')';
} else {
  $ultima_accion = '-';
}

// Usuario con más movimientos
$sqlUsuario = "
  SELECT usuario, COUNT(*) AS total
  FROM log_movimientos
  WHERE usuario IS NOT NULL AND usuario <> ''
  GROUP BY usuario
  ORDER BY total DESC
  LIMIT 1
";
$resUsuario = $conn->query($sqlUsuario);
$usuario_top = ($resUsuario && $resUsuario->num_rows > 0)
  ? $resUsuario->fetch_assoc()['usuario']
  : '-';

// Acción más frecuente
$sqlAccion = "
  SELECT accion, COUNT(*) AS total
  FROM log_movimientos
  GROUP BY accion
  ORDER BY total DESC
  LIMIT 1
";
$resAccion = $conn->query($sqlAccion);
$accion_top = ($resAccion && $resAccion->num_rows > 0)
  ? $resAccion->fetch_assoc()['accion']
  : '-';

// Respuesta JSON
echo json_encode([
  'total'          => $total,
  'ultima_accion'  => $ultima_accion,
  'usuario_top'    => $usuario_top,
  'accion_top'     => $accion_top
], JSON_UNESCAPED_UNICODE);

$conn->close();
