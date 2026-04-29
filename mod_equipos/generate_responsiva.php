<?php
// inventario/mod_equipos/generate_responsiva.php

if (session_status() === PHP_SESSION_NONE) session_start();

// === Core / DB
require_once __DIR__ . '/../core/init.php';       // $conn (mysqli)
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/permissions.php';

// === TCPDF y helpers en RAÍZ
require_once __DIR__ . '/../tcpdf/tcpdf.php';     // TCPDF en /inventario/tcpdf/
require_once __DIR__ . '/../numero_a_letras.php'; // numeroALetras()

// Solo admin / super_admin
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['admin','super_admin'])) {
  http_response_code(403);
  exit('Acceso denegado.');
}

setlocale(LC_TIME, 'es_ES.UTF-8', 'spanish');

function fechaEnEspanol($timestamp) {
  $meses = ['01'=>'enero','02'=>'febrero','03'=>'marzo','04'=>'abril','05'=>'mayo','06'=>'junio',
            '07'=>'julio','08'=>'agosto','09'=>'septiembre','10'=>'octubre','11'=>'noviembre','12'=>'diciembre'];
  return date('d', $timestamp) . ' de ' . $meses[date('m', $timestamp)] . ' del ' . date('Y', $timestamp);
}

/* ========= ENTRADA ========= */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Método no permitido'); }

$equipo_id       = (int)($_POST['equipo_id'] ?? 0);
$numero_empleado = (int)($_POST['numero_empleado'] ?? 0);

$fecha_creacion     = $_POST['fecha'] ?? date('Y-m-d');
$marca              = trim($_POST['marca'] ?? '');
$modelo             = trim($_POST['modelo'] ?? '');
$tipo               = trim($_POST['tipo'] ?? '');
$ns                 = trim($_POST['ns'] ?? '');
$procesador         = trim($_POST['procesador'] ?? '');
$memoria            = trim($_POST['memoria'] ?? '');
$disco_duro         = trim($_POST['disco_duro'] ?? '');
$nombre             = trim($_POST['nombre'] ?? '');
$puesto             = trim($_POST['puesto'] ?? '');
$fecha_adquisicion  = $_POST['fecha_adquisicion'] ?? $fecha_creacion;
$costo              = (float)($_POST['costo'] ?? 0);

if ($equipo_id <= 0 || $numero_empleado <= 0) {
  http_response_code(400);
  exit('Faltan equipo_id / numero_empleado');
}

/* ========= AUTORRELLENO SEGURO DESDE BD SI HAY VACÍOS ========= */
if ($equipo_id > 0) {
  $stmt = $conn->prepare("SELECT familia, marca, modelo, no_serie, procesador, ram, disco_duro, costo, fecha_ingreso
                          FROM equipos WHERE id=? LIMIT 1");
  $stmt->bind_param('i', $equipo_id);
  $stmt->execute();
  $e = $stmt->get_result()->fetch_assoc();
  if ($e) {
    $tipo        = $tipo        ?: ($e['familia'] ?? '');
    $marca       = $marca       ?: ($e['marca'] ?? '');
    $modelo      = $modelo      ?: ($e['modelo'] ?? '');
    $ns          = $ns          ?: ($e['no_serie'] ?? '');
    $procesador  = $procesador  ?: ($e['procesador'] ?? '');
    $memoria     = $memoria     ?: ($e['ram'] ?? '');
    $disco_duro  = $disco_duro  ?: ($e['disco_duro'] ?? '');
    $costo       = $costo       ?: (float)($e['costo'] ?? 0);
    $fecha_adquisicion = $fecha_adquisicion ?: (!empty($e['fecha_ingreso']) ? date('Y-m-d', strtotime($e['fecha_ingreso'])) : $fecha_creacion);
  }
}

if ($numero_empleado > 0) {
  $stmt = $conn->prepare("SELECT CONCAT(nombre,' ',ap_paterno,' ',ap_materno) AS nombre, puesto
                          FROM empleados WHERE numero_empleado=? LIMIT 1");
  $stmt->bind_param('i', $numero_empleado);
  $stmt->execute();
  $emp = $stmt->get_result()->fetch_assoc();
  if ($emp) {
    $nombre = $emp['nombre'] ?: $nombre;
    $puesto = $emp['puesto'] ?: $puesto;
  }
}

/* ========= PDF: clase con tu layout previo ========= */
class MYPDF extends TCPDF {
  public $fecha_creacion;
  public $marcaAguaFs; // ruta absoluta a logo marca de agua

  public function __construct($fecha_creacion, $marcaAguaFs) {
    parent::__construct();
    $this->fecha_creacion = $fecha_creacion;
    $this->marcaAguaFs    = $marcaAguaFs;
  }

  public function Header() {
    $this->SetAutoPageBreak(false, 0);

    // Marca de agua grande centrada (si existe)
    if ($this->marcaAguaFs && file_exists($this->marcaAguaFs)) {
      // x=45,y=70,w=120 como tenías
      $this->Image($this->marcaAguaFs, 45, 70, 120, 120, '', '', '', false, 300, '', false, false, 0);
    }

    // Fecha arriba a la derecha como antes
    $this->SetFont('helvetica', 'B', 12);
    $this->SetY(23);
    $this->Cell(0, 15, 'Fecha: ' . fechaEnEspanol(strtotime($this->fecha_creacion)), 0, 1, 'R', 0, '', 0, false, 'M', 'M');

    // Marco
    $this->Rect(12, 12, 186, 273);
  }

  public function Footer() {
    $this->SetY(-32);
    $this->SetFont('helvetica', 'I', 8);
    $footer = '<div style="text-align:center;">
      <p>PRESTAR INSTITUCION PRENDARIA SA DE CV</p>
      <p>Av. Gonzalitos 460 sur, San Jeronimo, 64060 Monterrey, N.L.</p>
    </div>';
    $this->writeHTML($footer, true, false, true, false, '');
  }
}

/* ========= Generar PDF ========= */
$costo_letras = numeroALetras($costo) . ' pesos mexicanos';

// Ruta ABSOLUTA de tu logo para marca de agua
$marcaAguaFs = __DIR__ . '/../images/logo.png'; // AJUSTA si lo tienes en otra carpeta

$pdf = new MYPDF($fecha_creacion, $marcaAguaFs);
$pdf->SetCreator('Prestar TI');
$pdf->SetAuthor('Prestar TI');
$pdf->SetTitle('Carta Responsiva');
$pdf->SetSubject('Responsiva de ' . strtoupper($tipo));
$pdf->SetMargins(15, 30, 15);
$pdf->SetHeaderMargin(10);
$pdf->SetFooterMargin(10);
$pdf->AddPage();

// HTML de tu plantilla anterior
$html = '<h1 style="text-align:center;">CARTA RESPONSIVA ' . strtoupper(htmlspecialchars($tipo)) . '</h1>
<p>Sirva el presente documento como comprobante de entrega de <strong>' . htmlspecialchars($tipo) . '</strong>, misma que cuenta con las siguientes características:</p>
<ul>
  <li><strong>Marca:</strong> ' . htmlspecialchars($marca) . '</li>
  <li><strong>Modelo:</strong> ' . htmlspecialchars($modelo) . '</li>
  <li><strong>Tipo:</strong> ' . htmlspecialchars($tipo) . '</li>
  <li><strong>N/S:</strong> ' . htmlspecialchars($ns) . '</li>
  <li><strong>Procesador:</strong> ' . htmlspecialchars($procesador) . '</li>
  <li><strong>Memoria:</strong> ' . htmlspecialchars($memoria) . '</li>
  <li><strong>Disco Duro:</strong> ' . htmlspecialchars($disco_duro) . '</li>
</ul>
<p>La cual pertenece a la empresa PRESTAR INSTITUCION PRENDARIA S.A. DE C.V. y se le asigna debidamente a <strong>' . htmlspecialchars($nombre) . '</strong> (en lo sucesivo “usuario final”) en óptimas condiciones COMO HERRAMIENTA DE USO PARA EL DESEMPEÑO DE SUS ACTIVIDADES COMO <strong>' . htmlspecialchars($puesto) . '</strong>.</p>
<p>Comprometiéndose el “usuario final” a dar el debido uso, cuidar y mantenerlo en el estado en el que le fue entregado, en el entendido que en caso de robo o daño ocasionado por dolo o negligencia tendrá que hacerse responsable.</p>
<p>Declarando y acepta el “usuario final” que a partir de la fecha de este documento es de su entera responsabilidad que el equipo que le fue entregado solo será utilizado para cumplir las tareas que le encomiende la empresa, obligándome a no modificar tanto hardware como software, es decir, no agregar ni suprimir ningún programa de los que se encuentren cargados originalmente sin el expreso consentimiento del Coordinador de sistemas.</p>
<p>El ' . htmlspecialchars($tipo) . ' fue adquirido el día <strong>' . fechaEnEspanol(strtotime($fecha_adquisicion)) . '</strong> con un valor factura de <strong>$' . number_format($costo, 2) . '</strong> (' . $costo_letras . ') y podrá ser adquirido después de 3 años
con un costo estipulado según la depreciación fiscal vigente.</p>
<br><br><br><br>
<table style="width: 100%;">
  <tr>
    <td style="text-align:center;">
      <p>RECIBÍ ' . strtoupper(htmlspecialchars($tipo)) . ':</p>
      <p>__________________________________</p>
      <p><strong>' . htmlspecialchars($nombre) . '</strong></p>
      <p><strong>' . htmlspecialchars($puesto) . '</strong></p>
    </td>
    <td style="text-align:center;">
      <p>ENTREGA ' . strtoupper(htmlspecialchars($tipo)) . ':</p>
      <p>____________________________</p>
      <p><strong>CESAR CHIO PLATA</strong></p>
      <p><strong>COORDINADOR DE TI</strong></p>
    </td>
  </tr>
</table>';

$pdf->writeHTML($html, true, false, true, false, '');

/* ========= GUARDAR + BD ========= */
$cartasAbsDir = __DIR__ . '/../cartas/';     // carpeta física inventario/cartas/
$cartasWebDir = '/inventario/cartas/';       // ruta web

if (!is_dir($cartasAbsDir)) { @mkdir($cartasAbsDir, 0777, true); }

// Guardar primero con un nombre temporal
$tmpNameAbs = $cartasAbsDir . 'carta_responsiva_' . time() . '.pdf';
$pdf->Output($tmpNameAbs, 'F');

// Transacción: insertar/actualizar
$conn->begin_transaction();
try {
  // 1) Buscar historial EN CURSO
  $hist_id = null;
  $stmt = $conn->prepare("SELECT id FROM historial_asignaciones WHERE equipo_id=? AND fecha_fin IS NULL ORDER BY id DESC LIMIT 1");
  $stmt->bind_param('i', $equipo_id);
  $stmt->execute();
  $r = $stmt->get_result();
  if ($r && $r->num_rows > 0) {
    $hist_id = (int)$r->fetch_assoc()['id'];
  }

  // 2) Insert en cartas_responsivas
  $ruta_rel_tmp = $cartasWebDir . basename($tmpNameAbs); // por si falla renombrado
  $stmt = $conn->prepare("INSERT INTO cartas_responsivas
      (nombre, puesto, tipo, marca, modelo, ns, procesador, memoria, disco_duro,
       fecha_creacion, fecha_adquisicion, costo, ruta_pdf, id_equipo)
      VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
  if (!$stmt) { throw new Exception("Error prepare cartas: ".$conn->error); }

  $tipo_carta = 'asignacion';
  $stmt->bind_param(
    'sssssssssssssi',
    $nombre, $puesto, $tipo_carta, $marca, $modelo, $ns, $procesador, $memoria, $disco_duro,
    $fecha_creacion, $fecha_adquisicion, $costo, $ruta_rel_tmp, $equipo_id
  );
  if (!$stmt->execute()) { throw new Exception("Error insert carta: ".$stmt->error); }
  $carta_id = $conn->insert_id;

  // 3) Renombrar con folio (ASG-000123_equipo-26_NS-XXXX.pdf)
  $folio     = 'ASG-' . str_pad($carta_id, 6, '0', STR_PAD_LEFT);
  $ns_clean  = preg_replace('/\W+/', '', $ns);
  $finalName = "{$folio}_equipo-{$equipo_id}_NS-{$ns_clean}.pdf";

  $finalAbs  = $cartasAbsDir . $finalName;   // físico
  $finalWeb  = $cartasWebDir . $finalName;   // web

  if (@rename($tmpNameAbs, $finalAbs)) {
    // Actualizar ruta en cartas
    $u = $conn->prepare("UPDATE cartas_responsivas SET ruta_pdf=? WHERE id=?");
    $u->bind_param('si', $finalWeb, $carta_id);
    $u->execute();
  } else {
    // fallback: deja el temporal
    $finalAbs = $tmpNameAbs;
    $finalWeb = $ruta_rel_tmp;
  }

  // 4) Compat: guardar ruta en equipos
  $ue = $conn->prepare("UPDATE equipos SET carta_responsiva=?, estatus='ASIGNADO' WHERE id=?");
  $ue->bind_param('si', $finalWeb, $equipo_id);
  if (!$ue->execute()) { throw new Exception("No se pudo actualizar equipo"); }

  // 5) Cerrar historial como ASIGNADO y ligar carta si tienes esas columnas
  if ($hist_id !== null) {
    $okHist = $conn->prepare("UPDATE historial_asignaciones SET estado='ASIGNADO', carta_asignacion_id=? WHERE id=?");
    if ($okHist) {
      $okHist->bind_param('ii', $carta_id, $hist_id);
      $okHist->execute();
    } else {
      // fallback: al menos guarda la ruta en el campo tradicional si existe
      $fallback = $conn->prepare("UPDATE historial_asignaciones SET carta_responsiva=? WHERE id=?");
      if ($fallback) { $fallback->bind_param('si', $finalWeb, $hist_id); $fallback->execute(); }
    }
  }

  $conn->commit();

  // === Mostrar en navegador (abre en otra pestaña si el form tiene target="_blank") ===
  // Re-render para salida inline:
  // (Para no rearmar el contenido, servimos el archivo ya guardado)
  header('Content-Type: application/pdf');
  header('Content-Disposition: inline; filename="'.basename($finalAbs).'"');
  @readfile($finalAbs);
  exit;

} catch (Exception $ex) {
  $conn->rollback();
  // limpiar temporales si existen
  if (isset($tmpNameAbs) && file_exists($tmpNameAbs)) @unlink($tmpNameAbs);
  if (isset($finalAbs) && file_exists($finalAbs)) @unlink($finalAbs);
  http_response_code(400);
  echo "❌ Error: " . $ex->getMessage();
}
