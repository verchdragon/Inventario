<?php
// inventario/mod_equipos/historial_ciclos.php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/init.php';
require_once __DIR__ . '/../core/permissions.php';

require_access('equipos');

$rol = $_SESSION['rol'] ?? '';
$usuario_sesion = $_SESSION['usuario'] ?? 'sistema';

// ---------------------------------------------------
// 🔍 BUSCADOR
// ---------------------------------------------------
$busqueda = trim($_GET['q'] ?? '');
$historial = [];

if ($busqueda !== '') {
    $busqueda = $conn->real_escape_string($busqueda);

    // Traer todos los registros de historial_asignaciones relacionados al equipo
    $sql = "
        SELECT 
            e.id AS equipo_id,
            e.equipo_origen_id,
            e.sku,
            e.familia,
            e.marca,
            e.modelo,
            e.no_serie,
            e.estatus AS estatus_actual,
            e.fecha_ingreso,
            h.id AS hist_id,
            h.usuario,
            h.asignado,
            h.asignado_por,
            h.fecha_asignacion,
            h.fecha_fin,
            h.estado,
            h.carta_responsiva,
            h.observaciones
        FROM equipos e
        LEFT JOIN historial_asignaciones h
            ON h.equipo_id = e.id
        WHERE 
            e.no_serie LIKE '%$busqueda%' 
            OR e.sku LIKE '%$busqueda%'
            OR e.id = '$busqueda'
            OR e.equipo_origen_id = '$busqueda'
        ORDER BY e.id ASC, h.id ASC
    ";

    $result = $conn->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $historial[] = $row;
        }
    }
}

require_once __DIR__ . '/../core/_header.php';
?>

<style>
    .badge-status { font-size: 0.85rem; padding: 6px 10px; border-radius: 8px; }
    .badge-stock { background-color: #28a745; color: #fff; }
    .badge-reuso { background-color: #ffc107; color: #000; }
    .badge-baja { background-color: #dc3545; color: #fff; }
    .badge-nodev { background-color: #6c757d; color: #fff; }
    .badge-asig { background-color: #007bff; color: #fff; }
</style>

<section class="content">
  <div class="container-fluid pt-4">
    <h3 class="text-primary mb-4">Historial de Ciclos de Equipo</h3>

    <!-- 🔎 Buscador -->
    <form method="get" class="form-inline mb-4">
        <input type="text" name="q" value="<?= htmlspecialchars($busqueda) ?>" class="form-control mr-2" 
               placeholder="Buscar por No. Serie, SKU o ID" style="width:300px;">
        <button type="submit" class="btn btn-primary">Buscar</button>
        <?php if ($busqueda !== ''): ?>
          <a href="historial_ciclos.php" class="btn btn-secondary ml-2">Limpiar</a>
        <?php endif; ?>
    </form>

    <?php if ($busqueda === ''): ?>
        <div class="alert alert-info">Ingresa un número de serie, SKU o ID para ver el ciclo del equipo.</div>
    <?php elseif (empty($historial)): ?>
        <div class="alert alert-warning">No se encontraron registros relacionados con "<strong><?= htmlspecialchars($busqueda) ?></strong>".</div>
    <?php else: ?>
        <div class="card shadow-sm">
          <div class="card-body table-responsive">
            <table class="table table-striped table-bordered">
              <thead class="thead-dark">
                <tr>
                  <th>Equipo ID</th>
                  <th>Origen</th>
                  <th>Familia</th>
                  <th>Marca / Modelo</th>
                  <th>No. Serie</th>
                  <th>Usuario</th>
                  <th>Asignado</th>
                  <th>Asignado por</th>
                  <th>Fecha Asignación</th>
                  <th>Fecha Fin</th>
                  <th>Estado</th>
                  <th>Carta / Acta</th>
                  <th>Observaciones</th>
                  <?php if (in_array($rol, ['admin', 'super_admin'])): ?>
                  <th>Acciones</th>
                  <?php endif; ?>
                </tr>
              </thead>
              <tbody>
              <?php foreach ($historial as $h): 
                    $estado = $h['estado'] ?? '';
                    $badgeClass = 'badge-secondary';
                    $badgeText = $estado;

                    switch ($estado) {
                        case 'EN_STOCK': $badgeClass = 'badge-stock'; $badgeText = 'EN STOCK'; break;
                        case 'REUSO_EN_STOCK': $badgeClass = 'badge-reuso'; $badgeText = 'REUSO EN STOCK'; break;
                        case 'ASIGNACION_EN_CURSO': 
                        case 'ASIGNADO': $badgeClass = 'badge-asig'; $badgeText = 'ASIGNADO'; break;
                        case 'BAJA_DEFINITIVA': $badgeClass = 'badge-baja'; $badgeText = 'BAJA'; break;
                        case 'NO_DEVUELTO': $badgeClass = 'badge-nodev'; $badgeText = 'NO DEVUELTO'; break;
                    }

                    $carta = $h['carta_responsiva'];
              ?>
                <tr>
                  <td><?= $h['equipo_id'] ?></td>
                  <td><?= $h['equipo_origen_id'] ?: '—' ?></td>
                  <td><?= htmlspecialchars($h['familia']) ?></td>
                  <td><?= htmlspecialchars($h['marca'] . ' ' . $h['modelo']) ?></td>
                  <td><?= htmlspecialchars($h['no_serie']) ?></td>
                  <td><?= htmlspecialchars($h['usuario'] ?: '—') ?></td>
                  <td><?= htmlspecialchars($h['asignado'] ?: '—') ?></td>
                  <td><?= htmlspecialchars($h['asignado_por'] ?: '—') ?></td>
                  <td><?= $h['fecha_asignacion'] ? date('d-m-Y H:i', strtotime($h['fecha_asignacion'])) : '—' ?></td>
                  <td><?= $h['fecha_fin'] ? date('d-m-Y H:i', strtotime($h['fecha_fin'])) : '—' ?></td>
                  <td><span class="badge badge-status <?= $badgeClass ?>"><?= $badgeText ?></span></td>
                  <td>
                    <?php if ($carta && file_exists(__DIR__ . '/../' . $carta)): ?>
                      <a href="../<?= htmlspecialchars($carta) ?>" target="_blank" class="btn btn-sm btn-success">Ver PDF</a>
                    <?php else: ?>
                      <span class="text-muted">—</span>
                    <?php endif; ?>
                  </td>
                  <td><?= htmlspecialchars($h['observaciones'] ?: '—') ?></td>

                  <?php if (in_array($rol, ['admin', 'super_admin'])): ?>
                  <td>
                    <?php if (!$carta && in_array($estado, ['REUSO_EN_STOCK','ENVIO_A_COMERCIAL','BAJA_DEFINITIVA','NO_DEVUELTO'])): ?>
                      <button class="btn btn-sm btn-primary" onclick="abrirModalSubirCarta(<?= $h['equipo_id'] ?>, '<?= $estado ?>')">
                        <?= ($estado === 'NO_DEVUELTO') ? 'Subir acta' : 'Subir carta' ?>
                      </button>
                    <?php endif; ?>
                  </td>
                  <?php endif; ?>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
    <?php endif; ?>
  </div>
</section>

		
<!-- 🧾 Modal subir carta -->
<div class="modal fade" id="modalSubirCarta" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <form id="formSubirCarta" class="modal-content" enctype="multipart/form-data">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">Subir documento final</h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="equipo_id" id="sc_equipo_id">
        <input type="hidden" name="tipo" id="sc_tipo">
                <div class="form-group">
          <label>Archivo (PDF firmado)</label>
          <input type="file" name="archivo" accept="application/pdf" class="form-control" required>
          <small class="text-muted">Solo se permite formato PDF.</small>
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
function abrirModalSubirCarta(equipoId, tipo){
  document.getElementById('sc_equipo_id').value = equipoId;
  document.getElementById('sc_tipo').value = tipo;
  $('#modalSubirCarta').modal('show');
}

document.getElementById('formSubirCarta').addEventListener('submit', function(e){
  e.preventDefault();
  const fd = new FormData(this);

  Swal.fire({
    title:'Subiendo documento...',
    text:'Por favor espera.',
    allowOutsideClick:false,
    didOpen:()=>Swal.showLoading()
  });

  fetch('subir_carta_pendiente.php', { method:'POST', body: fd })
    .then(r => r.text())
    .then(txt => { try { return JSON.parse(txt); } catch(e){ throw new Error('Respuesta no es JSON:\n'+txt); }})
    .then(j => {
      const ok = !!(j.exito || j.ok);
      Swal.fire({
        icon: ok ? 'success' : 'error',
        title: ok ? '¡Documento guardado!' : 'Error',
        html: ok ? 'Carta final registrada correctamente.' : (j.mensaje || 'No se pudo guardar.'),
      }).then(() => { if (ok) location.reload(); });

      // 🔹 Registrar movimiento en log_movimientos (solo si éxito)
      if(ok){
        fetch('../core/registrar_log.php', {
          method: 'POST',
          headers: {'Content-Type':'application/x-www-form-urlencoded'},
          body: new URLSearchParams({
            usuario: '<?= $usuario_sesion ?>',
            accion: 'SUBIDA_CARTA_FINAL',
            descripcion: 'Carta final subida desde historial_ciclos',
            equipo_id: document.getElementById('sc_equipo_id').value
          })
        });
      }
    })
    .catch(err => Swal.fire('Error', err.message, 'error'));
});
</script>

<?php
require_once __DIR__ . '/../core/_footer.php';
if (isset($conn) && $conn instanceof mysqli) $conn->close();
?>