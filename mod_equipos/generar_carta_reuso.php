<?php
// inventario/mod_equipos/generar_carta_reuso.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/init.php';
require_once __DIR__ . '/../tcpdf/tcpdf.php';

if (!in_array($_SESSION['rol'] ?? '', ['admin', 'super_admin'])) {
  http_response_code(403);
  exit('Acceso denegado');
}

$equipo_id = (int)($_GET['equipo_id'] ?? 0);
$hist_id   = (int)($_GET['hist_id'] ?? 0);
if ($equipo_id <= 0 || $hist_id <= 0) exit('Parámetros inválidos');

$stmtE = $conn->prepare("SELECT familia, marca, modelo, no_serie, procesador, ram AS memoria, disco_duro FROM equipos WHERE id=? LIMIT 1");
$stmtE->bind_param('i', $equipo_id);
$stmtE->execute();
$equipo = $stmtE->get_result()->fetch_assoc();
$stmtE->close();

$stmtH = $conn->prepare("SELECT observaciones, fecha_asignacion FROM historial_asignaciones WHERE id=? AND equipo_id=? LIMIT 1");
$stmtH->bind_param('ii', $hist_id, $equipo_id);
$stmtH->execute();
$hist = $stmtH->get_result()->fetch_assoc();
$stmtH->close();

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES,'UTF-8'); }
function fecha_es($f){$ts=strtotime($f?:'now');$m=['01'=>'enero','02'=>'febrero','03'=>'marzo','04'=>'abril','05'=>'mayo','06'=>'junio','07'=>'julio','08'=>'agosto','09'=>'septiembre','10'=>'octubre','11'=>'noviembre','12'=>'diciembre'];return date('d',$ts).' de '.$m[date('m',$ts)].' de '.date('Y',$ts);}

$tipo=h($equipo['familia']??'');
$marca=h($equipo['marca']??'');
$modelo=h($equipo['modelo']??'');
$ns=h($equipo['no_serie']??'');
$proc=h($equipo['procesador']??'');
$mem=h($equipo['memoria']??'');
$disco=h($equipo['disco_duro']??'');
$motivo=nl2br(h($hist['observaciones']??''));
$fecha=$hist['fecha_asignacion']??date('Y-m-d');

class REUSOPDF extends TCPDF {
  public $fecha;
  function __construct($f){ parent::__construct(); $this->fecha=$f; }
  public function Header(){
    $logo=__DIR__.'/../images/logo.png';
    if(file_exists($logo)) $this->Image($logo,45,70,120,120);
    $this->SetY(12);$this->SetFont('helvetica','B',12);
    $this->Cell(0,10,'Fecha: '.fecha_es($this->fecha),0,1,'R');
    $this->Rect(12,12,186,273);
  }
  public function Footer(){
    $this->SetY(-32);$this->SetFont('helvetica','I',8);
    $this->writeHTML('<div style="text-align:center;">
      <p>PRESTAR INSTITUCION PRENDARIA SA DE CV</p>
      <p>Av. Gonzalitos 460 sur, San Jeronimo, Monterrey, N.L.</p></div>');
  }
}

$pdf=new REUSOPDF($fecha);
$pdf->AddPage();
$pdf->SetFont('helvetica','',11);

$html='
<h2 style="text-align:center;">CONSTANCIA DE REINGRESO A STOCK</h2>
<p>Por medio de la presente, se hace constar que el siguiente equipo ha sido revisado y reintegrado al inventario de TI para su posterior reutilización:</p>
<ul>
  <li><strong>Tipo:</strong> '.$tipo.'</li>
  <li><strong>Marca:</strong> '.$marca.'</li>
  <li><strong>Modelo:</strong> '.$modelo.'</li>
  <li><strong>N/S:</strong> '.$ns.'</li>
  <li><strong>Procesador:</strong> '.$proc.'</li>
  <li><strong>Memoria:</strong> '.$mem.'</li>
  <li><strong>Disco Duro:</strong> '.$disco.'</li>
</ul>
<p><strong>Condiciones / Observaciones:</strong></p><p>'.$motivo.'</p>
<br><br><br>
<table style="width:100%;text-align:center;">
<tr>
<td><p>REVISA Y ACEPTA:</p><p>____________________________</p><p><strong>CESAR CHIO PLATA</strong></p><p>COORDINADOR DE TI</p></td>
<td><p>RECIBE ALMACÉN:</p><p>____________________________</p><p><strong>ÁREA DE ALMACÉN</strong></p><p>PRESTAR</p></td>
</tr></table>';

$pdf->writeHTML($html);
$pdf->Output('Carta_Reuso_'.$equipo_id.'.pdf','I');
