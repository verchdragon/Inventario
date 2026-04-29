<?php
$conexion = new mysqli("localhost", "root", "", "inventario");
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

if (isset($_POST['id']) && isset($_POST['motivo'])) {
    $id = $_POST['id'];
    $motivo = $conexion->real_escape_string($_POST['motivo']);
    $usuario = 'admin'; // Aquí puedes poner el nombre del usuario real si tienes sesiones

    // Obtener la ruta del archivo
    $sql = "SELECT carta_responsiva FROM equipos WHERE id = $id";
    $result = $conexion->query($sql);
    $row = $result->fetch_assoc();
    $archivo = $row['carta_responsiva'];

    // Eliminar archivo físico si existe
    if ($archivo && file_exists($archivo)) {
        unlink($archivo);
    }

    // Limpiar campo en equipos
    $sql = "UPDATE equipos SET carta_responsiva = NULL WHERE id = $id";
    $conexion->query($sql);

    // Insertar en bitácora
    $sql = "INSERT INTO bitacora_cartas (id_equipo, motivo, usuario) VALUES ($id, '$motivo', '$usuario')";
    $conexion->query($sql);

    echo "<script>alert('Carta eliminada.'); window.history.back();</script>";
} else {
    echo "Datos incompletos.";
}

$conexion->close();
?>
