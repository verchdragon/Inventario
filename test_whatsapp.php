<?php
// Generar folio consecutivo ficticio
$prefijo = "SOL";
$numero = 1001; // puedes cambiar esto por una consulta dinámica si quieres más adelante
$folio = $prefijo . "-" . str_pad($numero, 6, "0", STR_PAD_LEFT);

// Variables de ejemplo
$sucursal = "Apodaca";
$tipo = "Disco Duro";
$marca = "Seagate";
$modelo = "ST1000DM010";
$detalle = "Falla en lectura";

// Generar mensaje con emoticones
$mensaje = "🛠️ *Nueva Solicitud de Refacción*\n"
         . "📄 *Folio:* $folio\n"
         . "🏢 *Sucursal:* $sucursal\n"
         . "📦 *Tipo:* $tipo\n"
         . "🏷️ *Marca:* $marca\n"
         . "📘 *Modelo:* $modelo\n"
         . "📝 *Detalle:* $detalle";

// URL de WhatsApp con mensaje formateado
$telefono = "5218115215811"; // debe ser sin el "+" inicial
$url_whatsapp = "https://wa.me/$telefono?text=" . urlencode($mensaje);
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Prueba de WhatsApp</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <div class="container mt-5">
    <div class="card shadow-sm">
      <div class="card-header bg-primary text-white">
        <h4 class="mb-0">Enviar Solicitud de Refacción</h4>
      </div>
      <div class="card-body">
        <div class="mb-3">
          <label class="form-label fw-bold">Folio generado</label>
          <input type="text" class="form-control" value="<?= $folio ?>" readonly>
        </div>
        <div class="mb-3">
          <label class="form-label fw-bold">Mensaje a enviar</label>
          <textarea class="form-control" rows="7" readonly><?= $mensaje ?></textarea>
        </div>
        <a href="<?= $url_whatsapp ?>" target="_blank" class="btn btn-success w-100">
          <i class="fab fa-whatsapp"></i> Enviar por WhatsApp
        </a>
      </div>
    </div>
  </div>
</body>
</html>
