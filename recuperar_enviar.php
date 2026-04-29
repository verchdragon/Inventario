<?php
$usuario = $_POST['usuario'];
$fecha = date("Y-m-d H:i:s");
$admin_tel = "528117751710"; // Número del admin en formato internacional

// Conexión
$conn = new mysqli("localhost", "root", "", "inventario", 3307);
if ($conn->connect_error) die("Error: " . $conn->connect_error);

// Verifica que el usuario exista
$stmt = $conn->prepare("SELECT id FROM usuarios WHERE usuario = ?");
$stmt->bind_param("s", $usuario);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    echo "<script>alert('⚠️ El usuario no existe.'); window.location.href='recuperar.php';</script>";
    exit;
}

// Inserta en solicitudes_recuperacion
$stmt = $conn->prepare("INSERT INTO solicitudes_recuperacion (usuario, fecha) VALUES (?, ?)");
$stmt->bind_param("ss", $usuario, $fecha);
$stmt->execute();

// Marca solicitud_cambio = 1
$update = $conn->prepare("UPDATE usuarios SET solicitud_cambio = 1 WHERE usuario = ?");
$update->bind_param("s", $usuario);
$update->execute();

// Envía mensaje por WhatsApp Web
$mensaje = rawurlencode("📢 Hay una nueva solicitud de recuperación de contraseña del usuario *$usuario*.");
$url_whatsapp = "https://wa.me/$admin_tel?text=$mensaje";

// Redirige al login y luego abre WhatsApp en otra pestaña
echo "<script>
  window.open('$url_whatsapp', '_blank');
  alert('✅ Tu solicitud fue enviada al administrador.');
  window.location.href='login.php';
</script>";
?>
