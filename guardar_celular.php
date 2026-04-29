<?php
include 'init.php';
include 'auth.php';

// Solo admins pueden guardar
if (!in_array($_SESSION['rol'], ['admin', 'super_admin'])) {
    header("Location: inicio_usuario.php");
    exit;
}

// Validación básica
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $telefono = $_POST['telefono'];
    $nombre = $_POST['nombre'];
    $puesto = $_POST['puesto'];
    $zona = $_POST['zona'];
    $imei = $_POST['imei'];
    $nombre_plan = $_POST['nombre_plan'];
    $monto_renta = $_POST['monto_renta'];
    $equipo = $_POST['equipo'];
    $modelo = $_POST['modelo'];
    $duracion_plan = $_POST['duracion_plan'];
    $fecha_inicio = $_POST['fecha_inicio'];
    $fecha_termino = $_POST['fecha_termino'];
    $mdm = $_POST['mdm'];

    // Verificar si ya existe ese número
    $check = $conn->prepare("SELECT id FROM celulares WHERE telefono = ?");
    $check->bind_param("s", $telefono);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        echo "<script>alert('Ya existe un registro con ese número.'); history.back();</script>";
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO celulares (
        telefono, nombre, puesto, zona, imei, nombre_plan, monto_renta,
        equipo, modelo, duracion_plan, fecha_inicio, fecha_termino, mdm
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    $stmt->bind_param("ssssssdsissss", $telefono, $nombre, $puesto, $zona, $imei, $nombre_plan,
        $monto_renta, $equipo, $modelo, $duracion_plan, $fecha_inicio, $fecha_termino, $mdm);

    if ($stmt->execute()) {
        echo "<script>alert('✅ Celular registrado correctamente.'); window.location.href='celulares.php';</script>";
    } else {
        echo "<script>alert('❌ Error al guardar.'); history.back();</script>";
    }

    $stmt->close();
} else {
    header("Location: celulares.php");
    exit;
}

$conn->close();
