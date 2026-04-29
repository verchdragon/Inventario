<?php
include 'conexion.php';

$numero = isset($_GET['numero']) ? intval($_GET['numero']) : 0;
$response = ['nombre' => ''];

if ($numero > 0) {
    $sql = "SELECT nombre, ap_paterno, ap_materno FROM empleados WHERE numero_empleado = $numero";
    $res = $conn->query($sql);

    if ($res && $res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $response['nombre'] = trim($row['nombre'] . ' ' . $row['ap_paterno'] . ' ' . $row['ap_materno']);
    }
}

echo json_encode($response);
