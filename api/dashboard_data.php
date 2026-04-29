<?php
header('Content-Type: application/json');

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "inventario";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(['error' => 'Conexión fallida']);
    exit;
}

function getCount($conn, $query) {
    $result = $conn->query($query);
    if ($result && $row = $result->fetch_assoc()) {
        return isset($row['total']) ? (int)$row['total'] : 0;
    }
    return 0;
}

$response = [
    'solicitudes'         => getCount($conn, "SELECT COUNT(*) AS total FROM solicitudes_refaccion WHERE estatus = 'Solicitado'"),
    'entregas_pendientes' => getCount($conn, "SELECT COUNT(*) AS total FROM solicitudes_refaccion WHERE estatus = 'Entregado'"),
    'equipos_activos'     => getCount($conn, "SELECT COUNT(*) AS total FROM equipos WHERE eliminado = 0"),
    'equipos_baja'        => getCount($conn, "SELECT COUNT(*) AS total FROM equipos WHERE eliminado = 1"),
    'tickets_abiertos'    => getCount($conn, "SELECT COUNT(*) AS total FROM tickets_soporte WHERE estado = 'Abierto'"),
    'tickets_cerrados'    => getCount($conn, "SELECT COUNT(*) AS total FROM tickets_soporte WHERE estado = 'Cerrado'"),
    'tickets_totales'     => getCount($conn, "SELECT COUNT(*) AS total FROM tickets_soporte"),
];

echo json_encode($response);
$conn->close();
