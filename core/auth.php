<?php
include_once 'init.php'; // Este ya incluye session_start() correctamente

// Verificar que la sesión tenga los valores clave para considerar "logueado"
if (
    !isset($_SESSION['usuario']) ||
    !isset($_SESSION['rol']) ||
    !isset($_SESSION['id'])
) {
    header("Location: /inventario/login.php");
exit;

}
