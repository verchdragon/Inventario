<?php
include 'init.php';
session_start();

if ($_SESSION['rol'] !== 'admin') {
    echo "<script>alert('Acceso denegado'); window.location='solicitud_refaccion.php';</script>";
    exit;
}

$folio = $_GET['folio'] ?? '';

if ($folio) {
    $stmt = $conn->prepare("DELETE FROM solicitudes_refaccion WHERE folio = ?");
    $stmt->bind_param("s", $folio);
    if ($stmt->execute()) {
        echo "<script>alert('Folio $folio eliminado correctamente'); window.location='solicitud_refaccion.php';</script>";
    } else {
        echo "<script>alert('Error al eliminar el folio'); window.location='solicitud_refaccion.php';</script>";
    }
} else {
    echo "<script>alert('Folio no especificado'); window.location='solicitud_refaccion.php';</script>";
}
?>
