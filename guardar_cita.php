<?php
include 'init.php';

$fecha = $_POST['fecha'];
$hora = $_POST['hora'];
$sucursal_id = $_POST['sucursal_id'];
$motivo = $_POST['motivo'];
$estado = $_POST['estado'];
$observaciones = $_POST['observaciones'];

$correo = '';
$res = $conn->query("SELECT correo FROM sucursales WHERE id = $sucursal_id LIMIT 1");
if ($res && $res->num_rows > 0) {
    $correo = $res->fetch_assoc()['correo'];
}

$conn->query("INSERT INTO citas (fecha, hora, sucursal_id, motivo, estado, observaciones) VALUES ('$fecha', '$hora', $sucursal_id, '$motivo', '$estado', '$observaciones')");

if (!empty($correo)) {
    $asunto = "📅 Nueva visita programada";
    $mensaje = "
        Se ha programado una visita para el día $fecha a las $hora.<br>
        Motivo: $motivo<br>
        Estado: $estado<br><br>
        Observaciones:<br>$observaciones
    ";
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8\r\n";
    $headers .= "From: sistema@inventario.com\r\n";

    mail($correo, $asunto, $mensaje, $headers);
}

echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
<script>
Swal.fire({
  icon: 'success',
  title: 'Cita guardada',
  text: 'Se ha agendado correctamente.',
  confirmButtonText: 'Aceptar'
}).then(() => {
  window.location.href = 'index.php';
});
</script>";
?>