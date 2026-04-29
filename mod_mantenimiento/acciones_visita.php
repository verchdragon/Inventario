<?php
// ============================================================
//  mod_mantenimiento/acciones_visita.php
//  Endpoint para cancelar o reprogramar visitas.
//  Solo acepta POST, redirige al listado al terminar.
// ============================================================

require_once __DIR__ . '/../core/init.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/permissions.php';

require_admin();

$accion = trim($_POST['accion'] ?? '');
$id     = intval($_POST['id']   ?? 0);

if ($id <= 0) {
    header("Location: visitas.php");
    exit;
}

// ---- Cancelar visita ----
if ($accion === 'cancelar') {
    $motivo = trim($_POST['motivo'] ?? '');
    if ($motivo === '') {
        header("Location: visitas.php?error=motivo");
        exit;
    }
    $stmt = $conn->prepare("UPDATE mant_visitas SET estado = 'cancelada', motivo_cancel = ? WHERE id = ?");
    $stmt->bind_param("si", $motivo, $id);
    $stmt->execute();
    $stmt->close();
    header("Location: visitas.php?cancelada=1");
    exit;
}

// ---- Reprogramar visita ----
if ($accion === 'reprogramar') {
    $nueva_fecha = trim($_POST['nueva_fecha'] ?? '');
    $motivo      = trim($_POST['motivo']      ?? '');

    if (!$nueva_fecha) {
        header("Location: visitas.php?error=fecha");
        exit;
    }

    // Validar máximo 2 visitas en la nueva fecha
    $chk = $conn->prepare("SELECT COUNT(*) AS total FROM mant_visitas WHERE fecha = ? AND id != ? AND estado NOT IN ('cancelada')");
    $chk->bind_param("si", $nueva_fecha, $id);
    $chk->execute();
    $cnt = (int)$chk->get_result()->fetch_assoc()['total'];
    $chk->close();

    if ($cnt >= 2) {
        header("Location: visitas.php?error=lleno");
        exit;
    }

    $stmt = $conn->prepare("UPDATE mant_visitas SET estado = 'reprogramada', fecha = ?, motivo_cancel = ? WHERE id = ?");
    $stmt->bind_param("ssi", $nueva_fecha, $motivo, $id);
    $stmt->execute();
    $stmt->close();
    header("Location: visitas.php?reprogramada=1");
    exit;
}

header("Location: visitas.php");
$conn->close();