<?php
session_start();

// === Incluye primero lo mínimo para validar sesión/rol ===
include __DIR__ . "/../core/auth.php";
include __DIR__ . "/../core/init.php";
include __DIR__ . "/../core/permissions.php";

// ✅ Bloquea si no tiene rol válido (evita redirecciones raras de otros includes)
if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], ['admin','super_admin'])) {
    header("Location: /inventario/mod_equipos/equipos.php");
    exit;
}

// (Opcional) si tienes helper de permisos:
// require_access('equipos');

// Ya con acceso validado, incluye layout/header
include __DIR__ . "/../core/_header.php";

// Cargar sucursales
$sucursales = $conn->query("SELECT id, nombre FROM sucursales ORDER BY nombre ASC");

// MODO EDICIÓN
$modo_edicion = false;
$datos_equipo = [];

if (isset($_GET['id'])) {
    $modo_edicion = true;
    $id_equipo = (int)$_GET['id'];
    $consulta = $conn->query("SELECT * FROM equipos WHERE id = $id_equipo LIMIT 1");
    if ($consulta && $consulta->num_rows > 0) {
        $datos_equipo = $consulta->fetch_assoc();
    } else {
        echo "<script>alert('Equipo no encontrado'); window.location='equipos.php';</script>";
        exit;
    }
}

?>
<section class="content">
  <div class="container-fluid">
    <h3 class="mb-4 text-primary"><?= $modo_edicion ? "Editar Equipo #".$datos_equipo['id'] : "Registrar Nuevo Equipo" ?></h3>

    <!-- IMPORTANTE: action relativo a ESTE folder -->
    <form method="POST" action="<?= $modo_edicion ? 'actualizar_equipo.php' : 'guardar_equipo.php' ?>" enctype="multipart/form-data">
      <?php if ($modo_edicion): ?>
        <input type="hidden" name="id" value="<?= (int)$datos_equipo['id'] ?>">
      <?php endif; ?>

      <div class="row">
        <div class="col-md-6">
          <div class="mb-3">
            <label>Familia</label>
            <select name="familia" id="familia" class="form-control" required>
              <option value="">Seleccionar</option>
              <?php
                $familias = ["LAPTOP","PC","Disco Duro","Impresora Boleta","Impresora Tickets","Cámara Web","Teclado","Mouse","Monitor","Memoria RAM","Lector de Huellas","Celular","Otros"];
                foreach ($familias as $f) {
                  $sel = ($modo_edicion && ($datos_equipo['familia'] ?? '') === $f) ? 'selected' : '';
                  echo "<option value=\"{$f}\" {$sel}>{$f}</option>";
                }
              ?>
            </select>
          </div>

          <div class="mb-3"><label>SKU</label>
            <input type="text" name="sku" class="form-control" required value="<?= $modo_edicion ? htmlspecialchars($datos_equipo['sku']) : '' ?>">
          </div>

          <div class="mb-3"><label>Revisión</label>
            <input type="text" name="revision" class="form-control" value="<?= $modo_edicion ? htmlspecialchars($datos_equipo['revision']) : '' ?>">
          </div>

          <div class="mb-3"><label>Contrato</label>
            <input type="text" name="contrato" class="form-control" value="<?= $modo_edicion ? htmlspecialchars($datos_equipo['contrato']) : '' ?>">
          </div>

          <div class="mb-3"><label>Descripción</label>
            <textarea name="descripcion" class="form-control" required><?= $modo_edicion ? htmlspecialchars($datos_equipo['descripcion']) : '' ?></textarea>
          </div>

          <div class="mb-3"><label>Costo</label>
            <input type="number" name="costo" step="0.01" class="form-control" required value="<?= $modo_edicion ? htmlspecialchars($datos_equipo['costo']) : '' ?>">
          </div>
        </div>

        <div class="col-md-6">
          <div id="campos-especificos"></div>

          <div class="mb-3">
            <label for="sucursal">Sucursal</label>
            <select name="sucursal_id" class="form-control" required>
              <option value="">Seleccionar</option>
              <?php if ($sucursales) while($s = $sucursales->fetch_assoc()): ?>
                <option value="<?= (int)$s['id'] ?>" <?= ($modo_edicion && (int)$datos_equipo['sucursal_id'] === (int)$s['id']) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($s['nombre']) ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>

          <div class="mb-3">
            <label>Fecha de Ingreso</label>
            <input type="datetime-local" name="fecha_ingreso" class="form-control" required
              value="<?= $modo_edicion && !empty($datos_equipo['fecha_ingreso'])
                        ? date('Y-m-d\TH:i', strtotime($datos_equipo['fecha_ingreso']))
                        : date('Y-m-d\TH:i') ?>">
          </div>
        </div>
      </div>

      <div class="row mt-4">
        <?php for ($i=1; $i<=3; $i++): ?>
          <div class="col-md-4">
            <div class="p-3 border rounded bg-light text-center">
              <label class="form-label d-block">Foto <?= $i ?></label>
             <?php if ($modo_edicion && !empty($datos_equipo["foto_registro{$i}"])): 
    $src = '/inventario/' . ltrim($datos_equipo["foto_registro{$i}"], '/');
?>
  <img 
    src="<?= htmlspecialchars($src) ?>" 
    alt="foto<?= $i ?>" 
    class="mb-2 img-fluid rounded shadow" 
    style="max-height:180px;object-fit:contain;cursor:pointer;"
    onclick="ampliarFoto('<?= htmlspecialchars($src) ?>')">
<?php endif; ?>


              <input type="file" name="foto<?= $i ?>" class="form-control mb-2" accept="image/*">
              <button type="button" class="btn btn-sm btn-outline-primary" onclick="activarCamara(<?= $i ?>)">Usar Cámara</button>
              <input type="hidden" id="captured_photo<?= $i ?>" name="captured_photo<?= $i ?>">
              <div id="preview<?= $i ?>" class="mt-2"></div>
            </div>
          </div>
        <?php endfor; ?>
      </div>

      <div class="text-end mt-4">
        <button type="submit" class="btn btn-success"><?= $modo_edicion ? "Guardar Cambios" : "Guardar Equipo" ?></button>
        <a href="equipos.php" class="btn btn-secondary">Cancelar</a>
      </div>
    </form>
  </div>
</section>

<!-- 🔹 Modal para ampliar imagen -->
<div class="modal fade" id="modalAmpliarFoto" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-xl">
    <div class="modal-content bg-dark text-center">
      <div class="modal-body p-0">
        <img id="imgAmpliada" src="" alt="Foto ampliada" style="max-width:100%; max-height:90vh;">
      </div>
      <div class="modal-footer border-0 justify-content-center">
        <button type="button" class="btn btn-light" data-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<script>
function ampliarFoto(src) {
  const modalImg = document.getElementById('imgAmpliada');
  modalImg.src = src;
  $('#modalAmpliarFoto').modal('show');
}
</script>


<script>
// === Cámara simple ===
function activarCamara(i) {
  const preview = document.getElementById('preview' + i);
  const video   = document.createElement('video');
  const canvas  = document.createElement('canvas');
  const boton   = document.createElement('button');

  boton.textContent = "Tomar Foto";
  boton.type = "button";
  boton.className = "btn btn-primary btn-sm mt-2";

  preview.innerHTML = '';
  preview.appendChild(video);
  preview.appendChild(boton);

  navigator.mediaDevices.getUserMedia({ video: true })
    .then(stream => {
      video.srcObject = stream;
      video.play();

      boton.onclick = () => {
        canvas.width  = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0);
        const base64 = canvas.toDataURL("image/png");
        document.getElementById('captured_photo' + i).value = base64;
        preview.innerHTML = `<img src="${base64}" class="img-fluid rounded shadow" style="max-height:180px;object-fit:contain;">`;
        stream.getTracks().forEach(t => t.stop());
      };
    })
    .catch(() => alert("No se pudo acceder a la cámara"));
}

// === Campos específicos por familia (JS corregido) ===
document.addEventListener("DOMContentLoaded", function () {
  const familiaSelect = document.getElementById("familia");
  const contenedor    = document.getElementById("campos-especificos");
  const modoEdicion   = <?= $modo_edicion ? 'true' : 'false' ?>;
  const datosEquipo   = <?= $modo_edicion ? json_encode($datos_equipo, JSON_UNESCAPED_UNICODE) : '{}' ?>;

  function generarCampos(familia) {
    if (!familia) { contenedor.innerHTML = ""; return; }

    const val = (familia || '').toLowerCase();
    let html = "";

    if (val === "laptop" || val === "pc") {
      html = `
        <label>Marca</label><input type="text" name="marca" class="form-control mb-2" value="${datosEquipo.marca || ''}">
        <label>Modelo</label><input type="text" name="modelo" class="form-control mb-2" value="${datosEquipo.modelo || ''}">
        <label>Windows</label><input type="text" name="windows" class="form-control mb-2" value="${datosEquipo.windows || ''}">
        <label>Disco Duro</label><input type="text" name="disco_duro" class="form-control mb-2" value="${datosEquipo.disco_duro || ''}">
        <label>RAM</label><input type="text" name="ram" class="form-control mb-2" value="${datosEquipo.ram || ''}">
        <label>Procesador</label><input type="text" name="procesador" class="form-control mb-2" value="${datosEquipo.procesador || ''}">
        <label>Número de Serie</label><input type="text" name="no_serie" class="form-control mb-2" value="${datosEquipo.no_serie || ''}">
        <label>Estado</label>
        <select name="estado" class="form-control mb-2">
          <option value="Nuevo"  ${datosEquipo.estado === 'Nuevo'  ? 'selected' : ''}>Nuevo</option>
          <option value="Usado"  ${datosEquipo.estado === 'Usado'  ? 'selected' : ''}>Usado</option>
          <option value="Dañado" ${datosEquipo.estado === 'Dañado' ? 'selected' : ''}>Dañado</option>
        </select>
      `;
    } else if (val === "disco duro") {
      html = `
        <label>Marca</label><input type="text" name="marca" class="form-control mb-2" value="${datosEquipo.marca || ''}">
        <label>Modelo</label><input type="text" name="modelo" class="form-control mb-2" value="${datosEquipo.modelo || ''}">
        <label>Tipo (SSD, NVMe, Mecánico)</label><input type="text" name="tipo_disco" class="form-control mb-2" value="${datosEquipo.tipo_disco || ''}">
        <label>Capacidad</label><input type="text" name="capacidad" class="form-control mb-2" value="${datosEquipo.capacidad || ''}">
      `;
    } else if (val === "celular") {
      html = `
        <label>Número Teléfono</label><input type="text" name="telefono" class="form-control mb-2" value="${datosEquipo.telefono || ''}">
        <label>IMEI</label><input type="text" name="imei" class="form-control mb-2" value="${datosEquipo.imei || ''}">
        <label>Marca</label><input type="text" name="marca" class="form-control mb-2" value="${datosEquipo.marca || ''}">
        <label>Modelo</label><input type="text" name="modelo" class="form-control mb-2" value="${datosEquipo.modelo || ''}">
        <label>Almacenamiento</label><input type="text" name="almacenamiento" class="form-control mb-2" value="${datosEquipo.almacenamiento || ''}">
        <label>Memoria RAM</label><input type="text" name="ram" class="form-control mb-2" value="${datosEquipo.ram || ''}">
        <label>Número de Serie</label><input type="text" name="no_serie" class="form-control mb-2" value="${datosEquipo.no_serie || ''}">
        <label>Plan</label><input type="text" name="plan" class="form-control mb-2" value="${datosEquipo.plan || ''}">
        <label>Renta</label><input type="number" step="0.01" name="renta" class="form-control mb-2" value="${datosEquipo.renta || ''}">
        <label>Duración del contrato</label><input type="text" name="duracion" class="form-control mb-2" value="${datosEquipo.duracion || ''}">
        <label>Fecha de Término</label><input type="date" name="termino" class="form-control mb-2" value="${datosEquipo.termino || ''}">
        <label>MDM</label><input type="text" name="mdm" class="form-control mb-2" value="${datosEquipo.mdm || ''}">
        <label>Fecha de Vencimiento</label><input type="date" name="vencimiento" class="form-control mb-2" value="<?= $modo_edicion ? htmlspecialchars($datos_equipo['vencimiento'] ?? '') : '' ?>">
      `;
    } else if (["teclado","mouse","cámara web","impresora boleta","impresora tickets","memoria ram","lector de huellas","otros","monitor"].includes(val)) {
      html = `
        <label>Marca</label><input type="text" name="marca" class="form-control mb-2" value="${datosEquipo.marca || ''}">
        <label>Modelo</label><input type="text" name="modelo" class="form-control mb-2" value="${datosEquipo.modelo || ''}">
      `;
      if (val === "monitor") {
        html += `<label>Tamaño</label><input type="text" name="tamano" class="form-control mb-2" value="${datosEquipo.tamano || ''}">`;
      } else if (val === "memoria ram") {
        html += `<label>Capacidad</label><input type="text" name="capacidad" class="form-control mb-2" value="${datosEquipo.capacidad || ''}">`;
      }
    }

    contenedor.innerHTML = html;
  }

  // Al cargar
  generarCampos(<?= $modo_edicion ? json_encode($datos_equipo['familia'] ?? '') : "''" ?>);

  // Al cambiar
  familiaSelect.addEventListener("change", function () {
    generarCampos(this.value);
  });
});
</script>

<?php $conn->close(); ?>
