<?php
require 'init.php';
require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

$sheet->fromArray([
    'Número Empleado', 'Nombre', 'Paterno', 'Materno', 'Puesto',
    'Movimiento', 'Teléfono', 'Departamento'
], NULL, 'A1');

// Obtener IDs seleccionados
$ids = isset($_POST['empleados_seleccionados']) ? $_POST['empleados_seleccionados'] : [];

if (!empty($ids)) {
    // Convertir los IDs a enteros seguros
    $ids_filtrados = implode(",", array_map('intval', $ids));
    $sql = "SELECT * FROM empleados WHERE numero_empleado IN ($ids_filtrados) ORDER BY numero_empleado DESC";
} else {
    // Si no se seleccionó ninguno, exporta todo
    $sql = "SELECT * FROM empleados ORDER BY numero_empleado DESC";
}

$res = $conn->query($sql);
$fila = 2;

while ($row = $res->fetch_assoc()) {
    $sheet->setCellValue("A$fila", $row['numero_empleado']);
    $sheet->setCellValue("B$fila", $row['nombre']);
    $sheet->setCellValue("C$fila", $row['ap_paterno']);
    $sheet->setCellValue("D$fila", $row['ap_materno']);
    $sheet->setCellValue("E$fila", $row['puesto']);
    $sheet->setCellValue("F$fila", $row['mov_actual']);
    $sheet->setCellValue("G$fila", $row['telefono']);
    $sheet->setCellValue("H$fila", $row['departamento']);
    $fila++;
}

// Enviar archivo
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="empleados.xlsx"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
