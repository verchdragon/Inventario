<?php
include 'init.php';
include 'auth.php';

if (!in_array($_SESSION['rol'], ['admin', 'super_admin'])) {
    http_response_code(403);
    echo "Acceso denegado";
    exit;
}

// No duplicamos la conexión, ya existe $conn desde init.php

if (
    isset($_POST['id']) &&
    isset($_POST['motivo']) &&
    isset($_POST['fotoBaja1'])
) {
    $id      = intval($_POST['id']);
    $motivo  = $_POST['motivo'];
    $foto1   = $_POST['fotoBaja1'];
    $foto2   = $_POST['fotoBaja2'] ?? '';
    $foto3   = $_POST['fotoBaja3'] ?? '';

    $carpeta = 'uploads/';
    if (!is_dir($carpeta)) {
        mkdir($carpeta, 0777, true);
    }

    function guardarImagen($base64, $nombreArchivo, $carpeta) {
        $base64 = preg_replace('#^data:image/\w+;base64,#i', '', $base64);
        $base64 = str_replace(' ', '+', $base64);
        $data   = base64_decode($base64);
        $archivo = $carpeta . $nombreArchivo;
        file_put_contents($archivo, $data);
        return $archivo;
    }

    $timestamp = date('Ymd_His');
    $ruta1 = !empty($foto1) ? guardarImagen($foto1, "baja_{$id}_1_{$timestamp}.png", $carpeta) : null;
    $ruta2 = !empty($foto2) ? guardarImagen($foto2, "baja_{$id}_2_{$timestamp}.png", $carpeta) : null;
    $ruta3 = !empty($foto3) ? guardarImagen($foto3, "baja_{$id}_3_{$timestamp}.png", $carpeta) : null;

    $sql = "UPDATE equipos SET eliminado = 1, motivo_baja = ?, foto_baja = ?, foto_baja1 = ?, foto_baja2 = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssi", $motivo, $ruta1, $ruta2, $ruta3, $id);

    if ($stmt->execute()) {
        echo "ok";
    } else {
        http_response_code(500);
        echo "Error al actualizar: " . $stmt->error;
    }

} else {
    http_response_code(400);
    echo "Error: Datos incompletos.";
}

$conn->close();
