<?php
// /inventario/mod_equipos/guardar_equipo.php

if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../core/init.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/permissions.php';

// ✅ Rol permitido
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['admin','super_admin'], true)) {
    http_response_code(403);
    exit('Acceso no autorizado.');
}

/**
 * Sube foto desde input file o desde base64 de la cámara.
 * Guarda el archivo físico en /inventario/uploads/
 * y devuelve la RUTA RELATIVA que se debe guardar en la BD: "uploads/archivo.png"
 */
function subirFoto(array $archivo, string $base64, int $indice): string {
    // Directorio físico donde se guardan (en el FS)
    $fs_dir = __DIR__ . '/../uploads/';
    if (!is_dir($fs_dir)) {
        mkdir($fs_dir, 0777, true);
    }

    // Nombre base
    $fecha_hora = date("Ymd_His");
    $filename = "";

    // 1) Archivo desde <input type="file">
    if (!empty($archivo) && !empty($archivo['name'])) {
        $ext = pathinfo($archivo['name'], PATHINFO_EXTENSION);
        if ($ext === '') $ext = 'png';
        $filename = "foto_archivo_{$indice}_{$fecha_hora}." . strtolower($ext);
        @move_uploaded_file($archivo['tmp_name'], $fs_dir . $filename);
    }
    // 2) Imagen desde cámara (base64)
    elseif (!empty($base64)) {
        $filename = "foto_camara_{$indice}_{$fecha_hora}.png";
        $data = preg_replace('#^data:image/\w+;base64,#i', '', $base64);
        $data = base64_decode($data);
        file_put_contents($fs_dir . $filename, $data);
    }

    // Si no se subió nada, regresa cadena vacía
    if ($filename === "") return "";

    // En la BD guardamos RUTA RELATIVA (para poder anteponer /inventario/ al render)
    return 'uploads/' . $filename;
}

/* ===== Datos del formulario ===== */
$familia        = trim($_POST['familia'] ?? '');
$sku            = trim($_POST['sku'] ?? '');
$revision       = trim($_POST['revision'] ?? '');
$contrato       = trim($_POST['contrato'] ?? '');
$descripcion    = trim($_POST['descripcion'] ?? '');
$costo          = (float)($_POST['costo'] ?? 0);
$sucursal_id    = isset($_POST['sucursal_id']) ? (int)$_POST['sucursal_id'] : null;
$fecha_ingreso  = $_POST['fecha_ingreso'] ?? date('Y-m-d H:i:s');
// Normaliza el formato si viene como "YYYY-mm-ddTHH:ii"
$fecha_ingreso  = str_replace('T', ' ', $fecha_ingreso);

$marca          = trim($_POST['marca'] ?? '');
$modelo         = trim($_POST['modelo'] ?? '');
$no_serie       = trim($_POST['no_serie'] ?? '');
$almacenamiento = trim($_POST['almacenamiento'] ?? '');
$capacidad_disco= trim($_POST['capacidad_disco'] ?? '');
$capacidad_ram  = trim($_POST['capacidad_ram'] ?? '');
$disco_duro     = trim($_POST['disco_duro'] ?? '');
$ram            = trim($_POST['ram'] ?? '');
$estado         = trim($_POST['estado'] ?? '');
$capacidad      = trim($_POST['capacidad'] ?? '');
$imei           = trim($_POST['imei'] ?? '');
$procesador     = trim($_POST['procesador'] ?? '');
$tamano         = trim($_POST['tamano'] ?? '');
$telefono       = trim($_POST['telefono'] ?? '');
$tipo_disco     = trim($_POST['tipo_disco'] ?? '');
$windows        = trim($_POST['windows'] ?? '');
$estatus        = 'Pendiente de asignar';

$zona           = trim($_POST['zona'] ?? '');
$puesto         = trim($_POST['puesto'] ?? '');
$nombre_plan    = trim($_POST['nombre_plan'] ?? '');
$monto_renta    = isset($_POST['monto_renta']) && $_POST['monto_renta'] !== '' ? (float)$_POST['monto_renta'] : null;
$duracion_plan  = trim($_POST['duracion_plan'] ?? '');
$fecha_inicio   = $_POST['fecha_inicio'] ?? null;
$fecha_termino  = $_POST['fecha_termino'] ?? null;
$mdm            = trim($_POST['mdm'] ?? '');

/* ===== Fotos (ruta relativa) ===== */
$foto1 = subirFoto($_FILES['foto1'] ?? [], $_POST['captured_photo1'] ?? '', 1);
$foto2 = subirFoto($_FILES['foto2'] ?? [], $_POST['captured_photo2'] ?? '', 2);
$foto3 = subirFoto($_FILES['foto3'] ?? [], $_POST['captured_photo3'] ?? '', 3);

/* ===== Insert ===== */
$sql = "INSERT INTO equipos (
  familia, sku, revision, contrato, descripcion, marca, modelo, no_serie, costo, fecha_ingreso,
  sucursal_id, almacenamiento, capacidad_disco, capacidad_ram, disco_duro, ram, estado, capacidad,
  imei, procesador, tamano, telefono, tipo_disco, windows, estatus, zona, puesto, nombre_plan,
  monto_renta, duracion_plan, fecha_inicio, fecha_termino, mdm, foto_registro1, foto_registro2, foto_registro3
) VALUES (
  ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
)";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    http_response_code(500);
    exit("Error al preparar: " . $conn->error);
}

/*
Tipos:
1-8  s, 9 d, 10 s, 11 i,
12-28 s (17 s), 29 d, 30-36 s (7 s)
=> 'ssssssssdsisssssssssssssssssdsssssss'
*/
$types = 'ssssssssdsisssssssssssssssssdsssssss';

$stmt->bind_param(
    $types,
    $familia, $sku, $revision, $contrato, $descripcion, $marca, $modelo, $no_serie, $costo, $fecha_ingreso,
    $sucursal_id, $almacenamiento, $capacidad_disco, $capacidad_ram, $disco_duro, $ram, $estado, $capacidad,
    $imei, $procesador, $tamano, $telefono, $tipo_disco, $windows, $estatus, $zona, $puesto, $nombre_plan,
    $monto_renta, $duracion_plan, $fecha_inicio, $fecha_termino, $mdm,
    $foto1, $foto2, $foto3
);

if (!$stmt->execute()) {
    http_response_code(500);
    exit("Error al registrar el equipo: " . $stmt->error);
}

$stmt->close();
$conn->close();

/* ✅ Flujo: al guardar, ir a STOCK (pendientes de asignar) 
header("Location: /inventario/mod_equipos/equipos_stock.php");*/

header("Location: /inventario/mod_equipos/equipos.php");

exit;
