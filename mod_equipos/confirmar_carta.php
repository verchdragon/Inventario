<?php
// ============================================================
//  mod_equipos/confirmar_carta.php
//  Muestra confirmación después de generar la carta responsiva
//  y registra la asignación en el log de movimientos.
// ============================================================
session_start();
require_once __DIR__ . "/../core/auth.php";
require_once __DIR__ . "/../core/init.php";
require_once __DIR__ . "/../core/permissions.php";
require_once __DIR__ . "/../core/registrar_log.php"; // Para registrar en log

if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['admin','super_admin'])) {
    header("Location: /inventario/inicio_usuario.php");
    exit;
}

require_once __DIR__ . "/../core/_header.php";

$carta_id = isset($_GET['carta_id']) ? (int)$_GET['carta_id'] : 0;
if ($carta_id <= 0) { die('Carta no especificada.'); }

// Obtener datos de la carta y el equipo
$stmt = $conn->prepare("
    SELECT cr.id, cr.nombre, cr.puesto, cr.tipo, cr.ruta_pdf, cr.fecha_creacion,
           e.id AS equipo_id, e.sku, e.familia, e.marca, e.modelo, e.no_serie
    FROM cartas_responsivas cr
    LEFT JOIN equipos e ON e.id = cr.id_equipo
    WHERE cr.id = ? LIMIT 1
");
$stmt->bind_param('i', $carta_id);
$stmt->execute();
$info = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$info) { die('No se encontró la carta.'); }

// Registrar la asignación en el log (solo si no se ha registrado ya)
$usuario_log = $_SESSION['usuario'] ?? 'sistema';
$descripcion = "Asignación de {$info['familia']} {$info['marca']} {$info['modelo']} a {$info['nombre']} ({$info['puesto']})";
registrar_log($conn, $usuario_log, 'ASIGNACION', (int)$info['equipo_id'], $descripcion);

$ruta_pdf = $info['ruta_pdf'];
?>

<section class="content">
  <div class="container-fluid pt-4">
    <div class="card shadow-sm">
      <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="fas fa-check-circle"></i> Carta generada correctamente</h5>
      </div>
      <div class="card-body">
        <p class="mb-3">
          Se generó la carta responsiva para
          <strong><?= htmlspecialchars($info['nombre']) ?></strong>
          (puesto: <?= htmlspecialchars($info['puesto']) ?>).
        </p>
        <ul class="list-group mb-3">
          <li class="list-group-item">
            <strong>Equipo:</strong>
            <?= htmlspecialchars($info['familia'] . ' ' . $info['marca'] . ' ' . $info['modelo']) ?>
          </li>
          <li class="list-group-item">
            <strong>SKU / N/S:</strong>
            <?= htmlspecialchars(($info['sku'] ?? '-') . ' / ' . ($info['no_serie'] ?? '-')) ?>
          </li>
          <li class="list-group-item">
            <strong>Fecha:</strong>
            <?= date('d/m/Y', strtotime($info['fecha_creacion'])) ?>
          </li>
        </ul>

        <div class="d-flex gap-2 flex-wrap">
          <?php if (!empty($ruta_pdf) && file_exists(__DIR__ . '/../' . $ruta_pdf)): ?>
            <a href="/inventario/<?= htmlspecialchars($ruta_pdf) ?>" target="_blank" class="btn btn-success">
              <i class="fas fa-file-pdf"></i> Descargar / Ver PDF
            </a>
          <?php else: ?>
            <span class="btn btn-secondary disabled">
              <i class="fas fa-file-pdf"></i> PDF no disponible
            </span>
          <?php endif; ?>

          <a href="/inventario/mod_equipos/equipos.php" class="btn btn-primary">
            <i class="fas fa-check"></i> Ir a Equipos
          </a>
        </div>

        <hr>
        <small class="text-muted">
          El archivo queda guardado en el servidor y visible en <strong>Equipos</strong> y
          <strong>Listar Cartas</strong>. Si requieres la versión firmada, descárgala, fírmala
          y súbela desde el detalle del equipo.
        </small>
      </div>
    </div>
  </div>
</section>

<?php
require_once __DIR__ . "/../core/_footer.php";
$conn->close();
?>