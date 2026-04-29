<?php
session_start(); 
include __DIR__ . "/../core/auth.php";        
include __DIR__ . "/../core/init.php";        
include __DIR__ . "/../core/permissions.php"; 

// 🚨 ESTE BLOQUE VA ANTES DE _header.php
if (isset($_GET['msg'])) {
    $_SESSION['flash_msg_ticket'] = $_GET['msg'];
    echo "<script>window.location.href='registrar_ticket.php';</script>";
    exit;
}

// 🚨 Validar rol antes de generar salida HTML
if (!in_array($_SESSION['rol'], ['admin', 'super_admin', 'supervisor', 'usuario'])) {
    header("Location: index.php");
    exit;
}

// ✅ Ahora sí, incluye layout visual
include __DIR__ . "/../core/_header.php";   

if (session_status() === PHP_SESSION_NONE) session_start();

$rol         = $_SESSION['rol'];
$sucursal_id = $_SESSION['sucursal_id'] ?? null;
$zona_id     = $_SESSION['zona_id'] ?? null;


// Generar folio automáticamente para el siguiente ticket
$ultimo = $conn->query("SELECT folio FROM tickets_soporte ORDER BY id DESC LIMIT 1")->fetch_assoc();
$numero = ($ultimo && preg_match('/TKT-(\d+)/', $ultimo['folio'], $m)) ? intval($m[1]) + 1 : 1;
$folio  = 'TKT-' . str_pad($numero, 6, '0', STR_PAD_LEFT);

// Tipos predefinidos
$tipos_problema = ["PRENDAFLEX", "SOPORTE", "IMPRESORA", "CHECADOR", "CAMARA", "WINDOWS"];
?>
<section class="content">
  <div class="container-fluid pt-3">
    <h3 class="text-primary mb-4">Registrar Ticket de Soporte</h3>

    <form id="formTicket" method="POST" action="guardar_ticket.php" enctype="multipart/form-data">
      <!-- FOLIO -->
      <div class="form-floating mb-3">
        <input type="text" class="form-control" value="<?= htmlspecialchars($folio) ?>" readonly>
        <label>Folio</label>
        <!-- Folio oculto para que viaje al guardar -->
        <input type="hidden" name="folio" value="<?= htmlspecialchars($folio) ?>">
      </div>

      <!-- ORIGEN -->
      <div class="mb-3">
        <label class="form-label">Origen</label>
        <select name="origen" id="origen" class="form-select" required <?= $rol !== 'super_admin' ? 'readonly disabled' : '' ?>>
          <option value="Sucursal" <?= ($rol !== 'super_admin' && $sucursal_id) ? 'selected' : '' ?>>Sucursal</option>
          <option value="Corporativo" <?= ($rol !== 'super_admin' && !$sucursal_id) ? 'selected' : '' ?>>Corporativo</option>
        </select>
      </div>

      <!-- SUCURSAL -->
      <?php
      if (in_array($rol, ['admin', 'super_admin'])) {
          $sucursales = $conn->query("SELECT id, nombre FROM sucursales ORDER BY nombre ASC");
          ?>
          <div class="mb-3" id="grupoSucursal" style="display:none;">
            <label class="form-label">Sucursal</label>
            <input type="hidden" name="sucursal_id_corporativo" value="5">
            <select name="sucursal_id" id="sucursal_id" class="form-select">
              <option value="">Seleccionar sucursal</option>
              <?php while ($row = $sucursales->fetch_assoc()): ?>
                <option value="<?= (int)$row['id'] ?>"><?= htmlspecialchars($row['nombre']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <?php
      } elseif ($rol === 'supervisor') {
          if ($sucursal_id !== null && is_numeric($sucursal_id)) {
              $res = $conn->query("SELECT nombre FROM sucursales WHERE id = ".intval($sucursal_id));
              $nombre_sucursal = ($res && $res->num_rows > 0) ? $res->fetch_assoc()['nombre'] : 'Sucursal no encontrada';
              echo '<script>var bloquearOrigen = true;</script>';
              ?>
              <input type="hidden" name="sucursal_id" value="<?= (int)$sucursal_id ?>">
              <div class="mb-3">
                <label class="form-label">Sucursal</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($nombre_sucursal) ?>" readonly>
              </div>
              <?php
          } else {
              $res = ($zona_id !== null)
                ? $conn->query("SELECT id, nombre FROM sucursales WHERE zona_id = ".intval($zona_id)." ORDER BY nombre ASC")
                : $conn->query("SELECT id, nombre FROM sucursales ORDER BY nombre ASC");
              ?>
              <div class="mb-3" id="grupoSucursal" style="display:none;">
                <label class="form-label">Sucursal</label>
                <select name="sucursal_id" id="sucursal_id" class="form-select">
                  <option value="">Seleccionar sucursal</option>
                  <?php while ($row = $res->fetch_assoc()): ?>
                    <option value="<?= (int)$row['id'] ?>"><?= htmlspecialchars($row['nombre']) ?></option>
                  <?php endwhile; ?>
                </select>
              </div>
              <?php
          }
      } else {
          if ($sucursal_id !== null && is_numeric($sucursal_id)) {
              $res = $conn->query("SELECT nombre FROM sucursales WHERE id = ".intval($sucursal_id));
              $nombre_sucursal = ($res && $res->num_rows > 0) ? $res->fetch_assoc()['nombre'] : 'Sucursal no encontrada';
          } else {
              $nombre_sucursal = 'Sucursal no asignada';
          }
          echo '<script>var bloquearOrigen = true;</script>';
          ?>
          <input type="hidden" name="sucursal_id" value="<?= (int)$sucursal_id ?>">
          <div class="mb-3">
            <label class="form-label">Sucursal</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($nombre_sucursal) ?>" readonly>
          </div>
          <?php
      }
      ?>

      <!-- EMPLEADO -->
      <div class="form-floating mb-3">
        <input type="number" class="form-control" name="numero_empleado" id="numero_empleado" placeholder="Número de empleado">
        <label for="numero_empleado">Número de empleado</label>
      </div>

      <div class="form-floating mb-3">
        <input type="text" class="form-control" name="nombre_reporta" id="nombre_reporta" readonly required placeholder="Nombre del empleado">
        <label for="nombre_reporta">Nombre de quien reporta</label>
      </div>

      <!-- TIPO PROBLEMA -->
      <div class="mb-3">
        <label class="form-label">Tipo de Problema</label>
        <select name="tipo_problema" id="tipo_problema" class="form-select" onchange="mostrarOtroTipo()" required>
          <option value="">Seleccionar</option>
          <?php foreach ($tipos_problema as $tipo): ?>
            <option value="<?= htmlspecialchars($tipo) ?>"><?= htmlspecialchars($tipo) ?></option>
          <?php endforeach; ?>
          <option value="Otro">Otro...</option>
        </select>
      </div>

      <div class="form-floating mb-3" id="otro_tipo_div" style="display:none;">
        <input type="text" name="otro_tipo" id="otro_tipo" class="form-control" placeholder="Especifique otro">
        <label for="otro_tipo">Especifique otro tipo</label>
      </div>

      <!-- DESCRIPCIÓN -->
      <div class="form-floating mb-3">
        <textarea name="descripcion" class="form-control" style="height:100px" required></textarea>
        <label for="descripcion">Descripción</label>
      </div>

      <!-- PRIORIDAD -->
      <div class="mb-3">
        <label class="form-label">Prioridad</label>
        <select name="prioridad" class="form-select border-danger" required>
          <option value="">Seleccionar</option>
          <option value="Alta">Alta 🔴</option>
          <option value="Media">Media 🟠</option>
          <option value="Baja">Baja 🟢</option>
        </select>
      </div>

      <!-- CONTACTO -->
      <div class="mb-3">
        <label class="form-label">Medio de contacto</label>
        <select name="medio_contacto" class="form-select">
          <option value="">Seleccionar</option>
          <option value="WhatsApp">WhatsApp</option>
          <option value="Teléfono">Teléfono</option>
          <option value="Correo">Correo</option>
        </select>
      </div>

      <div class="form-floating mb-3">
        <input type="text" name="numero_incidente" class="form-control" placeholder="Ej: 123456">
        <label for="numero_incidente">Número de incidente (BESTE, etc)</label>
      </div>

      <!-- IMAGEN -->
      <div class="mb-4">
        <label class="form-label">Imagen (opcional)</label>
        <input type="file" name="imagen" class="form-control" accept="image/*">
      </div>

      <div class="text-end">
        <!-- Botón tipo button: abrimos WA en el click y luego enviamos -->
        <button type="button" id="btnWhatsSubmit" class="btn btn-success px-4">
          <i class="fas fa-save"></i> Registrar Ticket
        </button>
      </div>
    </form>
  </div>
</section>

<!-- JS: mostrar/ocultar grupo sucursal según origen -->
<script>
document.addEventListener('DOMContentLoaded', function () {
  const origenSelect = document.getElementById('origen');
  const grupoSucursal = document.getElementById('grupoSucursal');
  if (origenSelect && grupoSucursal) {
    const toggle = () => {
      if (origenSelect.value === 'Sucursal') {
        grupoSucursal.style.display = 'block';
      } else {
        grupoSucursal.style.display = 'none';
        const sucursalSelect = document.getElementById('sucursal_id');
        if (sucursalSelect) sucursalSelect.value = '';
      }
    };
    origenSelect.addEventListener('change', toggle);
    toggle();
  }
});
</script>

<script>
// Bloquear el campo ORIGEN si el usuario tiene sucursal fija
window.addEventListener('DOMContentLoaded', function () {
  if (typeof bloquearOrigen !== 'undefined' && bloquearOrigen) {
    const origen = document.getElementById('origen');
    if (origen) {
      origen.value = 'Sucursal';
      origen.setAttribute('readonly', 'readonly');
      origen.setAttribute('disabled', 'disabled');
      mostrarCampoSucursal();
    }
  }
});

function mostrarCampoSucursal() {
  const origen = document.getElementById('origen');
  const grupo = document.getElementById('grupoSucursal');
  if (origen && grupo) {
    grupo.style.display = (origen.value === 'Sucursal') ? 'block' : 'none';
  }
}

function mostrarOtroTipo() {
  const tipo = document.getElementById('tipo_problema').value;
  document.getElementById('otro_tipo_div').style.display = (tipo === 'Otro') ? 'block' : 'none';
}

// Buscar nombre desde número de empleado
document.getElementById("numero_empleado")?.addEventListener("blur", function() {
  const numero = this.value.trim();
  if (numero !== '') {
    fetch("buscar_nombre_empleado.php?numero=" + encodeURIComponent(numero))
      .then(res => res.json())
      .then(data => {
        const inp = document.getElementById("nombre_reporta");
        if (inp) inp.value = data.nombre || '';
      });
  }
});
</script>

<?php if (isset($_SESSION['flash_msg_ticket'])): ?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
Swal.fire({
  title: '¡Ticket registrado!',
  text: 'Folio generado: <?= htmlspecialchars($_SESSION['flash_msg_ticket']) ?>',
  icon: 'success',
  confirmButtonText: 'Aceptar',
  timer: 3000,
  timerProgressBar: true
});
// Quitar el querystring por si el navegador lo hubiera cacheado
if (history.replaceState) {
  history.replaceState(null, '', location.pathname);
}
</script>
<?php unset($_SESSION['flash_msg_ticket']); endif; ?>

<!-- JS: WhatsApp Web al click y luego submit del form  

// JS: WhatsApp Web al click y luego submit del form-->

<script>
(function () {
  const form = document.getElementById('formTicket');
  const btn  = document.getElementById('btnWhatsSubmit');
  if (!form || !btn) return;

  function val(sel) {
    const el = document.querySelector(sel);
    return el ? (el.value || '').trim() : '';
  }

  btn.addEventListener('click', function () {
    try {
      const folio           = val('input[name="folio"]') || 'N/D';
      const origen          = val('#origen') || 'N/D';

      // Sucursal (nombre o id)
      let sucursalNombre = '';
      const sucSel = document.getElementById('sucursal_id');
      if (sucSel && sucSel.selectedIndex >= 0) {
        sucursalNombre = (sucSel.options[sucSel.selectedIndex]?.text || '').trim();
      } else {
        const grupos = Array.from(document.querySelectorAll('div.mb-3'));
        const gSuc = grupos.find(g => (g.querySelector('label')?.innerText.trim() === 'Sucursal'));
        const inpRead = gSuc?.querySelector('input.form-control[readonly]');
        if (inpRead && inpRead.value) sucursalNombre = inpRead.value.trim();
      }

      const numeroEmpleado  = val('#numero_empleado');
      const nombreReporta   = val('#nombre_reporta');
      const tipo            = (document.getElementById('tipo_problema')?.value || '').trim();
      const otroTipo        = val('#otro_tipo');
      const tipoFinal       = (tipo === 'Otro' && otroTipo) ? otroTipo : tipo;
      const descripcionRaw  = (document.querySelector('textarea[name="descripcion"]')?.value || '');
      const descripcion     = descripcionRaw.replace(/\s+/g,' ').slice(0, 900);
      const prioridad       = val('select[name="prioridad"]');
      const medioContacto   = val('select[name="medio_contacto"]');
      const numeroIncidente = val('input[name="numero_incidente"]');
      const fecha           = new Date().toLocaleString('es-MX', { timeZone: 'America/Monterrey' });

      const partes = [
        '🆕 *Ticket de Soporte Registrado*',
        `*Folio:* ${folio}`,
        `*Origen:* ${origen}`,
        (sucursalNombre ? `*Sucursal:* ${sucursalNombre}` : ''),
        `*Reporta:* ${nombreReporta || 'N/D'} ${numeroEmpleado ? '#' + numeroEmpleado : ''}`,
        `*Tipo:* ${tipoFinal || 'N/D'}`,
        `*Prioridad:* ${prioridad || 'N/D'}`,
        `*Medio:* ${medioContacto || 'N/D'}`,
        (numeroIncidente ? `*Incidente:* ${numeroIncidente}` : ''),
        `*Fecha:* ${fecha}`,
        '',
        `*Descripción:* ${descripcion || 'N/D'}`
      ].filter(Boolean).join('\n');

      const numeroDestino = '5218117751710'; // MX + tu número
      const waUrl  = `https://wa.me/${numeroDestino}?text=${encodeURIComponent(partes)}`;
      const apiUrl = `https://api.whatsapp.com/send?phone=${numeroDestino}&text=${encodeURIComponent(partes)}`;

      // Abrir WhatsApp Web (gesto de usuario -> click)
      let w = window.open(waUrl, '_blank');
      if (!w || w.closed) {
        w = window.open(apiUrl, '_blank');
      }

      // Enviar el formulario en la pestaña actual
      setTimeout(() => form.submit(), 400);
    } catch (e) {
      console.error('WA error:', e);
      form.submit();
    }
  });
})();
</script>


<?php $conn->close(); ?>
