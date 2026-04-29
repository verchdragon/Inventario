<?php
session_start(); 
include __DIR__ . "/../core/auth.php";        
include __DIR__ . "/../core/init.php";        
include __DIR__ . "/../core/permissions.php"; 
include __DIR__ . "/../core/_header.php";   


if (!in_array($_SESSION['rol'], ['admin', 'super_admin'])) {

    exit;
}


$conn = new mysqli("localhost", "root", "", "inventario", 3307);
if ($conn->connect_error) die("Conexión fallida: " . $conn->connect_error);

$result = $conn->query("SELECT * FROM equipos WHERE eliminado = 1");
?>

<section class="content">
  <div class="container-fluid pt-3">
    <div class="card">
      <div class="card-header bg-danger text-white">
        <h3 class="card-title">Equipos Dados de Baja</h3>
      </div>
      <div class="card-body">
        <table class="table table-bordered table-striped table-hover">
          <thead class="table-dark">
            <tr>
              <th>#</th>
              <th>Familia</th>
              <th>SKU</th>
              <th>Descripción</th>
              <th>Marca</th>
              <th>Modelo</th>
              <th>No. Serie</th>
              <th>Costo</th>
              <th>Usuario</th>
              <th>Asignado</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php $contador = 1; while ($row = $result->fetch_assoc()): ?>
            <tr>
              <td><?= $contador++ ?></td>
              <td><?= $row["familia"] ?></td>
              <td><?= $row["sku"] ?></td>
              <td><?= $row["descripcion"] ?></td>
              <td><?= $row["marca"] ?></td>
              <td><?= $row["modelo"] ?></td>
              <td><?= $row["no_serie"] ?></td>
              <td>$<?= number_format($row["costo"], 2) ?></td>
              <td><?= $row["usuario"] ?></td>
              <td><?= $row["asignado"] ?></td>
              <td>
                <button class="btn btn-info btn-sm" onclick="showDetails(<?= $row['id'] ?>)">Ver</button>
              </td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<!-- Modal -->
<div class="modal fade" id="detailsModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">Detalles del Equipo</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="detailsContent">
        <!-- Contenido AJAX -->
      </div>
    </div>
  </div>
</div>

<script>
function showDetails(id) {
  $.post("get_equipo.php", { id: id }, function(data) {
    $("#detailsContent").html(data);
    $("#detailsModal").modal("show");
  });
}
</script>

<?php $conn->close(); ?>
