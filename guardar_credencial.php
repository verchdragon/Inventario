<?php
include 'conexion.php';

$id = $_POST['id'] ?? '';
$nombre = $_POST['nombre'];
$acceso = $_POST['acceso'];
$usuario = $_POST['usuario'];
$password = $_POST['password'];
$observaciones = $_POST['observaciones'];

if ($id) {
    // Actualizar
    $sql = "UPDATE credenciales SET nombre=?, acceso=?, usuario=?, password=?, observaciones=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssi", $nombre, $acceso, $usuario, $password, $observaciones, $id);
} else {
    // Insertar
    $sql = "INSERT INTO credenciales (nombre, acceso, usuario, password, observaciones) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssss", $nombre, $acceso, $usuario, $password, $observaciones);
}

echo $stmt->execute() ? "Credencial guardada correctamente" : "Error: " . $stmt->error;
$stmt->close();
$conn->close();
