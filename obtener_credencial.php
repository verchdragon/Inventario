<?php
include 'conexion.php';
$id = $_GET['id'];
$result = $conn->query("SELECT * FROM credenciales WHERE id = $id");
echo json_encode($result->fetch_assoc());
$conn->close();
