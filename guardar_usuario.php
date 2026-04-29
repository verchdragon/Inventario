<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();

// Conexión
$conn = new mysqli("localhost", "root", "", "inventario", 3307);
if ($conn->connect_error) die("Error de conexión: " . $conn->connect_error);

// Captura y preparación
$nombre   = $_POST['nombre_completo'] ?? '';
$usuario  = $_POST['usuario'] ?? '';
$password = password_hash($_POST['password'], PASSWORD_DEFAULT);
$rol      = 'usuario'; // siempre forzado

// Validación básica
if (empty($nombre) || empty($usuario) || empty($_POST['password'])) {
    echo "❌ Faltan campos obligatorios.";
    exit;
}

// Consulta preparada
$stmt = $conn->prepare("INSERT INTO usuarios (nombre_completo, usuario, password, rol) VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssss", $nombre, $usuario, $password, $rol);

// Ejecución
if ($stmt->execute()) {
    echo "<script>
    alert('✅ Usuario registrado exitosamente.');
    window.location.href = 'login.php';
</script>";
exit;

} else {
    echo "❌ Error al guardar: " . $stmt->error;
}
