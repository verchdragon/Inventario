<?php
include 'init.php';

if (!isset($_POST['numero_empleado'])) {
    echo "Falta el número de empleado.";
    exit;
}

$id = intval($_POST['numero_empleado']);
$nombre = $conn->real_escape_string($_POST['nombre']);
$paterno = $conn->real_escape_string($_POST['ap_paterno']);
$materno = $conn->real_escape_string($_POST['ap_materno']);
$puesto = $conn->real_escape_string($_POST['puesto']);
$mov = $conn->real_escape_string($_POST['mov_actual']);
$tel = $conn->real_escape_string($_POST['telefono']);
$depto = $conn->real_escape_string($_POST['departamento']);
$estatus = $conn->real_escape_string($_POST['estatus']);

$sql = "UPDATE empleados SET 
    nombre = '$nombre',
    ap_paterno = '$paterno',
    ap_materno = '$materno',
    puesto = '$puesto',
    mov_actual = '$mov',
    telefono = '$tel',
    departamento = '$depto',
    estatus = '$estatus'
    WHERE numero_empleado = $id";

if ($conn->query($sql)) {
    echo "Empleado actualizado correctamente.";
} else {
    echo "Error al actualizar: " . $conn->error;
}
