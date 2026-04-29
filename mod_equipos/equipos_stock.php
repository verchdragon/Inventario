<?php
// inventario/mod_equipos/equipos_stock.php
session_start();

require_once __DIR__ . "/../core/auth.php";
require_once __DIR__ . "/../core/init.php";
require_once __DIR__ . "/../core/permissions.php";

if (!isset($conn) || !($conn instanceof mysqli)) {
    die("Error: conexión a BD no inicializada.");
}

require_access('equipos');

/* ---------------- Helpers ---------------- */
function norm_nombre(string $s): string {
    $s = trim(preg_replace('/\s+/', ' ', $s));
    $s = mb_strtolower($s, 'UTF-8');
    $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
    return $t !== false ? $t : $s;
}

/* --------- Catálogo de empleados (cualquier estatus activo) ---------- */
$empleados     = []; // numero => nombre completo
$empleados_idx = []; // nombre_norm => numero

// Se usa LOWER() para comparar sin importar mayúsculas/minúsculas
$emp_query = $conn->query("
    SELECT numero_empleado,
           CONCAT(TRIM(nombre),' ',TRIM(ap_paterno),' ',TRIM(ap_materno)) AS nombre_completo,
           puesto
    FROM empleados
    WHERE LOWER(estatus) = 'activo'
");
if ($emp_query) {
    while ($e = $emp_query->fetch_assoc()) {
        $num = (int)$e['numero_empleado'];
        $nom = trim(preg_replace('/\s+/', ' ', (string)$e['nombre_completo']));
        $empleados[$num] = ['nombre' => $nom, 'puesto' => $e['puesto'] ?? ''];
        $empleados_idx[norm_nombre($nom)] = $num;
    }
}

/* --------- AJAX: obtener datos de un empleado por número ---------- */
if (isset($_GET['get_empleado'])) {
    header('Content-Type: application/json; charset=utf-8');
    $num = intval($_GET['get_empleado']);
    if (isset($empleados[$num])) {
        echo json_encode(['ok' => true, 'nombre' => $empleados[$num]['nombre'], 'puesto' => $empleados[$num]['puesto']]);
    } else {
        // Buscar directo en BD por si acaso
        $s = $conn->prepare("SELECT CONCAT(TRIM(nombre),' ',TRIM(ap_paterno),' ',TRIM(ap_materno)) AS nombre, puesto FROM empleados WHERE numero_empleado = ? LIMIT 1");
        $s->bind_param("i", $num);
        $s->execute();
        $row = $s->get_result()->fetch_assoc();
        $s->close();
        if ($row) {
            echo json_encode(['ok' => true, 'nombre' => trim($row['nombre']), 'puesto' => $row['puesto'] ?? '']);
        } else {
            echo json_encode(['ok' => false, 'error' => 'Empleado no encontrado.']);
        }
    }
    exit;
}

/* --------- POST AJAX: Iniciar Asignación ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['equipo_id_ajax'], $_POST['usuario'], $_POST['asignado'])) {

    header('Content-Type: application/json; charset=utf-8');

    $equipo_id       = (int)$_POST['equipo_id_ajax'];
    $numero_empleado = (int)($_POST['numero_empleado_hidden'] ?? 0);
    $usuario         = trim((string)$_POST['usuario']);
    $asignado        = preg_replace('/\s+/', ' ', trim((string)$_POST['asignado']));
    $puesto_nuevo    = trim((string)($_POST['puesto_empleado'] ?? ''));

    if ($equipo_id <= 0 || $numero_empleado <= 0 || $usuario === '' || $asignado === '') {
        echo json_encode(['success' => false, 'error' => 'Datos incompletos. Verifica el número de empleado.']);
        exit;
    }

    $conn->begin_transaction();
    try {
        $asignado_por = $_SESSION['usuario'] ?? 'sistema';

        // 1. Si el puesto cambió, actualizarlo en la BD
        if ($puesto_nuevo !== '') {
            $stmtPuesto = $conn->prepare("UPDATE empleados SET puesto = ? WHERE numero_empleado = ?");
            $stmtPuesto->bind_param("si", $puesto_nuevo, $numero_empleado);
            $stmtPuesto->execute();
            $stmtPuesto->close();
        }

        // 2. Guardar en historial de asignaciones
        $stmtHist = $conn->prepare("
            INSERT INTO historial_asignaciones
                (equipo_id, numero_empleado, usuario, asignado, fecha_asignacion, asignado_por, estado)
            VALUES (?, ?, ?, ?, NOW(), ?, 'ASIGNACION_EN_CURSO')
        ");
        $stmtHist->bind_param('iisss', $equipo_id, $numero_empleado, $usuario, $asignado, $asignado_por);
        $stmtHist->execute();
        $stmtHist->close();

        // 3. Actualizar equipo
        $stmtUpd = $conn->prepare("
            UPDATE equipos
               SET numero_empleado = ?,
                   usuario         = ?,
                   asignado        = ?,
                   carta_responsiva = NULL,
                   estatus         = 'ASIGNACION_EN_CURSO'
             WHERE id = ? AND (asignado IS NULL OR asignado = '')
        ");
        $stmtUpd->bind_param('issi', $numero_empleado, $usuario, $asignado, $equipo_id);
        $stmtUpd->execute();
        $stmtUpd->close();

        $conn->commit();

        $redirect = "/inventario/mod_equipos/generate_responsiva_auto.php?equipo_id={$equipo_id}&numero_empleado={$numero_empleado}";
        echo json_encode(['success' => true, 'redirect_url' => $redirect]);

    } catch (Exception $ex) {
        $conn->rollback();
        echo json_encode(['success' => false, 'error' => $ex->getMessage()]);
    }
    exit;
}

/* ---------------- Header ---------------- */
require_once __DIR__ . "/../core/_header.php";

/* --------- Consulta: equipos en stock ---------- */
$sql = "
  SELECT e.*,
         s.nombre AS sucursal_nombre,
         h.estado AS ultimo_estado
  FROM equipos e
  LEFT JOIN sucursales s ON s.id = e.sucursal_id
  LEFT JOIN historial_asignaciones h
    ON h.equipo_id = e.id
   AND h.id = (SELECT MAX(h2.id) FROM historial_asignaciones h2 WHERE h2.equipo_id = e.id)
  WHERE e.eliminado = 0
    AND e.estatus IN (
        'EN_STOCK','REUSO_EN_STOCK','PEND_DOC_REUSO','PEND_DOC_BAJA',
        'PEND_DOC_COMERCIAL','PEND_DOC_NO_DEVUELTO','Pendiente de asignar'
    )
  ORDER BY e.fecha_ingreso DESC
";
$result = $conn->query($sql);
?>

<style>
  .modal-backdrop { z-index: 1040 !important; }
  .modal          { z-index: 1050 !important; }
</style>

<section class="content">
  <div class="container-fluid pt-4">
    <h3 class="text-primary mb-3">Equipos en Stock (Pendientes de Asignar)</h3>

    <?php if (!$result || $result->num_rows === 0): ?>
      <div class="alert alert-info">No hay equipos pendientes de asignación.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-bordered table-striped">
          <thead class="thead-dark">
            <tr>
              <th>ID</th>
              <th>SKU</th>
              <th>Familia</th>
              <th>Marca</th>
              <th>Modelo</th>
              <th>Serie</th>
              <th>Sucursal</th>
              <th>Fecha Ingreso</th>
              <th>Estado</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody>
          <?php while($row = $result->fetch_assoc()):
              $eid    = (int)$row['id'];
              $estatus = $row['estatus'] ?? '';
              $badge   = '';
              $btnSubir = '';
              $puedeAsignar = false;

              $mapPend = [
                'PEND_DOC_REUSO'       => ['txt'=>'Pendiente carta (reuso)',      'class'=>'badge-warning text-dark','tipo'=>'REUSO'],
                'PEND_DOC_COMERCIAL'   => ['txt'=>'Pendiente carta (comercial)',  'class'=>'badge-info text-dark',   'tipo'=>'COMERCIAL'],
                'PEND_DOC_BAJA'        => ['txt'=>'Pendiente carta (baja)',       'class'=>'badge-danger',           'tipo'=>'BAJA'],
                'PEND_DOC_NO_DEVUELTO' => ['txt'=>'Pendiente acta (no devuelto)','class'=>'badge-secondary',        'tipo'=>'NODEVUELTO'],
              ];
              $translate = [
                'REUSO_EN_STOCK'    => 'PEND_DOC_REUSO',
                'ENVIO_A_COMERCIAL' => 'PEND_DOC_COMERCIAL',
                'BAJA_DEFINITIVA'   => 'PEND_DOC_BAJA',
                'NO_DEVUELTO'       => 'PEND_DOC_NO_DEVUELTO',
              ];
              switch ($estatus) {
                case 'ENVIADO_COMERCIAL': $estatus = 'PEND_DOC_COMERCIAL'; break;
                case 'BAJA':             $estatus = 'PEND_DOC_BAJA';       break;
                case 'NO_DEVUELTO':      $estatus = 'PEND_DOC_NO_DEVUELTO'; break;
                case 'EN_STOCK':         $estatus = ''; break;
              }
              if (isset($translate[$estatus])) $estatus = $translate[$estatus];

              if (in_array($estatus, ['','EN_STOCK','Pendiente de asignar'], true)) {
                $badge = '<span class="badge badge-success">Disponible</span>';
                $puedeAsignar = true;
              } elseif (isset($mapPend[$estatus])) {
                $cfg   = $mapPend[$estatus];
                $badge = '<span class="badge '.$cfg['class'].'">'.$cfg['txt'].'</span>';
                $btnSubir = '<button class="btn btn-sm btn-primary ml-1" onclick="abrirModalSubirCarta('.$eid.', \''.$cfg['tipo'].'\')">'
                          . 'Subir '.($cfg['tipo']==='NODEVUELTO' ? 'acta' : 'carta').'</button>';
              } else {
                $badge = '<span class="badge badge-secondary">'.htmlspecialchars($estatus).'</span>';
              }
          ?>
            <tr>
              <td><?= htmlspecialchars($row['id']) ?></td>
              <td><?= htmlspecialchars($row['sku']) ?></td>
              <td><?= htmlspecialchars($row['familia']) ?></td>
              <td><?= htmlspecialchars($row['marca']) ?></td>
              <td><?= htmlspecialchars($row['modelo']) ?></td>
              <td><?= htmlspecialchars($row['no_serie']) ?></td>
              <td><?= $row['sucursal_nombre'] ? htmlspecialchars($row['sucursal_nombre']) : 'N/A' ?></td>
              <td><?= $row['fecha_ingreso'] ? date('d-m-Y H:i', strtotime($row['fecha_ingreso'])) : '-' ?></td>
              <td><?= $badge ?></td>
              <td>
                <?php if ($puedeAsignar): ?>
                  <button class="btn btn-sm btn-success" onclick="abrirModalAsignar(<?= $eid ?>)">Asignar</button>
                <?php endif; ?>
                <?= $btnSubir ?>
              </td>
            </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- ===== Modal Asignar ===== -->
<div class="modal fade" id="modalAsignarGlobal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <form id="formAsignarGlobal" class="modal-content" onsubmit="return confirmarAsignacion(event)">
      <input type="hidden" id="equipo_id_global"      name="equipo_id_global">
      <!-- Número de empleado encontrado — se llena automáticamente -->
      <input type="hidden" id="numero_empleado_hidden" name="numero_empleado_hidden">

      <div class="modal-header bg-success text-white">
        <h5 class="modal-title"><i class="fas fa-user-check"></i> Asignar equipo</h5>
        <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
      </div>

      <div class="modal-body">

        <!-- Buscar por número de empleado -->
        <div class="form-group">
          <label><strong>Número de empleado</strong></label>
          <div class="input-group">
            <input type="number" class="form-control" id="numero_empleado_input"
                   placeholder="Ej: 1023" min="1">
            <div class="input-group-append">
              <button class="btn btn-outline-primary" type="button" onclick="buscarEmpleado()">
                <i class="fas fa-search"></i> Buscar
              </button>
            </div>
          </div>
          <small id="msgBusqueda" class="text-muted"></small>
        </div>

        <!-- Nombre del empleado (autocomplete o resultado de búsqueda) -->
        <div class="form-group">
          <label><strong>Nombre del empleado (Asignado)</strong></label>
          <input type="text" class="form-control" id="asignado_global" name="asignado"
                 list="listaEmpleados" placeholder="Escribe o busca por número arriba" required>
          <datalist id="listaEmpleados">
            <?php foreach ($empleados as $num => $emp): ?>
              <option value="<?= htmlspecialchars($emp['nombre']) ?>"
                      data-num="<?= $num ?>">
                #<?= $num ?> — <?= htmlspecialchars($emp['nombre']) ?>
              </option>
            <?php endforeach; ?>
          </datalist>
        </div>

        <!-- Puesto — editable para corregirlo antes de asignar -->
        <div class="form-group">
          <label>
            <strong>Puesto</strong>
            <small class="text-muted">(puedes corregirlo aquí — se actualizará en la BD)</small>
          </label>
          <input type="text" class="form-control" id="puesto_empleado" name="puesto_empleado"
                 placeholder="Puesto del empleado" required>
        </div>

        <!-- Usuario / Sucursal -->
        <div class="form-group">
          <label><strong>Usuario / Sucursal</strong></label>
          <input type="text" class="form-control" id="usuario_global" name="usuario"
                 placeholder="Ej: GONZALITOS" required>
        </div>

        <!-- Aviso si el puesto fue modificado -->
        <div id="avisoEditPuesto" class="alert alert-warning py-1 small d-none">
          <i class="fas fa-exclamation-triangle"></i>
          El puesto será actualizado en la base de datos al asignar.
        </div>

      </div>

      <div class="modal-footer">
        <button class="btn btn-primary" type="submit">
          <i class="fas fa-check"></i> Asignar
        </button>
        <button class="btn btn-secondary" data-dismiss="modal" type="button">Cancelar</button>
      </div>
    </form>
  </div>
</div>

<!-- ===== Modal Subir carta/acta ===== -->
<div class="modal fade" id="modalSubirCarta" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <form id="formSubirCarta" class="modal-content" enctype="multipart/form-data">
      <div class="modal-header">
        <h5 class="modal-title">Subir documento</h5>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="equipo_id" id="sc_equipo_id">
        <input type="hidden" name="tipo"      id="sc_tipo">
        <div class="form-group">
          <label>Archivo (PDF firmado)</label>
          <input type="file" name="archivo" accept="application/pdf" class="form-control" required>
          <small id="nombreArchivo" class="form-text text-muted mt-1"></small>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-primary" type="submit">Subir</button>
        <button class="btn btn-secondary" data-dismiss="modal" type="button">Cancelar</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
// ---- Datos de empleados en JS para autocompletar ----
const empleadosData = <?= json_encode(array_map(function($num, $emp) {
    return ['num' => $num, 'nombre' => $emp['nombre'], 'puesto' => $emp['puesto']];
}, array_keys($empleados), array_values($empleados))) ?>;

let puestoOriginal = '';

function abrirModalAsignar(equipoId) {
  document.getElementById('equipo_id_global').value      = equipoId;
  document.getElementById('numero_empleado_hidden').value = '';
  document.getElementById('numero_empleado_input').value  = '';
  document.getElementById('asignado_global').value        = '';
  document.getElementById('puesto_empleado').value        = '';
  document.getElementById('usuario_global').value         = '';
  document.getElementById('msgBusqueda').textContent      = '';
  document.getElementById('avisoEditPuesto').classList.add('d-none');
  puestoOriginal = '';
  $('#modalAsignarGlobal').modal('show');
  setTimeout(() => document.getElementById('numero_empleado_input').focus(), 400);
}

// Buscar empleado por número
function buscarEmpleado() {
  const num = parseInt(document.getElementById('numero_empleado_input').value);
  const msg = document.getElementById('msgBusqueda');
  if (!num) { msg.textContent = 'Ingresa un número válido.'; return; }

  msg.textContent = 'Buscando...';

  fetch('equipos_stock.php?get_empleado=' + num)
    .then(r => r.json())
    .then(data => {
      if (data.ok) {
        document.getElementById('numero_empleado_hidden').value = num;
        document.getElementById('asignado_global').value        = data.nombre;
        document.getElementById('puesto_empleado').value        = data.puesto;
        puestoOriginal = data.puesto;
        msg.innerHTML = '<span class="text-success"><i class="fas fa-check"></i> Empleado encontrado.</span>';
        document.getElementById('avisoEditPuesto').classList.add('d-none');
      } else {
        msg.innerHTML = '<span class="text-danger"><i class="fas fa-times"></i> ' + (data.error || 'No encontrado.') + '</span>';
        document.getElementById('numero_empleado_hidden').value = '';
      }
    })
    .catch(() => msg.innerHTML = '<span class="text-danger">Error de conexión.</span>');
}

// Detectar si el puesto fue modificado para mostrar aviso
document.getElementById('puesto_empleado').addEventListener('input', function() {
  const aviso = document.getElementById('avisoEditPuesto');
  if (puestoOriginal !== '' && this.value !== puestoOriginal) {
    aviso.classList.remove('d-none');
  } else {
    aviso.classList.add('d-none');
  }
});

// También buscar al presionar Enter en el campo de número
document.getElementById('numero_empleado_input').addEventListener('keydown', function(e) {
  if (e.key === 'Enter') { e.preventDefault(); buscarEmpleado(); }
});

// Confirmar asignación
function confirmarAsignacion(event) {
  event.preventDefault();
  const numEmp   = document.getElementById('numero_empleado_hidden').value;
  const usuario  = document.getElementById('usuario_global').value.trim();
  const asignado = document.getElementById('asignado_global').value.trim();
  const puesto   = document.getElementById('puesto_empleado').value.trim();

  if (!numEmp) {
    Swal.fire('Atención', 'Busca al empleado por número primero.', 'warning');
    return false;
  }
  if (!usuario || !asignado || !puesto) {
    Swal.fire('Atención', 'Completa todos los campos.', 'warning');
    return false;
  }

  const puestoMsg = puesto !== puestoOriginal
    ? '<br><small>El puesto se actualizará a: <strong>' + puesto + '</strong></small>'
    : '';

  Swal.fire({
    title: '¿Asignar equipo?',
    html: 'A: <strong>' + asignado + '</strong>' + puestoMsg,
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Sí, asignar',
    cancelButtonText: 'Cancelar'
  }).then((r) => {
    if (!r.isConfirmed) return;

    const fd = new FormData();
    fd.append('equipo_id_ajax',       document.getElementById('equipo_id_global').value);
    fd.append('numero_empleado_hidden', numEmp);
    fd.append('usuario',              usuario);
    fd.append('asignado',             asignado);
    fd.append('puesto_empleado',      puesto);

    fetch(window.location.pathname, { method: 'POST', body: fd })
      .then(res => res.text())
      .then(txt => { try { return JSON.parse(txt); } catch(e){ throw new Error('Respuesta no es JSON:\n'+txt); }})
      .then(data => {
        if (data.success) {
          Swal.fire({icon:'success',title:'Asignación en curso',text:'Generando carta responsiva...',timer:1300,showConfirmButton:false})
            .then(() => window.location.href = data.redirect_url);
        } else {
          Swal.fire('Error', data.error || 'No se pudo iniciar la asignación.', 'error');
        }
      })
      .catch(err => Swal.fire('Error inesperado', err.message, 'error'));
  });
  return false;
}

// Modal subir carta
document.querySelector('input[name="archivo"]').addEventListener('change', e => {
  document.getElementById('nombreArchivo').textContent = e.target.files[0]?.name || '';
});

function abrirModalSubirCarta(equipoId, tipo) {
  document.getElementById('sc_equipo_id').value = equipoId;
  document.getElementById('sc_tipo').value      = tipo;
  $('#modalSubirCarta').modal('show');
}

document.getElementById('formSubirCarta').addEventListener('submit', function(e) {
  e.preventDefault();
  const fd = new FormData(this);
  Swal.fire({ title:'Subiendo documento...', allowOutsideClick:false, didOpen:()=>Swal.showLoading() });
  fetch('subir_carta_pendiente.php', { method:'POST', body: fd })
    .then(r => r.text())
    .then(txt => { try { return JSON.parse(txt); } catch(e){ throw new Error('Respuesta no es JSON:\n'+txt); }})
    .then(j => {
      const ok   = !!(j.ok || j.exito);
      const tipo = (j.tipo || '').toUpperCase();
      let texto  = 'Se cargó correctamente.';
      if (ok) {
        switch(tipo) {
          case 'REUSO':     texto = 'El equipo ahora está disponible para asignar.'; break;
          case 'BAJA':      texto = 'El equipo ha sido dado de baja definitiva.'; break;
          case 'COMERCIAL': texto = 'El equipo fue marcado como enviado a comercial.'; break;
          case 'NODEVUELTO':texto = 'Acta subida. Equipo marcado como no devuelto.'; break;
        }
      }
      Swal.fire({ icon: ok?'success':'error', title: ok?'¡Documento guardado!':'Error', text: ok?texto:(j.mensaje||'No se pudo guardar.'), confirmButtonText:'Aceptar' })
        .then(() => { if (ok) location.reload(); });
    })
    .catch(err => Swal.fire('Error', err.message, 'error'));
});
</script>

<?php
require_once __DIR__ . "/../core/_footer.php";
if (isset($conn) && $conn instanceof mysqli) $conn->close();
?>