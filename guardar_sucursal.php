<?php
require_once 'conexion.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $zona_id = $_POST['zona_id'];
    $nombre = $_POST['nombre'];
    $gerente = $_POST['gerente'];
    $subgerente = $_POST['subgerente'];
    $telefono = $_POST['telefono'];
    $correo = $_POST['correo'];
    $facebook = $_POST['facebook'];
    $direccion = $_POST['direccion'];
    $anydeskPrincipal = $_POST['anydesk_principal'];
    $anydeskSecundario = $_POST['anydesk_secundario'];

    // Verificar si ya existe esa sucursal en esa zona
    $check = $conn->prepare("SELECT id FROM sucursales WHERE nombre = ? AND zona_id = ?");
    $check->bind_param("si", $nombre, $zona_id);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        echo '<script>alert("Esta sucursal ya está registrada en esa zona."); window.history.back();</script>';
        exit();
    }

    $sql = "INSERT INTO sucursales (zona_id, nombre, gerente, subgerente, telefono, correo, facebook, direccion, anydesk_principal, anydesk_secundario)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isssssssss", $zona_id, $nombre, $gerente, $subgerente, $telefono, $correo, $facebook, $direccion, $anydeskPrincipal, $anydeskSecundario);

    if ($stmt->execute()) {
        echo '<script>alert("Sucursal guardada correctamente"); window.location.href = "registrar_sucursal.php";</script>';
    } else {
        echo '<script>alert("Error al guardar la sucursal"); window.history.back();</script>';
    }

    $stmt->close();
    $check->close();
    $conn->close();
}
?>