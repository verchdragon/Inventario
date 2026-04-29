<?php
include 'init.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id               = $_POST['id'] ?? null;
    $tipo_servicio    = $_POST['tipo_servicio'];
    $numero           = $_POST['numero'];
    $ancho_banda      = $_POST['ancho_banda'];
    $compania         = $_POST['compania'];
    $precio           = $_POST['precio'];
    $sucursal         = $_POST['sucursal'];
    $fecha_alta       = $_POST['fecha_alta'];
    $estatus          = $_POST['estatus'];
    $observaciones    = $_POST['observaciones'];

    if ($id) {
        // EDITAR
        $stmt = $conn->prepare("UPDATE conectividad SET tipo_servicio=?, numero_telefonico=?, ancho_banda=?, compania=?, precio_mensual=?, sucursal_id=?, fecha_alta=?, estatus=?, observaciones=? WHERE id=?");
        $stmt->bind_param("ssssdisssi", $tipo_servicio, $numero, $ancho_banda, $compania, $precio, $sucursal, $fecha_alta, $estatus, $observaciones, $id);
        $stmt->execute();
    } else {
        // NUEVO
        $stmt = $conn->prepare("INSERT INTO conectividad (tipo_servicio, numero_telefonico, ancho_banda, compania, precio_mensual, sucursal_id, fecha_alta, estatus, observaciones) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssdisss", $tipo_servicio, $numero, $ancho_banda, $compania, $precio, $sucursal, $fecha_alta, $estatus, $observaciones);
        $stmt->execute();
    }

    // ✅ Redirigir a la página principal
    header("Location: conectividad.php");
    exit;
}
?>
