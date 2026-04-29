<?php
session_start(); 
include __DIR__ . "/../core/auth.php";        
include __DIR__ . "/../core/init.php";        
include __DIR__ . "/../core/permissions.php"; 
include __DIR__ . "/../core/_header.php";   

$rol = $_SESSION['rol'] ?? '';
$usuario = $_SESSION['usuario'] ?? '';

if ($rol !== 'admin' && $rol !== 'super_admin') {
    echo "<div class='alert alert-danger m-4'>No tienes permisos para aprobar solicitudes.</div>";
    exit;
}

// Procesar aprobación o denegación
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id']) && isset($_POST['accion'])) {
    $id = $_POST['id'];
    $accion = $_POST['accion'];

  if ($accion === 'aprobar') {
    $stmt = $conn->prepare("UPDATE solicitudes_activo 
        SET estado = 'Aprobado', aprobado_por = ?, fecha_aprobacion = NOW(), denegado_por = NULL 
        WHERE id = ?");
} elseif ($accion === 'denegar') {
    $stmt = $conn->prepare("UPDATE solicitudes_activo 
        SET estado = 'Denegado', denegado_por = ?, fecha_aprobacion = NOW(), aprobado_por = NULL 
        WHERE id = ?");
}



    $stmt->bind_param("si", $usuario, $id);
    $stmt->execute();
    $stmt->close();
    echo "<script>window.location.href = 'aprobar_solicitudes.php';</script>";
    exit;
}

$result = $conn->query("SELECT * FROM solicitudes_activo WHERE estado = 'Pendiente'");
?>

<div class="container mt-4">
  <h2 class="mb-4">Solicitudes Pendientes de Aprobación</h2>

  <!-- Botones de navegación -->
  <div class="mb-3 d-flex gap-2">
    <a href="activo_fijo.php" class="btn btn-secondary">Panel Principal</a>
    <a href="solicitar_activo.php" class="btn btn-primary">Solicitar Activo</a>
    <a href="aprobar_solicitudes.php" class="btn btn-warning">Aprobaciones</a>
    <a href="recepcion_activo.php" class="btn btn-info">Recepción</a>
    
  </div>

  <table class="table table-bordered table-striped">
    <thead class="table-dark">
      <tr>
        <th>ID</th>
        <th>Folio</th>
        <th>Responsable</th>
        <th>Puesto</th>
        <th>Sucursal</th>
        <th>Tipo</th>
        <th>Motivo</th>
        <th>Acción</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $result->fetch_assoc()): ?>
      <tr>
        <td><?= $row['id'] ?></td>
        <td><?= $row['folio'] ?></td>
        <td><?= $row['responsable'] ?></td>
        <td><?= $row['puesto'] ?></td>
        <td><?= $row['sucursal_destino'] ?></td>
        <td><?= $row['tipo_equipo'] ?></td>
        <td><?= nl2br(htmlspecialchars($row['motivo'])) ?></td>
        <td>
          <form id="form-aprobar-<?= $row['id'] ?>" method="POST" style="display:inline;">
            <input type="hidden" name="id" value="<?= $row['id'] ?>">
            <input type="hidden" name="accion" value="aprobar">
           <button type="button" class="btn btn-success btn-sm" onclick="confirmar('aprobar', <?= $row['id'] ?>)">
  <i class="fas fa-check-circle"></i> Aprobar
</button>

          </form>

          <form id="form-denegar-<?= $row['id'] ?>" method="POST" style="display:inline;">
            <input type="hidden" name="id" value="<?= $row['id'] ?>">
            <input type="hidden" name="accion" value="denegar">
           <button type="button" class="btn btn-danger btn-sm" onclick="confirmar('denegar', <?= $row['id'] ?>)">
  <i class="fas fa-times-circle"></i> Denegar </button>
          </form>
        </td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function confirmar(accion, id) {
  let mensaje = accion === 'aprobar' ? '¿Estás seguro de aprobar esta solicitud?' : '¿Estás seguro de denegarla?';
  Swal.fire({
    title: 'Confirmar acción',
    text: mensaje,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Sí',
    cancelButtonText: 'Cancelar'
  }).then((result) => {
    if (result.isConfirmed) {
      document.getElementById(`form-${accion}-${id}`).submit();
    }
  });
}
</script>
