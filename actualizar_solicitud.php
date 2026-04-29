<?php
include 'init.php';
include 'auth.php';

if (!in_array($_SESSION['rol'], ['admin', 'super_admin'])) {
    http_response_code(403);
    echo "Acceso denegado";
    exit;
}

if (
    isset($_POST['id']) &&
    isset($_POST['sucursal']) &&
    isset($_POST['tipo']) &&
    isset($_POST['marca']) &&
    isset($_POST['modelo']) &&
    isset($_POST['detalle'])
) {
    $id = (int) $_POST['id'];
    $sucursal = $conn->real_escape_string($_POST['sucursal']);
    $tipo     = $conn->real_escape_string($_POST['tipo']);
    $marca    = $conn->real_escape_string($_POST['marca']);
    $modelo   = $conn->real_escape_string($_POST['modelo']);
    $detalle  = $conn->real_escape_string($_POST['detalle']);

    $stmt = $conn->prepare("
        UPDATE solicitudes_refaccion
        SET sucursal = ?, tipo = ?, marca = ?, modelo = ?, detalle = ?
        WHERE id = ?
    ");
    $stmt->bind_param("sssssi", $sucursal, $tipo, $marca, $modelo, $detalle, $id);

    if ($stmt->execute()) {
        echo "Solicitud actualizada correctamente.";
    } else {
        http_response_code(500);
        echo "Error al actualizar la solicitud.";
    }

    $stmt->close();
} else {
    http_response_code(400);
    echo "Datos incompletos.";
}

$conn->close();
