<?php
session_start(); 
include __DIR__ . "/../core/auth.php";        
include __DIR__ . "/../core/init.php";        
include __DIR__ . "/../core/permissions.php"; 
include __DIR__ . "/../core/_header.php";  

// Aquí puedes agregar más validaciones si es necesario
if ($_SESSION['rol'] !== 'super_admin') {
    header("Location: inicio_usuario.php");
    exit;
}



$credenciales = $conn->query("SELECT * FROM credenciales ORDER BY id DESC");
?>

<div class="container-fluid p-4">
  <div class="d-flex justify-content-between align-items-center mb-2">
    <h3 class="text-primary">Credenciales del Sistema</h3>
	<a href="exportar_excel.php" class="btn btn-outline-success mb-3">
  <i class="fas fa-file-excel"></i> Exportar a Excel
</a>

<a href="exportar_pdf.php" class="btn btn-outline-danger mb-3">
  <i class="fas fa-file-pdf"></i> Exportar a PDF
</a>


    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalCredencial" onclick="resetForm()">
      <i class="fas fa-plus-circle"></i> Registrar Credencial
    </button>
  </div>

  <input type="text" id="buscador" class="form-control mb-3" placeholder="Buscar...">
  

  <table class="table table-bordered table-hover table-striped" id="tablaCredenciales">
    <thead class="table-dark">
      <tr>
        <th>Nombre</th>
        <th>Liga/Acceso</th>
        <th>Usuario</th>
        <th>Password</th>
        <th>Observaciones</th>
        <th>Acciones</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $credenciales->fetch_assoc()): ?>
        <tr data-id="<?= $row['id'] ?>">
          <td><?= $row['nombre'] ?></td>
          <td><a href="<?= $row['acceso'] ?>" target="_blank"><?= $row['acceso'] ?></a></td>
          <td><?= $row['usuario'] ?></td>
          <td><?= $row['password'] ?></td>
          <td><?= $row['observaciones'] ?></td>
          <td>
            <button class="btn btn-sm btn-primary btn-editar" data-id="<?= $row['id'] ?>">Editar</button>
            <button class="btn btn-sm btn-danger btn-eliminar" data-id="<?= $row['id'] ?>">Eliminar</button>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<!-- Modal -->
<div class="modal fade" id="modalCredencial" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form id="formCredencial" class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">Registrar / Editar Credencial</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="id" id="credencialId">
        <input type="text" name="nombre" class="form-control mb-2" placeholder="Nombre" required>
        <input type="url" name="acceso" class="form-control mb-2" placeholder="Liga o URL de acceso" required>
        <input type="text" name="usuario" class="form-control mb-2" placeholder="Usuario" required>
        <input type="text" name="password" class="form-control mb-2" placeholder="Password" required>
        <textarea name="observaciones" class="form-control" placeholder="Observaciones" rows="3"></textarea>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-primary">Guardar</button>
      </div>
    </form>
  </div>
</div>

<script>
function resetForm() {
  document.getElementById('formCredencial').reset();
  document.getElementById('credencialId').value = '';
}

document.getElementById('buscador').addEventListener('input', function() {
  const filtro = this.value.toLowerCase();
  document.querySelectorAll('#tablaCredenciales tbody tr').forEach(tr => {
    const visible = [...tr.children].some(td => td.textContent.toLowerCase().includes(filtro));
    tr.style.display = visible ? '' : 'none';
  });
});

document.getElementById('formCredencial').addEventListener('submit', function(e) {
  e.preventDefault();
  const datos = new FormData(this);
  fetch('guardar_credencial.php', {
    method: 'POST',
    body: datos
  }).then(resp => resp.text()).then(resp => {
    alert(resp);
    location.reload();
  });
});

document.querySelectorAll('.btn-editar').forEach(btn => {
  btn.addEventListener('click', function() {
    const id = this.dataset.id;
    fetch('obtener_credencial.php?id=' + id)
      .then(res => res.json())
      .then(data => {
        document.querySelector('[name="id"]').value = data.id;
        document.querySelector('[name="nombre"]').value = data.nombre;
        document.querySelector('[name="acceso"]').value = data.acceso;
        document.querySelector('[name="usuario"]').value = data.usuario;
        document.querySelector('[name="password"]').value = data.password;
        document.querySelector('[name="observaciones"]').value = data.observaciones;
        new bootstrap.Modal(document.getElementById('modalCredencial')).show();
      });
  });
});

document.querySelectorAll('.btn-eliminar').forEach(btn => {
  btn.addEventListener('click', function() {
    const id = this.dataset.id;
    if (confirm('¿Seguro que deseas eliminar esta credencial?')) {
      fetch('eliminar_credencial.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'id=' + id
      }).then(res => res.text()).then(msg => {
        alert(msg);
        location.reload();
      });
    }
  });
});
</script>

<?php $conn->close(); ?>
