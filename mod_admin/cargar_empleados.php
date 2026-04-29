<?php
// ============================================================
//  mod_admin/cargar_empleados.php
//  Gestión de empleados: importar Excel, editar y dar de baja.
//  IMPORTANTE: los bloques POST van ANTES del _header.php
//  para que las respuestas AJAX no traigan HTML del layout.
// ============================================================

session_start();
require_once __DIR__ . "/../core/auth.php";
require_once __DIR__ . "/../core/init.php";
require_once __DIR__ . "/../core/permissions.php";

// Solo super_admin puede acceder
if ($_SESSION['rol'] !== 'super_admin') {
    header("Location: /inventario/index.php");
    exit;
}

// ---- ACTUALIZAR EMPLEADO (AJAX) ----
// Debe ir ANTES del header para que la respuesta sea solo texto
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_empleado'])) {
    $id      = intval($_POST['numero_empleado']);
    $nombre  = trim($_POST['nombre']        ?? '');
    $paterno = trim($_POST['ap_paterno']    ?? '');
    $materno = trim($_POST['ap_materno']    ?? '');
    $puesto  = trim($_POST['puesto']        ?? '');
    $mov     = trim($_POST['mov_actual']    ?? '');
    $tel     = trim($_POST['telefono']      ?? '');
    $depto   = trim($_POST['departamento']  ?? '');
    $estatus = trim($_POST['estatus']       ?? 'Activo');

    // Usar prepared statement para evitar SQL injection
    $stmt = $conn->prepare("UPDATE empleados SET nombre=?, ap_paterno=?, ap_materno=?, puesto=?, mov_actual=?, telefono=?, departamento=?, estatus=? WHERE numero_empleado=?");
    $stmt->bind_param("ssssssssi", $nombre, $paterno, $materno, $puesto, $mov, $tel, $depto, $estatus, $id);
    $stmt->execute();
    $stmt->close();

    echo "Empleado actualizado correctamente.";
    exit;
}

// ---- DAR DE BAJA (AJAX GET) ----
if (isset($_GET['dar_baja'])) {
    $id = intval($_GET['dar_baja']);
    $stmt = $conn->prepare("UPDATE empleados SET estatus = 'Inactivo' WHERE numero_empleado = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    echo "Empleado dado de baja correctamente.";
    exit;
}

// ---- A PARTIR DE AQUÍ SE ENVÍA HTML ----
$mensaje = "";

// Importar Excel (no es AJAX, recarga la página)
require_once __DIR__ . '/vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\IOFactory;

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_FILES["archivo_excel"])) {

    $archivo     = $_FILES["archivo_excel"]["tmp_name"];
    $spreadsheet = IOFactory::load($archivo);
    $hoja        = $spreadsheet->getActiveSheet();
    $filas       = $hoja->toArray();
    $nuevos      = 0;

    foreach ($filas as $i => $fila) {
        if ($i === 0) continue; // saltar encabezado
        $numero = isset($fila[0]) ? intval($fila[0]) : 0;
        if ($numero === 0) continue;

        $nombre   = trim($fila[1] ?? '');
        $paterno  = trim($fila[2] ?? '');
        $materno  = trim($fila[3] ?? '');
        $puesto   = trim($fila[4] ?? '');
        $mov      = isset($fila[5]) ? date('Y-m-d', strtotime($fila[5])) : '0000-00-00';
        $telefono = trim($fila[6] ?? '');
        $depto    = trim($fila[7] ?? '');

        // Solo insertar si no existe
        $chk = $conn->prepare("SELECT 1 FROM empleados WHERE numero_empleado = ?");
        $chk->bind_param("i", $numero);
        $chk->execute();
        $chk->store_result();
        if ($chk->num_rows === 0) {
            $ins = $conn->prepare("INSERT INTO empleados (numero_empleado, nombre, ap_paterno, ap_materno, puesto, mov_actual, telefono, departamento, estatus) VALUES (?,?,?,?,?,?,?,?,'Activo')");
            $ins->bind_param("isssssss", $numero, $nombre, $paterno, $materno, $puesto, $mov, $telefono, $depto);
            $ins->execute();
            $ins->close();
            $nuevos++;
        }
        $chk->close();
    }
    $mensaje = "Importación completada. Se agregaron $nuevos empleados nuevos.";
}

require_once __DIR__ . "/../core/_header.php";

// Obtener empleados según filtro
$filtro = isset($_GET['estatus']) ? trim($_GET['estatus']) : '';
if ($filtro !== '') {
    $stmt_emp = $conn->prepare("SELECT * FROM empleados WHERE estatus = ? ORDER BY numero_empleado DESC");
    $stmt_emp->bind_param("s", $filtro);
    $stmt_emp->execute();
    $res = $stmt_emp->get_result();
    $stmt_emp->close();
} else {
    $res = $conn->query("SELECT * FROM empleados ORDER BY numero_empleado DESC");
}
?>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<section class="content">
<div class="container-fluid mt-4">
  <h2 class="text-primary">Gestión de Empleados</h2>

  <?php if ($mensaje): ?>
    <div class="alert alert-success"><?= htmlspecialchars($mensaje) ?></div>
  <?php endif; ?>

  <!-- Importar Excel -->
  <form method="POST" enctype="multipart/form-data" class="row g-3 mb-4">
    <div class="col-md-6">
      <input type="file" class="form-control" name="archivo_excel" accept=".xlsx,.xls" required>
    </div>
    <div class="col-md-3">
      <button type="submit" class="btn btn-primary w-100">
        <i class="fas fa-upload"></i> Subir Excel
      </button>
    </div>
  </form>

  <!-- Filtro por estatus -->
  <div class="row mb-3">
    <div class="col-md-4">
      <label>Filtrar por Estatus:</label>
      <select id="filtro-estatus" class="form-select form-control">
        <option value="">Todos</option>
        <option value="Activo"   <?= $filtro === 'Activo'   ? 'selected' : '' ?>>Activos</option>
        <option value="Inactivo" <?= $filtro === 'Inactivo' ? 'selected' : '' ?>>Inactivos</option>
      </select>
    </div>
  </div>

  <!-- Tabla de empleados -->
  <form method="POST" action="exportar_empleados_excel.php" id="formExportar">
    <button type="submit" class="btn btn-success mb-2">
      <i class="fas fa-file-excel"></i> Exportar seleccionados
    </button>

    <table id="tablaEmpleados" class="table table-bordered table-striped">
      <thead class="table-dark">
        <tr>
          <th><input type="checkbox" id="checkTodos"></th>
          <th>#</th>
          <th>Nombre</th>
          <th>Paterno</th>
          <th>Materno</th>
          <th>Puesto</th>
          <th>Movimiento</th>
          <th>Teléfono</th>
          <th>Departamento</th>
          <th>Estatus</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $res->fetch_assoc()):
          $clase = $row['estatus'] === 'Inactivo' ? 'text-danger' : 'text-success';
          // Formatear fecha de movimiento
          $mov_fmt = (!empty($row['mov_actual']) && $row['mov_actual'] !== '0000-00-00')
              ? date('d/m/Y', strtotime($row['mov_actual']))
              : '—';
        ?>
        <tr>
          <td><input type="checkbox" name="empleados_seleccionados[]" value="<?= $row['numero_empleado'] ?>"></td>
          <td><?= htmlspecialchars($row['numero_empleado']) ?></td>
          <td><?= htmlspecialchars($row['nombre']) ?></td>
          <td><?= htmlspecialchars($row['ap_paterno']) ?></td>
          <td><?= htmlspecialchars($row['ap_materno']) ?></td>
          <td><?= htmlspecialchars($row['puesto']) ?></td>
          <td><?= $mov_fmt ?></td>
          <td><?= htmlspecialchars($row['telefono']) ?></td>
          <td><?= htmlspecialchars($row['departamento']) ?></td>
          <td class="<?= $clase ?>"><strong><?= htmlspecialchars($row['estatus']) ?></strong></td>
          <td>
            <button type="button" class="btn btn-info btn-sm"
                    onclick='editarEmpleado(<?= json_encode($row) ?>)'>
              <i class="fas fa-edit"></i>
            </button>
            <button type="button" class="btn btn-danger btn-sm"
                    onclick='darBajaEmpleado(<?= $row['numero_empleado'] ?>)'>
              <i class="fas fa-user-slash"></i>
            </button>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </form>
</div>
</section>

<!-- Modal editar empleado -->
<div class="modal fade" id="modalEmpleado" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <form method="POST" id="formEditarEmpleado">
      <div class="modal-content">
        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title"><i class="fas fa-user-edit"></i> Editar Empleado</h5>
          <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="numero_empleado" id="modal_numero_empleado">
          <input type="hidden" name="editar_empleado" value="1">
          <div class="row">
            <div class="col-md-6 mb-2"><label>Nombre</label><input type="text" class="form-control" name="nombre" id="modal_nombre" required></div>
            <div class="col-md-6 mb-2"><label>Paterno</label><input type="text" class="form-control" name="ap_paterno" id="modal_paterno"></div>
            <div class="col-md-6 mb-2"><label>Materno</label><input type="text" class="form-control" name="ap_materno" id="modal_materno"></div>
            <div class="col-md-6 mb-2"><label>Puesto</label><input type="text" class="form-control" name="puesto" id="modal_puesto"></div>
            <div class="col-md-6 mb-2"><label>Movimiento</label><input type="date" class="form-control" name="mov_actual" id="modal_mov"></div>
            <div class="col-md-6 mb-2"><label>Teléfono</label><input type="text" class="form-control" name="telefono" id="modal_telefono"></div>
            <div class="col-md-6 mb-2"><label>Departamento</label><input type="text" class="form-control" name="departamento" id="modal_departamento"></div>
            <div class="col-md-6 mb-2">
              <label>Estatus</label>
              <select name="estatus" class="form-control" id="modal_estatus">
                <option value="Activo">Activo</option>
                <option value="Inactivo">Inactivo</option>
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Guardar</button>
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
        </div>
      </div>
    </form>
  </div>
</div>

<script>
// Abrir modal con datos del empleado seleccionado
function editarEmpleado(data) {
  document.getElementById('modal_numero_empleado').value = data.numero_empleado;
  document.getElementById('modal_nombre').value          = data.nombre;
  document.getElementById('modal_paterno').value         = data.ap_paterno;
  document.getElementById('modal_materno').value         = data.ap_materno;
  document.getElementById('modal_puesto').value          = data.puesto;
  document.getElementById('modal_mov').value             = data.mov_actual;
  document.getElementById('modal_telefono').value        = data.telefono;
  document.getElementById('modal_departamento').value    = data.departamento;
  document.getElementById('modal_estatus').value         = data.estatus;
  $('#modalEmpleado').modal('show');
}

// Guardar cambios vía AJAX — respuesta limpia porque el POST va antes del header
document.getElementById("formEditarEmpleado").addEventListener("submit", function(e) {
  e.preventDefault();
  fetch(window.location.pathname, { method: "POST", body: new FormData(this) })
    .then(res => res.text())
    .then(resp => {
      // Verificar que la respuesta es el mensaje esperado, no HTML
      if (resp.includes('<!DOCTYPE') || resp.includes('<html')) {
        Swal.fire('Error', 'La respuesta del servidor no es válida. Revisa el archivo.', 'error');
        return;
      }
      $('#modalEmpleado').modal('hide');
      Swal.fire({ title:'Guardado', text: resp, icon:'success', timer:2000, toast:true, position:'top-end', showConfirmButton:false });
      setTimeout(() => location.reload(), 2000);
    });
});

// Dar de baja vía AJAX
function darBajaEmpleado(id) {
  Swal.fire({
    title: '¿Dar de baja?',
    text: 'El empleado será marcado como Inactivo.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Sí, dar de baja',
    cancelButtonText: 'Cancelar'
  }).then(result => {
    if (!result.isConfirmed) return;
    fetch(window.location.pathname + '?dar_baja=' + id)
      .then(res => res.text())
      .then(msg => {
        Swal.fire({ title:'Hecho', text: msg, icon:'success', timer:1500, toast:true, position:'top-end', showConfirmButton:false });
        setTimeout(() => location.reload(), 1500);
      });
  });
}

// Filtro por estatus
document.getElementById("filtro-estatus").addEventListener("change", function() {
  window.location.href = window.location.pathname + '?estatus=' + this.value;
});
</script>

<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
  new DataTable('#tablaEmpleados', {
    pageLength: 25,
    language: { url: "//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json" }
  });
  document.getElementById("checkTodos").addEventListener("change", function() {
    document.querySelectorAll("input[name='empleados_seleccionados[]']").forEach(cb => cb.checked = this.checked);
  });
});
</script>

<?php
require_once __DIR__ . "/../core/_footer.php";
$conn->close();
?>