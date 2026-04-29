<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "inventario";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

if (
    isset($_POST['id']) &&
    isset($_POST['motivo']) &&
    isset($_POST['fotoBaja1'])
) {
    $id = $_POST['id'];
    $motivo = $_POST['motivo'];
    $foto1 = $_POST['fotoBaja1'];
    $foto2 = $_POST['fotoBaja2'] ?? '';
    $foto3 = $_POST['fotoBaja3'] ?? '';

    $ruta1 = '';
    $ruta2 = '';
    $ruta3 = '';
    $carpeta = 'uploads/';

    if (!is_dir($carpeta)) {
        mkdir($carpeta, 0777, true);
    }

    function guardarImagen($base64, $nombreArchivo) {
        global $carpeta;
        $base64 = preg_replace('#^data:image/\w+;base64,#i', '', $base64);
        $base64 = str_replace(' ', '+', $base64);
        $data = base64_decode($base64);
        $archivo = $carpeta . $nombreArchivo;
        file_put_contents($archivo, $data);
        return $archivo;
    }

    $timestamp = date('Ymd_His');

    if (!empty($foto1)) $ruta1 = guardarImagen($foto1, "baja_{$id}_1_{$timestamp}.png");
    if (!empty($foto2)) $ruta2 = guardarImagen($foto2, "baja_{$id}_2_{$timestamp}.png");
    if (!empty($foto3)) $ruta3 = guardarImagen($foto3, "baja_{$id}_3_{$timestamp}.png");

    $sql = "UPDATE equipos SET eliminado = 1, motivo_baja = ?, foto_baja = ?, foto_baja1 = ?, foto_baja2 = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssi", $motivo, $ruta1, $ruta2, $ruta3, $id);

    if ($stmt->execute()) {
        echo "Equipo dado de baja correctamente.";
    } else {
        echo "Error al actualizar: " . $stmt->error;
    }
} else {
    echo "Error: No se recibieron los datos necesarios.";
}
$conn->close();
?>
