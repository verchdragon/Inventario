<?php
include 'init.php';
include 'auth.php';

// Solo admin o super_admin pueden eliminar
if (!in_array($_SESSION['rol'], ['admin', 'super_admin'])) {
    header("Location: inicio_usuario.php");
    exit;
}

// Verificar que viene el ID
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // Preparar y ejecutar la eliminación
    $stmt = $conn->prepare("DELETE FROM solicitudes_refaccion WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $stmt->close();
        $conn->close();
        header("Location: listar_solicitudes.php?mensaje=eliminado");
        exit;
    } else {
        error_log("❌ Error al eliminar solicitud: " . $stmt->error); // Para revisar en logs
        $stmt->close();
        $conn->close();
        header("Location: listar_solicitudes.php?mensaje=error_sql");
        exit;
    }
} else {
    // No llegó el ID
    header("Location: listar_solicitudes.php?mensaje=falta_id");
    exit;
}
?>
