<?php
session_start();
require_once __DIR__ . '/../core/init.php';
require_once __DIR__ . '/../core/auth.php';

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['id'])) {
    $id = intval($_POST['id']);

    $sql = "SELECT ts.*, s.nombre AS nombre_sucursal 
            FROM tickets_soporte ts
            LEFT JOIN sucursales s ON ts.sucursal_id = s.id
            WHERE ts.id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $ticket = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$ticket) {
        echo "<div class='alert alert-danger'>❌ Ticket no encontrado.</div>";
        exit;
    }
} else {
    echo "<div class='alert alert-warning'>Solicitud inválida.</div>";
    exit;
}
?>

<!-- 🔹 Campo oculto requerido -->
<input type="hidden" name="id_ticket" id="id_ticket" value="<?= htmlspecialchars($ticket['id']) ?>">
<input type="hidden" id="estado_ticket" value="<?= htmlspecialchars($ticket['estado']) ?>">

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <div class="row mb-3">
      <div class="col-md-6">
        <h5 class="text-info fw-bold mb-3">📄 Detalle general</h5>
        <p><strong>Folio:</strong> <span class="text-dark"><?= htmlspecialchars($ticket['folio']) ?></span></p>
        <p><strong>Fecha de reporte:</strong> <?= date("d/m/Y H:i", strtotime($ticket['fecha_reporte'])) ?></p>
        <p><strong>Origen:</strong> <?= htmlspecialchars($ticket['origen']) ?></p>
        <p><strong>Sucursal:</strong> <?= $ticket['origen'] === 'Sucursal' ? htmlspecialchars($ticket['nombre_sucursal']) : 'Corporativo' ?></p>
        <p><strong>Reportado por:</strong> <?= htmlspecialchars($ticket['nombre_reporta']) ?></p>
      </div>

      <div class="col-md-6">
        <h5 class="text-info fw-bold mb-3">⚙️ Información técnica</h5>
        <p><strong>Tipo de problema:</strong> <?= htmlspecialchars($ticket['tipo_problema']) ?></p>
        <p><strong>Prioridad:</strong> 
          <span class="badge bg-<?= 
            $ticket['prioridad'] === 'Alta' ? 'danger' : 
            ($ticket['prioridad'] === 'Media' ? 'warning text-dark' : 'success') 
          ?>">
            <?= htmlspecialchars($ticket['prioridad']) ?>
          </span>
        </p>
        <p><strong>Medio de contacto:</strong> <?= htmlspecialchars($ticket['medio_contacto']) ?></p>
        <p><strong>Número de incidente:</strong> <?= $ticket['numero_incidente'] ?: 'N/A' ?></p>
        <p><strong>Estado:</strong> 
          <span class="badge bg-<?= $ticket['estado'] === 'Cerrado' ? 'success' : 'warning text-dark' ?>">
            <?= htmlspecialchars($ticket['estado']) ?>
          </span>
        </p>
      </div>
    </div>

    <hr>

    <div class="mb-3">
      <h5 class="text-info fw-bold">📝 Descripción del problema</h5>
      <p class="border-start border-3 ps-3"><?= nl2br(htmlspecialchars($ticket['descripcion'])) ?></p>
    </div>

    <?php if (!empty($ticket['comentario_cierre'])): ?>
      <div class="mb-3">
        <h5 class="text-success fw-bold">✅ Comentario de cierre</h5>
        <p class="border-start border-3 border-success ps-3"><?= nl2br(htmlspecialchars($ticket['comentario_cierre'])) ?></p>
      </div>
    <?php endif; ?>

    <?php
      $ruta = !empty($ticket['imagen']) ? '/inventario/' . ltrim($ticket['imagen'], '/') : '/inventario/uploads/default_ticket.jpg';
    ?>
    <div class="text-center mt-4">
      <h5 class="text-info fw-bold">📸 Imagen del reporte</h5>
      <img src="<?= $ruta ?>" 
           class="img-thumbnail shadow-sm mt-2" 
           style="max-width:300px;cursor:pointer;border:2px solid #ccc;border-radius:8px"
           onclick="ampliarImagen('<?= $ruta ?>')" 
           alt="Evidencia del ticket">
    </div>

    <?php if ($ticket['estado'] === 'Abierto' && in_array($_SESSION['rol'], ['admin', 'super_admin'])): ?>
      <hr>
      <div class="mt-3">
        <label class="form-label"><strong>Comentario de cierre:</strong></label>
        <textarea name="comentario_cierre" id="comentario_cierre" class="form-control" rows="3" placeholder="Describe la acción o solución aplicada..." required></textarea>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- 🔹 Modal para ampliar imagen -->
<script>
function ampliarImagen(src) {
  const modalHTML = `
    <div class="modal fade" id="modalImagen" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content bg-dark text-center">
          <div class="modal-body p-0">
            <img src="${src}" alt="Evidencia" style="max-width:100%; max-height:90vh;">
          </div>
          <div class="modal-footer border-0 justify-content-center">
            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cerrar</button>
          </div>
        </div>
      </div>
    </div>`;
  const tempDiv = document.createElement('div');
  tempDiv.innerHTML = modalHTML;
  document.body.appendChild(tempDiv);
  new bootstrap.Modal(document.getElementById('modalImagen')).show();
}
</script>

<style>
.card-body p { margin-bottom: .3rem; }
h5.text-info { border-bottom: 2px solid #0dcaf0; padding-bottom: .3rem; }
.border-start { background-color: #f9f9f9; border-radius: 4px; }
</style>
