<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ✅ Conexión moderna
require_once __DIR__ . '/../core/init.php';
require_once __DIR__ . '/../core/auth.php';

date_default_timezone_set('America/Mexico_City');

// === Generar folio automático ===
$ultimo = $conn->query("SELECT folio FROM tickets_soporte ORDER BY id DESC LIMIT 1")->fetch_assoc();
$numero = ($ultimo && preg_match('/TKT-(\d+)/', $ultimo['folio'], $m)) ? intval($m[1]) + 1 : 1;
$folio = "TKT-" . str_pad($numero, 6, '0', STR_PAD_LEFT);

// === Datos del formulario ===
$origen         = trim($_POST['origen'] ?? '');
$nombre_reporta = trim($_POST['nombre_reporta'] ?? '');
$usuario_id     = $_SESSION['id'] ?? null;
$area           = trim($_POST['area'] ?? '');
$tipo_problema  = trim($_POST['tipo_problema'] ?? '');
$descripcion    = trim($_POST['descripcion'] ?? '');
$prioridad      = trim($_POST['prioridad'] ?? '');
$medio_contacto = trim($_POST['medio_contacto'] ?? '');
$numero_incidente = trim($_POST['numero_incidente'] ?? '');
$estado         = 'Abierto';
$imagen         = "";

// Validación básica
if (!$usuario_id) {
    die("<script>alert('Sesión no válida. Inicia sesión nuevamente.'); window.location.href='/inventario/login.php';</script>");
}

// === Determinar sucursal ===
$sucursal_id = ($origen === 'Corporativo')
    ? 5
    : (int)($_POST['sucursal_id'] ?? 0);

if ($sucursal_id <= 0) {
    echo "<script>alert('Sucursal no válida.'); window.history.back();</script>";
    exit;
}

// === Subir imagen (si existe) ===
if (!empty($_FILES["imagen"]["name"])) {
    $ruta = __DIR__ . "/uploads/";
    if (!is_dir($ruta)) mkdir($ruta, 0777, true);

    $nombre_archivo = "ticket_" . time() . "_" . basename($_FILES["imagen"]["name"]);
    $destino = $ruta . $nombre_archivo;

    if (move_uploaded_file($_FILES["imagen"]["tmp_name"], $destino)) {
        // Guardar ruta relativa para mostrar en el sistema
        $imagen = "mod_tickets/uploads/" . $nombre_archivo;
    }
}

// === Insertar ticket ===
$sql = "INSERT INTO tickets_soporte (
    fecha_reporte, sucursal_id, usuario_id, area, tipo_problema, descripcion,
    prioridad, numero_incidente, medio_contacto, estado, folio, origen,
    nombre_reporta, imagen
) VALUES (
    NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
)";

$stmt = $conn->prepare($sql);
$stmt->bind_param(
    "iisssssssssss",
    $sucursal_id,
    $usuario_id,
    $area,
    $tipo_problema,
    $descripcion,
    $prioridad,
    $numero_incidente,
    $medio_contacto,
    $estado,
    $folio,
    $origen,
    $nombre_reporta,
    $imagen
);

if ($stmt->execute()) {
    echo "<script>
        window.location.href = 'registrar_ticket.php?msg=$folio';
    </script>";
    exit;
}
 else {
    echo "<script>alert('Error al registrar el ticket: " . addslashes($stmt->error) . "');</script>";
}

$stmt->close();
$conn->close();
?>
