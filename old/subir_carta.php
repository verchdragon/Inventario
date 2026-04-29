<?php
$conexion = new mysqli("localhost", "root", "", "inventario");
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

if (isset($_POST['id']) && isset($_FILES['carta_pdf'])) {
    $id = $_POST['id'];
    $nombreArchivo = 'carta_' . $id . '_' . time() . '.pdf';
    $rutaDestino = 'cartas/' . $nombreArchivo;

    if (move_uploaded_file($_FILES['carta_pdf']['tmp_name'], $rutaDestino)) {
        $sql = "UPDATE equipos SET carta_responsiva = '$rutaDestino' WHERE id = $id";
        if ($conexion->query($sql)) {
            echo "<script>alert('Carta subida correctamente'); window.history.back();</script>";
        } else {
            echo "Error al guardar en base de datos: " . $conexion->error;
        }
    } else {
        echo "Error al mover el archivo.";
    }
} else {
    echo "Datos incompletos.";
}
$conexion->close();
?>
