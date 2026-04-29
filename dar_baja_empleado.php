<?php
include 'init.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $conn->query("UPDATE empleados SET estatus = 'Inactivo' WHERE numero_empleado = $id");
    echo "Empleado dado de baja correctamente.";
} else {
    echo "ID no recibido.";
}
