<?php
// inventario/mod_equipos/generate_responsiva_auto.php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . "/../core/auth.php";
require_once __DIR__ . "/../core/init.php";
require_once __DIR__ . "/../core/permissions.php";

if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['admin','super_admin'])) {
    header("Location: /inventario/inicio_usuario.php");
    exit;
}

$equipo_id       = isset($_GET['equipo_id']) ? (int)$_GET['equipo_id'] : 0;
$numero_empleado = isset($_GET['numero_empleado']) ? (int)$_GET['numero_empleado'] : 0;
if ($equipo_id <= 0 || $numero_empleado <= 0) {
    http_response_code(400);
    exit("Parámetros inválidos.");
}

// --- Datos del equipo
$stmtEq = $conn->prepare("SELECT id, familia, marca, modelo, no_serie, procesador, ram AS memoria, disco_duro, costo, fecha_ingreso FROM equipos WHERE id=? LIMIT 1");
$stmtEq->bind_param("i", $equipo_id);
$stmtEq->execute();
$equipo = $stmtEq->get_result()->fetch_assoc();
if (!$equipo) { exit("Equipo no encontrado."); }

// --- Datos del empleado
$stmtEm = $conn->prepare("
  SELECT numero_empleado,
         CONCAT(nombre,' ',ap_paterno,' ',ap_materno) AS nombre,
         puesto
  FROM empleados
  WHERE numero_empleado=? LIMIT 1
");
$stmtEm->bind_param("i", $numero_empleado);
$stmtEm->execute();
$empleado = $stmtEm->get_result()->fetch_assoc();
if (!$empleado) { exit("Empleado no encontrado."); }

// Utilidades
setlocale(LC_TIME, 'es_ES.UTF-8', 'spanish');
function fechaEnEspanol($timestamp) {
    $meses = ['01'=>'enero','02'=>'febrero','03'=>'marzo','04'=>'abril','05'=>'mayo','06'=>'junio',
              '07'=>'julio','08'=>'agosto','09'=>'septiembre','10'=>'octubre','11'=>'noviembre','12'=>'diciembre'];
    return date('d', $timestamp) . ' de ' . $meses[date('m', $timestamp)] . ' del ' . date('Y', $timestamp);
}

// número a letras (si lo tienes)
$convPath = __DIR__ . "/../numero_a_letras.php";
$numeroALetras = null;
if (file_exists($convPath)) {
    require_once $convPath;
    if (function_exists("numeroALetras")) $numeroALetras = "numeroALetras";
}

// ---- TCPDF
require_once __DIR__ . "/../tcpdf/tcpdf.php";

class MYPDF extends TCPDF {
    public $fecha_creacion;
    public $marcaAguaPath;
    public function __construct($fecha_creacion, $marcaAguaPath) {
        parent::__construct();
        $this->fecha_creacion = $fecha_creacion;
        $this->marcaAguaPath  = $marcaAguaPath;
    }
    public function Header() {
        $this->SetAutoPageBreak(false, 0);
        $this->Rect(12, 12, 186, 273);
        if ($this->marcaAguaPath && file_exists($this->marcaAguaPath)) {
            $this->Image($this->marcaAguaPath, 45, 70, 120, 0, '', '', '', false, 300, '', false, false, 0);
        }
        $this->SetFont('helvetica', 'B', 12);
        $this->SetY(23);
        $this->Cell(0, 15, 'Fecha: ' . fechaEnEspanol(strtotime($this->fecha_creacion)), 0, 1, 'R', 0, '', 0, false, 'M', 'M');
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

$fecha_creacion    = date('Y-m-d');
$fecha_adquisicion = !empty($equipo['fecha_ingreso']) ? date('Y-m-d', strtotime($equipo['fecha_ingreso'])) : $fecha_creacion;
$costo             = isset($equipo['costo']) ? (float)$equipo['costo'] : 0.00;
$costoLetras       = $numeroALetras ? call_user_func($numeroALetras, $costo) . ' pesos mexicanos' : number_format($costo, 2);

$tipo        = strtoupper($equipo['familia'] ?? '');
$marca       = $equipo['marca'] ?? '';
$modelo      = $equipo['modelo'] ?? '';
$ns          = $equipo['no_serie'] ?? '';
$procesador  = $equipo['procesador'] ?? '';
$memoria     = $equipo['memoria'] ?? '';
$disco_duro  = $equipo['disco_duro'] ?? '';
$nombreEmp   = $empleado['nombre'] ?? '';
$puestoEmp   = $empleado['puesto'] ?? '';

$marcaAgua = __DIR__ . "/../images/logo.png";

$pdf = new MYPDF($fecha_creacion, $marcaAgua);
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Prestar TI');
$pdf->SetTitle('Carta Responsiva');
$pdf->SetSubject('Responsiva de ' . $tipo);
$pdf->SetMargins(15, 30, 15);
$pdf->SetHeaderMargin(10);
$pdf->SetFooterMargin(10);
$pdf->SetAutoPageBreak(TRUE, 20);
$pdf->SetFont('helvetica', '', 11);
$pdf->AddPage();

$html = '
<h1 style="text-align:center;">CARTA RESPONSIVA ' . htmlspecialchars($tipo) . '</h1>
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
<p>La cual pertenece a la empresa PRESTAR INSTITUCION PRENDARIA S.A. DE C.V. y se le asigna debidamente a <strong>' . htmlspecialchars($nombreEmp) . '</strong> (en lo sucesivo “usuario final”) en óptimas condiciones COMO HERRAMIENTA DE USO PARA EL DESEMPEÑO DE SUS ACTIVIDADES COMO <strong>' . htmlspecialchars($puestoEmp) . '</strong>.</p>
<p>Comprometiéndose el “usuario final” a dar el debido uso, cuidar y mantenerlo en el estado en el que le fue entregado, en el entendido que en caso de robo o daño ocasionado por dolo o negligencia tendrá que hacerse responsable.</p>
<p>Declarando y acepta el “usuario final” que a partir de la fecha de este documento es de su entera responsabilidad que el equipo que le fue entregado solo será utilizado para cumplir las tareas que le encomiende la empresa, obligándome a no modificar tanto hardware como software, es decir, no agregar ni suprimir ningún programa de los que se encuentren cargados originalmente sin el expreso consentimiento del Coordinador de sistemas.</p>
<p>El ' . htmlspecialchars($tipo) . ' fue adquirido el día <strong>' . fechaEnEspanol(strtotime($fecha_adquisicion)) . '</strong> con un valor factura de <strong>$' . number_format($costo, 2) . '</strong> (' . htmlspecialchars($costoLetras) . ').</p>
<br><br><br><br>
<table style="width: 100%;">
  <tr>
    <td style="text-align:center;">
      <p>RECIBÍ ' . htmlspecialchars($tipo) . ':</p>
      <p>__________________________________</p>
      <p><strong>' . htmlspecialchars($nombreEmp) . '</strong></p>
      <p><strong>' . htmlspecialchars($puestoEmp) . '</strong></p>
    </td>
    <td style="text-align:center;">
      <p>ENTREGA ' . htmlspecialchars($tipo) . ':</p>
      <p>____________________________</p>
      <p><strong>CESAR CHIO PLATA</strong></p>
      <p><strong>COORDINADOR DE TI</strong></p>
    </td>
  </tr>
</table>
';
$pdf->writeHTML($html, true, false, true, false, '');

// Guardar
$upload_dir = __DIR__ . '/../uploads/carta_sin_firma/';
if (!is_dir($upload_dir)) { @mkdir($upload_dir, 0777, true); }

$tmpName   = 'carta_responsiva_' . time() . '.pdf';
$rutaAbs   = $upload_dir . $tmpName;
$rutaRel   = 'uploads/carta_sin_firma/' . $tmpName;

$pdf->Output($rutaAbs, 'F');

// Registrar en BD
$conn->begin_transaction();
try {
    // historial abierto (si existe)
    $hist_id = null;
    if ($s = $conn->prepare("SELECT id FROM historial_asignaciones WHERE equipo_id=? AND fecha_fin IS NULL ORDER BY id DESC LIMIT 1")) {
        $s->bind_param('i', $equipo_id);
        $s->execute();
        $r = $s->get_result();
        if ($r && $r->num_rows) $hist_id = (int)$r->fetch_assoc()['id'];
    }

    // insertar carta
    $stmt = $conn->prepare("INSERT INTO cartas_responsivas
      (nombre, puesto, tipo, marca, modelo, ns, procesador, memoria, disco_duro,
       fecha_creacion, fecha_adquisicion, costo, ruta_pdf, id_equipo)
      VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    if (!$stmt) throw new Exception("Error prepare cartas: ".$conn->error);
    $tipo_carta = 'asignacion';
    $stmt->bind_param(
        'sssssssssssssi',
        $empleado['nombre'], $empleado['puesto'], $tipo_carta, $marca, $modelo, $ns, $procesador, $memoria, $disco_duro,
        $fecha_creacion, $fecha_adquisicion, $costo, $rutaRel, $equipo_id
    );
    if (!$stmt->execute()) throw new Exception("Error insert carta: ".$stmt->error);
    $carta_id = $conn->insert_id;

    // renombrar con folio
    $folio      = 'ASG-' . str_pad($carta_id, 6, '0', STR_PAD_LEFT) . "_equipo-$equipo_id" . "_NS-" . preg_replace('/\W+/', '', $ns) . '.pdf';
    $rutaAbsF   = $upload_dir . $folio;
    $rutaRelF   = 'uploads/carta_sin_firma/' . $folio;

    if (@rename($rutaAbs, $rutaAbsF)) {
        $up = $conn->prepare("UPDATE cartas_responsivas SET ruta_pdf=? WHERE id=?");
        $up->bind_param('si', $rutaRelF, $carta_id);
        $up->execute();
    } else {
        $rutaRelF = $rutaRel; // fallback
    }

   // ✅ Mantén solo el estatus (si así lo quieres)


    $conn->commit();

    // >>>>> Redirigir a página de confirmación (sin mostrar formulario) <<<<<
    header("Location: /inventario/mod_equipos/confirmar_carta.php?carta_id=".(int)$carta_id);
    exit;

} catch (Exception $ex) {
    $conn->rollback();
    if (file_exists($rutaAbs))  @unlink($rutaAbs);
    if (isset($rutaAbsF) && file_exists($rutaAbsF)) @unlink($rutaAbsF);
    http_response_code(500);
    echo "❌ Error: " . $ex->getMessage();
}
