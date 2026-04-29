<?php
session_start(); 
include __DIR__ . "/../core/auth.php";        
include __DIR__ . "/../core/init.php";        
include __DIR__ . "/../core/permissions.php"; 
include __DIR__ . "/../core/_header.php";   
?>


  <h2 class="text-primary mb-4">Gestión de Recursos de Conectividad</h2>

  <!-- Filtros -->
  <form class="row g-2 mb-3" id="filtrosForm">
    <div class="col-md-3">
      <label>Compañía</label>
      <input type="text" class="form-control" name="compania">
    </div>
    <div class="col-md-3">
      <label>Sucursal</label>
      <select class="form-control" name="sucursal">
        <option value="">Todas</option>
        <?php
        $sucursales = $conn->query("SELECT id, nombre FROM sucursales ORDER BY nombre");
        while ($row = $sucursales->fetch_assoc()) {
          echo "<option value='{$row['id']}'>{$row['nombre']}</option>";
        }
        ?>
      </select>
    </div>
    <div class="col-md-3">
      <label>Tipo de servicio</label>
      <select class="form-control" name="tipo_servicio">
        <option value="">Todos</option>
        <option value="voz">Voz</option>
        <option value="datos">Datos</option>
        <option value="ambos">Ambos</option>
      </select>
    </div>
    <div class="col-md-3 d-flex align-items-end">
      <button type="submit" class="btn btn-primary w-100">Filtrar</button>
    </div>
  </form>

  <!-- Tabla -->
  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <span class="text-primary fw-bold">Conectividad Registrada</span>
      <div>
        <button class="btn btn-success me-2" id="btnNuevo"><i class="fas fa-plus"></i> Nuevo</button>
        <button class="btn btn-outline-secondary" id="btnExportar"><i class="fas fa-file-excel"></i> Exportar</button>
      </div>
    </div>
    <div class="card-body table-responsive">
      <table class="table table-bordered table-striped" id="tablaConectividad">
        <thead>
          <tr>
            <th>Tipo</th>
            <th>Número</th>
            <th>Compañía</th>
            <th>Ancho de banda</th>
            <th>Precio</th>
            <th>Sucursal</th>
            <th>Alta</th>
            <th>Estatus</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $sql = "SELECT c.*, s.nombre AS nombre_sucursal FROM conectividad c
                  LEFT JOIN sucursales s ON c.sucursal_id = s.id
                  ORDER BY c.fecha_creacion DESC";
          $result = $conn->query($sql);

          while ($row = $result->fetch_assoc()) {
              echo "<tr>";
              echo "<td>{$row['tipo_servicio']}</td>";
              echo "<td>{$row['numero_telefonico']}</td>";
              echo "<td>{$row['compania']}</td>";
              echo "<td>{$row['ancho_banda']}</td>";
              echo "<td>$ {$row['precio_mensual']}</td>";
              echo "<td>{$row['nombre_sucursal']}</td>";
              echo "<td>{$row['fecha_alta']}</td>";
              echo "<td><span class='badge ".($row['estatus'] == 'activo' ? 'bg-success' : 'bg-secondary')."'>{$row['estatus']}</span></td>";
              echo "<td>
                      <button class='btn btn-sm btn-warning btnEditar' data-id='{$row['id']}'><i class='fas fa-edit'></i></button>
                      <button class='btn btn-sm btn-danger btnEliminar' data-id='{$row['id']}'><i class='fas fa-trash-alt'></i></button>
                    </td>";
              echo "</tr>";
          }
          ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal -->
<div class="modal fade" id="modalRegistro" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <form id="formRegistro" class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">Registrar Conectividad</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="id">
        <div class="row g-3">
          <div class="col-md-4">
            <label>Tipo de servicio</label>
            <select name="tipo_servicio" class="form-control" required>
              <option value="voz">Voz</option>
              <option value="datos">Datos</option>
              <option value="ambos">Ambos</option>
            </select>
          </div>
          <div class="col-md-4">
            <label>Número telefónico</label>
            <input type="text" name="numero" class="form-control">
          </div>
          <div class="col-md-4">
            <label>Ancho de banda</label>
            <input type="text" name="ancho_banda" class="form-control" placeholder="Ej. 100 Mbps">
          </div>
          <div class="col-md-6">
            <label>Compañía</label>
            <input type="text" name="compania" class="form-control">
          </div>
          <div class="col-md-3">
            <label>Precio mensual</label>
            <input type="number" name="precio" class="form-control" min="0">
          </div>
          <div class="col-md-3">
            <label>Sucursal</label>
            <select name="sucursal" class="form-control" required>
              <option value="">Seleccione</option>
              <?php
              $sucursales->data_seek(0);
              while ($row = $sucursales->fetch_assoc()) {
                echo "<option value='{$row['id']}'>{$row['nombre']}</option>";
              }
              ?>
            </select>
          </div>
          <div class="col-md-4">
            <label>Fecha de alta</label>
            <input type="date" name="fecha_alta" class="form-control" required>
          </div>
          <div class="col-md-4">
            <label>Estatus</label>
            <select name="estatus" class="form-control">
              <option value="activo">Activo</option>
              <option value="inactivo">Inactivo</option>
            </select>
          </div>
          <div class="col-md-12">
            <label>Observaciones</label>
            <textarea name="observaciones" class="form-control" rows="2"></textarea>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
      </div>
    </form>
  </div>
</div>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
// NUEVO
const nuevoModal = new bootstrap.Modal(document.getElementById("modalRegistro"));

document.getElementById("btnNuevo").addEventListener("click", () => {
  document.getElementById("formRegistro").reset();
  document.querySelector("#formRegistro [name='id']").value = "";
  nuevoModal.show();
});

// EDITAR
document.querySelectorAll(".btnEditar").forEach(boton => {
  boton.addEventListener("click", () => {
    const id = boton.dataset.id;
    fetch("get_conectividad.php", {
      method: "POST",
      body: new URLSearchParams({ id })
    })
    .then(res => res.json())
    .then(data => {
      for (let key in data) {
        const input = document.querySelector(`#formRegistro [name='${key}']`);
        if (input) input.value = data[key];
      }
      nuevoModal.show();
    });
  });
});

// ELIMINAR
document.querySelectorAll(".btnEliminar").forEach(boton => {
  boton.addEventListener("click", () => {
    const id = boton.dataset.id;
    Swal.fire({
      title: '¿Eliminar registro?',
      text: "Esta acción no se puede deshacer",
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Sí, eliminar',
      cancelButtonText: 'Cancelar'
    }).then(result => {
      if (result.isConfirmed) {
        fetch("eliminar_conectividad.php", {
          method: "POST",
          body: new URLSearchParams({ id })
        })
        .then(res => res.text())
        .then(res => {
          Swal.fire('Eliminado', res, 'success').then(() => location.reload());
        });
      }
    });
  });
});

// GUARDAR

document.getElementById("formRegistro").addEventListener("submit", function(e) {
  e.preventDefault();
  const form = e.target;
  const data = new FormData(form);

  fetch("guardar_conectividad.php", {
    method: "POST",
    body: data
  })
  .then(res => res.text())
  .then(res => {
    if (res.includes("guardado") || res.includes("editado")) {
      Swal.fire({
        icon: 'success',
        title: '¡Guardado con éxito!',
        text: 'Los datos se han guardado correctamente.',
        confirmButtonText: 'Aceptar'
      }).then(() => {
        location.reload();
      });
    } else {
      Swal.fire({
        icon: 'error',
        title: 'Error al guardar',
        text: res,
        confirmButtonText: 'Intentar de nuevo'
      });
    }
  })
  .catch(err => {
    Swal.fire({
      icon: 'error',
      title: 'Error de conexión',
      text: err,
      confirmButtonText: 'Cerrar'
    });
  });
});
</script>
