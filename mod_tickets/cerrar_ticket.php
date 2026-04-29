<?php
session_start();
header('Content-Type: application/json');

// ✅ Rutas absolutas correctas
include __DIR__ . "/../core/init.php";
include __DIR__ . "/../core/auth.php";

if (!in_array($_SESSION['rol'] ?? '', ['admin', 'super_admin'])) {
    echo json_encode(["error" => "Acceso denegado"]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['id_ticket'], $_POST['comentario_cierre'])) {
    $id_ticket  = intval($_POST['id_ticket']);
    $comentario = trim($_POST['comentario_cierre']);

    if ($id_ticket <= 0 || $comentario === '') {
        echo json_encode(["error" => "Datos incompletos."]);
        exit;
    }

    // 🔹 Verificar conexión
    if (!$conn) {
        echo json_encode(["error" => "No hay conexión con la base de datos."]);
        exit;
    }

    // 🔹 Obtener descripción actual
    $stmt = $conn->prepare("SELECT descripcion FROM tickets_soporte WHERE id = ?");
    if (!$stmt) {
        echo json_encode(["error" => "Error preparando SELECT: " . $conn->error]);
        exit;
    }

    $stmt->bind_param("i", $id_ticket);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    if (!$row) {
        echo json_encode(["error" => "Ticket no encontrado."]);
        exit;
    }

    $descripcion_actual = $row['descripcion'] ?? '';
    $descripcion_nueva = trim($descripcion_actual . "\n\n[CIERRE] " . $comentario);

    // 🔹 Actualizar ticket
    $stmt = $conn->prepare("
        UPDATE tickets_soporte 
        SET descripcion = ?, estado = 'Cerrado', fecha_cierre = NOW()
        WHERE id = ?
    ");
    if (!$stmt) {
        echo json_encode(["error" => "Error preparando UPDATE: " . $conn->error]);
        exit;
    }

    $stmt->bind_param("si", $descripcion_nueva, $id_ticket);
    $ok = $stmt->execute();

    if ($ok && $stmt->affected_rows > 0) {
        echo json_encode(["exito" => true, "mensaje" => "Ticket cerrado correctamente."]);
    } else {
        echo json_encode(["error" => "No se pudo cerrar el ticket o ya estaba cerrado."]);
    }

    $stmt->close();
    $conn->close();
    exit;
}

// Si accede sin POST válido
echo json_encode(["error" => "Solicitud inválida."]);
exit;
?>
