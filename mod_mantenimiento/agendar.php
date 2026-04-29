<?php
// ============================================================
//  mod_mantenimiento/agendar.php
//  Formulario para agendar una visita de mantenimiento.
//  Carga las tareas base automáticamente.
//  Valida máximo 2 visitas por día.
//  IMPORTANTE: _header.php se incluye DESPUÉS del bloque POST
//  para que las redirecciones funcionen sin error de headers.
// ============================================================

require_once __DIR__ . '/../core/init.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/permissions.php';

require_admin();

// IDs de sucursales excluidas (las 3 de Chihuahua)
$excluidas     = [34, 35, 36];
$excluidas_sql = implode(',', $excluidas);

$error = '';

// ---- Procesar formulario ANTES de enviar cualquier HTML ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sucursal_id = intval($_POST['sucursal_id'] ?? 0);
    $fecha       = trim($_POST['fecha']         ?? '');
    $hora        = trim($_POST['hora']          ?? '');
    $tecnico     = trim($_POST['tecnico']       ?? '');
    $obs         = trim($_POST['observaciones'] ?? '');
    $creado_por  = $_SESSION['usuario'] ?? 'sistema';

    // Validaciones básicas
    if (!$sucursal_id || !$fecha || !$tecnico) {
        $error = 'Faltan campos obligatorios.';
    }

    // Validar máximo 2 visitas por día
    if (!$error) {
        $chk = $conn->prepare("SELECT COUNT(*) AS total FROM mant_visitas WHERE fecha = ? AND estado NOT IN ('cancelada')");
        $chk->bind_param("s", $fecha);
        $chk->execute();
        $cnt = (int)$chk->get_result()->fetch_assoc()['total'];
        $chk->close();
        if ($cnt >= 2) {
            $error = 'Ya hay 2 visitas programadas para ese día. Máximo permitido: 2.';
        }
    }

    if (!$error) {
        // Insertar la visita
        $stmt = $conn->prepare("INSERT INTO mant_visitas (sucursal_id, fecha, hora, tecnico, estado, observaciones, creado_por) VALUES (?, ?, ?, ?, 'programada', ?, ?)");
        $stmt->bind_param("isssss", $sucursal_id, $fecha, $hora, $tecnico, $obs, $creado_por);
        $stmt->execute();
        $visita_id = $conn->insert_id;
        $stmt->close();

        // Cargar tareas base del catálogo a esta visita
        $tareas_base = $conn->query("SELECT id, nombre FROM mant_tareas_catalogo WHERE es_base = 1 AND activo = 1");
        while ($t = $tareas_base->fetch_assoc()) {
            $ins = $conn->prepare("INSERT INTO mant_visita_tareas (visita_id, tarea_id, nombre, estado) VALUES (?, ?, ?, 'pendiente')");
            $ins->bind_param("iis", $visita_id, $t['id'], $t['nombre']);
            $ins->execute();
            $ins->close();
        }

        // Tareas opcionales seleccionadas
        $tareas_extra = $_POST['tareas_opcionales'] ?? [];
        foreach ($tareas_extra as $tid) {
            $tid = intval($tid);
            $inf = $conn->prepare("SELECT nombre FROM mant_tareas_catalogo WHERE id = ?");
            $inf->bind_param("i", $tid);
            $inf->execute();
            $row = $inf->get_result()->fetch_assoc();
            $inf->close();
            if ($row) {
                $ins2 = $conn->prepare("INSERT INTO mant_visita_tareas (visita_id, tarea_id, nombre, estado) VALUES (?, ?, ?, 'pendiente')");
                $ins2->bind_param("iis", $visita_id, $tid, $row['nombre']);
                $ins2->execute();
                $ins2->close();
            }
        }

        // Tarea libre escrita manualmente
        $tarea_libre = trim($_POST['tarea_libre'] ?? '');
        if ($tarea_libre !== '') {
            $ins3 = $conn->prepare("INSERT INTO mant_visita_tareas (visita_id, tarea_id, nombre, estado) VALUES (?, NULL, ?, 'pendiente')");
            $ins3->bind_param("is", $visita_id, $tarea_libre);
            $ins3->execute();
            $ins3->close();
        }

        // Redirigir ANTES de enviar HTML
        header("Location: /inventario/mod_mantenimiento/visitas.php?agendada=1");
        exit;
    }
}

// ---- A partir de aquí se envía HTML ----
require_once __DIR__ . '/../core/_header.php';

// Cargar datos para el formulario
$sucursales = $conn->query("
    SELECT id, nombre FROM sucursales
    WHERE id NOT IN ($excluidas_sql)
    ORDER BY nombre ASC
");

$tareas_opcionales = $conn->query("
    SELECT id, nombre FROM mant_tareas_catalogo
    WHERE es_base = 0 AND activo = 1
    ORDER BY nombre ASC
");

$tareas_base_lista = $conn->query("
    SELECT nombre FROM mant_tareas_catalogo
    WHERE es_base = 1 AND activo = 1
    ORDER BY nombre ASC
");

$tecnicos_prev = $conn->query("SELECT DISTINCT tecnico FROM mant_visitas ORDER BY tecnico ASC");
$tecnicos = [];
while ($r = $tecnicos_prev->fetch_assoc()) $tecnicos[] = $r['tecnico'];

$tecnico_default = $_SESSION['nombre'] ?? ($_SESSION['usuario'] ?? '');
?>

<section class="content">
  <div class="container-fluid pt-3">

    <div class="d-flex justify-content-between align-items-center mb-4">
      <h3><i class="fas fa-calendar-plus"></i> Agendar Visita de Mantenimiento</h3>
      <a href="visitas.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
    </div>

    <?php if (!empty($error)): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="row">

        <!-- Columna izquierda: datos de la visita -->
        <div class="col-md-6">
          <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white">
              <h5 class="mb-0">Datos de la visita</h5>
            </div>
            <div class="card-body">

              <div class="form-group">
                <label>Sucursal <span class="text-danger">*</span></label>
                <select name="sucursal_id" class="form-control" required>
                  <option value="">Seleccionar sucursal...</option>
                  <?php while ($s = $sucursales->fetch_assoc()): ?>
                    <option value="<?= (int)$s['id'] ?>"><?= htmlspecialchars($s['nombre']) ?></option>
                  <?php endwhile; ?>
                </select>
              </div>

              <div class="form-group">
                <label>Fecha <span class="text-danger">*</span></label>
                <input type="date" name="fecha" class="form-control" required
                       min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>">
                <small class="text-muted" id="avisoFecha"></small>
              </div>

              <div class="form-group">
                <label>Hora estimada</label>
                <input type="time" name="hora" class="form-control" value="09:00">
              </div>

              <div class="form-group">
                <label>Técnico <span class="text-danger">*</span></label>
                <input type="text" name="tecnico" class="form-control" required
                       list="listaTecnicos"
                       value="<?= htmlspecialchars($tecnico_default) ?>">
                <datalist id="listaTecnicos">
                  <?php foreach ($tecnicos as $tec): ?>
                    <option value="<?= htmlspecialchars($tec) ?>">
                  <?php endforeach; ?>
                </datalist>
              </div>

              <div class="form-group">
                <label>Observaciones</label>
                <textarea name="observaciones" class="form-control" rows="3"
                          placeholder="Notas previas a la visita..."></textarea>
              </div>

            </div>
          </div>
        </div>

        <!-- Columna derecha: checklist -->
        <div class="col-md-6">

          <!-- Tareas base -->
          <div class="card shadow-sm mb-4">
            <div class="card-header bg-success text-white">
              <h5 class="mb-0"><i class="fas fa-check-circle"></i> Tareas base (se agregan siempre)</h5>
            </div>
            <div class="card-body p-2">
              <ul class="list-group list-group-flush">
                <?php while ($tb = $tareas_base_lista->fetch_assoc()): ?>
                  <li class="list-group-item py-1">
                    <i class="fas fa-check text-success mr-2"></i>
                    <?= htmlspecialchars($tb['nombre']) ?>
                  </li>
                <?php endwhile; ?>
              </ul>
            </div>
          </div>

          <!-- Tareas opcionales -->
          <div class="card shadow-sm mb-4">
            <div class="card-header bg-warning text-dark">
              <h5 class="mb-0"><i class="fas fa-plus-circle"></i> Tareas opcionales para esta visita</h5>
            </div>
            <div class="card-body">
              <?php while ($to = $tareas_opcionales->fetch_assoc()): ?>
                <div class="custom-control custom-checkbox mb-1">
                  <input type="checkbox" class="custom-control-input"
                         id="op_<?= (int)$to['id'] ?>"
                         name="tareas_opcionales[]"
                         value="<?= (int)$to['id'] ?>">
                  <label class="custom-control-label" for="op_<?= (int)$to['id'] ?>">
                    <?= htmlspecialchars($to['nombre']) ?>
                  </label>
                </div>
              <?php endwhile; ?>

              <div class="form-group mt-3 mb-0">
                <label>Otra tarea (escribe una que no está en la lista)</label>
                <input type="text" name="tarea_libre" class="form-control"
                       placeholder="Ej: Configurar VPN sucursal">
              </div>
            </div>
          </div>

        </div>
      </div>

      <div class="text-right mb-4">
        <a href="visitas.php" class="btn btn-secondary mr-2">Cancelar</a>
        <button type="submit" class="btn btn-primary btn-lg">
          <i class="fas fa-calendar-check"></i> Agendar Visita
        </button>
      </div>

    </form>
  </div>
</section>

<script>
// Verificar cuántas visitas hay en la fecha seleccionada
document.querySelector('input[name="fecha"]').addEventListener('change', function() {
  const fecha = this.value;
  if (!fecha) return;
  fetch('ajax_check_fecha.php?fecha=' + encodeURIComponent(fecha))
    .then(r => r.json())
    .then(data => {
      const aviso = document.getElementById('avisoFecha');
      if (data.total >= 2) {
        aviso.innerHTML = '<span class="text-danger"><i class="fas fa-exclamation-triangle"></i> Ya hay 2 visitas en este día. Elige otra fecha.</span>';
      } else if (data.total === 1) {
        aviso.innerHTML = '<span class="text-warning"><i class="fas fa-info-circle"></i> Ya hay 1 visita este día. Puedes agregar 1 más.</span>';
      } else {
        aviso.innerHTML = '<span class="text-success"><i class="fas fa-check"></i> Fecha disponible.</span>';
      }
    });
});
</script>

<?php
require_once __DIR__ . '/../core/_footer.php';
$conn->close();
?>