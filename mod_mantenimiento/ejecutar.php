<?php
// ============================================================
//  mod_mantenimiento/ejecutar.php
//  Pantalla de ejecución de visita: marcar checklist,
//  agregar tareas, subir fotos y cerrar la visita.
// ============================================================

require_once __DIR__ . '/../core/init.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/permissions.php';
require_once __DIR__ . '/../core/_header.php';

require_admin();

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) { echo '<div class="alert alert-danger m-4">Visita no encontrada.</div>'; exit; }

// ---- Obtener datos de la visita ----
$stmt = $conn->prepare("
    SELECT v.*, s.nombre AS sucursal_nombre, s.id AS suc_id
    FROM mant_visitas v
    LEFT JOIN sucursales s ON v.sucursal_id = s.id
    WHERE v.id = ? LIMIT 1
");
$stmt->bind_param("i", $id);
$stmt->execute();
$visita = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$visita) { echo '<div class="alert alert-danger m-4">Visita no encontrada.</div>'; exit; }

$es_solo_lectura = in_array($visita['estado'], ['completada', 'cancelada']);

// ---- Manejar acciones POST ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$es_solo_lectura) {
    $accion = trim($_POST['accion'] ?? '');

    // Iniciar visita
    if ($accion === 'iniciar') {
        $stmt = $conn->prepare("UPDATE mant_visitas SET estado = 'en_curso', fecha_inicio = NOW() WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        echo "<script>window.location.href='ejecutar.php?id=$id';</script>"; exit;
    }

    // Actualizar estado de una tarea
    if ($accion === 'actualizar_tarea') {
        $tarea_id = intval($_POST['tarea_id']);
        $estado   = trim($_POST['estado']);
        $nota     = trim($_POST['nota'] ?? '');
        if (in_array($estado, ['pendiente','hecha','con_problema'])) {
            $stmt = $conn->prepare("UPDATE mant_visita_tareas SET estado = ?, nota = ? WHERE id = ? AND visita_id = ?");
            $stmt->bind_param("ssii", $estado, $nota, $tarea_id, $id);
            $stmt->execute();
            $stmt->close();
        }
        echo "<script>window.location.href='ejecutar.php?id=$id';</script>"; exit;
    }

    // Agregar tarea extra
    if ($accion === 'agregar_tarea') {
        $nombre_tarea = trim($_POST['nombre_tarea'] ?? '');
        if ($nombre_tarea !== '') {
            $stmt = $conn->prepare("INSERT INTO mant_visita_tareas (visita_id, tarea_id, nombre, estado) VALUES (?, NULL, ?, 'pendiente')");
            $stmt->bind_param("is", $id, $nombre_tarea);
            $stmt->execute();
            $stmt->close();
        }
        echo "<script>window.location.href='ejecutar.php?id=$id';</script>"; exit;
    }

    // Subir fotos de evidencia (máximo 3 en total)
    if ($accion === 'subir_foto') {
        $descripcion = trim($_POST['descripcion_foto'] ?? '');
        $subido_por  = $_SESSION['usuario'] ?? 'sistema';
        $carpeta     = __DIR__ . '/../uploads/mantenimiento/';
        if (!is_dir($carpeta)) mkdir($carpeta, 0755, true);

        $permitidos = ['jpg','jpeg','png','gif','webp'];
        $subidas    = 0;
        $archivos   = $_FILES['fotos'] ?? [];

        if (!empty($archivos['name'])) {
            foreach ($archivos['name'] as $i => $nombre) {
                if ($archivos['error'][$i] !== UPLOAD_ERR_OK) continue;
                if ($subidas >= 3) break;
                $ext = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
                if (!in_array($ext, $permitidos)) continue;
                $nombre_archivo = 'visita_' . $id . '_' . time() . '_' . $i . '.' . $ext;
                $ruta_destino   = $carpeta . $nombre_archivo;
                if (move_uploaded_file($archivos['tmp_name'][$i], $ruta_destino)) {
                    $ruta_bd = 'uploads/mantenimiento/' . $nombre_archivo;
                    $stmt    = $conn->prepare("INSERT INTO mant_evidencias (visita_id, ruta, descripcion, subido_por) VALUES (?, ?, ?, ?)");
                    $stmt->bind_param("isss", $id, $ruta_bd, $descripcion, $subido_por);
                    $stmt->execute();
                    $stmt->close();
                    $subidas++;
                }
            }
        }
        echo "<script>window.location.href='ejecutar.php?id=$id';</script>"; exit;
    }

    // Eliminar foto de evidencia
    if ($accion === 'eliminar_foto') {
        $foto_id = intval($_POST['foto_id'] ?? 0);
        if ($foto_id > 0) {
            // Obtener ruta para borrar el archivo físico
            $s = $conn->prepare("SELECT ruta FROM mant_evidencias WHERE id = ? AND visita_id = ?");
            $s->bind_param("ii", $foto_id, $id);
            $s->execute();
            $foto_row = $s->get_result()->fetch_assoc();
            $s->close();
            if ($foto_row) {
                // Borrar archivo físico del servidor
                $ruta_fisica = __DIR__ . '/../' . ltrim($foto_row['ruta'], '/');
                if (file_exists($ruta_fisica)) unlink($ruta_fisica);
                // Borrar registro de la BD
                $d = $conn->prepare("DELETE FROM mant_evidencias WHERE id = ? AND visita_id = ?");
                $d->bind_param("ii", $foto_id, $id);
                $d->execute();
                $d->close();
            }
        }
        echo "<script>window.location.href='ejecutar.php?id=$id';</script>"; exit;
    }

    // Guardar observaciones
    if ($accion === 'guardar_obs') {
        $obs = trim($_POST['observaciones'] ?? '');
        $stmt = $conn->prepare("UPDATE mant_visitas SET observaciones = ? WHERE id = ?");
        $stmt->bind_param("si", $obs, $id);
        $stmt->execute();
        $stmt->close();
        echo "<script>window.location.href='ejecutar.php?id=$id';</script>"; exit;
    }

    // Completar visita
    if ($accion === 'completar') {
        $stmt = $conn->prepare("UPDATE mant_visitas SET estado = 'completada', fecha_cierre = NOW() WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        echo "<script>window.location.href='visitas.php?completada=1';</script>"; exit;
    }
}

// ---- Cargar tareas y evidencias ----
$tareas_stmt = $conn->prepare("SELECT * FROM mant_visita_tareas WHERE visita_id = ? ORDER BY id ASC");
$tareas_stmt->bind_param("i", $id);
$tareas_stmt->execute();
$tareas = $tareas_stmt->get_result();
$tareas_stmt->close();

$fotos_stmt = $conn->prepare("SELECT * FROM mant_evidencias WHERE visita_id = ? ORDER BY fecha ASC");
$fotos_stmt->bind_param("i", $id);
$fotos_stmt->execute();
$fotos = $fotos_stmt->get_result();
$fotos_stmt->close();

// Conteos para la barra de progreso
$res_counts = $conn->prepare("
    SELECT COUNT(*) AS total,
           SUM(estado='hecha') AS hechas,
           SUM(estado='con_problema') AS problemas
    FROM mant_visita_tareas WHERE visita_id = ?
");
$res_counts->bind_param("i", $id);
$res_counts->execute();
$counts = $res_counts->get_result()->fetch_assoc();
$res_counts->close();

$colores_estado = ['pendiente'=>'secondary','hecha'=>'success','con_problema'=>'danger'];
$iconos_estado  = ['pendiente'=>'fa-circle','hecha'=>'fa-check-circle','con_problema'=>'fa-exclamation-circle'];
?>

<section class="content">
  <div class="container-fluid pt-3">

    <!-- Encabezado -->
    <div class="d-flex justify-content-between align-items-start mb-3">
      <div>
        <h3 class="mb-1">
          <i class="fas fa-tools"></i>
          Visita — <?= htmlspecialchars($visita['sucursal_nombre']) ?>
        </h3>
        <p class="text-muted mb-0">
          <?= date('d/m/Y', strtotime($visita['fecha'])) ?>
          <?= $visita['hora'] ? ' a las ' . substr($visita['hora'],0,5) : '' ?>
          &nbsp;·&nbsp; Técnico: <strong><?= htmlspecialchars($visita['tecnico']) ?></strong>
        </p>
      </div>
      <div class="text-right">
        <a href="visitas.php" class="btn btn-secondary btn-sm mb-1">
          <i class="fas fa-arrow-left"></i> Volver
        </a>
        <?php if ($visita['estado'] === 'programada'): ?>
          <form method="POST" class="d-inline">
            <input type="hidden" name="accion" value="iniciar">
            <button type="submit" class="btn btn-warning btn-sm mb-1">
              <i class="fas fa-play"></i> Iniciar visita
            </button>
          </form>
        <?php endif; ?>
        <?php if ($visita['estado'] === 'en_curso'): ?>
          <a href="/inventario/mod_tickets/registrar_ticket.php?sucursal_id=<?= (int)$visita['suc_id'] ?>&visita_id=<?= $id ?>"
             target="_blank" class="btn btn-info btn-sm mb-1">
            <i class="fas fa-ticket-alt"></i> Crear Ticket
          </a>
          <form method="POST" class="d-inline"
                onsubmit="return confirm('¿Marcar esta visita como completada?')">
            <input type="hidden" name="accion" value="completar">
            <button type="submit" class="btn btn-success btn-sm mb-1">
              <i class="fas fa-check"></i> Completar visita
            </button>
          </form>
        <?php endif; ?>
      </div>
    </div>

    <!-- Barra de progreso -->
    <?php if ($counts['total'] > 0):
      $pct = round(($counts['hechas'] / $counts['total']) * 100);
    ?>
    <div class="mb-3">
      <div class="d-flex justify-content-between small mb-1">
        <span>Progreso del checklist</span>
        <span class="progreso-texto"><?= $counts['hechas'] ?>/<?= $counts['total'] ?> tareas completadas</span>
      </div>
      <div class="progress" style="height:20px;">
        <div class="progress-bar bg-success" style="width:<?= $pct ?>%"><?= $pct ?>%</div>
      </div>
      <?php if ($counts['problemas'] > 0): ?>
        <small class="text-danger mt-1 d-block">
          <i class="fas fa-exclamation-triangle"></i>
          <?= $counts['problemas'] ?> tarea(s) con problema — considera crear un ticket
        </small>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="row">

      <!-- Checklist -->
      <div class="col-md-7">
        <div class="card shadow-sm mb-4">
          <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-clipboard-check"></i> Checklist de tareas</h5>
            <?php if (!$es_solo_lectura): ?>
              <button class="btn btn-sm btn-light" data-toggle="collapse" data-target="#formAgregarTarea">
                <i class="fas fa-plus"></i> Agregar tarea
              </button>
            <?php endif; ?>
          </div>
          <?php if (!$es_solo_lectura): ?>
          <div class="collapse" id="formAgregarTarea">
            <div class="card-body border-bottom bg-light">
              <form method="POST" class="form-inline">
                <input type="hidden" name="accion" value="agregar_tarea">
                <input type="text" name="nombre_tarea" class="form-control form-control-sm mr-2 flex-grow-1"
                       placeholder="Nombre de la tarea extra..." required>
                <button type="submit" class="btn btn-sm btn-primary">Agregar</button>
              </form>
            </div>
          </div>
          <?php endif; ?>
          <div class="card-body p-0">
            <?php $tareas->data_seek(0); if ($tareas->num_rows === 0): ?>
              <p class="text-muted text-center p-3">No hay tareas registradas.</p>
            <?php else: ?>
              <ul class="list-group list-group-flush" id="checklistLista">
                <?php while ($t = $tareas->fetch_assoc()):
                  $color_t = $colores_estado[$t['estado']] ?? 'secondary';
                  $icono_t = $iconos_estado[$t['estado']]  ?? 'fa-circle';
                ?>
                <li class="list-group-item">
                  <div class="d-flex justify-content-between align-items-start">
                    <div>
                      <i class="fas <?= $icono_t ?> text-<?= $color_t ?> mr-2"></i>
                      <strong><?= htmlspecialchars($t['nombre']) ?></strong>
                      <?php if ($t['nota']): ?>
                        <br><small class="text-muted ml-4"><?= htmlspecialchars($t['nota']) ?></small>
                      <?php endif; ?>
                    </div>
                    <?php if (!$es_solo_lectura): ?>
                    <div class="btn-group btn-group-sm ml-2" style="white-space:nowrap;">
                      <?php foreach (['hecha'=>'success','con_problema'=>'danger','pendiente'=>'secondary'] as $est=>$col): ?>
                        <button type="button"
                                class="btn btn-<?= $col ?> btn-sm <?= $t['estado']===$est ? '' : 'btn-outline-'.$col ?>"
                                title="<?= ucfirst(str_replace('_',' ',$est)) ?>"
                                onclick="actualizarTarea(<?= (int)$t['id'] ?>, '<?= $est ?>', this)">
                          <i class="fas <?= $iconos_estado[$est] ?>"></i>
                        </button>
                      <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                  </div>
                </li>
                <?php endwhile; ?>
              </ul>
            <?php endif; ?>
          </div>
        </div>

        <!-- Observaciones -->
        <div class="card shadow-sm mb-4">
          <div class="card-header bg-secondary text-white">
            <h5 class="mb-0"><i class="fas fa-sticky-note"></i> Observaciones generales</h5>
          </div>
          <div class="card-body">
            <?php if ($es_solo_lectura): ?>
              <p><?= nl2br(htmlspecialchars($visita['observaciones'] ?? 'Sin observaciones.')) ?></p>
            <?php else: ?>
              <form method="POST">
                <input type="hidden" name="accion" value="guardar_obs">
                <textarea name="observaciones" class="form-control mb-2" rows="4"
                          placeholder="Notas de la visita..."><?= htmlspecialchars($visita['observaciones'] ?? '') ?></textarea>
                <button type="submit" class="btn btn-secondary btn-sm">
                  <i class="fas fa-save"></i> Guardar
                </button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Evidencias fotográficas -->
      <div class="col-md-5">
        <div class="card shadow-sm mb-4">
          <div class="card-header bg-info text-white">
            <h5 class="mb-0"><i class="fas fa-camera"></i> Evidencias fotográficas</h5>
          </div>
          <div class="card-body">

            <?php if (!$es_solo_lectura):
              // Contar fotos ya subidas
              $fc = $conn->prepare("SELECT COUNT(*) AS total FROM mant_evidencias WHERE visita_id = ?");
              $fc->bind_param("i", $id);
              $fc->execute();
              $fotos_ya = (int)$fc->get_result()->fetch_assoc()['total'];
              $fc->close();
              $fotos_restantes = max(0, 3 - $fotos_ya);
            ?>

            <?php if ($fotos_restantes > 0): ?>
            <form method="POST" enctype="multipart/form-data" class="mb-3" id="formFotos">
              <input type="hidden" name="accion" value="subir_foto">
              <!-- Input oculto que recibe la foto seleccionada (cámara o galería) -->
              <input type="file" name="fotos[]" id="inputFotos"
                     class="d-none" accept="image/*">
              <!-- Input exclusivo para cámara -->
              <input type="file" name="fotos[]" id="inputCamara"
                     class="d-none" accept="image/*" capture="environment">

              <div class="form-group">
                <label class="small font-weight-bold">
                  Agregar foto
                  <span class="text-muted">(puedes subir hasta <?= $fotos_restantes ?> más)</span>
                </label>
                <div class="d-flex gap-2 mt-1">
                  <!-- Botón cámara: abre cámara trasera del celular -->
                  <button type="button" class="btn btn-secondary btn-sm mr-2"
                          onclick="document.getElementById('inputCamara').click()">
                    <i class="fas fa-camera"></i> Tomar foto
                  </button>
                  <!-- Botón galería: abre explorador de archivos -->
                  <button type="button" class="btn btn-outline-secondary btn-sm"
                          onclick="document.getElementById('inputFotos').click()">
                    <i class="fas fa-images"></i> Galería
                  </button>
                </div>
              </div>

              <!-- Preview de la foto seleccionada -->
              <div id="previewFotos" class="row mb-2"></div>

              <div class="form-group">
                <input type="text" name="descripcion_foto" class="form-control form-control-sm"
                       placeholder="Descripción (ej: Router principal)">
              </div>
              <button type="button" class="btn btn-info btn-sm btn-block" id="btnSubirFotos" disabled onclick="submitFotos()">
                <i class="fas fa-upload"></i> Subir foto
              </button>
            </form>
            <?php else: ?>
              <div class="alert alert-warning py-2 small">
                Ya tienes 3 fotos subidas (máximo permitido).
              </div>
            <?php endif; ?>
            <hr>
            <?php endif; ?>

            <!-- Galería de fotos -->
            <?php
            $fotos->data_seek(0);
            if ($fotos->num_rows === 0): ?>
              <p class="text-muted text-center">Sin evidencias aún.</p>
            <?php else: ?>
              <div class="row">
                <?php while ($f = $fotos->fetch_assoc()):
                  $url = '/inventario/' . ltrim($f['ruta'], '/');
                ?>
                  <div class="col-6 mb-3 text-center">
                    <!-- Clic en foto abre modal con imagen grande -->
                    <img src="<?= htmlspecialchars($url) ?>"
                         class="img-fluid rounded shadow-sm foto-evidencia"
                         style="max-height:120px; object-fit:cover; cursor:pointer;"
                         data-url="<?= htmlspecialchars($url) ?>"
                         onerror="this.src='/inventario/uploads/default.jpg'">
                    <?php if ($f['descripcion']): ?>
                      <small class="d-block text-muted mt-1"><?= htmlspecialchars($f['descripcion']) ?></small>
                    <?php endif; ?>
                    <!-- Botón eliminar foto -->
                    <?php if (!$es_solo_lectura): ?>
                    <form method="POST" class="mt-1"
                          onsubmit="return confirm('¿Eliminar esta foto?')">
                      <input type="hidden" name="accion"  value="eliminar_foto">
                      <input type="hidden" name="foto_id" value="<?= (int)$f['id'] ?>">
                      <button type="submit" class="btn btn-danger btn-xs btn-sm py-0 px-2">
                        <i class="fas fa-trash"></i> Eliminar
                      </button>
                    </form>
                    <?php endif; ?>
                  </div>
                <?php endwhile; ?>
              </div>
            <?php endif; ?>

          </div>
        </div>
      </div>

    </div><!-- /row -->
  </div>
</section>

<!-- Modal para ver foto grande -->
<div class="modal fade" id="modalFotoGrande" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
    <div class="modal-content bg-dark">
      <div class="modal-body text-center p-2">
        <img id="fotoGrandeImg" src="" alt="Evidencia"
             style="max-width:100%; max-height:80vh; border-radius:6px;">
      </div>
      <div class="modal-footer border-0 py-1">
        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<script>
// ---- Preview al seleccionar foto (cámara o galería) ----
(function() {
  var preview  = document.getElementById('previewFotos');
  var btnSubir = document.getElementById('btnSubirFotos');

  function mostrarPreview(input) {
    if (!input) return;
    input.addEventListener('change', function() {
      if (!this.files || this.files.length === 0) return;
      preview.innerHTML = '';
      var reader = new FileReader();
      reader.onload = function(e) {
        var col = document.createElement('div');
        col.className = 'col-12 mb-2 text-center';
        col.innerHTML = '<img src="' + e.target.result + '" class="img-fluid rounded shadow-sm" style="max-height:180px;object-fit:cover;border-radius:8px;">';
        preview.appendChild(col);
      };
      reader.readAsDataURL(this.files[0]);
      if (btnSubir) btnSubir.disabled = false;
    });
  }

  // Escuchar ambos inputs
  mostrarPreview(document.getElementById('inputFotos'));
  mostrarPreview(document.getElementById('inputCamara'));
})();

// ---- Validar y enviar formulario de fotos ----
function submitFotos() {
  var inputGaleria = document.getElementById('inputFotos');
  var inputCamara  = document.getElementById('inputCamara');
  var tieneGaleria = inputGaleria && inputGaleria.files && inputGaleria.files.length > 0;
  var tieneCamara  = inputCamara  && inputCamara.files  && inputCamara.files.length  > 0;
  if (!tieneGaleria && !tieneCamara) {
    alert('Selecciona o toma una foto primero.');
    return;
  }
  document.getElementById('formFotos').submit();
}

// ---- Actualizar tarea via AJAX (sin recargar página) ----
function actualizarTarea(tareaId, estado, btnClicado) {
  var fila     = btnClicado.closest('li');
  var iconoFila = fila.querySelector('i.fas');
  var iconos   = { hecha: 'fa-check-circle', con_problema: 'fa-exclamation-circle', pendiente: 'fa-circle' };
  var colores  = { hecha: 'text-success', con_problema: 'text-danger', pendiente: 'text-secondary' };
  var colBtn   = { hecha: 'success', con_problema: 'danger', pendiente: 'secondary' };

  fetch('ejecutar.php?id=<?= $id ?>', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: 'accion=actualizar_tarea&tarea_id=' + tareaId + '&estado=' + encodeURIComponent(estado) + '&nota='
  })
  .then(function(r) {
    if (!r.ok) throw new Error('Error');

    // Actualizar ícono de la fila
    if (iconoFila) {
      iconoFila.className = 'fas ' + iconos[estado] + ' ' + colores[estado] + ' mr-2';
    }

    // Actualizar apariencia de los botones del grupo
    var btns = fila.querySelectorAll('.btn-group button');
    var ests = ['hecha', 'con_problema', 'pendiente'];
    btns.forEach(function(b, i) {
      var e = ests[i];
      var c = colBtn[e];
      b.className = 'btn btn-sm ' + (e === estado ? 'btn-' + c : 'btn-outline-' + c);
      b.querySelector('i').className = 'fas ' + iconos[e];
    });

    // Actualizar barra de progreso
    actualizarProgreso();
  })
  .catch(function() {
    alert('Error al guardar. Intenta de nuevo.');
  });
}

// Recalcular barra de progreso sin recargar
function actualizarProgreso() {
  var lista   = document.querySelectorAll('#checklistLista li');
  var total   = lista.length;
  var hechas  = 0;
  var problemas = 0;
  lista.forEach(function(li) {
    var icono = li.querySelector('i.fas');
    if (icono && icono.classList.contains('fa-check-circle'))      hechas++;
    if (icono && icono.classList.contains('fa-exclamation-circle')) problemas++;
  });
  var pct = total > 0 ? Math.round((hechas / total) * 100) : 0;
  var bar = document.querySelector('.progress-bar');
  if (bar) { bar.style.width = pct + '%'; bar.textContent = pct + '%'; }
  var spanProg = document.querySelector('.progreso-texto');
  if (spanProg) spanProg.textContent = hechas + '/' + total + ' tareas completadas';
}

// ---- Ver foto grande en modal ----
document.querySelectorAll('.foto-evidencia').forEach(function(img) {
  img.addEventListener('click', function() {
    document.getElementById('fotoGrandeImg').src = this.getAttribute('data-url');
    $('#modalFotoGrande').modal('show');
  });
});
</script>

<?php
require_once __DIR__ . '/../core/_footer.php';
$conn->close();
?>