<?php
include 'init.php';

if (!isset($_GET['id'])) exit;
$id = intval($_GET['id']);

$sql = "SELECT * FROM empleados WHERE numero_empleado = $id";
$res = $conn->query($sql);
if (!$res || $res->num_rows === 0) exit("Empleado no encontrado");

$row = $res->fetch_assoc();
?>

<input type="hidden" name="numero_empleado" value="<?= $row['numero_empleado'] ?>">

<div class="row g-3">
    <div class="col-md-6">
        <label>Nombre:</label>
        <input type="text" name="nombre" class="form-control" value="<?= $row['nombre'] ?>">
    </div>
    <div class="col-md-6">
        <label>Apellido Paterno:</label>
        <input type="text" name="ap_paterno" class="form-control" value="<?= $row['ap_paterno'] ?>">
    </div>
    <div class="col-md-6">
        <label>Apellido Materno:</label>
        <input type="text" name="ap_materno" class="form-control" value="<?= $row['ap_materno'] ?>">
    </div>
    <div class="col-md-6">
        <label>Puesto:</label>
        <input type="text" name="puesto" class="form-control" value="<?= $row['puesto'] ?>">
    </div>
    <div class="col-md-6">
        <label>Movimiento:</label>
        <input type="date" name="mov_actual" class="form-control" value="<?= $row['mov_actual'] ?>">
    </div>
    <div class="col-md-6">
        <label>Teléfono:</label>
        <input type="text" name="telefono" class="form-control" value="<?= $row['telefono'] ?>">
    </div>
    <div class="col-md-6">
        <label>Departamento:</label>
        <input type="text" name="departamento" class="form-control" value="<?= $row['departamento'] ?>">
    </div>
    <div class="col-md-6">
        <label>Estatus:</label>
        <select name="estatus" class="form-control">
            <option value="Activo" <?= $row['estatus'] === 'Activo' ? 'selected' : '' ?>>Activo</option>
            <option value="Inactivo" <?= $row['estatus'] === 'Inactivo' ? 'selected' : '' ?>>Inactivo</option>
        </select>
    </div>
</div>
