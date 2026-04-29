<?php
// ============================================================
//  mod_equipos/etiqueta_equipo.php
//  Genera una etiqueta tipo sticker (5x9 cm) para imprimir
//  con código QR y datos del equipo.
//  Recibe via GET: id (ID del equipo)
// ============================================================

require_once __DIR__ . '/../core/init.php';        // Conexión BD + sesión
require_once __DIR__ . '/../core/auth.php';         // Valida sesión activa
require_once __DIR__ . '/../core/permissions.php';  // Funciones de permisos

// Verificar acceso al módulo de equipos
require_access('equipos');

// Validar que se recibió el ID del equipo
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    die('ID de equipo no válido.');
}

// Obtener datos del equipo y la fecha de asignación desde el historial de ciclos
$stmt = $conn->prepare("
    SELECT
        e.id,
        e.marca,
        e.modelo,
        e.no_serie,
        e.sku,
        e.asignado,
        e.familia,
        -- Buscar la fecha de asignación más reciente en el historial de asignaciones
        (SELECT fecha_asignacion
         FROM historial_asignaciones
         WHERE equipo_id = e.id
         ORDER BY id DESC
         LIMIT 1) AS fecha_asignacion
    FROM equipos e
    WHERE e.id = ?
    LIMIT 1
");
$stmt->bind_param("i", $id);
$stmt->execute();
$equipo = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Si no existe el equipo, mostrar error
if (!$equipo) {
    die('Equipo no encontrado.');
}

// Preparar datos para mostrar
$marca           = htmlspecialchars($equipo['marca']   ?? '');
$modelo          = htmlspecialchars($equipo['modelo']  ?? '');
$no_serie        = htmlspecialchars($equipo['no_serie'] ?? '');
$sku             = htmlspecialchars($equipo['sku']      ?? '');
$asignado        = htmlspecialchars($equipo['asignado'] ?? 'Sin asignar');
$fecha_asig_raw  = $equipo['fecha_asignacion'] ?? '';
// Formatear la fecha a dd/mm/aaaa si existe
$fecha_asignacion = $fecha_asig_raw
    ? date('d/m/Y', strtotime($fecha_asig_raw))
    : 'N/D';

// Ruta del logo de la empresa (relativa al raíz del proyecto)
$logo_path = '/inventario/images/logo.png';

// Texto que codificará el QR — resumen de los datos del equipo
$qr_texto = "SKU:{$equipo['sku']} | Serie:{$equipo['no_serie']} | {$equipo['marca']} {$equipo['modelo']} | Asignado:{$equipo['asignado']}";

// URL del servicio gratuito de QR (no requiere librería instalada)
$qr_url = 'https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=' . urlencode($qr_texto);

$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Etiqueta Equipo — <?= $sku ?></title>
  <style>
    /* ---- Reset básico ---- */
    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
      font-family: Arial, sans-serif;
      background: #f0f0f0;
      display: flex;
      flex-direction: column;
      align-items: center;
      padding: 20px;
    }

    /* ---- Botón imprimir (solo en pantalla, no en impresión) ---- */
    .btn-imprimir {
      margin-bottom: 16px;
      padding: 10px 28px;
      background: #1565c0;
      color: #fff;
      border: none;
      border-radius: 6px;
      font-size: 15px;
      cursor: pointer;
    }
    .btn-imprimir:hover { background: #0d47a1; }

    /* ---- Etiqueta: 9cm x 5cm a 96dpi ≈ 340px x 189px ---- */
    .etiqueta {
      width: 340px;
      height: 189px;
      background: #ffffff;
      border: 2px solid #1565c0;
      border-radius: 8px;
      display: flex;
      flex-direction: row;
      overflow: hidden;
      box-shadow: 0 2px 8px rgba(0,0,0,0.2);
    }

    /* ---- Columna izquierda: logo + QR ---- */
    .col-izq {
      width: 130px;
      background: #1565c0;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 8px;
      gap: 6px;
    }

    .col-izq img.logo {
      width: 90px;
      max-height: 40px;
      object-fit: contain;
      background: #fff;
      border-radius: 4px;
      padding: 3px;
    }

    .col-izq img.qr {
      width: 90px;
      height: 90px;
      border-radius: 4px;
      background: #fff;
    }

    /* ---- Columna derecha: datos del equipo ---- */
    .col-der {
      flex: 1;
      padding: 10px 12px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      gap: 4px;
    }

    /* Nombre del equipo grande arriba */
    .equipo-nombre {
      font-size: 13px;
      font-weight: bold;
      color: #1565c0;
      border-bottom: 1px solid #e0e0e0;
      padding-bottom: 4px;
      margin-bottom: 2px;
    }

    /* Filas de datos */
    .dato {
      display: flex;
      flex-direction: column;
      font-size: 10px;
      line-height: 1.3;
    }
    .dato .label {
      color: #888;
      font-size: 9px;
      text-transform: uppercase;
      letter-spacing: 0.3px;
    }
    .dato .valor {
      color: #222;
      font-weight: bold;
      font-size: 11px;
    }

    /* ---- Reglas de impresión ---- */
    @media print {
      /* Ocultar todo excepto la etiqueta */
      body { background: none; padding: 0; }
      .btn-imprimir { display: none; }

      /* Tamaño real de sticker 9x5 cm */
      .etiqueta {
        width: 9cm;
        height: 5cm;
        box-shadow: none;
        border: 1.5pt solid #1565c0;
        page-break-inside: avoid;
      }

      .equipo-nombre { font-size: 10pt; }
      .dato .label   { font-size: 7pt; }
      .dato .valor   { font-size: 9pt; }
    }
  </style>
</head>
<body>

  <!-- Botón visible solo en pantalla -->
  <button class="btn-imprimir" onclick="window.print()">
    🖨️ Imprimir Etiqueta
  </button>

  <!-- La etiqueta -->
  <div class="etiqueta">

    <!-- Columna izquierda: logo y QR -->
    <div class="col-izq">
      <img class="logo" src="<?= $logo_path ?>" alt="Logo empresa">
      <img class="qr"   src="<?= $qr_url ?>"    alt="Código QR">
    </div>

    <!-- Columna derecha: datos -->
    <div class="col-der">

      <!-- Marca y modelo destacados -->
      <div class="equipo-nombre">
        <?= $marca ?> <?= $modelo ?>
      </div>

      <!-- Número de serie -->
      <div class="dato">
        <span class="label">Serie</span>
        <span class="valor"><?= $no_serie ?></span>
      </div>

      <!-- SKU / código interno -->
      <div class="dato">
        <span class="label">SKU</span>
        <span class="valor"><?= $sku ?></span>
      </div>

      <!-- Empleado asignado -->
      <div class="dato">
        <span class="label">Asignado a</span>
        <span class="valor"><?= $asignado ?></span>
      </div>

      <!-- Fecha de asignación -->
      <div class="dato">
        <span class="label">Fecha asignación</span>
        <span class="valor"><?= $fecha_asignacion ?></span>
      </div>

    </div>
  </div>

</body>
</html>