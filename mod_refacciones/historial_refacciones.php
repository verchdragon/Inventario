<?php
session_start(); 
include __DIR__ . "/../core/auth.php";        
include __DIR__ . "/../core/init.php";        
include __DIR__ . "/../core/permissions.php"; 
include __DIR__ . "/../core/_header.php";   

// Conexión a la base de datos
$conn = new mysqli("localhost", "root", "", "inventario", 3307);
if ($conn->connect_error) die("Conexión fallida: " . $conn->connect_error);

// Obtener todas las solicitudes
$sql = "
SELECT 
  s.*,
  i.lugar_instalacion 
FROM solicitudes_refaccion s
LEFT JOIN entregas_refaccion e ON s.id = e.solicitud_id
LEFT JOIN instalaciones_refaccion i ON e.id = i.entrega_id
ORDER BY s.fecha_solicitud DESC
";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Historial de Refacciones</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <!-- DataTables -->
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">


<div class="px-3">

    <h3 class="mb-4">Historial de Refacciones</h3>
    <div class="table-responsive">
      <table class="table table-bordered table-striped" id="tablaHistorial">
        <thead class="table-dark text-center">
          <tr>
            <th>#</th>
            <th>Sucursal</th>
            <th>Tipo</th>
            <th>Marca</th>
            <th>Modelo</th>
            <th>Detalle</th>
            <th>Fecha Solicitud</th>
            <th>Estatus</th>
            <th>Instalado En</th>
          </tr>
        </thead>
        <tbody>
          <?php $i = 1; while($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?= $i++ ?></td>
            <td><?= htmlspecialchars($row['sucursal']) ?></td>
            <td><?= htmlspecialchars($row['tipo']) ?></td>
            <td><?= htmlspecialchars($row['marca']) ?></td>
            <td><?= htmlspecialchars($row['modelo']) ?></td>
            <td><?= htmlspecialchars($row['detalle']) ?></td>
            <td><?= htmlspecialchars($row['fecha_solicitud']) ?></td>
            <td class="text-center">
              <?php if ($row['estatus'] == 'Solicitado'): ?>
                <span class="badge bg-warning">Solicitado</span>
              <?php elseif ($row['estatus'] == 'Entregado'): ?>
                <span class="badge bg-info">Entregado</span>
              <?php elseif ($row['estatus'] == 'Instalado'): ?>
                <span class="badge bg-success">Instalado</span>
              <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($row['lugar_instalacion'] ?? '-') ?></td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</div>

<!-- JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document).ready(function () {
  $('#tablaHistorial').DataTable({
    pageLength: 15,
    lengthMenu: [5, 10, 15, 25, 50, 100],
    language: {
      search: "Buscar:",
      lengthMenu: "Mostrar _MENU_ registros",
      zeroRecords: "No se encontraron resultados",
      info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
      infoEmpty: "Sin registros disponibles",
      infoFiltered: "(filtrado de _MAX_ registros totales)",
      paginate: {
        first: "Primero",
        last: "Último",
        next: "Siguiente",
        previous: "Anterior"
      }
    }
  });
});
</script>
</body>
</html>
<?php $conn->close(); ?>
