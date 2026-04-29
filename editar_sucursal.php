<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "inventario";

$conn = new mysqli("localhost", "root", "", "inventario", 3307);

if ($conn->connect_error) die("Conexión fallida: " . $conn->connect_error);

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id'])) {
    $stmt = $conn->prepare("UPDATE sucursales SET gerente=?, subgerente=?, telefono=?, correo=?, facebook=?, direccion=?, anydesk_principal=?, anydesk_secundario=? WHERE id=?");

    $stmt->bind_param("ssssssssi",
        $_POST['gerente'],
        $_POST['subgerente'],
        $_POST['telefono'],
        $_POST['correo'],
        $_POST['facebook'],
        $_POST['direccion'],
        $_POST['anydesk_principal'],
        $_POST['anydesk_secundario'],
        $_POST['id']
    );

    if ($stmt->execute()) {
        echo "¡Sucursal actualizada correctamente!";
    } else {
        echo "Error al actualizar: " . $stmt->error;
    }

    $stmt->close();
}

$conn->close();
?>
