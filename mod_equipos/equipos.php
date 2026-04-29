<?php
// /inventario/mod_equipos/equipos.php


session_start();
include __DIR__ . "/../core/auth.php";
include __DIR__ . "/../core/init.php";       // mysqli $conn
include __DIR__ . "/../core/permissions.php";

// Acceso
require_access('equipos');

// Header
include __DIR__ . "/../core/_header.php";

/* ------------------ HELPERS ------------------ */
function base_inventario() {
  return rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');
}

function abs_url_inv($path) {
  $path = trim((string)$path);
  if ($path === '') return '';
  if (preg_match('~^https?://~i', $path)) return $path;
  if ($path[0] === '/') return $path;
  if (stripos($path, 'inventario/') === 0) return '/' . ltrim($path, '/');
  return base_inventario() . '/' . ltrim($path, '/');
}

// NO comprobamos en disco: devolvemos URL normalizada; el <img onerror> harÃ¨ÂÂ fallback
function resolve_image_url($pathRel) {
  $p = trim((string)$pathRel);
  if ($p === '') return base_inventario() . '/uploads/default.jpg';
  return abs_url_inv($p);
}

$BASE_INV = base_inventario();

/* ------------------ BUSQUEDA + PAGINACIACIÓN ------------------ */
$q = trim($_GET['q'] ?? '');
$registros_por_pagina = 15;
$pagina_actual = isset($_GET['pagina']) ? max(1, (int)$_GET['pagina']) : 1;
$inicio = ($pagina_actual - 1) * $registros_por_pagina;

$conditions = ["asignado IS NOT NULL", "asignado <> ''"];
$params = [];
$types  = "";

$searchable = ['familia','sku','descripcion','marca','modelo','no_serie','usuario','asignado','estatus'];
if ($q !== '') {
  $like = '%' . $q . '%';
  $or = [];
  foreach ($searchable as $col) { $or[] = "$col LIKE ?"; $params[] = $like; $types .= "s"; }
  $conditions[] = "(" . implode(" OR ", $or) . ")";
}
$where = "WHERE " . implode(" AND ", $conditions);

// total
$count_sql = "SELECT COUNT(*) AS total FROM equipos $where";
$count_stmt = $conn->prepare($count_sql);
if ($types !== "") $count_stmt->bind_param($types, ...$params);
$count_stmt->execute();
$total_registros = (int)($count_stmt->get_result()->fetch_assoc()['total'] ?? 0);
$count_stmt->close();

$total_paginas = max(1, (int)ceil($total_registros / $registros_por_pagina));

// data
$data_sql = "SELECT id, familia, sku, descripcion, marca, modelo, no_serie, usuario, asignado,
                    numero_empleado, carta_responsiva, eliminado, estatus,
                    foto_registro, foto_registro1, foto_registro2, foto_registro3
             FROM equipos
             $where
             ORDER BY id DESC
             LIMIT ?, ?";
$data_stmt = $conn->prepare($data_sql);
$d_types = $types . "ii";
$d_params = $params; $d_params[] = $inicio; $d_params[] = $registros_por_pagina;
$data_stmt->bind_param($d_types, ...$d_params);
$data_stmt->execute();
$result = $data_stmt->get_result();
?>
<style>
  .container-fluid { padding-left: 1rem; padding-right: 1rem; }
  table.table { table-layout: fixed; }
  table.table th, table.table td { white-space: normal; word-break: break-word; vertical-align: middle; }
  th:nth-child(1){width:48px}
  th:nth-child(2){width:110px}
  th:nth-child(3){width:120px}
  th:nth-child(4){width:260px} /* Descripción */
  th:nth-child(5){width:120px}
  th:nth-child(6){width:120px}
  th:nth-child(7){width:160px}
  th:nth-child(8){width:160px}
  th:nth-child(9){width:160px}
  th:nth-child(10){width:110px}
  th:nth-child(11){width:170px}
  td.actions { white-space: nowrap; }
</style>

<div class="container-fluid mt-3" data-base-inv="<?= htmlspecialchars($BASE_INV) ?>">
  <h2 class="text-center">Inventario de Sistemas</h2>

  <form class="d-flex justify-content-between mb-3" method="get" action="">
    <input type="text" name="q" class="form-control w-25" placeholder="Buscar en todo (Enter)" value="<?= htmlspecialchars($q) ?>">
    <div>
      <button class="btn btn-outline-secondary" type="submit">Buscar</button>
      <a class="btn btn-outline-dark" href="?">Limpiar</a>
      <button class="btn btn-success" type="button" onclick="window.location.href='exportar.php'">Exportar a Excel</button>
      <a href="registro.php" class="btn btn-primary">Registrar Nuevo</a>
    </div>
  </form>

  <table class="table table-bordered" id="tablaEquipos">
    <thead class="thead-dark">
      <tr>
        <th>#</th>
        <th>Familia</th>
        <th>SKU</th>
        <th>Descripcion</th>
        <th>Marca</th>
        <th>Modelo</th>
        <th>No. Serie</th>
        <th>Usuario</th>
        <th>Asignado</th>
        <th>Carta</th>
        <th>Acciones</th>
      </tr>
    </thead>
    <tbody>
      <?php
      $i = $inicio + 1;
      while ($row = $result->fetch_assoc()):
        $id             = (int)$row['id'];
        $numEmp         = isset($row['numero_empleado']) ? (int)$row['numero_empleado'] : 0;
        $rutaCartaCruda = trim((string)$row['carta_responsiva']);
        $hrefCarta      = abs_url_inv($rutaCartaCruda);
        $asignado       = trim((string)$row['asignado']);
        $puedeLiberar   = ((int)$row['eliminado'] === 0 && $asignado !== '');

        $img1 = resolve_image_url($row['foto_registro'] ?? '');
        $img2 = resolve_image_url($row['foto_registro1'] ?? '');
        $img3 = resolve_image_url($row['foto_registro2'] ?? '');
      ?>
      <tr>
        <td><?= $i++ ?></td>
        <td><?= htmlspecialchars($row['familia']) ?></td>
        <td><?= htmlspecialchars($row['sku']) ?></td>
        <td><?= htmlspecialchars($row['descripcion']) ?></td>
        <td><?= htmlspecialchars($row['marca']) ?></td>
        <td><?= htmlspecialchars($row['modelo']) ?></td>
        <td><?= htmlspecialchars($row['no_serie']) ?></td>
        <td><?= htmlspecialchars($row['usuario']) ?></td>
        <td><?= htmlspecialchars($asignado) ?></td>
        <td>
          <?php if ($rutaCartaCruda !== ''): ?>
            <a href="<?= htmlspecialchars($hrefCarta) ?>" target="_blank" class="btn btn-outline-success btn-sm" title="Ver/Imprimir PDF (firmada)">
              <i class="fas fa-file-signature"></i> Ver
            </a>
          <?php else: ?>
            <span class="badge badge-warning text-dark" title=" no hay carta firmada">
              <i class="fas fa-file"></i> Sin carta
            </span>
          <?php endif; ?>
        </td>
        <td class="actions">
          <button class="btn btn-sm btn-info" type="button" onclick="showDetails(<?= $id ?>)">
            <i class="fas fa-eye"></i> Ver
          </button>
          <?php if ($puedeLiberar): ?>
            <button
              class="btn btn-sm btn-warning"
              type="button"
              data-toggle="modal"
              data-target="#bajaModal"
              onclick="setBajaId(<?= $id ?>)">
              <i class="fas fa-unlock"></i> Liberar
            </button>
          <?php endif; ?>
        </td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>

  <nav>
    <ul class="pagination justify-content-center">
      <?php $qParam = $q !== '' ? '&q=' . urlencode($q) : '';
      for ($p = 1; $p <= $total_paginas; $p++): ?>
        <li class="page-item <?= ($p == $pagina_actual) ? 'active' : '' ?>">
          <a class="page-link" href="?pagina=<?= $p . $qParam ?>"><?= $p ?></a>
        </li>
      <?php endfor; ?>
    </ul>
  </nav>
</div>

<!-- MODAL DETALLES (BS4.6) -->
<div class="modal fade" id="detailsModal" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="detailsModalLabel">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 id="detailsModalLabel" class="modal-title">Detalles del equipo</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body"><!-- AJAX --></div>
    </div>
  </div>
</div>

<!-- Modal Foto ampliada (BS4.6) -->
<div class="modal fade" id="modalFotoAmpliada" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="fotoAmpliadaLabel">
  <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-body text-center">
        <img id="fotoAmpliada" alt="Foto ampliada" src="" style="max-width:100%; max-height:80vh;">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL LIBERACIÓN  (BS4.6) -->
<div class="modal fade" id="bajaModal" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="bajaModalLabel">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 id="bajaModalLabel" class="modal-title">Liberar Equipo</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>

      <div class="modal-body">
        <div class="form-group">
          <label for="motivoBaja">Motivo:</label>
          <textarea id="motivoBaja" class="form-control" placeholder="Describe brevemente el motivo de la liberacíon"></textarea>
        </div>

        <div class="form-group">
  <label for="resultadoLiberacion">Resultado de la liberación:</label>
  <select id="resultadoLiberacion" name="resultado" class="form-control" required>
    <option value="REUSO_EN_STOCK" selected>Reuso en stock</option>
    <option value="ENVIO_A_COMERCIAL">Enviando a comercial</option>
    <option value="BAJA_DEFINITIVA">Baja definitiva</option>
    <option value="NO_DEVUELTO">No devuelto</option>
  </select>
</div>

        <div class="row">
          <?php for ($i = 1; $i <= 3; $i++): ?>
            <div class="col-md-4 text-center mb-3">
              <label class="d-block mb-1">Evidencia <?= $i ?></label>
              <video id="video<?= $i ?>" width="100%" height="160" autoplay muted playsinline style="display:none;"></video>
              <canvas id="canvas<?= $i ?>" width="320" height="240" style="display:none;"></canvas>
              <input type="hidden" id="foto<?= $i ?>" name="foto<?= $i ?>">
              <div class="d-flex justify-content-center">
                <button class="btn btn-secondary btn-sm mr-2" type="button" onclick="startCamera(<?= $i ?>)">Activar</button>
                <button class="btn btn-info btn-sm" type="button" onclick="capturePhoto(<?= $i ?>)">Capturar</button>
              </div>
            </div>
          <?php endfor; ?>
        </div>

        <input type="hidden" id="equipo_id" name="equipo_id">
      </div>

      <div class="modal-footer">
        <button class="btn btn-danger" type="button" onclick="confirmarBaja()">Confirmar Liberación</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal eliminar carta (BS4.6) -->
<div class="modal fade" id="modalEliminarCarta" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="eliminarCartaLabel">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <form id="formEliminarCarta">
        <div class="modal-header">
          <h5 id="eliminarCartaLabel" class="modal-title">Eliminar Carta Responsiva</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>

        <div class="modal-body">
          <input type="hidden" id="equipoEliminarCartaId" name="equipoEliminarCartaId">
          <div class="form-group">
            <label for="motivoCarta">Motivo de eliminación:</label>
            <textarea id="motivoCarta" name="motivoCarta" class="form-control" required></textarea>
          </div>
        </div>

        <div class="modal-footer">
          <button type="submit" class="btn btn-danger">Eliminar</button>
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
// ---------- NormalizaciÃ¨Â»Ân de rutas en el modal ----------
function normalizeModalPaths(container) {
  var baseInv = document.querySelector('.container-fluid[data-base-inv]') ? document.querySelector('.container-fluid[data-base-inv]').getAttribute('data-base-inv') : '/inventario';
  var defaultImg = baseInv + '/uploads/default.jpg';

  Array.prototype.forEach.call(container.querySelectorAll('img'), function(img){
    var src = (img.getAttribute('src') || '').trim();
    if (!src || src.indexOf('data:') === 0) { img.src = defaultImg; return; }
    if (!(src.indexOf('/') === 0 || src.indexOf('http') === 0)) {
      if (src.toLowerCase().indexOf('inventario/') === 0) img.src = '/' + src.replace(/^\/+/, '');
      else img.src = baseInv + '/' + src.replace(/^\/+/, '');
    }
    img.onerror = function(){ this.onerror = null; this.src = defaultImg; };
  });

  Array.prototype.forEach.call(container.querySelectorAll('a'), function(a){
    var href = (a.getAttribute('href') || '').trim();
    if (!href || href.indexOf('#') === 0 || href.indexOf('http') === 0 || href.indexOf('mailto:') === 0) return;
    if (href.indexOf('/') !== 0) {
      if (href.toLowerCase().indexOf('inventario/') === 0) a.href = '/' + href.replace(/^\/+/, '');
      else a.href = baseInv + '/' + href.replace(/^\/+/, '');
    }
  });
}

// ---------- Carga detalles ----------
function showDetails(id) {
  fetch('get_equipo.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'id=' + encodeURIComponent(id)
  })
  .then(function(res){ return res.text(); })
  .then(function(html){
    var body = document.querySelector('#detailsModal .modal-body');
    body.innerHTML = html;
    normalizeModalPaths(body);
    $('#detailsModal').modal('show');
  })
  .catch(function(){ alert('Error al cargar detalles'); });
}

// ---------- Set ID para liberar ----------
function setBajaId(id) {
  document.getElementById('equipo_id').value = id;
}

// ---------- Cámara / Fotos ----------
function startCamera(i) {
  var video = document.getElementById('video' + i);
  if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
    Swal.fire("Cámara no disponible", "Tu navegador no permite acceso a la cámara.", "info");
    return;
  }
  navigator.mediaDevices.getUserMedia({ video: true }).then(function(stream){
    video.srcObject = stream;
    video.style.display = 'block';
    video.play();
  }).catch(function(){
    Swal.fire("Cámara no disponible", "No se pudo activar la cámara.", "error");
  });
}

function capturePhoto(i) {
  var video = document.getElementById('video' + i);
  var canvas = document.getElementById('canvas' + i);
  var ctx = canvas.getContext('2d');
  try {
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
    document.getElementById('foto' + i).value = canvas.toDataURL('image/png');
    canvas.style.display = 'block';
    video.style.display = 'none';
  } catch(e) {}
  if (video.srcObject) {
    video.srcObject.getTracks().forEach(function(track){ track.stop(); });
    video.srcObject = null;
  }
}

// ---------- Confirmar liberación ----------
function confirmarBaja() {
  const id = document.getElementById('equipo_id').value.trim();
  const motivo = document.getElementById('motivoBaja').value.trim();
  const resultadoSel = document.getElementById('resultadoLiberacion');
  const resultado = resultadoSel ? resultadoSel.value : 'REUSO_EN_STOCK';

  const fotos = [];
  for (let i = 1; i <= 3; i++) {
    const canvas = document.getElementById('canvas' + i);
    if (canvas && canvas.style.display !== 'none') {
      fotos.push(canvas);
    }
  }

  if (!id || !motivo) {
    Swal.fire("Aviso", "Debes ingresar el motivo.", "info");
    return;
  }
  if (fotos.length === 0) {
    Swal.fire("Aviso", "Debes subir al menos la primera evidencia (Foto 1).", "info");
    return;
  }

  Swal.fire({
    title: 'Liberando equipo...',
    html: 'Guardando evidencias y moviendo a stock.',
    allowOutsideClick: false,
    didOpen: () => Swal.showLoading()
  });

  // 🔹 Crear FormData con imágenes
  const formData = new FormData();
  formData.append('id', id);
  formData.append('motivo', motivo);
  formData.append('resultado', resultado);

  fotos.forEach((canvas, index) => {
    canvas.toBlob(function(blob) {
      formData.append('foto' + (index + 1), blob, `foto${index + 1}.png`);

      // Enviar cuando se haya convertido la última
      if (index === fotos.length - 1) {
        fetch('liberar_equipo.php', {
          method: 'POST',
          body: formData
        })
        .then(res => res.json())
        .then(resp => {
          const exito = !!resp.exito;
          const mensaje = resp.mensaje || 'Operación completada.';
          const url = resp.redirect_url || '';

          $('#bajaModal').modal('hide');
          Swal.close();

          if (exito && url) window.open(url, '_blank');

          Swal.fire({
            icon: exito ? 'success' : 'info',
            title: exito ? '¡Listo!' : 'Aviso',
            text: mensaje,
            confirmButtonText: 'Aceptar'
          }).then(() => { if (exito) location.reload(); });
        })
        .catch(err => {
          console.error(err);
          Swal.fire("Error", "No se pudo liberar el equipo. Verifica conexión.", "error");
        });
      }
    }, 'image/png');
  });
}


// ---------- Foto ampliada ----------
function mostrarFotoModal(src) {
  document.getElementById('fotoAmpliada').setAttribute('src', src);
  $('#modalFotoAmpliada').modal('show');
}

// ---------- Eliminar carta ----------
function abrirModalEliminarCarta(id) {
  document.getElementById('equipoEliminarCartaId').value = id;
  document.getElementById('motivoCarta').value = '';
  $('#modalEliminarCarta').modal('show');
}

$(function(){
  $('#formEliminarCarta').on('submit', function(e){
    e.preventDefault();
    var id = $('#equipoEliminarCartaId').val();
    var motivo = ($('#motivoCarta').val() || '').trim();
    if (!motivo) { Swal.fire("Error", "Debes ingresar el motivo de eliminación.", "warning"); return; }

    fetch('eliminar_carta.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'id=' + encodeURIComponent(id) + '&motivo=' + encodeURIComponent(motivo)
    })
    .then(function(res){ return res.json(); })
    .then(function(data){
      if (data.exito) Swal.fire("Éxito", data.mensaje, "success").then(function(){ location.reload(); });
      else Swal.fire("Error", data.mensaje || "No se pudo eliminar la carta.", "error");
    })
    .catch(function(err){
      console.error(err);
      Swal.fire("Error", "Error en la solicitud al eliminar la carta.", "error");
    });
  });
});

</script>

<?php
$data_stmt->close();
include __DIR__ . "/../core/_footer.php";
$conn->close();
?>