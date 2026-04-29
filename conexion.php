<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "inventario";

$conn = new mysqli("localhost", "root", "", "inventario", 3307);

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}
?>
