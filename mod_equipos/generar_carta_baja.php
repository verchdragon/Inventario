<?php
// inventario/mod_equipos/generar_carta_baja.php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/init.php';

// ✅ TCPDF ubicada en /inventario/tcpdf/tcpdf.php
$tcpdf_path = __DIR__ . '/../tcpdf/tcpdf.php';
if (!is_file($tcpdf_path)) {
  http_response_code(500);
  exit('No se encontró TCPDF en: ' . $tcpdf_path);
}
require_once $tcpdf_path;

// 🔐 Permisos
if (!in_array($_SESSION['rol'] ?? '', ['admin', 'super_admin'])) {
  http_response_code(403);
  exit('Acceso denegado');
}

// ───────── Parámetros ─────────
$equipo_id = isset($_GET['equipo_id']) ? (int)$_GET['equipo_id'] : 0;
$hist_id   = isset($_GET['hist_id'])   ? (int)$_GET['hist_id']   : 0;

if ($equipo_id <= 0 || $hist_id <= 0) {
  http_response_code(400);
  exit('Parámetros inválidos');
}

// ───────── Datos del equipo ─────────
$stmtE = $conn->prepare("
  SELECT id, familia, marca, modelo, no_serie, procesador, ram AS memoria, disco_duro
  FROM equipos
  WHERE id = ? LIMIT 1
");
$stmtE->bind_param('i', $equipo_id);
$stmtE->execute();
$equipo = $stmtE->get_result()->fetch_assoc();
$stmtE->close();
if (!$equipo) { exit('Equipo no encontrado'); }

// ───────── Datos del historial (liberación) ─────────
$stmtH = $conn->prepare("
  SELECT h.*, e.nombre, e.ap_paterno, e.ap_materno, e.puesto
  FROM historial_asignaciones h
  LEFT JOIN empleados e ON e.numero_empleado = h.numero_empleado
  WHERE h.id = ? AND h.equipo_id = ? LIMIT 1
");
$stmtH->bind_param('ii', $hist_id, $equipo_id);
$stmtH->execute();
$hist = $stmtH->get_result()->fetch_assoc();
$stmtH->close();
if (!$hist) { exit('Historial no encontrado'); }

// ───────── Helpers ─────────
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function fecha_es($fechaYmd) {
  $ts = strtotime($fechaYmd ?: 'now');
  $meses = ['01'=>'enero','02'=>'febrero','03'=>'marzo','04'=>'abril','05'=>'mayo','06'=>'junio','07'=>'julio','08'=>'agosto','09'=>'septiembre','10'=>'octubre','11'=>'noviembre','12'=>'diciembre'];
  return date('d', $ts) . ' de ' . $meses[date('m',$ts)] . ' de ' . date('Y', $ts);
}

// Datos de persona / motivo / fecha
$nombreUsuario = trim(($hist['nombre'] ?? '') . ' ' . ($hist['ap_paterno'] ?? '') . ' ' . ($hist['ap_materno'] ?? ''));
$puesto        = trim($hist['puesto'] ?? '');
$observaciones = trim($hist['observaciones'] ?? ''); // suele venir "Liberación: <motivo>"
$motivoLimpio  = preg_replace('/^Liberación:\s*/i', '', $observaciones);
$fecha         = $hist['fecha_asignacion'] ?? date('Y-m-d');

// Campos de equipo
$tipo       = strtoupper($equipo['familia'] ?? '');
$marca      = h($equipo['marca'] ?? '');
$modelo     = h($equipo['modelo'] ?? '');
$ns         = h($equipo['no_serie'] ?? '');
$procesador = h($equipo['procesador'] ?? '');
$memoria    = h($equipo['memoria'] ?? '');
$disco      = h($equipo['disco_duro'] ?? '');

$nom = h($nombreUsuario ?: ($hist['asignado'] ?? ''));
$pue = h($puesto ?: ($hist['usuario'] ?? ''));
$mot = nl2br(h($motivoLimpio));

// ───────── TCPDF con marca de agua ─────────
class BAJAPDF extends TCPDF {
  public $fechaCreacion;
  function __construct($fecha) { parent::__construct(); $this->fechaCreacion = $fecha; }
  public function Header() {
    $this->SetAutoPageBreak(false, 0);
    // marca de agua
    $logo = __DIR__ . '/../images/logo.png'; // /inventario/images/logo.png
    if (file_exists($logo)) {
      $this->Image($logo, 45, 70, 120, 120, '', '', '', false, 300, '', false, false, 0);
    }
    // fecha arriba derecha + marco
    $this->SetFont('helvetica','B',12);
    $this->SetY(12);
    $this->Cell(0, 10, 'Fecha: ' . fecha_es($this->fechaCreacion), 0, 1, 'R');
    $this->Rect(12, 12, 186, 273);
  }
  public function Footer() {
    $this->SetY(-32);
    $this->SetFont('helvetica','I',8);
    $this->writeHTML('<div style="text-align:center;">
      <p>PRESTAR INSTITUCION PRENDARIA SA DE CV</p>
      <p>Av. Gonzalitos 460 sur, San Jeronimo, 64060 Monterrey, N.L.</p>
    </div>', true, false, true, false, '');
  }
}

$pdf = new BAJAPDF($fecha);
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Prestar TI');
$pdf->SetTitle('Carta de Entrega / Baja');
$pdf->SetMargins(15, 30, 15);
$pdf->SetHeaderMargin(10);
$pdf->SetFooterMargin(10);
$pdf->AddPage();

// ───────── Contenido ─────────
$html = '
<h2 style="text-align:center;">CARTA DE ENTREGA / BAJA DE EQUIPO</h2>

<p>Mediante el presente, el(la) colaborador(a) <strong>'.$nom.'</strong> ('.$pue.') hace entrega a la empresa del siguiente equipo:</p>

<ul>
  <li><strong>Tipo:</strong> '.$tipo.'</li>
  <li><strong>Marca:</strong> '.$marca.'</li>
  <li><strong>Modelo:</strong> '.$modelo.'</li>
  <li><strong>N/S:</strong> '.$ns.'</li>
  <li><strong>Procesador:</strong> '.$procesador.'</li>
  <li><strong>Memoria:</strong> '.$memoria.'</li>
  <li><strong>Disco Duro:</strong> '.$disco.'</li>
</ul>

<p><strong>Descripción / Condiciones de entrega:</strong></p>
<p>'.$mot.'</p>

<br><br><br>
<table style="width:100%;">
  <tr>
    <td style="text-align:center;">
      <p>RECIBE ALMACÉN / TI:</p>
      <p>____________________________</p>
      <p><strong>CESAR CHIO PLATA</strong></p>
      <p><strong>COORDINADOR DE TI</strong></p>
    </td>
    <td style="text-align:center;">
      <p>ENTREGA COLABORADOR:</p>
      <p>____________________________</p>
      <p><strong>'.$nom.'</strong></p>
      <p><strong>'.$pue.'</strong></p>
    </td>
  </tr>
</table>
';

$pdf->writeHTML($html, true, false, true, false, '');

// ───────── Salida (inline) ─────────
$pdf->Output('Carta_Baja_'.$equipo_id.'_'.$hist_id.'.pdf', 'I');
