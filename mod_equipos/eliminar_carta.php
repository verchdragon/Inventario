<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// inventario/mod_equipos/eliminar_carta.php
session_start();
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/init.php';

header('Content-Type: application/json; charset=utf-8');

$res = ['exito' => false, 'mensaje' => 'Error desconocido.'];

if (!in_array($_SESSION['rol'] ?? '', ['admin','super_admin'])) {
    $res['mensaje'] = 'Acceso denegado.';
    echo json_encode($res); exit;
}

$id     = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$motivo = trim($_POST['motivo'] ?? '');
$usuario = $_SESSION['usuario'] ?? 'sistema';

if ($id <= 0 || $motivo === '') {
    $res['mensaje'] = 'Datos incompletos.';
    echo json_encode($res); exit;
}

// Obtener ruta actual (por si algún día quieres borrar el archivo)
$stmt = $conn->prepare("SELECT carta_responsiva FROM equipos WHERE id=? LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    $res['mensaje'] = 'Equipo no encontrado.';
    echo json_encode($res); exit;
}

$rutaRel = trim((string)$row['carta_responsiva']);

// (Opcional) Borrar el PDF físico. Si lo quieres, descomenta:
// if ($rutaRel !== '') {
//     if ($rutaRel[0] === '/') $abs = rtrim($_SERVER['DOCUMENT_ROOT'], '/\\') . $rutaRel;
//     else $abs = realpath(__DIR__ . '/..') . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $rutaRel);
//     if ($abs && file_exists($abs)) @unlink($abs);
// }

// Desvincular carta
$upd = $conn->prepare("UPDATE equipos SET carta_responsiva = NULL WHERE id=?");
$upd->bind_param('i', $id);
$ok = $upd->execute();
$upd->close();

// Bitácora (si tienes esta tabla)
$bit = $conn->prepare("INSERT INTO bitacora_cartas (id_equipo, motivo, usuario) VALUES (?,?,?)");
$bit->bind_param('iss', $id, $motivo, $usuario);
$bit->execute();
$bit->close();

$res['exito'] = (bool)$ok;
$res['mensaje'] = $ok ? 'Carta eliminada (desvinculada) correctamente.' : 'No se pudo actualizar el equipo.';
echo json_encode($res);
