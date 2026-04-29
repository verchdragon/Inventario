<?php
// ============================================================
//  mod_mantenimiento/tareas_catalogo.php
//  Administración del catálogo de tareas de mantenimiento.
//  Permite agregar, activar/desactivar y eliminar tareas.
//  Solo accesible para admin y super_admin.
// ============================================================

require_once __DIR__ . '/../core/init.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/permissions.php';
require_once __DIR__ . '/../core/_header.php';

require_admin();

// ---- Acciones POST ----

// Agregar tarea nueva
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {

    if ($_POST['accion'] === 'agregar') {
        $nombre      = trim($_POST['nombre']      ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $es_base     = isset($_POST['es_base']) ? 1 : 0;
        $creado_por  = $_SESSION['usuario'] ?? 'sistema';

        if ($nombre !== '') {
            $stmt = $conn->prepare("INSERT INTO mant_tareas_catalogo (nombre, descripcion, es_base, activo, creado_por) VALUES (?, ?, ?, 1, ?)");
            $stmt->bind_param("ssis", $nombre, $descripcion, $es_base, $creado_por);
            $stmt->execute();
            $stmt->close();
        }
        echo "<script>window.location.href='tareas_catalogo.php?ok=1';</script>"; exit;
        exit;
    }

    // Cambiar estado activo/inactivo
    if ($_POST['accion'] === 'toggle') {
        $id     = intval($_POST['id']);
        $activo = intval($_POST['activo']); // valor actual, invertimos
        $nuevo  = $activo ? 0 : 1;
        $stmt   = $conn->prepare("UPDATE mant_tareas_catalogo SET activo = ? WHERE id = ?");
        $stmt->bind_param("ii", $nuevo, $id);
        $stmt->execute();
        $stmt->close();
        echo "<script>window.location.href='tareas_catalogo.php';</script>"; exit;
        exit;
    }

    // Eliminar tarea (solo si no está usada en visitas)
    if ($_POST['accion'] === 'eliminar') {
        $id = intval($_POST['id']);
        // Verificar si tiene visitas asociadas
        $chk = $conn->prepare("SELECT COUNT(*) AS total FROM mant_visita_tareas WHERE tarea_id = ?");
        $chk->bind_param("i", $id);
        $chk->execute();
        $uso = (int)$chk->get_result()->fetch_assoc()['total'];
        $chk->close();

        if ($uso === 0) {
            $stmt = $conn->prepare("DELETE FROM mant_tareas_catalogo WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
            echo "<script>window.location.href='tareas_catalogo.php?eliminada=1';</script>"; exit;
        } else {
            // Si está en uso, solo desactivar
            $stmt = $conn->prepare("UPDATE mant_tareas_catalogo SET activo = 0 WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
            echo "<script>window.location.href='tareas_catalogo.php?enuso=1';</script>"; exit;
        }
        exit;
    }
}

// ---- Obtener todas las tareas ordenadas: base primero, luego opcionales ----
$tareas = $conn->query("
    SELECT * FROM mant_tareas_catalogo
    ORDER BY es_base DESC, activo DESC, nombre ASC
");
?>

<section class="content">
  <div class="container-fluid pt-3">

    <h3 class="mb-4"><i class="fas fa-tasks"></i> Catálogo de Tareas de Mantenimiento</h3>

    <?php if (isset($_GET['ok'])): ?>
      <div class="alert alert-success alert-dismissible fade show">Tarea agregada correctamente. <button type="button" class="close" data-dismiss="alert">&times;</button></div>
    <?php endif; ?>
    <?php if (isset($_GET['eliminada'])): ?>
      <div class="alert alert-success alert-dismissible fade show">Tarea eliminada. <button type="button" class="close" data-dismiss="alert">&times;</button></div>
    <?php endif; ?>
    <?php if (isset($_GET['enuso'])): ?>
      <div class="alert alert-warning alert-dismissible fade show">La tarea está en uso en visitas anteriores, fue desactivada en lugar de eliminada. <button type="button" class="close" data-dismiss="alert">&times;</button></div>
    <?php endif; ?>

    <div class="row">

      <!-- Formulario para agregar tarea -->
      <div class="col-md-4">
        <div class="card shadow-sm">
          <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="fas fa-plus"></i> Agregar Tarea</h5>
          </div>
          <div class="card-body">
            <form method="POST">
              <input type="hidden" name="accion" value="agregar">

              <div class="form-group">
                <label>Nombre de la tarea <span class="text-danger">*</span></label>
                <input type="text" name="nombre" class="form-control" required placeholder="Ej: Revisión de cámaras">
              </div>

              <div class="form-group">
                <label>Descripción (opcional)</label>
                <textarea name="descripcion" class="form-control" rows="2" placeholder="Detalle de lo que incluye..."></textarea>
              </div>

              <div class="form-group">
                <div class="custom-control custom-switch">
                  <input type="checkbox" class="custom-control-input" id="es_base" name="es_base" checked>
                  <label class="custom-control-label" for="es_base">
                    Tarea base (se precarga en todas las visitas)
                  </label>
                </div>
              </div>

              <button type="submit" class="btn btn-primary btn-block">
                <i class="fas fa-save"></i> Guardar Tarea
              </button>
            </form>
          </div>
        </div>
      </div>

      <!-- Lista de tareas -->
      <div class="col-md-8">
        <div class="card shadow-sm">
          <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Tareas registradas</h5>
            <span class="badge badge-light"><?= $tareas->num_rows ?> total</span>
          </div>
          <div class="card-body p-0">
            <table class="table table-hover mb-0">
              <thead class="thead-light">
                <tr>
                  <th>Tarea</th>
                  <th class="text-center">Tipo</th>
                  <th class="text-center">Estado</th>
                  <th class="text-center">Acciones</th>
                </tr>
              </thead>
              <tbody>
                <?php while ($t = $tareas->fetch_assoc()): ?>
                  <tr class="<?= !$t['activo'] ? 'table-secondary text-muted' : '' ?>">
                    <td>
                      <strong><?= htmlspecialchars($t['nombre']) ?></strong>
                      <?php if ($t['descripcion']): ?>
                        <br><small class="text-muted"><?= htmlspecialchars($t['descripcion']) ?></small>
                      <?php endif; ?>
                    </td>
                    <td class="text-center">
                      <?php if ($t['es_base']): ?>
                        <span class="badge badge-primary">Base</span>
                      <?php else: ?>
                        <span class="badge badge-secondary">Opcional</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-center">
                      <?php if ($t['activo']): ?>
                        <span class="badge badge-success">Activa</span>
                      <?php else: ?>
                        <span class="badge badge-danger">Inactiva</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-center" style="white-space:nowrap;">
                      <!-- Activar / desactivar -->
                      <form method="POST" class="d-inline">
                        <input type="hidden" name="accion" value="toggle">
                        <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                        <input type="hidden" name="activo" value="<?= (int)$t['activo'] ?>">
                        <button type="submit" class="btn btn-sm <?= $t['activo'] ? 'btn-warning' : 'btn-success' ?>"
                                title="<?= $t['activo'] ? 'Desactivar' : 'Activar' ?>">
                          <i class="fas <?= $t['activo'] ? 'fa-pause' : 'fa-play' ?>"></i>
                        </button>
                      </form>
                      <!-- Eliminar -->
                      <form method="POST" class="d-inline"
                            onsubmit="return confirm('¿Eliminar esta tarea?')">
                        <input type="hidden" name="accion" value="eliminar">
                        <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-danger" title="Eliminar">
                          <i class="fas fa-trash"></i>
                        </button>
                      </form>
                    </td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </div><!-- /row -->
  </div>
</section>

<?php
require_once __DIR__ . '/../core/_footer.php';
$conn->close();
?>