<?php
// ==============================================
//  subir_carta.php
//  Sube la carta responsiva en PDF para un equipo
// ==============================================

// ✅ Mantiene la sesión
if (session_status() === PHP_SESSION_NONE) session_start();

// ✅ Ajusta la ruta según tu estructura
include __DIR__ . '/../core/init.php';
include __DIR__ . '/../core/auth.php';

// ---------------- VALIDACIÓN DE SESIÓN ----------------
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['admin', 'super_admin'])) {
    header("Location: ../../index.php");
    exit;
}

// ---------------- PROCESO DE SUBIDA ----------------
$mensaje = "";
$exito = false;

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_FILES['carta_pdf']) && isset($_POST['id'])) {

    $id = intval($_POST['id']);
    $archivo = $_FILES['carta_pdf'];

    // Validar tipo de archivo
    $mime = mime_content_type($archivo['tmp_name']);
    if (stripos($mime, 'pdf') === false) {
        $mensaje = "El archivo debe ser un PDF.";
    } else {
        // Crear carpeta si no existe
        $carpeta = dirname(__DIR__) . "/cartas/";
        if (!is_dir($carpeta)) {
            mkdir($carpeta, 0777, true);
        }

        // Nombre y rutas
        $nombreArchivo = "carta_" . $id . "_" . time() . ".pdf";
        $rutaRelativa = "cartas/" . $nombreArchivo;
        $rutaAbsoluta = $carpeta . $nombreArchivo;

        // Mover archivo al servidor
        if (move_uploaded_file($archivo['tmp_name'], $rutaAbsoluta)) {

            // ✅ Validar conexión antes de usar $conn
            if (!isset($conn) || !($conn instanceof mysqli)) {
                die("Error: conexión a base de datos no inicializada.");
            }

            // Actualizar en base de datos
            $stmt = $conn->prepare("UPDATE equipos SET carta_responsiva = ?, estatus = 'ASIGNADO' WHERE id = ?");
            $stmt->bind_param("si", $rutaRelativa, $id);

            if ($stmt->execute()) {
                $mensaje = "Carta subida correctamente.";
                $exito = true;

               // Obtener número de empleado actual del equipo
$numEmp = null;
$res = $conn->query("SELECT numero_empleado FROM equipos WHERE id = $id LIMIT 1");
if ($res && $fila = $res->fetch_assoc()) {
    $numEmp = $fila['numero_empleado'] ?? 'NULL';
}
$res->free();

// Registrar también en historial (si existe la tabla)
if ($numEmp) {
    @$conn->query("
        INSERT INTO historial_asignaciones (equipo_id, numero_empleado, carta_responsiva, estado, fecha_asignacion, asignado_por)
        VALUES ($id, $numEmp, '$rutaRelativa', 'ASIGNADO', NOW(), '" . ($conn->real_escape_string($_SESSION['usuario'] ?? 'sistema')) . "')
    ");
} else {
    @$conn->query("
        INSERT INTO historial_asignaciones (equipo_id, carta_responsiva, estado, fecha_asignacion, asignado_por)
        VALUES ($id, '$rutaRelativa', 'ASIGNADO', NOW(), '" . ($conn->real_escape_string($_SESSION['usuario'] ?? 'sistema')) . "')
    ");}
            } else {
                $mensaje = "Error al guardar en la base de datos: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $mensaje = "Error al mover el archivo al servidor.";
        }
    }
} else {
    $mensaje = "Datos incompletos o solicitud inválida.";
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Resultado de carga</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
<script>
Swal.fire({
    icon: '<?= $exito ? 'success' : 'error' ?>',
    title: '<?= $exito ? 'Éxito' : 'Error' ?>',
    text: '<?= $mensaje ?>',
    confirmButtonText: 'Aceptar'
}).then(() => {
    // 🔁 Regresa correctamente al listado principal
    window.location.href = 'equipos.php';
});
</script>
</body>
</html>
