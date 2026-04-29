<?php
include 'init.php';
header('Content-Type: application/json');

$query = "SELECT c.id, c.fecha, c.hora, s.nombre AS title FROM citas c JOIN sucursales s ON c.sucursal_id = s.id";
$result = $conn->query($query);

$eventos = [];
while ($row = $result->fetch_assoc()) {
    $eventos[] = [
        "id" => $row['id'],
        "title" => $row['title'],
        "start" => $row['fecha'] . 'T' . $row['hora']
    ];
}
echo json_encode($eventos);
?>