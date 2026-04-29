<?php
session_start();
if (!isset($_SESSION['loggedin'])) {
    header('Location: login.php');
    exit();
}
include 'layout.php';
include 'includes/config.php';

// Obtener zonas y sucursales
$zonas_query = "SELECT * FROM zonas";
$zonas_result = $conn->query($zonas_query);
$zonas = [];
while ($row = $zonas_result->fetch_assoc()) {
    $zonas[] = $row;
}
?>
<div class="content-wrapper p-4">
  <div class="container-fluid">
    <h2 class="mb-4 text-primary">Zonas y Sucursales</h2>
    <div class="d-flex flex-wrap mb-3">
      <?php foreach ($zonas as $zona): ?>
        <button class="btn btn-primary m-2 zona-btn" data-bs-toggle="collapse" data-bs-target="#zona<?= $zona['id'] ?>">
          <i class="fas fa-map-marker-alt"></i> <?= strtoupper($zona['nombre']) ?>
        </button>
      <?php endforeach; ?>
    </div>

    <?php foreach ($zonas as $zona): ?>
      <div class="collapse" id="zona<?= $zona['id'] ?>">
        <div class="card card-body mb-3">
          <h5><?= $zona['nombre'] ?></h5>
          <ul class="list-group">
            <?php
            $sucursales_query = "SELECT * FROM sucursales WHERE zona_id = " . $zona['id'];
            $sucursales_result = $conn->query($sucursales_query);
            while ($sucursal = $sucursales_result->fetch_assoc()):
            ?>
              <li class="list-group-item d-flex justify-content-between align-items-center">
                <a href="#" class="sucursal-link text-primary fw-bold" data-id="<?= $sucursal['id'] ?>" data-bs-toggle="modal" data-bs-target="#sucursalModal">
                  <?= strtoupper($sucursal['nombre']) ?>
                </a>
              </li>
            <?php endwhile; ?>
          </ul>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- Modal -->
<div class="modal fade" id="sucursalModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="sucursalModalLabel">Detalles de la Sucursal</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p><strong>Gerente:</strong> <span id="sucursal-gerente"></span></p>
        <p><strong>Subgerente:</strong> <span id="sucursal-subgerente"></span></p>
        <p><strong>Teléfono:</strong> <a href="#" id="sucursal-telefono-link" target="_blank"><span id="sucursal-telefono"></span></a></p>
        <p><strong>Correo:</strong> <span id="sucursal-correo"></span></p>
        <p><strong>Facebook:</strong> <span id="sucursal-facebook"></span></p>
        <p><strong>Dirección:</strong> <span id="sucursal-direccion"></span></p>
        <p><strong>Anydesk Principal:</strong> <span id="sucursal-anydesk-principal"></span></p>
        <p><strong>Anydesk Secundario:</strong> <span id="sucursal-anydesk-secundario"></span></p>
      </div>
    </div>
  </div>
</div>

<script src="sucursal_modal.js"></script>