<?php
session_start();            // 🔥 OBLIGATORIO al inicio
include __DIR__ . "/core/auth.php";
include __DIR__ . "/core/init.php";
include __DIR__ . "/core/permissions.php";
include __DIR__ . "/core/_header.php";
?>

<div class="container mt-5">
  <div class="text-center">
    <h2>👋 Bienvenido, <?= isset($_SESSION['nombre']) ? htmlspecialchars($_SESSION['nombre']) : 'Usuario' ?></h2>
    <p>Selecciona una opción del menú de la izquierda para comenzar.</p>
    <img src="images/welcome_user.png" alt="Bienvenido" class="img-fluid" style="max-width: 300px;">
  </div>
</div>

<?php include __DIR__ . "/core/_footer.php"; ?>
