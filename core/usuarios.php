<?php
// /inventario/core/usuarios.php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/init.php";
require_once __DIR__ . "/permissions.php";

// 🔒 Solo administración
require_admin();

/* ---------------------------------------
   Carga catálogos (zonas, sucursales)
----------------------------------------*/
$zonas = [];
$sucursales = [];
$mapZona = [];
$mapSucursal = [];

// Zonas
$qz = $conn->query("SELECT id, nombre FROM zonas ORDER BY nombre ASC");
if ($qz) {
  while ($r = $qz->fetch_assoc()) {
    $zonas[] = $r;
    $mapZona[(int)$r['id']] = $r['nombre'];
  }
}

// Sucursales
$qs = $conn->query("SELECT id, zona_id, nombre FROM sucursales ORDER BY nombre ASC");
if ($qs) {
  while ($r = $qs->fetch_assoc()) {
    $sucursales[] = $r;
    $mapSucursal[(int)$r['id']] = $r['nombre'];
  }
}

/* ---------------------------------------
   Auxiliares de usuarios
----------------------------------------*/
function getUsuarios(mysqli $conn) {
  return $conn->query("SELECT * FROM usuarios ORDER BY id ASC");
}

/**
 * Guarda/actualiza usuario.
 * Devuelve ['ok'=>bool,'msg'=>string]
 */
function guardarUsuario(mysqli $conn, array $data): array {
  $id          = isset($data['id']) ? (int)$data['id'] : 0;
  $nombre      = $conn->real_escape_string(trim($data['nombre_completo'] ?? ''));
  $usuario     = $conn->real_escape_string(trim($data['usuario'] ?? ''));
  $rol         = $conn->real_escape_string(trim($data['rol'] ?? 'usuario'));
  $sucursal_id = isset($data['sucursal_id']) ? (int)$data['sucursal_id'] : 0;
  $zona_id     = isset($data['zona_id']) ? (int)$data['zona_id'] : 0;

  // Permisos finos
  $permisos = [
    'acceso_equipos', 'acceso_celulares', 'acceso_tickets',
    'acceso_refacciones', 'acceso_activos', 'acceso_conectividad'
  ];
  $vals = [];
  foreach ($permisos as $p) $vals[$p] = isset($data[$p]) ? 1 : 0;

  try {
    if ($id > 0) {
      // UPDATE (opcional password)
      $password_sql = "";
      if (!empty($data['password'])) {
        $password = password_hash($data['password'], PASSWORD_BCRYPT);
        $password_sql = ", password='{$password}'";
      }

      $sql = "UPDATE usuarios SET
                nombre_completo='{$nombre}',
                usuario='{$usuario}',
                rol='{$rol}',
                sucursal_id={$sucursal_id},
                zona_id={$zona_id},
                acceso_equipos={$vals['acceso_equipos']},
                acceso_celulares={$vals['acceso_celulares']},
                acceso_tickets={$vals['acceso_tickets']},
                acceso_refacciones={$vals['acceso_refacciones']},
                acceso_activos={$vals['acceso_activos']},
                acceso_conectividad={$vals['acceso_conectividad']}
                {$password_sql}
              WHERE id={$id}";

      if (!$conn->query($sql)) {
        // Duplicado de usuario en UPDATE también puede pasar
        if ($conn->errno === 1062) {
          return ['ok' => false, 'msg' => "Ya existe otro usuario con el nombre de usuario '{$usuario}'."];
        }
        return ['ok' => false, 'msg' => "Error al actualizar: {$conn->error}"];
      }
      return ['ok' => true, 'msg' => "Usuario actualizado correctamente."];

    } else {
      // INSERT (password requerido)
      $rawPass = trim($data['password'] ?? '');
      if ($rawPass === '') {
        return ['ok' => false, 'msg' => 'Debes capturar una contraseña para el nuevo usuario.'];
      }
      $password = password_hash($rawPass, PASSWORD_BCRYPT);

      $sql = "INSERT INTO usuarios
              (nombre_completo, usuario, password, rol, sucursal_id, zona_id,
               acceso_equipos, acceso_celulares, acceso_tickets, acceso_refacciones, acceso_activos, acceso_conectividad)
              VALUES
              ('{$nombre}','{$usuario}','{$password}','{$rol}',{$sucursal_id},{$zona_id},
               {$vals['acceso_equipos']},{$vals['acceso_celulares']},{$vals['acceso_tickets']},
               {$vals['acceso_refacciones']},{$vals['acceso_activos']},{$vals['acceso_conectividad']})";

      if (!$conn->query($sql)) {
        if ($conn->errno === 1062) {
          return ['ok' => false, 'msg' => "El nombre de usuario '{$usuario}' ya existe. Elige otro."];
        }
        return ['ok' => false, 'msg' => "Error al guardar: {$conn->error}"];
      }
      return ['ok' => true, 'msg' => "Usuario guardado correctamente."];
    }
  } catch (Throwable $e) {
    return ['ok' => false, 'msg' => "Excepción: " . $e->getMessage()];
  }
}

function eliminarUsuario(mysqli $conn, int $id): array {
  if ($id <= 0) return ['ok' => false, 'msg' => 'ID inválido'];
  if (!$conn->query("DELETE FROM usuarios WHERE id={$id}")) {
    return ['ok' => false, 'msg' => "Error al eliminar: {$conn->error}"];
  }
  return ['ok' => true, 'msg' => 'Usuario eliminado.'];
}

/* ---------------------------------------
   POST -> Redirect -> Get (PRG)
----------------------------------------*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $res = ['ok' => false, 'msg' => 'Operación no válida'];
  if (isset($_POST['guardar'])) {
    $res = guardarUsuario($conn, $_POST);
  } elseif (isset($_POST['eliminar'])) {
    $res = eliminarUsuario($conn, (int)($_POST['id'] ?? 0));
  }

  // PRG: redirige SIEMPRE, evitando reenvío con F5
  $type = $res['ok'] ? 'success' : 'error';
  $msg  = urlencode($res['msg']);
  header("Location: usuarios.php?type={$type}&msg={$msg}");
  exit;
}

/* ---------------------------------------
   GET normal: listar
----------------------------------------*/
$usuarios = getUsuarios($conn);

// Header (layout + menú)
include __DIR__ . "/_header.php";
?>

<div class="content-wrapper">
  <section class="content-header">
    <h1>Gestión de Usuarios</h1>
    <?php if (!empty($_GET['msg'])): ?>
      <div class="alert alert-<?= ($_GET['type'] ?? 'info') === 'success' ? 'success' : 'danger' ?> mt-2">
        <?= htmlspecialchars($_GET['msg']) ?>
      </div>
    <?php endif; ?>
  </section>

  <section class="content">
    <div class="card">
      <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0">Usuarios Registrados</h3>
        <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#modalUsuario">➕ Nuevo Usuario</button>
      </div>

      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-bordered table-striped align-middle">
            <thead class="table-dark">
              <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Usuario</th>
                <th>Rol</th>
                <th>Zona</th>
                <th>Sucursal</th>
                <th>Permisos</th>
                <th style="width:120px;">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($usuarios): while($u = $usuarios->fetch_assoc()): ?>
                <tr>
                  <td><?= (int)$u['id'] ?></td>
                  <td><?= htmlspecialchars($u['nombre_completo'] ?? '') ?></td>
                  <td><?= htmlspecialchars($u['usuario'] ?? '') ?></td>
                  <td><?= htmlspecialchars($u['rol'] ?? '') ?></td>
                  <td><?= htmlspecialchars($mapZona[(int)($u['zona_id'] ?? 0)] ?? '') ?></td>
                  <td><?= htmlspecialchars($mapSucursal[(int)($u['sucursal_id'] ?? 0)] ?? '') ?></td>
                  <td>
                    <?= !empty($u['acceso_equipos']) ? "🖥 Equipos " : "" ?>
                    <?= !empty($u['acceso_celulares']) ? "📱 Celulares " : "" ?>
                    <?= !empty($u['acceso_tickets']) ? "🎫 Tickets " : "" ?>
                    <?= !empty($u['acceso_refacciones']) ? "🔧 Refacciones " : "" ?>
                    <?= !empty($u['acceso_activos']) ? "📦 Activos " : "" ?>
                    <?= !empty($u['acceso_conectividad']) ? "🌐 Conectividad " : "" ?>
                  </td>
                  <td>
                    <button class="btn btn-sm btn-warning"
                            data-bs-toggle="modal"
                            data-bs-target="#modalUsuario"
                            onclick='editarUsuario(<?= json_encode($u, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>)'>✏️</button>
                    <form method="post" style="display:inline-block">
                      <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                      <button type="submit" name="eliminar" class="btn btn-sm btn-danger"
                              onclick="return confirm('¿Eliminar usuario?');">🗑</button>
                    </form>
                  </td>
                </tr>
              <?php endwhile; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </section>
</div>

<!-- MODAL USUARIO -->
<div class="modal fade" id="modalUsuario" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <form method="post" class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">Usuario</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <input type="hidden" name="id" id="id">

        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Nombre Completo</label>
            <input type="text" name="nombre_completo" id="nombre_completo" class="form-control" required>

            <label class="form-label mt-2">Usuario</label>
            <input type="text" name="usuario" id="usuario" class="form-control" required>

            <label class="form-label mt-2">Contraseña</label>
            <input type="password" name="password" id="password" class="form-control" placeholder="(Dejar vacío si no cambia)">
          </div>

          <div class="col-md-6">
            <label class="form-label">Rol</label>
            <select name="rol" id="rol" class="form-control">
              <option value="usuario">Usuario</option>
              <option value="sucursal">Sucursal</option>
              <option value="soporte">Soporte</option>
              <option value="admin">Admin</option>
              <option value="super_admin">Super Admin</option>
            </select>

            <label class="form-label mt-2">Zona</label>
            <select name="zona_id" id="zona_id" class="form-control">
              <option value="">-- Selecciona zona --</option>
              <?php foreach ($zonas as $z): ?>
                <option value="<?= (int)$z['id'] ?>"><?= htmlspecialchars($z['nombre']) ?></option>
              <?php endforeach; ?>
            </select>

            <label class="form-label mt-2">Sucursal</label>
            <select name="sucursal_id" id="sucursal_id" class="form-control">
              <option value="">-- Selecciona sucursal --</option>
              <?php foreach ($sucursales as $s): ?>
                <option value="<?= (int)$s['id'] ?>" data-zona="<?= (int)$s['zona_id'] ?>">
                  <?= htmlspecialchars($s['nombre']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <h5 class="mt-3">Permisos de Módulos</h5>
        <div class="row">
          <div class="col-md-6">
            <label><input type="checkbox" name="acceso_equipos" id="acceso_equipos"> 🖥 Equipos</label><br>
            <label><input type="checkbox" name="acceso_celulares" id="acceso_celulares"> 📱 Celulares</label><br>
            <label><input type="checkbox" name="acceso_tickets" id="acceso_tickets"> 🎫 Tickets</label><br>
          </div>
          <div class="col-md-6">
            <label><input type="checkbox" name="acceso_refacciones" id="acceso_refacciones"> 🔧 Refacciones</label><br>
            <label><input type="checkbox" name="acceso_activos" id="acceso_activos"> 📦 Activos</label><br>
            <label><input type="checkbox" name="acceso_conectividad" id="acceso_conectividad"> 🌐 Conectividad</label><br>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="submit" name="guardar" class="btn btn-success">Guardar</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
      </div>
    </form>
  </div>
</div>

<script>
function filtrarSucursalesPorZona(zonaId, valorActualSucursal = "") {
  const sel = document.getElementById('sucursal_id');
  const opts = sel.querySelectorAll('option');
  const z = String(zonaId || "");
  opts.forEach(opt => {
    if (!opt.value) { opt.hidden = false; return; }
    const zOpt = String(opt.getAttribute('data-zona') || "");
    opt.hidden = !(z === "" || zOpt === z);
  });
  if (valorActualSucursal) {
    const current = sel.querySelector(`option[value="${valorActualSucursal}"]`);
    if (!current || current.hidden) sel.value = "";
    else sel.value = valorActualSucursal;
  } else {
    const curr = sel.options[sel.selectedIndex];
    if (curr && curr.hidden) sel.value = "";
  }
}
document.getElementById('zona_id')?.addEventListener('change', function() {
  filtrarSucursalesPorZona(this.value);
});

function editarUsuario(data) {
  document.getElementById('id').value = data.id || '';
  document.getElementById('nombre_completo').value = data.nombre_completo || '';
  document.getElementById('usuario').value = data.usuario || '';
  document.getElementById('rol').value = data.rol || 'usuario';
  document.getElementById('password').value = "";

  const zId = data.zona_id ? String(data.zona_id) : "";
  const sId = data.sucursal_id ? String(data.sucursal_id) : "";
  document.getElementById('zona_id').value = zId;
  filtrarSucursalesPorZona(zId, sId);

  document.getElementById('acceso_equipos').checked       = (parseInt(data.acceso_equipos) === 1);
  document.getElementById('acceso_celulares').checked     = (parseInt(data.acceso_celulares) === 1);
  document.getElementById('acceso_tickets').checked       = (parseInt(data.acceso_tickets) === 1);
  document.getElementById('acceso_refacciones').checked   = (parseInt(data.acceso_refacciones) === 1);
  document.getElementById('acceso_activos').checked       = (parseInt(data.acceso_activos) === 1);
  document.getElementById('acceso_conectividad').checked  = (parseInt(data.acceso_conectividad) === 1);
}

document.getElementById('modalUsuario')?.addEventListener('show.bs.modal', (ev) => {
  const trigger = ev.relatedTarget;
  // Si NO se abrió desde el botón de editar, es "Nuevo"
  if (!trigger || trigger.tagName !== 'BUTTON' || trigger.textContent.indexOf('✏️') === -1) {
    document.getElementById('id').value = '';
    document.getElementById('nombre_completo').value = '';
    document.getElementById('usuario').value = '';
    document.getElementById('password').value = '';
    document.getElementById('rol').value = 'usuario';
    document.getElementById('zona_id').value = '';
    filtrarSucursalesPorZona('', '');
    ['acceso_equipos','acceso_celulares','acceso_tickets','acceso_refacciones','acceso_activos','acceso_conectividad']
      .forEach(id => document.getElementById(id).checked = false);
  }
});
</script>

<?php include __DIR__ . "/_footer.php"; ?>
<?php $conn->close(); ?>
