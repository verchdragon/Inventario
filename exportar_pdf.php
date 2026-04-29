<?php
require_once('tcpdf/tcpdf.php');
include 'conexion.php';

// Crear documento PDF
$pdf = new TCPDF();
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Sistema Inventario');
$pdf->SetTitle('Credenciales');
$pdf->SetMargins(10, 10, 10);
$pdf->AddPage();

// Título
$pdf->SetFont('helvetica', 'B', 16);
$pdf->Cell(0, 10, 'Listado de Credenciales', 0, 1, 'C');

// Encabezado de tabla
$pdf->SetFont('helvetica', 'B', 10);
$pdf->SetFillColor(220, 220, 220);
$pdf->Cell(30, 7, 'Nombre', 1, 0, 'C', 1);
$pdf->Cell(50, 7, 'Acceso', 1, 0, 'C', 1);
$pdf->Cell(30, 7, 'Usuario', 1, 0, 'C', 1);
$pdf->Cell(30, 7, 'Password', 1, 0, 'C', 1);
$pdf->Cell(0, 7, 'Observaciones', 1, 1, 'C', 1);

// Datos de la tabla
$pdf->SetFont('helvetica', '', 9);
$result = $conn->query("SELECT * FROM credenciales ORDER BY id DESC");

while ($row = $result->fetch_assoc()) {
    $pdf->Cell(30, 6, $row['nombre'], 1);
    $pdf->Cell(50, 6, $row['acceso'], 1);
    $pdf->Cell(30, 6, $row['usuario'], 1);
    $pdf->Cell(30, 6, $row['password'], 1);
    $pdf->Cell(0, 6, $row['observaciones'], 1, 1);
}

$conn->close();
$pdf->Output('credenciales.pdf', 'D');
?>
