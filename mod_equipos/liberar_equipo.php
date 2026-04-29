<?php
// =======================================================
//  liberar_equipo.php - Versión estable (no borra datos)
//  ✅ Guarda fotos físicas
//  ✅ Registra historial
//  ✅ Solo actualiza estatus y fotos
// =======================================================

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/init.php';
require_once __DIR__ . '/../core/registrar_log.php';

date_default_timezone_set('America/Mexico_City');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/debug_liberar_equipo.log');
error_log("🟡 [Inicio liberar_equipo] " . date('Y-m-d H:i:s'));

// ---------------- Helper de salida ----------------
$out = function (bool $ok, string $msg, string $url = '', array $extra = []) {
    echo json_encode(['exito' => $ok, 'mensaje' => $msg, 'redirect_url' => $url] + $extra, JSON_UNESCAPED_UNICODE);
    exit;
};

try {
    // 1️⃣ Validar rol
    $rol = $_SESSION['rol'] ?? '';
    if (!in_array($rol, ['admin', 'super_admin'])) {
        return $out(false, 'Acceso denegado (rol insuficiente).');
    }

    // 2️⃣ Datos principales
    $id        = (int)($_POST['id'] ?? 0);
    $motivo    = trim($_POST['motivo'] ?? '');
    $resultado = strtoupper(trim($_POST['resultado'] ?? ''));
    if ($id <= 0 || $motivo === '') return $out(false, 'Faltan datos obligatorios.');

    // 3️⃣ Validar resultado
    $permitidos = ['REUSO_EN_STOCK', 'ENVIO_A_COMERCIAL', 'BAJA_DEFINITIVA', 'NO_DEVUELTO'];
    if (!in_array($resultado, $permitidos, true)) {
        return $out(false, 'Resultado inválido. Usa: ' . implode(', ', $permitidos));
    }

    // 4️⃣ Obtener equipo
    $stmt = $conn->prepare("SELECT * FROM equipos WHERE id=? LIMIT 1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $equipo = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$equipo) return $out(false, 'Equipo no encontrado.');

    // 5️⃣ Mapa de carpetas y prefijos
    $map = [
        'REUSO_EN_STOCK'    => ['reuso',      'reuso_',      'PEND_DOC_REUSO'],
        'ENVIO_A_COMERCIAL' => ['comercial',  'comercial_',  'PEND_DOC_COMERCIAL'],
        'BAJA_DEFINITIVA'   => ['baja',       'baja_',       'PEND_DOC_BAJA'],
        'NO_DEVUELTO'       => ['nodevuelto', 'nodevuelto_', 'PEND_DOC_NO_DEVUELTO']
    ];
    [$subcarpeta, $prefijo, $estadoPendiente] = $map[$resultado];

    // 6️⃣ Guardar evidencias
    $dirFotos = __DIR__ . '/../uploads/bajas/';
    if (!is_dir($dirFotos)) @mkdir($dirFotos, 0777, true);

    $fecha = date('Ymd_His');
    $rutasFotos = [];

    for ($i = 1; $i <= 3; $i++) {
        $campo = "foto{$i}";
        $nombre = "{$prefijo}{$id}_{$i}_{$fecha}.png";
        $rutaAbs = $dirFotos . $nombre;

        if (!empty($_FILES[$campo]['tmp_name'])) {
            move_uploaded_file($_FILES[$campo]['tmp_name'], $rutaAbs);
            $rutasFotos["foto_baja{$i}"] = "uploads/bajas/{$nombre}";
        } elseif (!empty($_POST[$campo]) && strpos($_POST[$campo], 'data:image') === 0) {
            $data = explode(',', $_POST[$campo])[1];
            file_put_contents($rutaAbs, base64_decode($data));
            $rutasFotos["foto_baja{$i}"] = "uploads/bajas/{$nombre}";
        }
    }

    if (empty($rutasFotos['foto_baja1'])) {
        return $out(false, 'Debes capturar al menos la primera evidencia.');
    }

    $f1 = $rutasFotos['foto_baja1'] ?? null;
    $f2 = $rutasFotos['foto_baja2'] ?? null;
    $f3 = $rutasFotos['foto_baja3'] ?? null;

    error_log("✅ Fotos subidas: " . json_encode($rutasFotos));

    // 7️⃣ Carta temporal
    $dirCartas = __DIR__ . "/../cartas/{$subcarpeta}/";
    if (!is_dir($dirCartas)) @mkdir($dirCartas, 0777, true);
    $nombreCarta = "{$prefijo}{$id}_{$fecha}.pdf";
    $rutaCartaRel = "cartas/{$subcarpeta}/{$nombreCarta}";
    file_put_contents($dirCartas . $nombreCarta, "Carta temporal generada: {$resultado}");

    // 8️⃣ Guardar historial + actualización sin borrar datos
    $conn->begin_transaction();
    $usuario        = $equipo['usuario'] ?? '';
    $asignado       = $equipo['asignado'] ?? '';
    $asignado_por   = $_SESSION['usuario'] ?? 'sistema';
    $numero_empleado = $equipo['numero_empleado'] ?? null;
    $obs = "Liberación ({$resultado}): {$motivo}";

    // 🔹 Historial
    $stmt = $conn->prepare("
        INSERT INTO historial_asignaciones
        (equipo_id, numero_empleado, usuario, asignado, fecha_asignacion, asignado_por,
         observaciones, carta_responsiva, foto_registro, foto_registro1, foto_registro2, estado)
        VALUES (?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param(
        'iisssssssss',
        $id, $numero_empleado, $usuario, $asignado,
        $asignado_por, $obs, $rutaCartaRel,
        $f1, $f2, $f3, $estadoPendiente
    );
    $stmt->execute();
    $hist_id = $conn->insert_id;
    $stmt->close();

    // 🔹 Solo actualizar estatus y fotos (NO borrar datos)
    $stmt = $conn->prepare("
        UPDATE equipos SET 
            carta_responsiva = ?,
            estatus = ?,
            motivo_baja = ?,
            foto_baja = ?,
            foto_baja1 = ?,
            foto_baja2 = ?
        WHERE id = ?
    ");
    $stmt->bind_param('ssssssi',
        $rutaCartaRel, $estadoPendiente, $motivo,
        $f1, $f2, $f3, $id
    );
    $stmt->execute();
    $stmt->close();

    $conn->commit();

    // 9️⃣ Log final
    registrar_log($conn, $asignado_por, 'LIBERACION', $id, "Liberación tipo {$resultado}");
    error_log("🟢 Finalizado OK | ID={$id} | Resultado={$resultado}");

    $msg = "Equipo liberado correctamente ({$resultado}). Pendiente de subir carta firmada.";
    $redirect_map = [
        'REUSO_EN_STOCK'    => "generar_carta_reuso.php",
        'ENVIO_A_COMERCIAL' => "generar_carta_comercial.php",
        'BAJA_DEFINITIVA'   => "generar_carta_baja.php",
        'NO_DEVUELTO'       => "generar_carta_nodevuelto.php"
    ];
    $redirect_url = "/inventario/mod_equipos/" . ($redirect_map[$resultado] ?? "generar_carta_baja.php") . "?equipo_id={$id}&hist_id={$hist_id}";

    return $out(true, $msg, $redirect_url, [
        'hist_id' => $hist_id,
        'resultado' => $resultado,
        'ruta_carta' => $rutaCartaRel
    ]);

} catch (Throwable $e) {
    if ($conn && !$conn->connect_errno) $conn->rollback();
    error_log("❌ Error liberar_equipo: " . $e->getMessage());
    echo json_encode(['exito' => false, 'mensaje' => 'Error: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
    exit;
}
?>
