<?php
session_start(); 
include __DIR__ . "/../core/auth.php";        
include __DIR__ . "/../core/init.php";        
include __DIR__ . "/../core/permissions.php"; 
include __DIR__ . "/../core/_header.php";   

$rol = $_SESSION['rol'] ?? '';
$usuario = $_SESSION['usuario'] ?? '';

if ($rol !== 'admin' && $rol !== 'super_admin') {
    echo "<div class='alert alert-danger m-4'>No tienes permisos para registrar recepción.</div>";
    exit;
}

// Procesar recepción
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['recibir_id'])) {
    $id = $_POST['recibir_id'];
    $stmt = $conn->prepare("UPDATE solicitudes_activo SET estado = 'Recibido', recibido_por = ?, fecha_recepcion = NOW() WHERE id = ?");
    $stmt->bind_param("si", $usuario, $id);
    $stmt->execute();
    $stmt->close();
    echo "<script>window.location.href = 'recepcion_activo.php';</script>";
    exit;
}

// Obtener solicitudes aprobadas y no recibidas aún
$result = $conn->query("SELECT * FROM solicitudes_activo WHERE estado = 'Aprobado'");
?>

<div class="container mt-4">
  <h2 class="mb-4">Recepción de Activo Fijo Aprobado</h2>
  <table class="table table-bordered table-striped">
   <!-- Botones de navegación -->
  <div class="mb-3 d-flex gap-2">
    <a href="activo_fijo.php" class="btn btn-secondary">Panel Principal</a>
    <a href="solicitar_activo.php" class="btn btn-primary">Solicitar Activo</a>
    <a href="aprobar_solicitudes.php" class="btn btn-warning">Aprobaciones</a>
    <a href="recepcion_activo.php" class="btn btn-info">Recepción</a>
    
  </div>
    <thead class="table-dark">
      <tr>
        <th>ID</th>
        <th>Folio</th>
        <th>Responsable</th>
        <th>Sucursal</th>
        <th>Tipo</th>
        <th>Aprobado por</th>
        <th>Fecha aprobación</th>
        <th>Acción</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $result->fetch_assoc()): ?>
      <tr>
        <td><?= $row['id'] ?></td>
        <td><?= $row['folio'] ?></td>
        <td><?= $row['responsable'] ?></td>
        <td><?= $row['sucursal_destino'] ?></td>
        <td><?= $row['tipo_equipo'] ?></td>
        <td><?= $row['aprobado_por'] ?></td>
        <td><?= $row['fecha_aprobacion'] ?></td>
        <td>
          <form method="POST" style="display:inline;">
            <input type="hidden" name="recibir_id" value="<?= $row['id'] ?>">
            <button type="submit" class="btn btn-primary btn-sm">Confirmar recepción</button>
          </form>
        </td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

