<?php
// Inicia la sesión solo si no está activa
if (session_status() === PHP_SESSION_NONE) session_start();

// Conexión a la base de datos
$host = "localhost";
$usuario_db = "root";
$password_db = "";
$base_datos = "inventario";
$puerto = 3307;

$conn = new mysqli($host, $usuario_db, $password_db, $base_datos, $puerto);
$conn->set_charset("utf8mb4");

// Verifica la conexión
if ($conn->connect_error) {
    die("❌ Error de conexión a la base de datos: " . $conn->connect_error);
}

// Zona horaria por si necesitas usar timestamps
date_default_timezone_set('America/Mexico_City');
