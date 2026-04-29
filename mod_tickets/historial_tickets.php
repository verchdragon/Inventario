<?php
session_start(); 
include __DIR__ . "/../core/auth.php";        
include __DIR__ . "/../core/init.php";        
include __DIR__ . "/../core/permissions.php"; 
include __DIR__ . "/../core/_header.php";   

// Variables de control de sesión
$rol = $_SESSION['rol'] ?? '';
$zona_id = $_SESSION['zona_id'] ?? null;
$sucursal_id = $_SESSION['sucursal_id'] ?? null;
$nombre_usuario = $_SESSION['nombre'] ?? '';


// Filtros
$origen       = $_GET['origen']        ?? '';
$prioridad    = $_GET['prioridad']     ?? '';
$estado       = $_GET['estado']        ?? '';
$fecha_inicio = $_GET['fecha_inicio']  ?? '';
$fecha_fin    = $_GET['fecha_fin']     ?? '';
$critico      = $_GET['critico']       ?? '';


// Consulta
$query = "SELECT ts.*, s.nombre AS nombre_sucursal
          FROM tickets_soporte ts
          LEFT JOIN sucursales s ON ts.sucursal_id = s.id
          WHERE 1";

// Admin ve todo
if ($rol === 'supervisor') {
    $zona_id = intval($zona_id);
    $query .= " AND (s.zona_id = $zona_id OR ts.nombre_reporta = '$nombre_usuario')";
} elseif ($rol === 'usuario') {
    $sucursal_id = intval($sucursal_id);
    $query .= " AND ts.sucursal_id = $sucursal_id";
}


if ($origen)       $query .= " AND ts.origen = '$origen'";
if ($prioridad)    $query .= " AND ts.prioridad = '$prioridad'";
if ($estado)       $query .= " AND ts.estado = '$estado'";
if ($fecha_inicio) $query .= " AND DATE(ts.fecha_reporte) >= '$fecha_inicio'";
if ($fecha_fin)    $query .= " AND DATE(ts.fecha_reporte) <= '$fecha_fin'";
if ($critico == '1') {
    $fecha_limite = date('Y-m-d H:i:s', strtotime('-48 hours'));
    $query .= " AND ts.estado = 'Abierto' AND ts.fecha_reporte <= '$fecha_limite'";
}


$query .= " ORDER BY ts.fecha_reporte DESC, CAST(SUBSTRING_INDEX(ts.folio, '-', -1) AS UNSIGNED) DESC";
$tickets = $conn->query($query);

// ⚠️ Tickets críticos
$hayTicketsCriticos = false;
$tickets_analisis = $conn->query($query);
while ($t = $tickets_analisis->fetch_assoc()) {
    $fechaReporte = new DateTime($t['fecha_reporte']);
    $ahora = new DateTime();
    $diff = $fechaReporte->diff($ahora);
    $horas = ($diff->days * 24) + $diff->h;
    if ($t['estado'] === 'Abierto' && $horas >= 48) {
        $hayTicketsCriticos = true;
        break;
    }
}
?>

<section class="content">
  <div class="container-fluid pt-3">

    <?php if ($hayTicketsCriticos): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      ⚠️ Hay tickets abiertos con más de <strong>48 horas</strong> sin ser cerrados. Revisa el historial inmediatamente.
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    </div>
    <?php endif; ?>

    <?php if (isset($_GET['cerrado'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      ✅ Ticket cerrado correctamente.
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    </div>
    <?php endif; ?>

<h3 class="text-primary mb-3">Historial de Tickets</h3>

<!-- FILTROS -->
<form class="row g-2 mb-3" method="GET">
  <div class="col-md-2">
    <input type="text" name="origen" class="form-control" placeholder="Origen" value="<?= htmlspecialchars($origen) ?>">
  </div>
  <div class="col-md-2">
    <input type="text" name="prioridad" class="form-control" placeholder="Prioridad" value="<?= htmlspecialchars($prioridad) ?>">
  </div>
  <div class="col-md-2">
    <input type="text" name="estado" class="form-control" placeholder="Estado" value="<?= htmlspecialchars($estado) ?>">
  </div>
  <div class="col-md-2">
    <input type="date" name="fecha_inicio" class="form-control" value="<?= htmlspecialchars($fecha_inicio) ?>">
  </div>
  <div class="col-md-2">
    <input type="date" name="fecha_fin" class="form-control" value="<?= htmlspecialchars($fecha_fin) ?>">
  </div>
  <div class="col-md-2 d-grid">
    <button type="submit" class="btn btn-primary">Filtrar</button>
  </div>
</form>

<!-- BOTONES RÁPIDOS -->
<div class="mb-3 d-flex flex-wrap gap-2">
  <a href="?fecha_inicio=<?= date('Y-m-d', strtotime('monday this week')) ?>&fecha_fin=<?= date('Y-m-d') ?>" class="btn btn-outline-secondary btn-sm">Esta Semana</a>
  <a href="?fecha_inicio=<?= date('Y-m-01') ?>&fecha_fin=<?= date('Y-m-d') ?>" class="btn btn-outline-secondary btn-sm">Este Mes</a>
  <a href="?fecha_inicio=<?= date('Y-01-01') ?>&fecha_fin=<?= date('Y-m-d') ?>" class="btn btn-outline-secondary btn-sm">Este Año</a>
  <a href="historial_tickets.php" class="btn btn-outline-secondary btn-sm">Limpiar Fechas</a>
  <a href="?estado=Abierto&critico=1" class="btn btn-danger btn-sm">+48 Horas</a>
  
</div>

<!-- CONTADORES -->
<?php
// Recuento por estado
$total_tickets = 0;
$abiertos = 0;
$cerrados = 0;
$tickets_contar = $conn->query($query);
while ($t = $tickets_contar->fetch_assoc()) {
  $total_tickets++;
  if ($t['estado'] === 'Abierto') $abiertos++;
  if ($t['estado'] === 'Cerrado') $cerrados++;
}
?>
<?php
// Recuento por estado + críticos
$total_tickets = 0;
$abiertos = 0;
$cerrados = 0;
$criticos = 0;
$ahora = new DateTime();

$tickets_contar = $conn->query($query);
while ($t = $tickets_contar->fetch_assoc()) {
  $total_tickets++;
  if ($t['estado'] === 'Abierto') {
    $abiertos++;
    $fechaReporte = new DateTime($t['fecha_reporte']);
    $diff = $fechaReporte->diff($ahora);
    $horas = ($diff->days * 24) + $diff->h;
    if ($horas >= 48) $criticos++;
  }
  if ($t['estado'] === 'Cerrado') $cerrados++;
}
?>

<div class="mb-3 fw-bold">
  Total: <?= $total_tickets ?> &nbsp;&nbsp;
  <span class="text-primary">Abiertos:</span> <?= $abiertos ?> &nbsp;&nbsp;
  <span class="text-success">Cerrados:</span> <?= $cerrados ?> &nbsp;&nbsp;
  <span class="text-danger">Críticos:</span> <?= $criticos ?> 🔥
</div>



    <table id="tablaTickets" class="table table-bordered table-hover table-striped">
	
	
      <thead class="table-dark text-center">
	  
        <tr>
          <th>Folio</th>
          <th>Origen</th>
          <th>Sucursal</th>
          <th>Reportado Por</th>
          <th>Tipo de Problema</th>
          <th>Prioridad</th>
          <th>Estado</th>
          <th>Fecha</th>
          <th>Acción</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $tickets->fetch_assoc()): ?>
          <?php
            $fechaReporte = new DateTime($row['fecha_reporte']);
            $ahora = new DateTime();
            $diferencia = $fechaReporte->diff($ahora);
            $horas = ($diferencia->days * 24) + $diferencia->h;
            $ticketCritico = ($row['estado'] === 'Abierto' && $horas >= 48);
          ?>
          <tr<?= $ticketCritico ? ' class="table-danger"' : '' ?>>
            <td><?= $row['folio'] ?></td>
            <td><?= $row['origen'] ?></td>
            <td><?= $row['origen'] === 'Sucursal' ? $row['nombre_sucursal'] : 'Corporativo' ?></td>
            <td><?= $row['nombre_reporta'] ?></td>
            <td><?= $row['tipo_problema'] ?></td>
            <td><?= $row['prioridad'] ?></td>
            <td>
              <?php if ($row['estado'] == 'Abierto'): ?>
                <span class="badge bg-warning text-dark">Abierto<?= $ticketCritico ? ' 🔥 +48h' : '' ?></span>
              <?php else: ?>
                <span class="badge bg-success">Cerrado</span>
              <?php endif; ?>
            </td>
            <td data-order="<?= $row['fecha_reporte'] ?>">
              <?= date("d/m/Y H:i", strtotime($row['fecha_reporte'])) ?>
            </td>
            <td>
              <button class="btn btn-sm btn-info" onclick="verDetalle(<?= $row['id'] ?>)">
                <i class="fas fa-eye"></i> Ver
              </button>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</section>

<!-- MODAL DETALLE -->
<div class="modal fade" id="modalDetalleTicket" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <form method="POST" id="formDetalleTicket" action="cerrar_ticket.php" onsubmit="return confirmarCierre(event)">
      <div class="modal-content">
        <div class="modal-header bg-info text-white">
          <h5 class="modal-title">Detalle del Ticket</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body" id="detalleContenido"></div>
        <div class="modal-footer" id="botonCerrarFooter">
  <?php if (in_array($_SESSION['rol'], ['admin', 'super_admin'])): ?>
    <button type="submit" class="btn btn-success">Cerrar Ticket</button>
  <?php endif; ?>
</div>


      </div>
    </form>
  </div>
</div>

<!-- SCRIPTS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>

<script>
$(document).ready(function() {
  const tabla = $('#tablaTickets').DataTable({
    pageLength: 15,
    order: [[7, "desc"]],
    dom: 'Bfrtip',
    buttons: [
      {
        text: '📊 Estadísticas Reportes',
        className: 'btn btn-info',
        action: function () {
          window.location.href = 'estadisticas_tickets.php'; // Cambia el nombre si tu archivo se llama diferente
        }
      },
      {
        extend: 'excelHtml5',
        text: 'Exportar a Excel',
        className: 'btn btn-success'
      },
      {
        extend: 'print',
        text: 'Imprimir',
        className: 'btn btn-secondary'
      }
    ],
    language: {
      lengthMenu: "Mostrar _MENU_ registros por página",
      zeroRecords: "No se encontraron resultados",
      info: "Mostrando _START_ a _END_ de _TOTAL_ tickets",
      infoEmpty: "No hay registros disponibles",
      infoFiltered: "(filtrado de _MAX_ registros totales)",
      search: "Buscar:",
      paginate: {
        next: "Siguiente",
        previous: "Anterior"
      },
      buttons: {
        excel: "Exportar Excel",
        print: "Imprimir"
      }
    }
  });
});


function verDetalle(id) {
  fetch("ver_ticket.php", {
    method: "POST",
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: "id=" + id
  })
  .then(res => res.text())
  .then(html => {
    document.getElementById("detalleContenido").innerHTML = html;
    const estado = document.getElementById("estado_ticket").value;
    document.getElementById("botonCerrarFooter").style.display = (estado === "Cerrado") ? "none" : "block";
    new bootstrap.Modal(document.getElementById("modalDetalleTicket")).show();
  });
}

function confirmarCierre(event) {
  event.preventDefault();

  const id_ticket = document.getElementById("id_ticket")?.value;
  const comentario = document.getElementById("comentario_cierre")?.value;

  if (!id_ticket || !comentario) {
    Swal.fire("Aviso", "Debes escribir un comentario de cierre.", "info");
    return;
  }

  Swal.fire({
    title: '¿Estás seguro?',
    text: "Esta acción cerrará el ticket definitivamente.",
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Sí, cerrar',
    cancelButtonText: 'Cancelar'
  }).then((result) => {
    if (result.isConfirmed) {
      fetch("cerrar_ticket.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: `id_ticket=${encodeURIComponent(id_ticket)}&comentario_cierre=${encodeURIComponent(comentario)}`
      })
      .then(res => res.json())
      .then(data => {
        if (data.exito) {
          Swal.fire("Éxito", data.mensaje, "success").then(() => location.reload());
        } else {
          Swal.fire("Error", data.error || "No se pudo cerrar el ticket.", "error");
        }
      })
      .catch(() => Swal.fire("Error", "Error en la solicitud.", "error"));
    }
  });
}

</script>

<?php $conn->close(); ?>
