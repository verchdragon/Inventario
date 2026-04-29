<?php
/**
 * /inventario/verificar_login.php
 * Valida credenciales, carga datos de usuario y permisos finos en sesión.
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/core/init.php';         // $conn (mysqli)
require_once __DIR__ . '/core/permissions.php';  // canAccess/tieneAcceso (usa $_SESSION['permisos'])

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

// Sanitiza entradas básicas
$usuario  = trim($_POST['usuario'] ?? '');
$password = (string)($_POST['password'] ?? '');

// Validación rápida
if ($usuario === '' || $password === '') {
    header('Location: login.php?error=Usuario o contraseña vacíos');
    exit;
}

// Prepared statement para evitar inyección
$stmt = $conn->prepare("SELECT 
    id, nombre_completo, usuario, password, rol, solicitud_cambio, sucursal_id, zona_id,
    /* Permisos finos: asegúrate de que existan estas columnas en usuarios */
    COALESCE(acceso_equipos,0)      AS acceso_equipos,
    COALESCE(acceso_celulares,0)    AS acceso_celulares,
    COALESCE(acceso_tickets,0)      AS acceso_tickets,
    COALESCE(acceso_refacciones,0)  AS acceso_refacciones,
    COALESCE(acceso_activos,0)      AS acceso_activos,
    COALESCE(acceso_conectividad,0) AS acceso_conectividad
  FROM usuarios
  WHERE usuario = ?
  LIMIT 1
");
if (!$stmt) {
    header('Location: login.php?error=Error de servidor (stmt)');
    exit;
}
$stmt->bind_param('s', $usuario);
$stmt->execute();
$res = $stmt->get_result();

if (!$res || $res->num_rows !== 1) {
    $stmt->close();
    header('Location: login.php?error=Usuario no encontrado');
    exit;
}

$row = $res->fetch_assoc();
$stmt->close();

// Verifica contraseña
if (!password_verify($password, $row['password'])) {
    header('Location: login.php?error=Contraseña incorrecta');
    exit;
}

/* ✅ Seguridad: regenerar ID de sesión */
session_regenerate_id(true);

/* ✅ Guarda datos base del usuario */
$_SESSION['id']          = (int)$row['id'];
$_SESSION['usuario']     = (string)$row['usuario'];
$_SESSION['nombre']      = (string)$row['nombre_completo'];
$_SESSION['rol']         = (string)$row['rol'];
$_SESSION['sucursal_id'] = isset($row['sucursal_id']) ? (int)$row['sucursal_id'] : null;
$_SESSION['zona_id']     = isset($row['zona_id']) ? (int)$row['zona_id'] : null;

/* ✅ Permisos finos en sesión (para canAccess/tieneAcceso) */
$_SESSION['permisos'] = [
    'acceso_equipos'       => (int)$row['acceso_equipos'],
    'acceso_celulares'     => (int)$row['acceso_celulares'],
    'acceso_tickets'       => (int)$row['acceso_tickets'],
    'acceso_refacciones'   => (int)$row['acceso_refacciones'],
    'acceso_activos'       => (int)$row['acceso_activos'],
    'acceso_conectividad'  => (int)$row['acceso_conectividad'],
];

/* (Opcional) Guarda todo el row si lo necesitas en otras partes */
$_SESSION['usuario_data'] = $row;

/* (Opcional) Si quieres registrar last_login, descomenta:
$conn->query("UPDATE usuarios SET last_login = NOW() WHERE id = " . (int)$row['id']);
*/

/* ✅ Redirige al dashboard */
header('Location: index.php');
exit;
