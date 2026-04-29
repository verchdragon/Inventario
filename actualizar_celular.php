<?php
include 'init.php';
include 'auth.php';

if (!in_array($_SESSION['rol'], ['admin', 'super_admin'])) {
    header("Location: inicio_usuario.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $telefono = $_POST['telefono'];

    // Nuevos valores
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

    // Obtener los valores actuales antes de actualizar
    $consulta = $conn->prepare("SELECT * FROM celulares WHERE telefono = ?");
    $consulta->bind_param("s", $telefono);
    $consulta->execute();
    $resultado = $consulta->get_result();

    if ($resultado->num_rows === 1) {
        $anterior = $resultado->fetch_assoc();

        // Si cambió equipo, modelo o IMEI → guardar en historial
        if (
            $anterior['imei'] !== $imei ||
            $anterior['modelo'] !== $modelo ||
            $anterior['equipo'] !== $equipo
        ) {
            $insertHistorial = $conn->prepare("
                INSERT INTO historial_celulares (telefono, nombre, imei_anterior, equipo_anterior, modelo_anterior, motivo_cambio)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $motivo = "Actualización general por admin";
            $insertHistorial->bind_param("ssssss",
                $telefono, $anterior['nombre'], $anterior['imei'], $anterior['equipo'], $anterior['modelo'], $motivo
            );
            $insertHistorial->execute();
            $insertHistorial->close();
        }

        // Actualizar los datos
        $update = $conn->prepare("
            UPDATE celulares SET
                nombre = ?, puesto = ?, zona = ?, imei = ?, nombre_plan = ?, monto_renta = ?,
                equipo = ?, modelo = ?, duracion_plan = ?, fecha_inicio = ?, fecha_termino = ?, mdm = ?
            WHERE telefono = ?
        ");
        $update->bind_param("sssssdssissss",
            $nombre, $puesto, $zona, $imei, $nombre_plan, $monto_renta,
            $equipo, $modelo, $duracion_plan, $fecha_inicio, $fecha_termino, $mdm, $telefono
        );

        if ($update->execute()) {
            echo "<script>alert('✅ Celular actualizado correctamente.'); window.location.href='celulares.php';</script>";
        } else {
            echo "<script>alert('❌ Error al actualizar.'); history.back();</script>";
        }

        $update->close();
    } else {
        echo "<script>alert('No se encontró el número.'); history.back();</script>";
    }
} else {
    header("Location: celulares.php");
    exit;
}

$conn->close();
