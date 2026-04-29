<?php
// inventario/mod_equipos/generar_carta_nodevuelto.php
if (session_status()===PHP_SESSION_NONE)session_start();
require_once __DIR__.'/../core/auth.php';
require_once __DIR__.'/../core/init.php';
require_once __DIR__.'/../tcpdf/tcpdf.php';

if(!in_array($_SESSION['rol']??'',['admin','super_admin']))exit('Acceso denegado');

$equipo_id=(int)($_GET['equipo_id']??0);$hist_id=(int)($_GET['hist_id']??0);
if($equipo_id<=0||$hist_id<=0)exit('Parámetros inválidos');

$stmt=$conn->prepare("SELECT familia,marca,modelo,no_serie,procesador,ram AS memoria,disco_duro FROM equipos WHERE id=?");
$stmt->bind_param('i',$equipo_id);$stmt->execute();$eq=$stmt->get_result()->fetch_assoc();$stmt->close();

$stmt2=$conn->prepare("SELECT observaciones,fecha_asignacion FROM historial_asignaciones WHERE id=? AND equipo_id=?");
$stmt2->bind_param('ii',$hist_id,$equipo_id);$stmt2->execute();$hist=$stmt2->get_result()->fetch_assoc();$stmt2->close();

function h($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function fecha_es($f){$ts=strtotime($f?:'now');$m=['01'=>'enero','02'=>'febrero','03'=>'marzo','04'=>'abril','05'=>'mayo','06'=>'junio','07'=>'julio','08'=>'agosto','09'=>'septiembre','10'=>'octubre','11'=>'noviembre','12'=>'diciembre'];return date('d',$ts).' de '.$m[date('m',$ts)].' de '.date('Y',$ts);}

$fam=h($eq['familia']??'');$mar=h($eq['marca']??'');$mod=h($eq['modelo']??'');$ns=h($eq['no_serie']??'');$proc=h($eq['procesador']??'');$ram=h($eq['memoria']??'');$dis=h($eq['disco_duro']??'');
$mot=nl2br(h($hist['observaciones']??''));$fecha=$hist['fecha_asignacion']??date('Y-m-d');

class NDPDF extends TCPDF{
  public $f;function __construct($f){parent::__construct();$this->f=$f;}
  public function Header(){$this->Rect(12,12,186,273);$l=__DIR__.'/../images/logo.png';if(file_exists($l))$this->Image($l,45,70,120,120);$this->SetFont('helvetica','B',12);$this->SetY(12);$this->Cell(0,10,'Fecha: '.fecha_es($this->f),0,1,'R');}
  public function Footer(){$this->SetY(-32);$this->SetFont('helvetica','I',8);$this->writeHTML('<div style="text-align:center;"><p>PRESTAR INSTITUCION PRENDARIA SA DE CV</p><p>Av. Gonzalitos 460 sur, San Jeronimo, Monterrey, N.L.</p></div>');}
}

$pdf=new NDPDF($fecha);$pdf->AddPage();$pdf->SetFont('helvetica','',11);
$html='
<h2 style="text-align:center;">ACTA DE NO DEVOLUCIÓN DE EQUIPO</h2>
<p>Por medio de la presente se deja constancia de que el siguiente equipo no fue devuelto a las instalaciones de PRESTAR por el colaborador responsable, y queda registrado como no recuperado:</p>
<ul>
<li><strong>Tipo:</strong> '.$fam.'</li><li><strong>Marca:</strong> '.$mar.'</li><li><strong>Modelo:</strong> '.$mod.'</li><li><strong>N/S:</strong> '.$ns.'</li><li><strong>Procesador:</strong> '.$proc.'</li><li><strong>Memoria:</strong> '.$ram.'</li><li><strong>Disco Duro:</strong> '.$dis.'</li></ul>
<p><strong>Observaciones:</strong></p><p>'.$mot.'</p>
<br><br><br>
<table style="width:100%;text-align:center;">
<tr><td><p>REGISTRA:</p><p>________________________</p><p><strong>CESAR CHIO PLATA</strong></p><p>COORDINADOR DE TI</p></td>
<td><p>SUPERVISA:</p><p>________________________</p><p><strong>GERENCIA</strong></p><p>PRESTAR</p></td></tr></table>';
$pdf->writeHTML($html);
$pdf->Output('Carta_NoDevuelto_'.$equipo_id.'.pdf','I');
