<?php
include 'auth.php';
include 'layout.php';
include('init.php');


// Obtener zonas
$zonas = [];
$zonas_result = $conn->query("SELECT * FROM zonas");
while ($row = $zonas_result->fetch_assoc()) {
    $zonas[] = $row;
}
?>

<style>
  .content-wrapper {
    padding: 20px 40px 40px 20px !important;
  }
  .accordion-button {
    font-weight: bold;
  }
  .list-group-item {
    padding: 0.75rem 1rem;
  }
  .modal-body {
    font-size: 15px;
  }
</style>


  <h2 class="text-primary mb-4">Zonas y Sucursales</h2>

  <div class="mb-3 text-end">
    <a href="registrar_sucursal.php" class="btn btn-success">
      <i class="fas fa-plus-circle"></i> Agregar Sucursal
    </a>
  </div>

  <div class="accordion" id="zonasAccordion">
    <?php foreach ($zonas as $zona): ?>
      <div class="accordion-item">
        <h2 class="accordion-header" id="heading<?= $zona['id'] ?>">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#zona<?= $zona['id'] ?>" aria-expanded="false" aria-controls="zona<?= $zona['id'] ?>">
            <?= strtoupper($zona['nombre']) ?>
          </button>
        </h2>
        <div id="zona<?= $zona['id'] ?>" class="accordion-collapse collapse" aria-labelledby="heading<?= $zona['id'] ?>" data-bs-parent="#zonasAccordion">
          <div class="accordion-body">
            <h5 class="text-primary mb-3">Sucursal(es) en <?= $zona['nombre'] ?></h5>
            <ul class="list-group">
              <?php
              $sucursales_result = $conn->query("SELECT * FROM sucursales WHERE zona_id = " . $zona['id']);
              while ($sucursal = $sucursales_result->fetch_assoc()):
              ?>
              <li class="list-group-item d-flex justify-content-between align-items-center">
                <span class="fw-bold"><?= strtoupper($sucursal['nombre']) ?></span>
                <button class="btn btn-sm btn-info" onclick="verDetalleSucursal(<?= $sucursal['id'] ?>)">
                  <i class="fas fa-eye"></i> Ver
                </button>
              </li>
              <?php endwhile; ?>
            </ul>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- Modal para detalles de la sucursal -->
<div class="modal fade" id="modalSucursal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-info text-white">
        <h5 class="modal-title">Detalles de la Sucursal</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="contenidoSucursal">
        <!-- AJAX data here -->
      </div>
    </div>
  </div>
</div>

<!-- Scripts necesarios -->
<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
function verDetalleSucursal(id) {
  $.post("get_sucursal.php", { id: id }, function(data) {
    $("#contenidoSucursal").html(data);
    new bootstrap.Modal(document.getElementById("modalSucursal")).show();
  });
}

function mostrarFormularioEdicion() {
  $("#vistaSucursal").hide();
  $("#formSucursalEdit").show();
}

function cancelarEdicion() {
  $("#formSucursalEdit").hide();
  $("#vistaSucursal").show();
}

function guardarCambiosSucursal() {
  const formData = $("#formEditarSucursal").serialize();
  $.post("editar_sucursal.php", formData, function(response) {
    alert(response);
    $("#modalSucursal").modal('hide');
    location.reload();
  });
}
</script>

<?php $conn->close(); ?>
