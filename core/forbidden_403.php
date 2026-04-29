<?php
// /inventario/core/forbidden_403.php
// Pequeña vista para 403
if (session_status() === PHP_SESSION_NONE) session_start();
$base_url = "/inventario/";
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>403 | Acceso denegado</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
  <div class="container py-5">
    <div class="text-center">
      <h1 class="display-5 text-danger">403</h1>
      <p class="lead">No tienes permisos para acceder a este módulo.</p>
      <a class="btn btn-primary" href="<?= $base_url ?>index.php">Volver al inicio</a>
    </div>
  </div>
</body>
</html>
