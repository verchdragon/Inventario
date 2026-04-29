<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'init.php';
include 'auth.php';
require_once 'enviar_correo_activo.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sucursal = $_POST['sucursal_destino'];
    $responsable = $_POST['responsable'];
    $puesto = $_POST['puesto'];
    $tipo = $_POST['tipo_equipo'];
    $folio = $_POST['folio'];
    $ram = $_POST['ram'];
    $disco = $_POST['disco'];
    $procesador = $_POST['procesador'];
    $precio = $_POST['precio'];
    $motivo = $_POST['motivo'];
    $comentarios = $_POST['comentarios'];

    // Guardar en la base de datos
    $stmt = $conn->prepare("INSERT INTO solicitudes_activo 
        (sucursal_destino, responsable, puesto, tipo_equipo, folio, ram, disco, procesador, precio, motivo, comentarios)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssssdds", $sucursal, $responsable, $puesto, $tipo, $folio, $ram, $disco, $procesador, $precio, $motivo, $comentarios);
    $stmt->execute();
    $stmt->close();

    // Enviar correo
    $datos = [
        'sucursal' => $sucursal,
        'nombre_empleado' => $responsable,
        'puesto_empleado' => $puesto,
        'tipo_equipo' => $tipo,
        'folio' => $folio,
        'precio' => $precio,
        'ram' => $ram,
        'disco' => $disco,
        'procesador' => $procesador
    ];
    enviarCorreoSolicitudActivo($datos);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Solicitud Enviada</title>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

<script>
Swal.fire({
  icon: 'success',
  title: 'Solicitud enviada',
  text: 'Se ha enviado correctamente la solicitud de activo fijo.',
  confirmButtonText: 'OK'
}).then(() => {
  window.location.href = 'activo_fijo.php';
});
</script>

</body>
</html>
