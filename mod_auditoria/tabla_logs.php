<?php
// =======================================================
// tabla_logs.php
// Tabla reutilizable para las pestañas de log_movimientos
// =======================================================
if (!isset($conn)) {
  require_once __DIR__ . '/../core/init.php';
}

// Consulta general (ya se filtra por pestaña desde JS si es necesario)
$sqlLogs = "SELECT id, usuario, accion, descripcion, equipo_id, fecha 
            FROM log_movimientos 
            ORDER BY fecha DESC";
$resLogs = $conn->query($sqlLogs);
?>

<div class="table-responsive">
  <table class="table table-bordered table-striped display" style="width:100%">
    <thead class="thead-light">
      <tr>
        <th>Fecha</th>
        <th>Usuario</th>
        <th>Acción</th>
        <th>Descripción</th>
        <th>Equipo</th>
        <th>Detalles</th>
      </tr>
    </thead>
    <tbody>
      <?php if ($resLogs && $resLogs->num_rows > 0): ?>
        <?php while($log = $resLogs->fetch_assoc()): ?>
          <?php
            $icon = 'fa-info-circle text-secondary';
            $color = '';

            switch (strtoupper($log['accion'])) {
              case 'LIBERACION': $icon = 'fa-unlock text-success'; break;
              case 'SUBIDA_CARTA': $icon = 'fa-file-upload text-primary'; break;
              case 'ASIGNACION': $icon = 'fa-user-check text-info'; break;
              case 'BAJA_DEFINITIVA': 
              case 'NO_DEVUELTO': $icon = 'fa-times-circle text-danger'; break;
            }
          ?>
          <tr>
            <td><?= date('d/m/Y H:i', strtotime($log['fecha'])) ?></td>
            <td><?= htmlspecialchars($log['usuario']) ?></td>
            <td><i class="fas <?= $icon ?>"></i> <?= htmlspecialchars($log['accion']) ?></td>
            <td><?= htmlspecialchars($log['descripcion']) ?></td>
            <td><?= htmlspecialchars($log['equipo_id']) ?></td>
            <td>
              <button class="btn btn-sm btn-outline-primary ver-detalle"
                      data-usuario="<?= htmlspecialchars($log['usuario']) ?>"
                      data-accion="<?= htmlspecialchars($log['accion']) ?>"
                      data-fecha="<?= date('d/m/Y H:i', strtotime($log['fecha'])) ?>"
                      data-descripcion="<?= htmlspecialchars($log['descripcion']) ?>"
                      data-equipo="<?= htmlspecialchars($log['equipo_id']) ?>">
                Ver
              </button>
            </td>
          </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr><td colspan="6" class="text-center text-muted">Sin registros</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
