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

$query = "SELECT * FROM celulares ORDER BY nombre ASC";
$result = $conn->query($query);


?>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">

<section class="content p-4">
  <div class="container-fluid">
    <h2 class="text-center mb-4">📱 Celulares Corporativos</h2>
    <div class="d-flex justify-content-between mb-3">
      <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalAgregar">➕ Agregar Celular</button>
    </div>

    <div class="table-responsive small">
      <table class="table table-striped table-bordered" id="tablaCelulares">
        <thead class="table-dark text-center">
          <tr>
            <th>Teléfono</th>
            <th>Nombre</th>
            <th>Puesto</th>
            <th>Zona</th>
            <th>IMEI</th>
            <th>Plan</th>
            <th>Renta</th>
            <th>Equipo</th>
            <th>Modelo</th>
            <th>Duración</th>
            <th class="d-none">Inicio</th>
            <th>Término</th>
            <th>MDM</th>
            <th>Vencimiento</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
              <td><?= $row['telefono'] ?></td>
              <td><?= $row['nombre'] ?></td>
              <td><?= $row['puesto'] ?></td>
              <td><?= $row['zona'] ?></td>
              <td><?= $row['imei'] ?></td>
              <td><?= $row['nombre_plan'] ?></td>
              <td>$<?= $row['monto_renta'] ?></td>
              <td><?= $row['equipo'] ?></td>
              <td><?= $row['modelo'] ?></td>
              <td><?= $row['duracion_plan'] ?> meses</td>
              <td class="d-none"><?= $row['fecha_inicio'] ?></td>
              <td><?= $row['fecha_termino'] ?></td>
              <td><?= $row['mdm'] ?></td>
              <td class="text-center">
                <?php if (strtotime($row['fecha_termino']) < strtotime(date('Y-m-d'))): ?>
                  <span class="badge bg-danger">VENCIDO</span>
                <?php else: ?>
                  <span class="badge bg-success">Activo</span>
                <?php endif; ?>
              </td>
              <td>
                <button class="btn btn-sm btn-warning" onclick='editarCelular(<?= json_encode($row) ?>)'>✏️ Editar</button>
                <button class="btn btn-sm btn-secondary" onclick="verHistorial('<?= $row['telefono'] ?>')">📜 Historial</button>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<!-- Modal Agregar -->
<div class="modal fade" id="modalAgregar" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <form action="guardar_celular.php" method="POST" class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">Agregar Celular</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body row g-3">
        <?php
        $campos = [
          'telefono' => 'Teléfono', 'nombre' => 'Nombre', 'puesto' => 'Puesto', 'zona' => 'Zona',
          'imei' => 'IMEI', 'nombre_plan' => 'Nombre del Plan', 'monto_renta' => 'Monto Renta',
          'equipo' => 'Equipo', 'modelo' => 'Modelo', 'duracion_plan' => 'Duración Plan',
          'fecha_inicio' => 'Fecha Inicio', 'fecha_termino' => 'Fecha Término', 'mdm' => 'MDM'
        ];
        foreach ($campos as $name => $label): ?>
          <div class="col-md-6">
            <label class="form-label"><?= $label ?></label>
            <input type="<?= strpos($name, 'fecha') !== false ? 'date' : 'text' ?>" name="<?= $name ?>" class="form-control" required>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-primary">Guardar</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Editar -->
<div class="modal fade" id="modalEditar" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <form action="actualizar_celular.php" method="POST" class="modal-content">
      <div class="modal-header bg-warning">
        <h5 class="modal-title">Editar Celular</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body row g-3" id="formEditarCelular"></div>
      <div class="modal-footer">
        <input type="hidden" name="telefono" id="editTelefono">
        <button type="submit" class="btn btn-warning">Actualizar</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Historial -->
<div class="modal fade" id="modalHistorial" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title">Historial del Celular</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <table class="table table-bordered">
          <thead class="table-light">
            <tr>
              <th>Fecha</th>
              <th>IMEI</th>
              <th>Equipo</th>
              <th>Modelo</th>
              <th>Motivo</th>
            </tr>
          </thead>
          <tbody id="historialBody">
            <tr><td colspan="5" class="text-center">Cargando...</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
<script>
  $(document).ready(function () {
    $('#tablaCelulares').DataTable({
      pageLength: 15,
      columnDefs: [
        { targets: 10, visible: false } // Oculta la columna 'Inicio'
      ],
      language: {
        url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/es-MX.json'
      }
    });
  });

  function editarCelular(data) {
    const cont = document.getElementById('formEditarCelular');
    cont.innerHTML = '';
    const campos = {
      nombre: 'Nombre', puesto: 'Puesto', zona: 'Zona', imei: 'IMEI', nombre_plan: 'Nombre del Plan',
      monto_renta: 'Monto Renta', equipo: 'Equipo', modelo: 'Modelo', duracion_plan: 'Duración Plan',
      fecha_inicio: 'Fecha Inicio', fecha_termino: 'Fecha Término', mdm: 'MDM'
    };
    for (let campo in campos) {
      const value = data[campo] ?? '';
      cont.innerHTML += `
        <div class="col-md-6">
          <label class="form-label">${campos[campo]}</label>
          <input type="${campo.includes('fecha') ? 'date' : 'text'}" name="${campo}" value="${value}" class="form-control" required>
        </div>`;
    }
    document.getElementById('editTelefono').value = data.telefono;
    new bootstrap.Modal(document.getElementById('modalEditar')).show();
  }

  function verHistorial(telefono) {
    const tbody = document.getElementById("historialBody");
    tbody.innerHTML = '<tr><td colspan="5" class="text-center">Cargando...</td></tr>';

    fetch("ver_historial.php?telefono=" + telefono)
      .then(res => res.json())
      .then(data => {
        if (data.length === 0) {
          tbody.innerHTML = '<tr><td colspan="5" class="text-center">Sin historial disponible</td></tr>';
        } else {
          tbody.innerHTML = '';
          data.forEach(row => {
            tbody.innerHTML += `
              <tr>
                <td>${row.fecha_cambio}</td>
                <td>${row.imei_anterior}</td>
                <td>${row.equipo_anterior}</td>
                <td>${row.modelo_anterior}</td>
                <td>${row.motivo_cambio}</td>
              </tr>`;
          });
        }
        new bootstrap.Modal(document.getElementById("modalHistorial")).show();
      })
      .catch(err => {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center text-danger">Error al cargar historial</td></tr>';
      });
  }
</script>

<?php $conn->close(); ?>
