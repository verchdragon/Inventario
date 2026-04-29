<?php
include 'init.php';
include 'auth.php';

if (!isset($_GET['telefono'])) {
    echo json_encode([]);
    exit;
}

$telefono = $_GET['telefono'];
$stmt = $conn->prepare("SELECT imei_anterior, equipo_anterior, modelo_anterior, fecha_cambio, motivo_cambio FROM historial_celulares WHERE telefono = ? ORDER BY fecha_cambio DESC");
$stmt->bind_param("s", $telefono);
$stmt->execute();
$result = $stmt->get_result();

$historial = [];
while ($row = $result->fetch_assoc()) {
    $historial[] = $row;
}

echo json_encode($historial);
