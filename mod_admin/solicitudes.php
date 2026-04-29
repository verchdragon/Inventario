<?php
echo "<pre>ROL ACTUAL: " . ($_SESSION['rol'] ?? 'no definido') . "</pre>";
?>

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

if (isset($_GET['error']) && $_GET['error'] === 'sin_permiso_superadmin') {
    echo '<div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
            ⚠️ No tienes permiso para asignar el rol de Super Admin.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
          </div>';
}



// Alertas por parámetros GET
if (isset($_GET['error']) && $_GET['error'] === 'no_existe') {
    echo '<div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
            ⚠️ El usuario no existe.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
          </div>';
}
if (isset($_GET['error']) && $_GET['error'] === 'ultimo_admin') {
    echo '<div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
            ⚠️ No puedes cambiar el rol. El sistema debe tener al menos un administrador activo.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
          </div>';
}
if (isset($_GET['success']) && $_GET['success'] === 'actualizado') {
    echo '<div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
            ✅ Usuario actualizado correctamente.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
          </div>';
}
if (isset($_GET['success']) && $_GET['success'] === 'contrasena_cambiada') {
    echo '<div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
            🔒 Contraseña cambiada con éxito.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
          </div>';
}

// Cargar datos
$solicitudes_recuperacion = $conn->query("SELECT * FROM solicitudes_recuperacion ORDER BY fecha DESC");
$usuarios = $conn->query("SELECT id, nombre_completo, usuario, rol, zona_id, sucursal_id FROM usuarios ORDER BY id ASC");

?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Solicitudes de recuperación</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-light">
<div class="container mt-4">
  <h4>Solicitudes de recuperación de contraseña</h4>
  <table class="table table-bordered table-hover mt-3 bg-white">
    <thead>
      <tr>
        <th>Usuario</th>
        <th>Fecha</th>
        <th>Acción</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $solicitudes_recuperacion->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($row['usuario']) ?></td>
          <td><?= $row['fecha'] ?></td>
          <td>
            <form action="cambiar_contrasena.php" method="POST" class="d-flex mb-1" onsubmit="return confirmarCambioContrasena(event, this)">
              <input type="hidden" name="usuario" value="<?= $row['usuario'] ?>">
              <input type="text" name="nueva_password" class="form-control me-2" placeholder="Nueva contraseña" required>
              <button type="submit" class="btn btn-sm btn-success me-1">Cambiar</button>
            </form>

            <form action="eliminar_solicitud.php" method="POST" onsubmit="return confirm('¿Estás seguro de eliminar esta solicitud?')">
              <input type="hidden" name="usuario" value="<?= $row['usuario'] ?>">
              <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
            </form>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>

  <hr class="my-4">
  <h4>Usuarios registrados</h4>
  <table class="table table-striped bg-white">
    <thead>
      <tr>
        <th>Nombre</th>
        <th>Usuario</th>
        <th>Rol</th>
        <th>Nueva Contraseña</th>
        <th>Acción</th>
      </tr>
    </thead>
    <tbody>
     <?php
// Cargar zonas y sucursales una sola vez FUERA del while
$zonas = $conn->query("SELECT id, nombre FROM zonas");
$lista_zonas = [];
while ($z = $zonas->fetch_assoc()) {
    $lista_zonas[$z['id']] = $z['nombre'];
}

$sucursales = $conn->query("SELECT id, nombre FROM sucursales");
$lista_sucursales = [];
while ($s = $sucursales->fetch_assoc()) {
    $lista_sucursales[$s['id']] = $s['nombre'];
}
?>

<?php while ($user = $usuarios->fetch_assoc()): ?>
  <tr>
    <form action="modificar_usuario.php" method="POST" class="d-flex flex-wrap align-items-center" onsubmit="return confirmarActualizarUsuario(event, this)">
      <input type="hidden" name="id" value="<?= $user['id'] ?>">

      <!-- Nombre -->
      <td><?= htmlspecialchars($user['nombre_completo']) ?></td>

      <!-- Usuario -->
      <td><?= htmlspecialchars($user['usuario']) ?></td>

      <!-- Rol -->
      <td>
        <select name="rol" class="form-select form-select-sm me-2">
          <option value="usuario" <?= $user['rol'] === 'usuario' ? 'selected' : '' ?>>Usuario</option>
          <option value="supervisor" <?= $user['rol'] === 'supervisor' ? 'selected' : '' ?>>Supervisor</option>
          <option value="admin" <?= $user['rol'] === 'admin' ? 'selected' : '' ?>>Administrador</option>

          <?php if ($_SESSION['rol'] === 'super_admin'): ?>
            <option value="super_admin" <?= $user['rol'] === 'super_admin' ? 'selected' : '' ?>>Super Admin 🛡️</option>
          <?php endif; ?>
        </select>
      </td>

      <!-- Zona -->
      <td>
        <select name="zona_id" class="form-select form-select-sm me-2">
          <option value="">Zona...</option>
          <?php foreach ($lista_zonas as $id => $nombre): ?>
            <option value="<?= $id ?>" <?= (isset($user['zona_id']) && $user['zona_id'] == $id) ? 'selected' : '' ?>>
              <?= $nombre ?>
            </option>
          <?php endforeach; ?>
        </select>
      </td>

      <!-- Sucursal -->
      <td>
        <select name="sucursal_id" class="form-select form-select-sm me-2">
          <option value="">Sucursal...</option>
          <?php foreach ($lista_sucursales as $id => $nombre): ?>
            <option value="<?= $id ?>" <?= (isset($user['sucursal_id']) && $user['sucursal_id'] == $id) ? 'selected' : '' ?>>
              <?= $nombre ?>
            </option>
          <?php endforeach; ?>
        </select>
      </td>

      <!-- Contraseña -->
      <td>
        <input type="text" name="nueva_password" class="form-control form-control-sm me-2" placeholder="Opcional">
      </td>

      <!-- Botones de acción -->
      <td class="text-nowrap">
        <button type="submit" class="btn btn-sm btn-primary me-1">Actualizar</button>

        <!-- 🔹 Nuevo botón para eliminar usuario -->
        <button type="button" class="btn btn-sm btn-danger" onclick="eliminarUsuario(<?= $user['id'] ?>, '<?= htmlspecialchars($user['usuario']) ?>')">
          Eliminar
        </button>
      </td>
    </form>
  </tr>
<?php endwhile; ?>


    </tbody>
  </table>
</div>

<script>
// Confirmación con SweetAlert2
function confirmarCambioContrasena(e, form) {
  e.preventDefault();
  const pass = form.nueva_password.value;

  if (!pass.trim()) {
    Swal.fire({
      icon: 'warning',
      title: 'Contraseña requerida',
      text: 'Por favor, ingresa una nueva contraseña.'
    });
    return false;
  }

  Swal.fire({
    title: '¿Estás seguro?',
    text: "Esta acción cambiará la contraseña del usuario.",
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Sí, cambiar',
    cancelButtonText: 'Cancelar'
  }).then((result) => {
    if (result.isConfirmed) {
      form.submit();
    }
  });

  return false;
}

function confirmarActualizarUsuario(e, form) {
  e.preventDefault();

  Swal.fire({
    title: '¿Actualizar usuario?',
    text: "Esto modificará el rol y/o contraseña del usuario.",
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Sí, actualizar',
    cancelButtonText: 'Cancelar'
  }).then((result) => {
    if (result.isConfirmed) {
      form.submit();
    }
  });

  return false;
}

</script>

<script>
function eliminarUsuario(id, usuario) {
  Swal.fire({
    title: '¿Eliminar usuario?',
    text: `El usuario "${usuario}" será eliminado permanentemente.`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Sí, eliminar',
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#d33'
  }).then((result) => {
    if (result.isConfirmed) {
      fetch('eliminar_usuario.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'id=' + encodeURIComponent(id)
      })
      .then(r => r.json())
      .then(data => {
        Swal.fire({
          icon: data.exito ? 'success' : 'error',
          title: data.exito ? 'Eliminado' : 'Error',
          text: data.mensaje || ''
        }).then(() => { if (data.exito) location.reload(); });
      })
      .catch(() => Swal.fire('Error', 'No se pudo eliminar el usuario.', 'error'));
    }
  });
}
</script>

</body>
</html>
