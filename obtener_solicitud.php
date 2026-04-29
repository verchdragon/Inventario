<?php
include 'init.php';
header('Content-Type: application/json');
include 'auth.php';
if (!in_array($_SESSION['rol'], ['admin', 'super_admin'])) {
    echo json_encode(["error" => "Acceso denegado"]);
    exit;
}


if (isset($_POST['id'])) {
    $id = (int) $_POST['id'];

    $stmt = $conn->prepare("SELECT id, sucursal, tipo, marca, modelo, detalle FROM solicitudes_refaccion WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $resultado = $stmt->get_result();
        if ($resultado->num_rows > 0) {
            echo json_encode($resultado->fetch_assoc());
        } else {
            http_response_code(404);
            echo json_encode(["error" => "Solicitud no encontrada"]);
        }
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Error en la consulta"]);
    }
    $stmt->close();
} else {
    http_response_code(400);
    echo json_encode(["error" => "ID no proporcionado"]);
}

$conn->close();
