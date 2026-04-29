<?php
include 'init.php';
include 'auth.php';

if (!in_array($_SESSION['rol'], ['admin', 'super_admin'])) {
    header("Location: inicio_usuario.php");
    exit;
}

$query = "SELECT * FROM historial_celulares ORDER BY fecha_cambio DESC";
$result = $conn->query($query);

include 'layout.php';
?>

<div class="container mt-4">
  <h2 class="text-center mb-4">📜 Historial de Cambios en Celulares</h2>

  <table class="table table-bordered table-striped">
    <thead class="table-dark text-center">
      <tr>
        <th>Teléfono</th>
        <th>Nombre</th>
        <th>IMEI Anterior</th>
        <th>Equipo Anterior</th>
        <th>Modelo Anterior</th>
        <th>Motivo</th>
        <th>Fecha de Cambio</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= $row['telefono'] ?></td>
          <td><?= $row['nombre'] ?></td>
          <td><?= $row['imei_anterior'] ?></td>
          <td><?= $row['equipo_anterior'] ?></td>
          <td><?= $row['modelo_anterior'] ?></td>
          <td><?= $row['motivo_cambio'] ?></td>
          <td><?= date('d/m/Y H:i', strtotime($row['fecha_cambio'])) ?></td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php $conn->close(); ?>
