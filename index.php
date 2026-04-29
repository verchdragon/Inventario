<?php

include __DIR__ . "/core/auth.php";        // valida sesión
include __DIR__ . "/core/permissions.php"; // carga permisos
include __DIR__ . "/core/init.php";        // conexión BD
include __DIR__ . "/core/_header.php";   




if (!in_array($_SESSION['rol'], ['admin', 'super_admin'])) {
   
    exit;
}


function getCount($conn, $query) {
    $result = $conn->query($query);
    if ($result && $row = $result->fetch_assoc()) {
        return isset($row['total']) ? (int)$row['total'] : 0;
    }
    return 0;
}

$solicitudes         = getCount($conn, "SELECT COUNT(*) AS total FROM solicitudes_refaccion WHERE estatus = 'Solicitado'");
$entregas_pendientes = getCount($conn, "SELECT COUNT(*) AS total FROM solicitudes_refaccion WHERE estatus = 'Entregado'");
$equipos_activos     = getCount($conn, "SELECT COUNT(*) AS total FROM equipos WHERE eliminado = 0");
$equipos_baja        = getCount($conn, "SELECT COUNT(*) AS total FROM equipos WHERE eliminado = 1");
$tickets_abiertos    = getCount($conn, "SELECT COUNT(*) AS total FROM tickets_soporte WHERE estado = 'Abierto'");
$tickets_cerrados    = getCount($conn, "SELECT COUNT(*) AS total FROM tickets_soporte WHERE estado = 'Cerrado'");
$tickets_totales     = getCount($conn, "SELECT COUNT(*) AS total FROM tickets_soporte");
$tickets_criticos = 0;
$resultCriticos = $conn->query("SELECT fecha_reporte FROM tickets_soporte WHERE estado = 'Abierto'");
$ahora = new DateTime();

while ($row = $resultCriticos->fetch_assoc()) {
    $fecha = new DateTime($row['fecha_reporte']);
    $horas = ($fecha->diff($ahora)->days * 24) + $fecha->diff($ahora)->h;
    if ($horas >= 48) {
        $tickets_criticos++;
    }
}

$conectividad_total  = getCount($conn, "SELECT COUNT(*) AS total FROM conectividad");

$sucursal_top = $conn->query("
  SELECT s.nombre AS sucursal, COUNT(*) AS total
  FROM tickets_soporte ts
  LEFT JOIN sucursales s ON ts.sucursal_id = s.id
  GROUP BY s.nombre
  ORDER BY total DESC
  LIMIT 1
")->fetch_assoc();

$solicitudes_alerta = getCount($conn, "SELECT COUNT(*) AS total FROM usuarios WHERE solicitud_cambio = 1");

$grafica = $conn->query("
  SELECT s.nombre AS sucursal, 
         SUM(CASE WHEN ts.estado = 'Abierto' THEN 1 ELSE 0 END) AS abiertos,
         SUM(CASE WHEN ts.estado = 'Cerrado' THEN 1 ELSE 0 END) AS cerrados
  FROM tickets_soporte ts
  LEFT JOIN sucursales s ON ts.sucursal_id = s.id
  GROUP BY s.nombre
");

$labels = [];
$abiertos = [];
$cerrados = [];

while ($row = $grafica->fetch_assoc()) {
    $labels[] = $row['sucursal'] ?? 'Sin Sucursal';
    $abiertos[] = (int)$row['abiertos'];
    $cerrados[] = (int)$row['cerrados'];
}

function renderCard($id, $color, $icon, $cantidad, $texto, $link, $link_text) {
    echo <<<HTML
    <div class="col-6 col-md-3 mb-3">

        <div class="small-box bg-$color">
            <div class="inner"><h3 id="$id">$cantidad</h3><p>$texto</p></div>
            <div class="icon"><i class="fas $icon"></i></div>
            <a href="$link" class="small-box-footer">$link_text <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
    HTML;
}



?>

<h2 class="text-primary mb-4">Panel Principal</h2>

<!-- CALENDARIO DE CITAS -->
<div class="card mb-4">
  <div class="card-header bg-dark text-white"><h5>📅 Citas Programadas</h5></div>
  <div class="card-body">
    <div id="calendar"></div>
  </div>
</div>

<?php if ($solicitudes_alerta > 0): ?>
  <div class="alert alert-warning d-flex justify-content-between align-items-center" role="alert" style="border:1px solid #f1c40f;">
    <div>
      ⚠️ Hay <?= $solicitudes_alerta ?> solicitud(es) de cambio de contrase?a pendientes.
      <a href="/inventario/mod_admin/solicitudes.php" class="btn btn-sm btn-outline-dark ms-3">Revisar</a>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar" style="filter: brightness(0) invert(1);"></button>
  </div>
<?php endif; ?>


<div class="row">
  <!-- Refacciones -->
  <div class="col-md-6">
    <div class="card mb-4">
      <div class="card-header bg-info text-white"><h4>Refacciones</h4></div>
      <div class="card-body">
        <div class="row">
          <?php
            renderCard("solicitudes", "info", "fa-tools", $solicitudes, "Registros Pendientes", "registrar_entrega.php", "Ir a Registros");
            renderCard("entregas_pendientes", "warning", "fa-truck-loading", $entregas_pendientes, "Entregas sin Instalar", "registrar_instalacion.php", "Registrar Instalación");
          ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Equipos -->
  <div class="col-md-6">
    <div class="card mb-4">
      <div class="card-header bg-success text-white"><h4>Equipos</h4></div>
      <div class="card-body">
        <div class="row">
          <?php
            renderCard("equipos_activos", "success", "fa-laptop-code", $equipos_activos, "Equipos Activos", "equipos.php", "Ver Equipos");
            renderCard("equipos_baja", "danger", "fa-trash-alt", $equipos_baja, "Equipos en Baja", "bajas.php", "Ver Bajas");
          ?>
        </div>
      </div>
    </div>
  </div>
</div>



<!-- Sección Tickets -->
<div class="card mb-4">
  <div class="card-header bg-warning text-white"><h4>Soporte Técnico</h4></div>
  <div class="card-body">
    <div class="row">
      <?php
        renderCard("tickets_abiertos", "warning", "fa-exclamation-circle", $tickets_abiertos, "Tickets Abiertos", "/inventario/mod_tickets/historial_tickets.php", "Ver Tickets");
        renderCard("tickets_cerrados", "success", "fa-check-circle", $tickets_cerrados, "Tickets Cerrados", "/inventario/mod_tickets/historial_tickets.php?estado=Cerrado", "Ver Tickets");
        renderCard("tickets_totales", "primary", "fa-ticket-alt", $tickets_totales, "Total de Tickets", "/inventario/mod_tickets/historial_tickets.php", "Ver Historial");
		renderCard("tickets_criticos", "danger", "fa-fire", $tickets_criticos, "Tickets Críticos (+48h)", "/inventario/mod_tickets/historial_tickets.php?estado=Abierto&critico=1", "Ver Críticos");

      ?>
    </div>
  </div>
</div>

<!-- Sección Conectividad -->
<div class="card mb-4">
  <div class="card-header bg-primary text-white"><h4>Conectividad</h4></div>
  <div class="card-body">
    <div class="row">
      <?php
        renderCard("conectividad_total", "primary", "fa-network-wired", $conectividad_total, "Líneas Registradas", "conectividad.php", "Ver Conectividad");
      ?>
    </div>
  </div>
</div>

<?php if ($sucursal_top): ?>
  <div class="alert alert-info">
    🏆 Sucursal con más reportes: <strong><?= $sucursal_top['sucursal'] ?? 'Sin Nombre' ?></strong>
    con <strong><?= $sucursal_top['total'] ?></strong> tickets registrados.
  </div>
<?php endif; ?>

<!-- Gráfica -->
<div class="card">
  <div class="card-header bg-gradient-primary text-white"><h5 class="mb-0">Reporte de Tickets por Sucursal</h5></div>
  <div class="card-body">
    <canvas id="graficaTickets" height="100"></canvas>
  </div>
</div>



<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('graficaTickets').getContext('2d');
const chart = new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($labels) ?>,
        datasets: [
            {
                label: 'Abiertos',
                data: <?= json_encode($abiertos) ?>,
                backgroundColor: '#f39c12'
            },
            {
                label: 'Cerrados',
                data: <?= json_encode($cerrados) ?>,
                backgroundColor: '#28a745'
            }
        ]
    },
    options: {
        responsive: true,
        plugins: {
            title: {
                display: true,
                text: 'Tickets por Sucursal'
            }
        },
        scales: {
            y: { beginAtZero: true }
        }
    }
});
</script>

<!-- SCRIPT FULLCALENDAR -->
<link href='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.css' rel='stylesheet' />
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.js'></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var calendarEl = document.getElementById('calendar');
  var calendar = new FullCalendar.Calendar(calendarEl, {
    initialView: 'dayGridMonth',
    locale: 'es',
    selectable: true,
    events: 'cargar_visitas.php',
    dateClick: function(info) {
      const fecha = info.dateStr;
      window.location.href = 'formulario_cita.php?fecha=' + fecha;
    },
    eventClick: function(info) {
      const id = info.event.id;
      window.location.href = 'editar_cita.php?id=' + id;
    }
  });
  calendar.render();
});
</script>

<?php include __DIR__ . "/core/_footer.php"; ?>
<?php $conn->close(); ?>
