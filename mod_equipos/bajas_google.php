<?php
// /inventario/mod_equipos/bajas_google.php

session_start();
include __DIR__ . "/../core/auth.php";
include __DIR__ . "/../core/init.php";       // mysqli $conn
include __DIR__ . "/../core/permissions.php";

// Acceso por permisos del sistema (usa el mismo que equipos)
require_access('equipos');

// Solo administradores
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['admin', 'super_admin'])) {
  include __DIR__ . "/../core/_header.php";
  echo "<div class='container-fluid mt-3'><div class='alert alert-danger'>⛔ Acceso restringido. Solo administradores.</div></div>";
  include __DIR__ . "/../core/_footer.php";
  exit;
}

// Header (aquí viene tu menú lateral)
include __DIR__ . "/../core/_header.php";

/* =======================
   CONFIG GOOGLE SHEETS CSV (PUBLICADO)
   ======================= */
$csvUrl = "https://docs.google.com/spreadsheets/d/e/2PACX-1vRQqzNO31NtHctiHmyJS8zlCpA2VBmRGMkb-3uIlC4DG7CCqdKTf-2MekGYPfqBc7agqEWrzhdsV2Qc/pub?gid=1370451509&single=true&output=csv";

// Cache local
$cacheSeconds = 60;
$cacheFile = __DIR__ . "/cache_bajas_google.csv";

// Paginación fija
$registros_por_pagina = 20;

/* =======================
   HELPERS
   ======================= */
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function fetchUrl($url){
  $data = @file_get_contents($url);
  if ($data !== false && trim($data) !== '') return $data;

  if (function_exists('curl_init')) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_FOLLOWLOCATION => true,
      CURLOPT_TIMEOUT => 12,
    ]);
    $out = curl_exec($ch);
    curl_close($ch);
    if (is_string($out) && trim($out) !== '') return $out;
  }
  return '';
}

function stripAccents($s){
  if (function_exists('iconv')) {
    $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
    if ($t !== false) $s = $t;
  }
  return $s;
}

function normKey($s){
  $s = preg_replace('/^\xEF\xBB\xBF/', '', (string)$s);   // BOM
  $s = str_replace("\xC2\xA0", ' ', $s);                  // NBSP
  $s = stripAccents($s);
  $s = preg_replace('/[^a-zA-Z0-9]+/', ' ', $s);
  $s = preg_replace('/\s+/', ' ', $s);
  return strtolower(trim($s));
}

function detectDelimiter($line){
  $c = [',',';',"\t"];
  $best = ',';
  $bestCount = 0;
  foreach ($c as $d) {
    $f = str_getcsv($line, $d);
    $cnt = is_array($f) ? count($f) : 0;
    if ($cnt > $bestCount) { $bestCount = $cnt; $best = $d; }
  }
  return $best;
}

function normalizeDriveUrl($u){
  $u = trim((string)$u);
  if ($u === '') return '';

  $id = '';

  // open?id=ID  (tu caso)
  if (preg_match('~drive\.google\.com/open\?id=([a-zA-Z0-9_-]+)~i', $u, $m)) {
    $id = $m[1];
  }
  // /file/d/ID
  else if (preg_match('~/file/d/([a-zA-Z0-9_-]+)~', $u, $m)) {
    $id = $m[1];
  }
  // cualquier ?id=ID
  else if (preg_match('~[?&]id=([a-zA-Z0-9_-]+)~', $u, $m)) {
    $id = $m[1];
  }

  if ($id !== '') {
    // ✅ devolvemos URL local (mismo dominio) para que el <img> NO choque con Drive
    return "drive_proxy.php?id=" . $id;
  }

  // fallback
  return $u;
}



function parsePhotoUrls($cell){
  $cell = trim((string)$cell);
  if ($cell === '') return [];

  // soporta: links separados por coma o por salto de línea
  $parts = preg_split('/\s*,\s*|\R+/', $cell);
  $out = [];

  foreach ($parts as $p) {
    $p = trim($p);
    if ($p === '') continue;
    $out[] = normalizeDriveUrl($p);
  }

  // quitar duplicados
  $out = array_values(array_unique($out));
  // quitar vacíos
  $out = array_values(array_filter($out, fn($x) => trim((string)$x) !== ''));

  return $out;
}

function getValAliases(array $row, array $aliases){
  foreach ($aliases as $a) {
    $k = normKey($a);
    if (array_key_exists($k, $row)) return (string)$row[$k];
  }
  // fallback: busca por "contiene"
  foreach ($row as $k => $v) {
    foreach ($aliases as $a) {
      $na = normKey($a);
      if ($na !== '' && strpos($k, $na) !== false) return (string)$v;
    }
  }
  return '';
}

/* =======================
   Refresh cache
   ======================= */
if (isset($_GET['refresh']) && $_GET['refresh'] === '1') {
  @unlink($cacheFile);
  header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
  exit;
}

/* =======================
   Leer CSV (con cache)
   ======================= */
$csv = '';
if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < $cacheSeconds)) {
  $csv = file_get_contents($cacheFile) ?: '';
} else {
  $csv = fetchUrl($csvUrl);
  if (trim($csv) !== '') file_put_contents($cacheFile, $csv);
}

$rows = [];
$delimiter = ',';

if (trim($csv) !== '') {
  $lines = preg_split("/\r\n|\n|\r/", trim($csv));
  if ($lines && count($lines) >= 2) {
    $delimiter = detectDelimiter($lines[0]);
    foreach ($lines as $ln) $rows[] = str_getcsv($ln, $delimiter);
  }
}

$headersRaw = $rows[0] ?? [];
$headers = array_map('normKey', $headersRaw);

$data = [];
foreach (array_slice($rows, 1) as $r) {
  $row = [];
  foreach ($headers as $i => $hk) $row[$hk] = (string)($r[$i] ?? '');

  // omitir filas vacías
  $allEmpty = true;
  foreach ($row as $v) { if (trim($v) !== '') { $allEmpty = false; break; } }
  if (!$allEmpty) $data[] = $row;
}

/* =======================
   Búsqueda + Paginación
   ======================= */
$q = trim($_GET['q'] ?? '');
$conditions = [];
$filtered = $data;

if ($q !== '') {
  $ql = mb_strtolower($q);
  $filtered = array_values(array_filter($data, function($r) use ($ql){
    $hay = mb_strtolower(implode(' ', array_values($r)));
    return mb_strpos($hay, $ql) !== false;
  }));
}

$total_registros = count($filtered);
$total_paginas = max(1, (int)ceil($total_registros / $registros_por_pagina));
$pagina_actual = isset($_GET['pagina']) ? max(1, (int)$_GET['pagina']) : 1;
$pagina_actual = min($pagina_actual, $total_paginas);
$inicio = ($pagina_actual - 1) * $registros_por_pagina;

$pageRows = array_slice($filtered, $inicio, $registros_por_pagina);
?>
<style>
  .container-fluid { padding-left: 1rem; padding-right: 1rem; }
  table.table th, table.table td { white-space: normal; word-break: break-word; vertical-align: middle; }
  th:nth-child(1){width:170px}
  th:nth-child(2){width:120px}
  th:nth-child(3){width:320px}
  th:nth-child(4){width:140px}
  th:nth-child(5){width:170px}
  th:nth-child(6){width:220px}
  th:nth-child(7){width:120px}

  .thumb-grid { display:flex; flex-wrap:wrap; gap:10px; justify-content:center; }
  .thumb-grid img { width:92px; height:92px; object-fit:cover; cursor:pointer; border:2px solid #ddd; border-radius:8px; }
  .thumb-grid img.active { border-color:#007bff; }
  #mfMain { max-height:60vh; cursor:zoom-in; }
</style>

<div class="container-fluid mt-3">
  <h2 class="text-center">Bajas (Google Forms / Sheets)</h2>

  <form class="d-flex justify-content-between mb-3" method="get" action="">
    <input type="text" name="q" class="form-control w-25" placeholder="Buscar (Enter)" value="<?= h($q) ?>">
    <div>
      <button class="btn btn-outline-secondary" type="submit">Buscar</button>
      <a class="btn btn-outline-dark" href="?">Limpiar</a>
      <a class="btn btn-outline-info" href="?refresh=1" title="Refrescar cache">
        <i class="fas fa-sync"></i> Actualizar
      </a>
    </div>
  </form>

  <div class="mb-2 text-muted">
    Total: <b><?= (int)$total_registros ?></b> · Página <b><?= (int)$pagina_actual ?></b> / <b><?= (int)$total_paginas ?></b> · Delimitador: <b><?= h($delimiter === "\t" ? 'TAB' : $delimiter) ?></b>
  </div>

  <table class="table table-bordered table-hover" id="tablaBajas">
    <thead class="thead-dark">
      <tr>
        <th>Marca temporal</th>
        <th>Tipo</th>
        <th>Descripción</th>
        <th>SKU</th>
        <th>No. Serie</th>
        <th>Motivo baja</th>
        <th>Fotos</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$pageRows): ?>
        <tr><td colspan="7" class="text-center text-muted">Sin registros</td></tr>
      <?php endif; ?>

      <?php foreach ($pageRows as $r):
        $marcaTemporal = getValAliases($r, ['Marca temporal','Marca de tiempo','Timestamp']);
        $tipo          = getValAliases($r, ['TIPO','Tipo']);
        $desc          = getValAliases($r, ['DESCRIPCION','Descripción','Descripcion']);
        $sku           = getValAliases($r, ['SKU']);
        $serie         = getValAliases($r, ['No. SERIE','No SERIE','Serie','Núm. Serie','Num Serie']);
        $motivo        = getValAliases($r, ['MOTIVO BAJA','Motivo baja','Motivo']);
        $fotoCell      = getValAliases($r, ['FOTO','Fotos','Evidencia','Imagen','Imagenes']);

        $fotos = parsePhotoUrls($fotoCell);
      ?>
      <tr>
        <td><?= h($marcaTemporal) ?></td>
        <td><?= h($tipo) ?></td>
        <td><?= h($desc) ?></td>
        <td><?= h($sku) ?></td>
        <td><?= h($serie) ?></td>
        <td><?= h($motivo) ?></td>
        <td>
          <?php if (!empty($fotos)): ?>
            <button class="btn btn-sm btn-primary"
              type="button"
              onclick='verFotos(<?= json_encode(array_values($fotos), JSON_UNESCAPED_SLASHES) ?>, <?= json_encode($sku) ?>, <?= json_encode($serie) ?>)'>
              <i class="fas fa-images"></i> Ver (<?= count($fotos) ?>)
            </button>
          <?php else: ?>
            <span class="badge badge-warning text-dark">Sin foto</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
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

<!-- MODAL FOTOS (BS4.6) -->
<div class="modal fade" id="modalFotos" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="modalFotosLabel">
  <div class="modal-dialog modal-xl" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 id="modalFotosLabel" class="modal-title">Fotos de baja</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>

      <div class="modal-body">
        <div class="mb-2">
          <strong>SKU:</strong> <span id="mfSku"></span> &nbsp; | &nbsp;
          <strong>Serie:</strong> <span id="mfSerie"></span>
        </div>

        <div class="text-center mb-3">
          <img id="mfMain" class="img-fluid rounded border" src="" alt="foto principal">
          <div class="mt-2">
            <a id="mfOpen" class="btn btn-outline-secondary btn-sm" href="#" target="_blank" rel="noopener">
              <i class="fas fa-external-link-alt"></i> Abrir archivo
            </a>
          </div>
        </div>

        <div id="mfThumbs" class="thumb-grid"></div>
      </div>
    </div>
  </div>
</div>

<!-- MODAL ZOOM (BS4.6) -->
<div class="modal fade" id="modalZoom" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="modalZoomLabel">
  <div class="modal-dialog modal-dialog-centered modal-xl" role="document">
    <div class="modal-content bg-dark text-center">
      <div class="modal-body p-0">
        <img id="mzImg" src="" alt="zoom" style="max-width:100%; max-height:90vh;">
      </div>
      <div class="modal-footer border-0 justify-content-center">
        <a id="mzOpen" class="btn btn-light btn-sm" href="#" target="_blank" rel="noopener">
          <i class="fas fa-external-link-alt"></i> Abrir archivo
        </a>
        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<script>
var BAJAS_FOTOS = [];
var BAJAS_IDX = 0;

function setMain(idx){
  if (!BAJAS_FOTOS.length) return;
  BAJAS_IDX = idx;

  var url = BAJAS_FOTOS[BAJAS_IDX];
  $('#mfMain').attr('src', url);
  $('#mfOpen').attr('href', url);

  // activo
  $('#mfThumbs img').removeClass('active');
  $('#mfThumbs img[data-idx="'+BAJAS_IDX+'"]').addClass('active');
}

function verFotos(fotos, sku, serie){
  BAJAS_FOTOS = Array.isArray(fotos) ? fotos : [];
  BAJAS_IDX = 0;

  $('#mfSku').text(sku || '');
  $('#mfSerie').text(serie || '');

  var thumbs = document.getElementById('mfThumbs');
  thumbs.innerHTML = '';

  if (!BAJAS_FOTOS.length){
    $('#mfMain').attr('src','');
    $('#mfOpen').attr('href','#');
    thumbs.innerHTML = "<div class='text-muted'>No hay fotos para este registro.</div>";
    $('#modalFotos').modal('show');
    return;
  }

  BAJAS_FOTOS.forEach(function(url, i){
    var img = document.createElement('img');
    img.src = url;
    img.setAttribute('data-idx', i);
    img.title = 'Foto ' + (i+1);

    img.onerror = function(){
      // fallback visual si no carga (permisos drive)
      this.style.opacity = '0.4';
      this.style.filter = 'grayscale(1)';
      this.title = 'No se pudo cargar (permisos en Drive).';
    };

    img.onclick = function(){ setMain(i); };
    thumbs.appendChild(img);
  });

  setMain(0);
  $('#modalFotos').modal('show');
}

// click en imagen grande = zoom
document.addEventListener('click', function(e){
  if (e.target && e.target.id === 'mfMain'){
    if (!BAJAS_FOTOS.length) return;
    var url = BAJAS_FOTOS[BAJAS_IDX];
    $('#mzImg').attr('src', url);
    $('#mzOpen').attr('href', url);
    $('#modalZoom').modal('show');
  }
});
</script>

<?php
include __DIR__ . "/../core/_footer.php";
$conn->close();
?>
