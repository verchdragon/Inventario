<?php
include 'init.php';
include 'auth.php';

header('Content-Type: application/json');
$response = ['exito' => false];

// Verificación de sesión
if (!in_array($_SESSION['rol'], ['admin', 'super_admin'])) {
    $response['mensaje'] = 'Acceso denegado.';
    echo json_encode($response);
    exit;
}

// Verificación de datos requeridos
if (!isset($_POST['equipo_id'], $_POST['motivo'])) {
    $response['mensaje'] = 'Faltan datos.';
    echo json_encode($response);
    exit;
}

$id     = intval($_POST['equipo_id']);
$motivo = $conn->real_escape_string($_POST['motivo']);
$uploadDir = 'uploads/';

// Crear carpeta si no existe
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Función para subir archivo desde input file
function guardarFoto($fileInput, $nombreBase) {
    global $uploadDir;
    if (!isset($_FILES[$fileInput]) || $_FILES[$fileInput]['error'] !== UPLOAD_ERR_OK) return '';
    
    $ext = strtolower(pathinfo($_FILES[$fileInput]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png'])) return '';

    $nombreArchivo = $uploadDir . uniqid($nombreBase . '_') . '.' . $ext;
    
    if (move_uploaded_file($_FILES[$fileInput]['tmp_name'], $nombreArchivo)) {
        return $nombreArchivo;
    }

    return '';
}

// Función para guardar imagen en base64
function guardarFotoBase64($base64, $nombreBase) {
    global $uploadDir;

    if (!$base64 || !preg_match('/^data:image\/(\w+);base64,/', $base64, $matches)) return '';

    $ext = strtolower($matches[1]);
    if (!in_array($ext, ['jpg', 'jpeg', 'png'])) return '';

    $base64 = substr($base64, strpos($base64, ',') + 1);
    $base64 = str_replace(' ', '+', $base64);

    $bin = base64_decode($base64);
    if ($bin === false) return '';

    $nombreArchivo = $uploadDir . uniqid($nombreBase . '_') . '.' . $ext;

    if (file_put_contents($nombreArchivo, $bin)) {
        return $nombreArchivo;
    }

    return '';
}

// Procesar fotos (base64 tiene prioridad si viene)
$foto1 = !empty($_POST['foto_base64_1']) ? guardarFotoBase64($_POST['foto_base64_1'], 'baja1') : guardarFoto('foto1', 'baja1');
$foto2 = !empty($_POST['foto_base64_2']) ? guardarFotoBase64($_POST['foto_base64_2'], 'baja2') : guardarFoto('foto2', 'baja2');
$foto3 = !empty($_POST['foto_base64_3']) ? guardarFotoBase64($_POST['foto_base64_3'], 'baja3') : guardarFoto('foto3', 'baja3');

// Actualizar equipo en base de datos
$stmt = $conn->prepare("UPDATE equipos SET eliminado = 1, estatus = 'Baja', motivo_baja = ?, foto_baja = ?, foto_baja1 = ?, foto_baja2 = ? WHERE id = ?");
$stmt->bind_param("ssssi", $motivo, $foto1, $foto2, $foto3, $id);

if ($stmt->execute()) {
    $response['exito'] = true;
} else {
    $response['mensaje'] = 'Error al actualizar equipo.';
}

echo json_encode($response);
?>
