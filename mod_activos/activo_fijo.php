<?php
session_start(); 
include __DIR__ . "/../core/auth.php";        
include __DIR__ . "/../core/init.php";        
include __DIR__ . "/../core/permissions.php"; 
include __DIR__ . "/../core/_header.php";   

?>

<div class="container mt-5">
  <h2 class="text-center text-primary mb-4">Gestión de Activo Fijo</h2>

  <div class="row g-4">
    <div class="col-md-6 col-lg-3">
      <a href="solicitar_activo.php" class="text-decoration-none">
        <div class="card text-white bg-primary shadow h-100">
          <div class="card-body d-flex align-items-center justify-content-center text-center">
            <h5>Solicitar Activo Fijo</h5>
          </div>
        </div>
      </a>
    </div>

    <div class="col-md-6 col-lg-3">
      <a href="aprobar_solicitudes.php" class="text-decoration-none">
        <div class="card text-white bg-warning shadow h-100">
          <div class="card-body d-flex align-items-center justify-content-center text-center">
            <h5>Solicitudes Pendientes de Aprobación</h5>
          </div>
        </div>
      </a>
    </div>

    <div class="col-md-6 col-lg-3">
      <a href="recepcion_activo.php" class="text-decoration-none">
        <div class="card text-white bg-success shadow h-100">
          <div class="card-body d-flex align-items-center justify-content-center text-center">
            <h5>Recepción de Activos Aprobados</h5>
          </div>
        </div>
      </a>
    </div>

    
  </div>
</div>


<?php
// Cargar historial
$result_historial = $conn->query("SELECT * FROM solicitudes_activo ORDER BY fecha_solicitud DESC");
?>

<div class="mt-5">
  <h4 class="text-center mb-3 text-secondary">Historial de Solicitudes</h4>
  <div class="table-responsive">
    <table class="table table-striped table-bordered align-middle">
      <thead class="table-dark">
        <tr>
          <th>ID</th>
          <th>Folio</th>
          <th>Responsable</th>
          <th>Sucursal</th>
          <th>Tipo</th>
          <th>Aprobado por</th>
          <th>Fecha aprobación</th>
          <th>Recibido por</th>
          <th>Fecha recepción</th>
          <th>Estado</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $result_historial->fetch_assoc()): ?>
        <tr>
          <td><?= $row['id'] ?></td>
          <td><?= htmlspecialchars($row['folio']) ?></td>
          <td><?= htmlspecialchars($row['responsable']) ?></td>
          <td><?= htmlspecialchars($row['sucursal_destino']) ?></td>
          <td><?= htmlspecialchars($row['tipo_equipo']) ?></td>
   <td>
  <?php if ($row['estado'] === 'Aprobado'): ?>
    <?= htmlspecialchars($row['aprobado_por']) ?>
  <?php elseif ($row['estado'] === 'Denegado'): ?>
    <span style="color: red; font-weight: bold;"><?= htmlspecialchars($row['denegado_por']) ?></span>
  <?php else: ?>
    —
  <?php endif; ?>
</td>

          <td><?= $row['fecha_aprobacion'] ?></td>
          <td><?= htmlspecialchars($row['recibido_por']) ?></td>
          <td><?= $row['fecha_recepcion'] ?></td>
          <td>
  <span class="badge 
    <?php
      if ($row['estado'] == 'Pendiente') echo 'bg-warning';
      elseif ($row['estado'] == 'Aprobado') echo 'bg-success'; // ✅ verde
      elseif ($row['estado'] == 'Denegado') echo 'bg-danger';  // ❌ rojo
      else echo 'bg-secondary';
    ?>">
    <?= $row['estado'] ?>
  </span>
</td>

        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
