<?php
include 'init.php';
header('Content-Type: application/json');

$folio = $_GET['folio'] ?? '';
if (!$folio) {
    echo json_encode(['error' => 'Folio no proporcionado']);
    exit;
}

$stmt = $conn->prepare("SELECT * FROM solicitudes_refaccion WHERE folio = ?");
$stmt->bind_param("s", $folio);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['error' => 'No se encontró la solicitud']);
    exit;
}

$row = $result->fetch_assoc();

echo json_encode([
    'folio'    => $row['folio'],
    'sucursal' => $row['sucursal'],
    'tipo'     => $row['tipo'],
    'marca'    => $row['marca'],
    'modelo'   => $row['modelo'],
    'detalle'  => $row['detalle'],
    'fecha'    => date("d/m/Y H:i", strtotime($row['fecha_solicitud']))
]);
?>
