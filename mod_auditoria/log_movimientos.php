<?php
// ============================================================
//  mod_auditoria/log_movimientos.php
//  Panel de auditoría — una sola tabla con filtros por pestaña
// ============================================================
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/init.php';

$rol = $_SESSION['rol'] ?? '';
if (!in_array($rol, ['admin', 'super_admin'])) {
    echo "<div class='alert alert-danger m-3'>Acceso denegado.</div>";
    exit;
}

require_once __DIR__ . '/../core/_header.php';

// Obtener todos los logs
$result = $conn->query("SELECT id, usuario, accion, descripcion, equipo_id, fecha FROM log_movimientos ORDER BY fecha DESC");
$logs = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

// Resumen para las tarjetas
$total = count($logs);
$ultima_accion = !empty($logs) ? $logs[0]['accion'] . ' (' . date('d/m/Y H:i', strtotime($logs[0]['fecha'])) . ')' : '-';

// Usuario más activo
$usuarios = array_count_values(array_column($logs, 'usuario'));
arsort($usuarios);
$usuario_top = !empty($usuarios) ? array_key_first($usuarios) : '-';

// Acción más frecuente
$acciones = array_count_values(array_column($logs, 'accion'));
arsort($acciones);
$accion_top = !empty($acciones) ? array_key_first($acciones) : '-';
?>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">

<section class="content">
  <div class="container-fluid pt-4">

    <h3 class="text-primary mb-3"><i class="fas fa-clipboard-list"></i> Registro de Movimientos</h3>

    <!-- Tarjetas de resumen -->
    <div class="row mb-4">
      <div class="col-md-3 col-6">
        <div class="small-box bg-info">
          <div class="inner"><h3><?= $total ?></h3><p>Total Movimientos</p></div>
          <div class="icon"><i class="fas fa-database"></i></div>
        </div>
      </div>
      <div class="col-md-3 col-6">
        <div class="small-box bg-success">
          <div class="inner"><h3 style="font-size:16px;margin-top:8px;"><?= htmlspecialchars($ultima_accion) ?></h3><p>Última Acción</p></div>
          <div class="icon"><i class="fas fa-clock"></i></div>
        </div>
      </div>
      <div class="col-md-3 col-6">
        <div class="small-box bg-warning">
          <div class="inner"><h3><?= htmlspecialchars($usuario_top) ?></h3><p>Usuario más activo</p></div>
          <div class="icon"><i class="fas fa-user"></i></div>
        </div>
      </div>
      <div class="col-md-3 col-6">
        <div class="small-box bg-danger">
          <div class="inner"><h3 style="font-size:16px;margin-top:8px;"><?= htmlspecialchars($accion_top) ?></h3><p>Acción más frecuente</p></div>
          <div class="icon"><i class="fas fa-bolt"></i></div>
        </div>
      </div>
    </div>

    <!-- Pestañas -->
    <ul class="nav nav-tabs mb-3" id="tabsLog">
      <li class="nav-item"><a class="nav-link active" href="#" data-filtro="">Todos</a></li>
      <li class="nav-item"><a class="nav-link" href="#" data-filtro="LIBERACION">Liberaciones</a></li>
      <li class="nav-item"><a class="nav-link" href="#" data-filtro="SUBIDA_CARTA">Subidas de carta</a></li>
      <li class="nav-item"><a class="nav-link" href="#" data-filtro="ASIGNACION">Asignaciones</a></li>
      <li class="nav-item"><a class="nav-link" href="#" data-filtro="BAJA_DEFINITIVA,NO_DEVUELTO">Bajas / No devueltos</a></li>
    </ul>

    <!-- Tabla única -->
    <div class="card shadow-sm">
      <div class="card-body p-0">
        <table class="table table-bordered table-striped mb-0" id="tablaLogs" style="width:100%">
          <thead class="thead-dark">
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
            <?php foreach ($logs as $log):
              $accion = strtoupper($log['accion']);
              $icon = match($accion) {
                'LIBERACION'     => 'fa-unlock text-success',
                'SUBIDA_CARTA'   => 'fa-file-upload text-primary',
                'ASIGNACION'     => 'fa-user-check text-info',
                'BAJA_DEFINITIVA','NO_DEVUELTO' => 'fa-times-circle text-danger',
                default          => 'fa-info-circle text-secondary'
              };
            ?>
            <tr data-accion="<?= htmlspecialchars($accion) ?>">
              <td><?= date('d/m/Y H:i', strtotime($log['fecha'])) ?></td>
              <td><?= htmlspecialchars($log['usuario']) ?></td>
              <td><i class="fas <?= $icon ?>"></i> <?= htmlspecialchars($log['accion']) ?></td>
              <td><?= htmlspecialchars($log['descripcion'] ?? '') ?></td>
              <td><?= htmlspecialchars($log['equipo_id'] ?? '') ?></td>
              <td>
                <button class="btn btn-sm btn-outline-primary ver-detalle"
                        data-usuario="<?= htmlspecialchars($log['usuario']) ?>"
                        data-accion="<?= htmlspecialchars($log['accion']) ?>"
                        data-fecha="<?= date('d/m/Y H:i', strtotime($log['fecha'])) ?>"
                        data-descripcion="<?= htmlspecialchars($log['descripcion'] ?? '') ?>"
                        data-equipo="<?= htmlspecialchars($log['equipo_id'] ?? '') ?>">
                  Ver
                </button>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</section>

<!-- Modal detalle -->
<div class="modal fade" id="modalDetalleLog" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title"><i class="fas fa-info-circle"></i> Detalle del Movimiento</h5>
        <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body">
        <dl class="row">
          <dt class="col-sm-3">Usuario</dt>    <dd class="col-sm-9" id="detUsuario"></dd>
          <dt class="col-sm-3">Acción</dt>     <dd class="col-sm-9" id="detAccion"></dd>
          <dt class="col-sm-3">Fecha</dt>      <dd class="col-sm-9" id="detFecha"></dd>
          <dt class="col-sm-3">Descripción</dt><dd class="col-sm-9" id="detDescripcion"></dd>
          <dt class="col-sm-3">Equipo ID</dt>  <dd class="col-sm-9" id="detEquipo"></dd>
        </dl>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>
<script>
$(document).ready(function() {

  // Inicializar DataTables una sola vez
  var tabla = $('#tablaLogs').DataTable({
    language: { url: 'https://cdn.datatables.net/plug-ins/1.13.6/i18n/es-MX.json' },
    order: [[0, 'desc']],
    pageLength: 25
  });

  // Filtro por pestaña — filtra por texto de la columna Acción (índice 2)
  $('#tabsLog a').on('click', function(e) {
    e.preventDefault();
    $('#tabsLog a').removeClass('active');
    $(this).addClass('active');

    var filtro = $(this).data('filtro');

    // Limpiar filtros anteriores
    $.fn.dataTable.ext.search = [];

    if (filtro) {
      var acciones = filtro.split(',').map(function(a){ return a.trim().toUpperCase(); });
      $.fn.dataTable.ext.search.push(function(settings, data) {
        // data[2] contiene el HTML de la columna Acción — extraer solo el texto
        var textoAccion = $('<div>').html(data[2]).text().trim().toUpperCase();
        return acciones.some(function(a) { return textoAccion.indexOf(a) !== -1; });
      });
    }

    tabla.draw();
  });

  // Modal detalle — usar delegación para que funcione con DataTables
  $('#tablaLogs tbody').on('click', '.ver-detalle', function() {
    var d = $(this).data();
    $('#detUsuario').text(d.usuario);
    $('#detAccion').text(d.accion);
    $('#detFecha').text(d.fecha);
    $('#detDescripcion').text(d.descripcion || 'Sin descripción');
    $('#detEquipo').text(d.equipo || 'N/A');
    $('#modalDetalleLog').modal('show');
  });

});
</script>

<?php
require_once __DIR__ . '/../core/_footer.php';
$conn->close();
?>