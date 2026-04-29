<?php
// ============================================================
//  mod_mantenimiento/ajax_check_fecha.php
//  Endpoint AJAX que devuelve cuántas visitas hay en una fecha.
//  Usado por agendar.php para validar máximo 2 por día.
// ============================================================

require_once __DIR__ . '/../core/init.php';
require_once __DIR__ . '/../core/auth.php';

header('Content-Type: application/json; charset=utf-8');

$fecha = trim($_GET['fecha'] ?? '');

// Validar formato de fecha
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
    echo json_encode(['total' => 0]);
    exit;
}

// Contar visitas programadas o en curso para esa fecha (no canceladas)
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM mant_visitas WHERE fecha = ? AND estado NOT IN ('cancelada')");
$stmt->bind_param("s", $fecha);
$stmt->execute();
$total = (int)$stmt->get_result()->fetch_assoc()['total'];
$stmt->close();
$conn->close();

echo json_encode(['total' => $total]);