<?php
include 'init.php';
session_start();

$id_usuario   = intval($_POST['id']);
$nuevo_rol    = $_POST['rol'] ?? null;

// Verifica el rol actual del usuario que se intenta editar
$usuario_data = $conn->query("SELECT rol FROM usuarios WHERE id = $id_usuario")->fetch_assoc();
$rol_actual_usuario = $usuario_data['rol'];

// Si NO eres super_admin y estás intentando editar a un super_admin, se bloquea
if ($_SESSION['rol'] !== 'super_admin' && $rol_actual_usuario === 'super_admin') {
    header("Location: solicitudes.php?error=editar_superadmin");
    exit;
}

$nueva_pass   = !empty($_POST['nueva_password']) ? password_hash($_POST['nueva_password'], PASSWORD_DEFAULT) : null;
$zona_id      = isset($_POST['zona_id']) && $_POST['zona_id'] !== '' ? intval($_POST['zona_id']) : null;
$sucursal_id  = isset($_POST['sucursal_id']) && $_POST['sucursal_id'] !== '' ? intval($_POST['sucursal_id']) : null;

$rol_actual_sesion = $_SESSION['rol'] ?? '';

// Obtener rol del usuario que se intenta modificar
$sql = "SELECT rol FROM usuarios WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_usuario);
$stmt->execute();
$result = $stmt->get_result();
$usuario = $result->fetch_assoc();
$stmt->close();

if (!$usuario) {
    header("Location: solicitudes.php?error=no_encontrado");
    exit;
}

$rol_usuario_anterior = $usuario['rol'];

// ❌ Si el usuario que edita NO es super_admin y está intentando modificar a un super_admin, se bloquea
if ($rol_usuario_anterior === 'super_admin' && $rol_actual_sesion !== 'super_admin') {
    header("Location: solicitudes.php?error=editar_superadmin_bloqueado");
    exit;
}

// ❌ Si se intenta convertir a alguien en super_admin y no eres super_admin, se bloquea
if ($nuevo_rol === 'super_admin' && $rol_actual_sesion !== 'super_admin') {
    header("Location: solicitudes.php?error=asignar_superadmin_bloqueado");
    exit;
}

// ❌ Si se está intentando quitar el único admin
if ($rol_usuario_anterior === 'admin' && $nuevo_rol !== 'admin') {
    $admin_count = $conn->query("SELECT COUNT(*) AS total FROM usuarios WHERE rol = 'admin'")->fetch_assoc()['total'];
    if ($admin_count <= 1) {
        header("Location: solicitudes.php?error=ultimo_admin");
        exit;
    }
}

// Armar la consulta
if ($nueva_pass) {
    $stmt = $conn->prepare("UPDATE usuarios SET rol = ?, zona_id = ?, sucursal_id = ?, password = ? WHERE id = ?");
    $stmt->bind_param("siisi", $nuevo_rol, $zona_id, $sucursal_id, $nueva_pass, $id_usuario);
} else {
    $stmt = $conn->prepare("UPDATE usuarios SET rol = ?, zona_id = ?, sucursal_id = ? WHERE id = ?");
    $stmt->bind_param("siii", $nuevo_rol, $zona_id, $sucursal_id, $id_usuario);
}

if ($stmt->execute()) {
    header("Location: solicitudes.php?success=actualizado");
} else {
    echo "❌ Error al actualizar: " . $stmt->error;
}
$stmt->close();
$conn->close();
?>
