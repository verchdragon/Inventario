<?php
include 'conexion.php';
$id = $_POST['id'];
$sql = "DELETE FROM credenciales WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
echo $stmt->execute() ? "Credencial eliminada" : "Error al eliminar: " . $stmt->error;
$stmt->close();
$conn->close();
