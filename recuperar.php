<?php
session_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Recuperar contraseña</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <div class="container py-5">
    <div class="card mx-auto" style="max-width: 450px;">
      <div class="card-body">
        <h5 class="card-title text-center">Recuperar contraseña</h5>

        <form action="recuperar_enviar.php" method="POST">
          <div class="mb-3">
            <label class="form-label">Nombre de usuario</label>
            <input type="text" name="usuario" class="form-control" required>
          </div>
          <button type="submit" class="btn btn-warning w-100">Solicitar ayuda</button>
        </form>

        <div class="text-center mt-3">
          <a href="login.php">Volver al inicio de sesión</a>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
