<?php
// ============================================================
//  mod_mantenimiento/visitas.php
//  Lista de visitas de mantenimiento con filtros.
//  Permite ver, iniciar, completar, cancelar y reagendar visitas.
// ============================================================

require_once __DIR__ . '/../core/init.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/permissions.php';
require_once __DIR__ . '/../core/_header.php';

require_admin();

// ---- Filtros ----
$filtro_estado   = trim($_GET['estado']      ?? '');
$filtro_fecha    = trim($_GET['fecha']       ?? '');
$filtro_sucursal = intval($_GET['sucursal']  ?? 0);

$conditions = ["1=1"];
$params     = [];
$types      = "";

if ($filtro_estado !== '') {
    $conditions[] = "v.estado = ?";
    $params[]     = $filtro_estado;
    $types       .= "s";
}
if ($filtro_fecha !== '') {
    $conditions[] = "v.fecha = ?";
    $params[]     = $filtro_fecha;
    $types       .= "s";
}
if ($filtro_sucursal > 0) {
    $conditions[] = "v.sucursal_id = ?";
    $params[]     = $filtro_sucursal;
    $types       .= "i";
}

$where = implode(" AND ", $conditions);

$sql = "
    SELECT v.*, s.nombre AS sucursal_nombre,
           (SELECT COUNT(*) FROM mant_visita_tareas WHERE visita_id = v.id) AS total_tareas,
           (SELECT COUNT(*) FROM mant_visita_tareas WHERE visita_id = v.id AND estado = 'hecha') AS tareas_hechas,
           (SELECT COUNT(*) FROM mant_visita_tareas WHERE visita_id = v.id AND estado = 'con_problema') AS tareas_problema,
           (SELECT COUNT(*) FROM mant_evidencias WHERE visita_id = v.id) AS total_fotos
    FROM mant_visitas v
    LEFT JOIN sucursales s ON v.sucursal_id = s.id
    WHERE $where
    ORDER BY v.fecha DESC, v.hora ASC
";

$stmt = $conn->prepare($sql);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$visitas = $stmt->get_result();
$stmt->close();

// Lista de sucursales para el filtro
$sucursales = $conn->query("SELECT id, nombre FROM sucursales WHERE id NOT IN (34,35,36) ORDER BY nombre ASC");

// Colores por estado
$colores = [
    'programada'   => 'primary',
    'en_curso'     => 'warning',
    'completada'   => 'success',
    'cancelada'    => 'danger',
    'reprogramada' => 'secondary',
];
$iconos = [
    'programada'   => 'fa-calendar',
    'en_curso'     => 'fa-play-circle',
    'completada'   => 'fa-check-circle',
    'cancelada'    => 'fa-times-circle',
    'reprogramada' => 'fa-redo',
];
?>

<section class="content">
  <div class="container-fluid pt-3">

    <div class="d-flex justify-content-between align-items-center mb-4">
      <h3><i class="fas fa-tools"></i> Visitas de Mantenimiento</h3>
      <a href="agendar.php" class="btn btn-primary">
        <i class="fas fa-plus"></i> Agendar Visita
      </a>
    </div>

    <?php if (isset($_GET['agendada'])): ?>
      <div class="alert alert-success alert-dismissible fade show">
        Visita agendada correctamente. <button type="button" class="close" data-dismiss="alert">&times;</button>
      </div>
    <?php endif; ?>

    <!-- Filtros -->
    <div class="card shadow-sm mb-4">
      <div class="card-body py-2">
        <form method="GET" class="form-inline flex-wrap">
          <label class="mr-2">Estado:</label>
          <select name="estado" class="form-control form-control-sm mr-3 mb-2">
            <option value="">Todos</option>
            <option value="programada"   <?= $filtro_estado === 'programada'   ? 'selected' : '' ?>>Programada</option>
            <option value="en_curso"     <?= $filtro_estado === 'en_curso'     ? 'selected' : '' ?>>En curso</option>
            <option value="completada"   <?= $filtro_estado === 'completada'   ? 'selected' : '' ?>>Completada</option>
            <option value="cancelada"    <?= $filtro_estado === 'cancelada'    ? 'selected' : '' ?>>Cancelada</option>
            <option value="reprogramada" <?= $filtro_estado === 'reprogramada' ? 'selected' : '' ?>>Reprogramada</option>
          </select>

          <label class="mr-2">Fecha:</label>
          <input type="date" name="fecha" class="form-control form-control-sm mr-3 mb-2"
                 value="<?= htmlspecialchars($filtro_fecha) ?>">

          <label class="mr-2">Sucursal:</label>
          <select name="sucursal" class="form-control form-control-sm mr-3 mb-2">
            <option value="">Todas</option>
            <?php while ($s = $sucursales->fetch_assoc()): ?>
              <option value="<?= (int)$s['id'] ?>" <?= $filtro_sucursal === (int)$s['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($s['nombre']) ?>
              </option>
            <?php endwhile; ?>
          </select>

          <button type="submit" class="btn btn-sm btn-primary mr-2 mb-2">Filtrar</button>
          <a href="visitas.php" class="btn btn-sm btn-secondary mb-2">Limpiar</a>
        </form>
      </div>
    </div>

    <!-- Tabla de visitas -->
    <?php if ($visitas->num_rows === 0): ?>
      <div class="alert alert-info">No hay visitas registradas con esos filtros.</div>
    <?php else: ?>
    <div class="card shadow-sm">
      <div class="card-body p-0">
        <table class="table table-hover mb-0">
          <thead class="thead-dark">
            <tr>
              <th>Fecha</th>
              <th>Sucursal</th>
              <th>Técnico</th>
              <th class="text-center">Estado</th>
              <th class="text-center">Tareas</th>
              <th class="text-center">Fotos</th>
              <th class="text-center">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($v = $visitas->fetch_assoc()): ?>
              <?php
                $color  = $colores[$v['estado']]  ?? 'secondary';
                $icono  = $iconos[$v['estado']]   ?? 'fa-circle';
                $prog   = $v['total_tareas'] > 0
                    ? round(($v['tareas_hechas'] / $v['total_tareas']) * 100)
                    : 0;
              ?>
              <tr>
                <td>
                  <strong><?= date('d/m/Y', strtotime($v['fecha'])) ?></strong>
                  <?php if ($v['hora']): ?>
                    <br><small class="text-muted"><?= substr($v['hora'], 0, 5) ?> hrs</small>
                  <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($v['sucursal_nombre']) ?></td>
                <td><?= htmlspecialchars($v['tecnico']) ?></td>
                <td class="text-center">
                  <span class="badge badge-<?= $color ?>">
                    <i class="fas <?= $icono ?>"></i>
                    <?= ucfirst(str_replace('_', ' ', $v['estado'])) ?>
                  </span>
                </td>
                <td class="text-center">
                  <?php if ($v['total_tareas'] > 0): ?>
                    <div class="progress" style="height:16px; min-width:80px;">
                      <div class="progress-bar bg-success" style="width:<?= $prog ?>%">
                        <?= $v['tareas_hechas'] ?>/<?= $v['total_tareas'] ?>
                      </div>
                    </div>
                    <?php if ($v['tareas_problema'] > 0): ?>
                      <small class="text-danger"><i class="fas fa-exclamation-triangle"></i> <?= $v['tareas_problema'] ?> con problema</small>
                    <?php endif; ?>
                  <?php else: ?>
                    <span class="text-muted">—</span>
                  <?php endif; ?>
                </td>
                <td class="text-center">
                  <?php if ($v['total_fotos'] > 0): ?>
                    <span class="badge badge-info"><i class="fas fa-camera"></i> <?= $v['total_fotos'] ?></span>
                  <?php else: ?>
                    <span class="text-muted">—</span>
                  <?php endif; ?>
                </td>
                <td class="text-center" style="white-space:nowrap;">
                  <!-- Ver / Ejecutar -->
                  <a href="ejecutar.php?id=<?= (int)$v['id'] ?>"
                     class="btn btn-sm btn-<?= in_array($v['estado'], ['programada','en_curso']) ? 'warning' : 'info' ?>">
                    <i class="fas <?= in_array($v['estado'], ['programada','en_curso']) ? 'fa-play' : 'fa-eye' ?>"></i>
                    <?= in_array($v['estado'], ['programada','en_curso']) ? 'Ejecutar' : 'Ver' ?>
                  </a>
                  <!-- Cancelar (solo si no está completada) -->
                  <?php if (!in_array($v['estado'], ['completada','cancelada'])): ?>
                    <button class="btn btn-sm btn-danger"
                            onclick="cancelarVisita(<?= (int)$v['id'] ?>)">
                      <i class="fas fa-times"></i>
                    </button>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>

  </div>
</section>

<!-- Modal cancelar visita -->
<div class="modal fade" id="modalCancelar" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <form method="POST" action="acciones_visita.php">
        <input type="hidden" name="accion" value="cancelar">
        <input type="hidden" name="id" id="cancelar_id">
        <div class="modal-header bg-danger text-white">
          <h5 class="modal-title">Cancelar Visita</h5>
          <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label>Motivo de cancelación <span class="text-danger">*</span></label>
            <textarea name="motivo" class="form-control" rows="3" required placeholder="Explica por qué se cancela..."></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
          <button type="submit" class="btn btn-danger">Confirmar Cancelación</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function cancelarVisita(id) {
  document.getElementById('cancelar_id').value = id;
  $('#modalCancelar').modal('show');
}
</script>

<?php
require_once __DIR__ . '/../core/_footer.php';
$conn->close();
?>