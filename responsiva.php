<?php
session_start(); 
include __DIR__ . "/core/auth.php";        
include __DIR__ . "/core/init.php";        
include __DIR__ . "/core/permissions.php"; 
include __DIR__ . "/core/_header.php";  

// ✅ Permitir acceso a admin y super_admin
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['admin', 'super_admin'])) {
    header("Location: inicio_usuario.php");
    exit;
}

/* ========= AUTOLLENADO POR GET ========= */
$equipo_id       = isset($_GET['equipo_id']) ? (int)$_GET['equipo_id'] : 0;
$numero_empleado = isset($_GET['numero_empleado']) ? (int)$_GET['numero_empleado'] : 0;

$equipo = null;
$empleado = null;

if ($equipo_id > 0) {
  $stmtEq = $conn->prepare("SELECT id, familia, marca, modelo, no_serie, procesador, ram AS memoria, disco_duro, costo, fecha_ingreso 
                            FROM equipos WHERE id=? LIMIT 1");
  $stmtEq->bind_param('i', $equipo_id);
  $stmtEq->execute();
  $equipo = $stmtEq->get_result()->fetch_assoc();
}

if ($numero_empleado > 0) {
  $stmtEm = $conn->prepare("SELECT numero_empleado, CONCAT(nombre,' ',ap_paterno,' ',ap_materno) AS nombre, puesto 
                            FROM empleados WHERE numero_empleado=? LIMIT 1");
  $stmtEm->bind_param('i', $numero_empleado);
  $stmtEm->execute();
  $empleado = $stmtEm->get_result()->fetch_assoc();
}

$h = fn($a,$k,$d='') => isset($a[$k]) && $a[$k]!=='' ? htmlspecialchars($a[$k]) : $d;
$hoy = date('Y-m-d');
?>

<section class="content">
  <div class="container-fluid pt-3">
    <h2 class="text-primary mb-4">Generar Carta Responsiva</h2>

    <div class="card shadow-sm">
      <div class="card-header bg-primary text-white">
        <h5 class="mb-0">Datos para la Carta Responsiva</h5>
      </div>
      <div class="card-body">
        <form action="mod_equipos/generate_responsiva.php" method="post" novalidate>
          <!-- 🔒 Contexto necesario para generate_responsiva.php -->
          <input type="hidden" name="equipo_id" value="<?= (int)$equipo_id ?>">
          <input type="hidden" name="numero_empleado" value="<?= (int)$numero_empleado ?>">

          <div class="row g-3">
            <div class="col-md-6">
              <label for="fecha" class="form-label">Fecha de Creación</label>
              <input type="date" class="form-control" id="fecha" name="fecha" required
                     value="<?= $hoy ?>">
            </div>

            <div class="col-md-6">
              <label for="marca" class="form-label">Marca del Equipo</label>
              <input type="text" class="form-control" id="marca" name="marca" required
                     value="<?= $equipo ? $h($equipo,'marca') : '' ?>">
            </div>

            <div class="col-md-6">
              <label for="modelo" class="form-label">Modelo del Equipo</label>
              <input type="text" class="form-control" id="modelo" name="modelo" required
                     value="<?= $equipo ? $h($equipo,'modelo') : '' ?>">
            </div>

            <div class="col-md-6">
              <label for="tipo" class="form-label">Tipo de Equipo</label>
              <input type="text" class="form-control" id="tipo" name="tipo" required
                     value="<?= $equipo ? $h($equipo,'familia') : '' ?>">
            </div>

            <div class="col-md-6">
              <label for="ns" class="form-label">Número de Serie (N/S)</label>
              <input type="text" class="form-control" id="ns" name="ns" required
                     value="<?= $equipo ? $h($equipo,'no_serie') : '' ?>">
            </div>

            <div class="col-md-6">
              <label for="procesador" class="form-label">Procesador</label>
              <input type="text" class="form-control" id="procesador" name="procesador" required
                     value="<?= $equipo ? $h($equipo,'procesador') : '' ?>">
            </div>

            <div class="col-md-6">
              <label for="memoria" class="form-label">Memoria</label>
              <input type="text" class="form-control" id="memoria" name="memoria" required
                     value="<?= $equipo ? $h($equipo,'memoria') : '' ?>">
            </div>

            <div class="col-md-6">
              <label for="disco_duro" class="form-label">Disco Duro</label>
              <input type="text" class="form-control" id="disco_duro" name="disco_duro" required
                     value="<?= $equipo ? $h($equipo,'disco_duro') : '' ?>">
            </div>

            <div class="col-md-6">
              <label for="nombre" class="form-label">Nombre del Usuario</label>
              <input type="text" class="form-control" id="nombre" name="nombre" required
                     value="<?= $empleado ? $h($empleado,'nombre') : '' ?>">
            </div>

            <div class="col-md-6">
              <label for="puesto" class="form-label">Puesto del Usuario</label>
              <input type="text" class="form-control" id="puesto" name="puesto" required
                     value="<?= $empleado ? $h($empleado,'puesto') : '' ?>">
            </div>

            <div class="col-md-6">
              <label for="fecha_adquisicion" class="form-label">Fecha de Adquisición</label>
              <input type="date" class="form-control" id="fecha_adquisicion" name="fecha_adquisicion" required
                     value="<?= ($equipo && !empty($equipo['fecha_ingreso'])) ? date('Y-m-d', strtotime($equipo['fecha_ingreso'])) : $hoy ?>">
            </div>

            <div class="col-md-6">
              <label for="costo" class="form-label">Costo Total</label>
              <input type="number" step="0.01" class="form-control" id="costo" name="costo" required
                     value="<?= $equipo ? $h($equipo,'costo','0.00') : '0.00' ?>">
            </div>

            <div class="col-12 text-end mt-3">
              <button type="submit" class="btn btn-success px-4">
                <i class="fas fa-file-alt"></i> Generar Carta
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>

  </div>
</section>
