<?php
// ============================================================
//  subir_carta_pendiente.php (versión definitiva con duplicado REUSO)
// ============================================================

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/init.php';
require_once __DIR__ . '/../core/registrar_log.php';

header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('America/Mexico_City');

function respond(bool $ok, string $msg, array $extra = []): void {
    echo json_encode(array_merge(['exito' => $ok, 'mensaje' => $msg], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $rol = $_SESSION['rol'] ?? '';
    if (!in_array($rol, ['admin', 'super_admin'], true)) {
        respond(false, 'Acceso denegado.');
    }

    $equipo_id = isset($_POST['equipo_id']) ? (int)$_POST['equipo_id'] : 0;
    $tipo      = strtolower(trim($_POST['tipo'] ?? ''));
    $f         = $_FILES['archivo'] ?? null;

    if ($equipo_id <= 0 || !$f) respond(false, 'Faltan datos o archivo.');
    if ($f['error'] !== UPLOAD_ERR_OK) respond(false, 'Error al subir archivo.');

    $mime = @mime_content_type($f['tmp_name']) ?: '';
    if (stripos($mime, 'pdf') === false) respond(false, 'El archivo debe ser PDF.');

    // 🔹 Obtener equipo
    $stmt = $conn->prepare("SELECT * FROM equipos WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $equipo_id);
    $stmt->execute();
    $equipo = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$equipo) respond(false, 'Equipo no encontrado.');

    // 🔹 Normalizar tipo
    $mapInput = [
        'stock'       => 'reuso',
        'reuso'       => 'reuso',
        'comercial'   => 'comercial',
        'baja'        => 'baja',
        'nodevuelto'  => 'nodevuelto',
        'no_devuelto' => 'nodevuelto'
    ];
    $tipo = $mapInput[$tipo] ?? $tipo;

    // 🔹 Mapeo tipo → carpeta y estado
    $map = [
        'reuso'      => ['reuso',      'REUSO_EN_STOCK',    'LIBERADO',          0],
        'comercial'  => ['comercial',  'ENVIO_A_COMERCIAL', 'ENVIADO_COMERCIAL', 0],
        'baja'       => ['bajas',      'BAJA_DEFINITIVA',   'BAJA_DEFINITIVA',   1],
        'nodevuelto' => ['nodevuelto', 'NO_DEVUELTO',       'NO_DEVUELTO',       0]
    ];
    if (!isset($map[$tipo])) respond(false, 'Tipo no reconocido.');

    [$subdir, $estado_logico, $nuevo_estatus, $marcar_eliminado] = $map[$tipo];

    // 🔹 Guardar PDF
    $dir = __DIR__ . '/../cartas/' . $subdir;
    if (!is_dir($dir)) mkdir($dir, 0777, true);

    $nombrePDF = sprintf('carta_%d_%s.pdf', $equipo_id, date('Ymd_His'));
    $rutaAbs = $dir . '/' . $nombrePDF;
    if (!move_uploaded_file($f['tmp_name'], $rutaAbs)) {
        respond(false, 'No se pudo mover el archivo.');
    }
    $rutaRel = 'cartas/' . $subdir . '/' . $nombrePDF;

    // 🔹 Iniciar transacción
    $conn->begin_transaction();
    $asignado_por = $_SESSION['usuario'] ?? 'sistema';
    $numero_empleado = $equipo['numero_empleado'] ?? null;
    $usuario_equipo  = $equipo['usuario'] ?? null;
    $asignado_equipo = $equipo['asignado'] ?? null;

    // ==========================================================
    // 1️⃣ Actualizar equipo original
    // ==========================================================
    $stmtUpd = $conn->prepare("
        UPDATE equipos
           SET carta_responsiva = ?,
               estatus = ?,
               eliminado = ?
         WHERE id = ?
    ");
    $stmtUpd->bind_param('ssii', $rutaRel, $nuevo_estatus, $marcar_eliminado, $equipo_id);
    $stmtUpd->execute();
    $stmtUpd->close();

    // ==========================================================
    // 2️⃣ Registrar en historial del equipo original
    // ==========================================================
    $obs = "Carta final subida ($tipo)";
    $stmtHist = $conn->prepare("
        INSERT INTO historial_asignaciones
            (equipo_id, numero_empleado, usuario, asignado, fecha_asignacion, estado,
             fecha_fin, asignado_por, observaciones, carta_responsiva)
        VALUES (?, ?, ?, ?, NOW(), ?, NOW(), ?, ?, ?)
    ");
    $stmtHist->bind_param(
        'isssssss',
        $equipo_id,
        $numero_empleado,
        $usuario_equipo,
        $asignado_equipo,
        $nuevo_estatus,
        $asignado_por,
        $obs,
        $rutaRel
    );
    $stmtHist->execute();
    $stmtHist->close();

    $nuevo_equipo_id = null;

    // ==========================================================
    // 3️⃣ Solo REUSO → duplicado limpio en stock
    // ==========================================================
    if ($tipo === 'reuso') {
        // 🧾 Crear duplicado con info técnica, sin usuario/asignado
        $stmtDup = $conn->prepare("
            INSERT INTO equipos (
                familia, sku, revision, contrato, descripcion, marca, modelo, no_serie,
                costo, fecha_ingreso, usuario, asignado, numero_empleado, sucursal, eliminado,
                motivo_baja, foto_baja, foto_registro, carta_responsiva,
                sucursal_id, almacenamiento, capacidad_disco, capacidad_ram, disco_duro,
                ram, estado, capacidad, imei, procesador, tamano, telefono, tipo_disco, windows,
                estatus, equipo_origen_id, puesto, zona, nombre_plan, monto_renta,
                duracion_plan, fecha_inicio, fecha_termino, mdm
            )
            SELECT
                familia, sku, revision, contrato, descripcion, marca, modelo, no_serie,
                costo, NOW(),
                NULL, NULL, NULL, sucursal, 0,
                NULL, NULL, NULL, NULL,
                sucursal_id, almacenamiento, capacidad_disco, capacidad_ram, disco_duro,
                ram, estado, capacidad, imei, procesador, tamano, telefono, tipo_disco, windows,
                'EN_STOCK', id, puesto, zona, nombre_plan, monto_renta,
                duracion_plan, NULL, NULL, mdm
            FROM equipos WHERE id = ?
        ");
        $stmtDup->bind_param('i', $equipo_id);
        $stmtDup->execute();
        $nuevo_equipo_id = $conn->insert_id;
        $stmtDup->close();

        // Registrar historial del nuevo duplicado
        $obs_extra = "Duplicado limpio creado tras carta REUSO (origen ID {$equipo_id})";
        $stmtHistNew = $conn->prepare("
            INSERT INTO historial_asignaciones
                (equipo_id, fecha_asignacion, estado, asignado_por, observaciones)
            VALUES (?, NOW(), 'EN_STOCK', ?, ?)
        ");
        $stmtHistNew->bind_param('iss', $nuevo_equipo_id, $asignado_por, $obs_extra);
        $stmtHistNew->execute();
        $stmtHistNew->close();
    }

    $conn->commit();

    registrar_log($conn, $asignado_por, 'SUBIDA_CARTA', $equipo_id, "Carta: $rutaRel | Tipo: $tipo");

    // 🔹 Mensaje según tipo
    $mensajes = [
        'reuso'      => 'Carta de reuso subida. El equipo duplicado está disponible para asignar.',
        'baja'       => 'Equipo dado de baja definitiva. No podrá reasignarse.',
        'comercial'  => 'Carta comercial registrada. Equipo marcado como enviado a comercial.',
        'nodevuelto' => 'Acta registrada. Equipo marcado como no devuelto.'
    ];

    respond(true, $mensajes[$tipo] ?? 'Carta guardada.', [
        'ruta' => $rutaRel,
        'tipo' => $tipo,
        'nuevo_equipo_id' => $nuevo_equipo_id,
        'nuevo_estatus' => $nuevo_estatus
    ]);

} catch (Throwable $e) {
    if (isset($conn)) $conn->rollback();
    respond(false, 'Error: ' . $e->getMessage());
}
?>
