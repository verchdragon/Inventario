<?php
session_start(); 
include __DIR__ . "/../core/auth.php";        
include __DIR__ . "/../core/init.php";        
include __DIR__ . "/../core/permissions.php"; 
include __DIR__ . "/../core/_header.php";   
if (!in_array($_SESSION['rol'], ['admin', 'super_admin'])) {
    header("Location: inicio_usuario.php");
    exit;
}




$sql = "SELECT * FROM solicitudes_refaccion ORDER BY fecha_solicitud DESC";
$result = $conn->query($sql);
?>
<!-- TOAST -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 9999">
  <div id="toastAlerta" class="toast align-items-center text-bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
    <div class="d-flex">
      <div class="toast-body" id="mensajeToast">
        <!-- Aquí va el mensaje -->
      </div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Cerrar"></button>
    </div>
  </div>
</div>

<section class="content">
  <div class="container-fluid pt-3">
    <div class="d-flex justify-content-between mb-3 align-items-center">
      <h2 class="text-primary">Historial de Solicitudes de Refacciones</h2>
      <a href="exportar_solicitudes_excel.php" class="btn btn-success">
        <i class="fas fa-file-excel"></i> Exportar a Excel
      </a>
    </div>

    <div class="row mb-3">
      <div class="col-md-4">
        <input type="text" id="filtroSucursal" class="form-control" placeholder="Filtrar por Sucursal">
      </div>
      <div class="col-md-4">
        <input type="text" id="filtroTipo" class="form-control" placeholder="Filtrar por Tipo">
      </div>
      <div class="col-md-4">
        <select id="filtroEstatus" class="form-control">
          <option value="">Filtrar por Estatus</option>
          <option value="Solicitado">Solicitado</option>
          <option value="Entregado">Entregado</option>
          <option value="Instalado">Instalado</option>
        </select>
      </div>
    </div>
<div id="alertas"></div>

    <div id="areaPDF" class="table-responsive">
      <table class="table table-bordered table-striped table-hover" id="tablaRefacciones">
        <thead class="table-dark">
		
		<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

          <tr class="text-center">
            <th>#</th>
            <th>Sucursal</th>
            <th>Tipo</th>
            <th>Marca</th>
            <th>Modelo</th>
            <th>Detalle</th>
            <th>Fecha Solicitud</th>
            <th>Estatus</th>
            <th>Entregado Por</th>
            <th>Fecha Entrega</th>
            <th>Instalado Por</th>
            <th>Fecha Instalación</th>
            <th>Lugar Instalación</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
        <?php $i = 1; while ($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?= $i++ ?></td>
            <td><?= $row['sucursal'] ?></td>
            <td><?= $row['tipo'] ?></td>
            <td><?= $row['marca'] ?></td>
            <td><?= $row['modelo'] ?></td>
            <td><?= $row['detalle'] ?></td>
            <td><?= $row['fecha_solicitud'] ?></td>
            <td><span class="badge bg-<?= $row['estatus'] === 'Instalado' ? 'success' : ($row['estatus'] === 'Entregado' ? 'warning' : 'secondary') ?>"><?= $row['estatus'] ?></span></td>
            <td><?= $row['entregado_por'] ?? '-' ?></td>
            <td><?= $row['fecha_entrega'] ?? '-' ?></td>
            <td><?= $row['instalado_por'] ?? '-' ?></td>
            <td><?= $row['fecha_instalacion'] ?? '-' ?></td>
            <td><?= $row['lugar_instalacion'] ?? '-' ?></td>
            <td class="text-center">
              <button class="btn btn-sm btn-warning" onclick="abrirModalEditar(<?= $row['id'] ?>)">
                <i class="fas fa-edit"></i>
              </button>
              <button class="btn btn-sm btn-danger" onclick="confirmarEliminacion(<?= $row['id'] ?>)">
  <i class="fas fa-trash"></i>
</button>

            </td>
          </tr>
        <?php endwhile; ?>
		
		<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 9999">
  <div id="toastAlerta" class="toast align-items-center text-bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
    <div class="d-flex">
      <div class="toast-body" id="mensajeToast">
        <!-- Aquí va el mensaje dinámico -->
      </div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Cerrar"></button>
    </div>
  </div>
</div>

        </tbody>
      </table>
    </div>
  </div>
</section>

<!-- MODAL EDITAR -->
<div class="modal fade" id="modalEditar" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Editar Solicitud</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="formEditar">
          <input type="hidden" name="id" id="edit_solicitud_id">
          <div class="row mb-2">
            <div class="col-md-6">
              <label>Sucursal</label>
              <input type="text" class="form-control" name="sucursal" id="edit_sucursal">
            </div>
            <div class="col-md-6">
              <label>Tipo</label>
              <input type="text" class="form-control" name="tipo" id="edit_tipo">
            </div>
          </div>
          <div class="row mb-2">
            <div class="col-md-6">
              <label>Marca</label>
              <input type="text" class="form-control" name="marca" id="edit_marca">
            </div>
            <div class="col-md-6">
              <label>Modelo</label>
              <input type="text" class="form-control" name="modelo" id="edit_modelo">
            </div>
          </div>
          <div class="mb-3">
            <label>Detalle</label>
            <textarea class="form-control" name="detalle" id="edit_detalle"></textarea>
          </div>
          <div class="text-end">
            <button type="submit" class="btn btn-primary">Guardar Cambios</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- SCRIPTS -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>


<script>
$(document).ready(function () {
  const tabla = $('#tablaRefacciones').DataTable({
    pageLength: 15,
    lengthMenu: [10, 20, 50, 100],
    language: {
      search: "Buscar:",
      lengthMenu: "Mostrar _MENU_ registros por página",
      zeroRecords: "No se encontraron coincidencias",
      info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
      infoEmpty: "No hay datos disponibles",
      infoFiltered: "(filtrado de _MAX_ registros totales)",
      paginate: {
        first: "Primero",
        last: "Último",
        next: "Siguiente",
        previous: "Anterior"
      }
    }
  });

  // Filtros personalizados
  $("#filtroSucursal, #filtroTipo, #filtroEstatus").on("input change", function () {
    const sucursal = $("#filtroSucursal").val().toLowerCase();
    const tipo = $("#filtroTipo").val().toLowerCase();
    const estatus = $("#filtroEstatus").val().toLowerCase();

    tabla.rows().every(function () {
      const data = this.data();
      const match =
        (!sucursal || data[1].toLowerCase().includes(sucursal)) &&
        (!tipo || data[2].toLowerCase().includes(tipo)) &&
        (!estatus || $(data[7]).text().toLowerCase().includes(estatus));
      $(this.node()).toggle(match);
    });
  });
});

// Función para abrir el modal de edición
function abrirModalEditar(id) {
  console.log("Se llamó a abrirModalEditar con id:", id); // <-- LOG

  $.post("obtener_solicitud.php", { id }, function(data) {
    console.log("Respuesta del servidor:", data); // <-- LOG

    if (data.error) {
      alert(data.error);
    } else {
      $("#edit_solicitud_id").val(data.id);
      $("#edit_sucursal").val(data.sucursal);
      $("#edit_tipo").val(data.tipo);
      $("#edit_marca").val(data.marca);
      $("#edit_modelo").val(data.modelo);
      $("#edit_detalle").val(data.detalle);
      new bootstrap.Modal(document.getElementById("modalEditar")).show();
    }
  }, "json");
}

// Manejo del formulario de edición
$("#formEditar").submit(function(e) {
  e.preventDefault();
  $.post("actualizar_solicitud.php", $(this).serialize(), function(res) {
    Swal.fire({
      icon: 'success',
      title: 'Solicitud actualizada',
      text: res,
      confirmButtonText: 'Aceptar',
      confirmButtonColor: '#3085d6'
    }).then(() => {
      location.reload();
    });
  }).fail(function() {
    Swal.fire({
      icon: 'error',
      title: 'Error',
      text: 'No se pudo actualizar la solicitud.',
      confirmButtonText: 'Cerrar'
    });
  });
});





// Función para exportar a PDF
function exportarAPDF() {
  const area = document.getElementById('areaPDF');
  const acciones = area.querySelectorAll('th:last-child, td:last-child');
  acciones.forEach(el => el.style.display = 'none');

  html2pdf().from(area).set({
    margin: 0.5,
    filename: 'historial_refacciones.pdf',
    image: { type: 'jpeg', quality: 0.98 },
    html2canvas: { scale: 2 },
    jsPDF: { unit: 'in', format: 'letter', orientation: 'landscape' }
  }).save().then(() => {
    acciones.forEach(el => el.style.display = '');
  });
}


function mostrarAlerta(mensaje, tipo) {
  const html = `
    <div class="alert alert-${tipo} alert-dismissible fade show mt-3" role="alert">
      ${mensaje}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    </div>
  `;
  document.getElementById("alertas").innerHTML = html;
}


function mostrarToast(mensaje, tipo = 'success') {
  const toastEl = document.getElementById('toastAlerta');
  const toastBody = document.getElementById('mensajeToast');

  // Cambia color según tipo
  toastEl.className = `toast align-items-center text-bg-${tipo} border-0`;

  // Inserta mensaje
  toastBody.textContent = mensaje;

  // Muestra el toast
  const toast = new bootstrap.Toast(toastEl, { delay: 3000 });
  toast.show();
}


function confirmarEliminacion(id) {
  Swal.fire({
    title: '¿Eliminar solicitud?',
    text: 'Esta acción no se puede deshacer.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#d33',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Sí, eliminar',
    cancelButtonText: 'Cancelar'
  }).then((result) => {
    if (result.isConfirmed) {
      window.location.href = `eliminar_solicitud.php?id=${id}`;
    }
  });
}

</script>


<?php $conn->close(); ?>
