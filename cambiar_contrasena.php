<?php
session_start();
if ($_SESSION['rol'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "inventario", 3307);
if ($conn->connect_error) die("Conexión fallida");

$usuario = $_POST['usuario']; // <-- DEFINIR ANTES DE USAR EN CONSULTAS
$nueva = password_hash($_POST['nueva_password'], PASSWORD_DEFAULT);

// Verifica si el usuario existe
$stmt = $conn->prepare("SELECT id FROM usuarios WHERE usuario = ?");
$stmt->bind_param("s", $usuario);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    header("Location: solicitudes.php?error=no_existe");
    exit;
}

// Actualiza la contraseña
$stmt = $conn->prepare("UPDATE usuarios SET password = ?, solicitud_cambio = 0 WHERE usuario = ?");
$stmt->bind_param("ss", $nueva, $usuario);
$stmt->execute();

// Elimina la solicitud de la tabla
$conn->query("DELETE FROM solicitudes_recuperacion WHERE usuario = '$usuario'");

header("Location: solicitudes.php?success=contrasena_cambiada");
exit;
?>
