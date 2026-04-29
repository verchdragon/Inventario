<?php
include __DIR__ . "/core/init.php";      
require_once 'tcpdf/tcpdf.php';
require 'numero_a_letras.php';

setlocale(LC_TIME, 'es_ES.UTF-8', 'spanish');

// Función para mostrar fecha en español
function fechaEnEspanol($timestamp) {
    $meses = [
        '01' => 'enero', '02' => 'febrero', '03' => 'marzo', '04' => 'abril', '05' => 'mayo', '06' => 'junio',
        '07' => 'julio', '08' => 'agosto', '09' => 'septiembre', '10' => 'octubre', '11' => 'noviembre', '12' => 'diciembre'
    ];
    $dia = date('d', $timestamp);
    $mes = date('m', $timestamp);
    $anio = date('Y', $timestamp);
    return $dia . ' de ' . $meses[$mes] . ' del ' . $anio;
}

// Clase personalizada de PDF
class MYPDF extends TCPDF {
    public $fecha_creacion;
    public function __construct($fecha_creacion) {
        parent::__construct();
        $this->fecha_creacion = $fecha_creacion;
    }

    public function Header() {
        $this->SetAutoPageBreak(false, 0);
        $this->Image('images/logo.png', 45, 70, 120, 120);
        $this->SetFont('helvetica', 'B', 12);
        $this->SetY(23);
        $this->Cell(0, 15, 'Fecha: ' . fechaEnEspanol(strtotime($this->fecha_creacion)), 0, 1, 'R');
        $this->Rect(12, 12, 186, 273);
    }

    public function Footer() {
        $this->SetY(-32);
        $this->SetFont('helvetica', 'I', 8);
        $footer = '<div style="text-align:center;"><p>PRESTAR INSTITUCION PRENDARIA SA DE CV</p><p>Av. Gonzalitos 460 sur, San Jeronimo, 64060 Monterrey, N.L.</p></div>';
        $this->writeHTML($footer, true, false, true, false, '');
    }
}

// Validar ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("ID no válido");
}

$id = intval($_GET['id']);
$result = $conn->query("SELECT * FROM cartas_responsivas WHERE id = $id LIMIT 1");

if (!$result || $result->num_rows == 0) {
    die("Carta no encontrada");
}

$carta = $result->fetch_assoc();

// Extraer datos
extract($carta);

$costo_letras = numeroALetras(floatval($costo)) . ' pesos mexicanos';

// Crear PDF
$pdf = new MYPDF($fecha_creacion);
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Prestar TI');
$pdf->SetTitle('Carta Responsiva');
$pdf->SetMargins(15, 30, 15);
$pdf->SetHeaderMargin(10);
$pdf->SetFooterMargin(10);
$pdf->AddPage();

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
<p>El ' . htmlspecialchars($tipo) . ' fue adquirido el día <strong>' . fechaEnEspanol(strtotime($fecha_adquisicion)) . '</strong> con un valor factura de <strong>$' . number_format($costo, 2) . '</strong> (' . $costo_letras . ') y podrá ser adquirido después de 3 años con un costo estipulado según la depreciación fiscal vigente.</p>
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
$pdf->Output("carta_responsiva_$id.pdf", 'I');
?>
