<?php
session_start();
require_once __DIR__ . '/../core/init.php';
require_once __DIR__ . '/../core/auth.php';

header('Content-Type: application/json');

if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['admin','super_admin'])) {
    echo json_encode(['exito' => false, 'mensaje' => 'Acceso denegado.']);
    exit;
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(['exito' => false, 'mensaje' => 'ID inválido.']);
    exit;
}

// Evita eliminar el último admin
$admins = $conn->query("SELECT COUNT(*) AS c FROM usuarios WHERE rol='admin'")->fetch_assoc()['c'];
$es_admin = $conn->query("SELECT rol FROM usuarios WHERE id=$id")->fetch_assoc()['rol'] ?? '';

if ($es_admin === 'admin' && $admins <= 1) {
    echo json_encode(['exito' => false, 'mensaje' => 'No puedes eliminar el último administrador.']);
    exit;
}

$stmt = $conn->prepare("DELETE FROM usuarios WHERE id = ?");
$stmt->bind_param('i', $id);
$ok = $stmt->execute();
$stmt->close();

if ($ok) {
    echo json_encode(['exito' => true, 'mensaje' => 'Usuario eliminado correctamente.']);
} else {
    echo json_encode(['exito' => false, 'mensaje' => 'Error al eliminar usuario.']);
}

$conn->close();
?>
