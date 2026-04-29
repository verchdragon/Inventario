<?php
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function enviarCorreoSolicitudActivo($datos) {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.zoho.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'sistemas@grupoprestar.mx';
        $mail->Password = 'fsP9gMtQxry2'; // Cambia esto por tu app password real
        $mail->SMTPSecure = 'ssl';
        $mail->Port = 465;

        // Configuración del correo
        $mail->CharSet = 'UTF-8';
        $mail->setFrom('sistemas@grupoprestar.mx', 'Sistema de Inventario');
        $mail->addAddress('sistemas@grupoprestar.mx'); // ✅ destinataria real

        // Asunto
        $mail->Subject = 'Solicitud de Activo Fijo para ' . $datos['nombre_empleado'];

        // Cuerpo HTML
        $mail->isHTML(true);
        $mail->Body = "
        <p>Buen día Nancy,</p>

        <p>Solicitando tu autorización para pasar un equipo que está en la sucursal <strong>{$datos['sucursal']}</strong> a Activo Fijo.</p>

        <p>El equipo será utilizado por <strong>{$datos['nombre_empleado']}</strong>, <em>{$datos['puesto_empleado']}</em>, ya que se le solicitó un equipo para su operación. Se trata de un equipo adecuado para el trabajo operativo.</p>

        <p><strong>Datos del equipo:</strong></p>

        <table border='1' cellpadding='8' cellspacing='0' style='border-collapse: collapse; font-family: Arial, sans-serif; font-size: 14px;'>
          <tr style='background-color: #f2f2f2;'>
            <th>Tipo</th>
            <th>Folio</th>
            <th>Precio</th>
            <th>RAM</th>
            <th>Disco</th>
            <th>Procesador</th>
          </tr>
          <tr>
            <td>{$datos['tipo_equipo']}</td>
            <td>{$datos['folio']}</td>
            <td>$ {$datos['precio']}</td>
            <td>{$datos['ram']}</td>
            <td>{$datos['disco']}</td>
            <td>{$datos['procesador']}</td>
          </tr>
        </table>

        <p>Quedo pendiente de tus comentarios.</p>

        <p>Saludos,<br><strong>Sistema de Inventario</strong></p>
        ";

        $mail->send();
        return true;

    } catch (Exception $e) {
        // No usar echo porque puede romper la vista
        error_log("Error al enviar correo: " . $mail->ErrorInfo);
        return false;
    }
}
?>
