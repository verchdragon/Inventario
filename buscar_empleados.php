<?php
include 'auth.php';
include 'layout.php';
include 'conexion.php';

// Folio automático
$ultimo = $conn->query("SELECT folio FROM tickets_soporte ORDER BY id DESC LIMIT 1")->fetch_assoc();
$numero = ($ultimo && preg_match('/TKT-(\d+)/', $ultimo['folio'], $m)) ? intval($m[1]) + 1 : 1;
$folio = 'TKT-' . str_pad($numero, 6, '0', STR_PAD_LEFT);

// Obtener tipos de problema
$tipos_problema = ["PRENDAFLEX", "SOPORTE", "IMPRESORA", "CHECADOR", "CAMARA", "WINDOWS"];
?>

<section class="content">
  <div class="container-fluid pt-3">
    <h3 class="text-primary mb-4">Registrar Ticket de Soporte</h3>

    <form method="POST" action="guardar_ticket.php" enctype="multipart/form-data">
      <!-- Datos del Reporte -->
      <h5 class="text-secondary">Datos del Reporte</h5>
      <div class="form-floating mb-3">
        <input type="text" class="form-control" value="<?= $folio ?>" readonly id="folioInput">
        <label for="folioInput">Folio</label>
      </div>

      <div class="mb-3">
        <label for="origen" class="form-label">Origen</label>
        <select name="origen" id="origen" class="form-select" required onchange="mostrarCampoSucursal()">
          <option value="">Seleccionar</option>
          <option value="Sucursal">Sucursal</option>
          <option value="Corporativo">Corporativo</option>
        </select>
      </div>

      <div class="mb-3" id="grupoSucursal" style="display:none;">
        <label class="form-label">Sucursal</label>
        <input type="hidden" name="sucursal_id_corporativo" id="sucursal_id_corporativo" value="5">
        <select name="sucursal_id" id="sucursal_id" class="form-select">
          <option value="">Seleccionar sucursal</option>
          <?php
            $sucursales = $conn->query("SELECT id, nombre FROM sucursales ORDER BY nombre ASC");
            while($row = $sucursales->fetch_assoc()):
          ?>
            <option value="<?= $row['id'] ?>"><?= $row['nombre'] ?></option>
          <?php endwhile; ?>
        </select>
      </div>

      <div class="form-floating mb-3">
        <input type="number" class="form-control" id="numero_empleado" name="numero_empleado" placeholder="Número de empleado">
        <label for="numero_empleado">Número de empleado</label>
      </div>

      <div class="form-floating mb-3">
        <input type="text" name="nombre_reporta" class="form-control" id="nombre_reporta" placeholder="Juan Pérez" required readonly>
        <label for="nombre_reporta">Nombre de quien reporta</label>
      </div>

      <!-- Descripción del Problema -->
      <h5 class="text-secondary mt-4">Descripción del Problema</h5>

      <div class="mb-3">
        <label for="tipo_problema" class="form-label">Tipo de Problema</label>
        <select name="tipo_problema" id="tipo_problema" class="form-select" onchange="mostrarOtroTipo()" required>
          <option value="">Seleccionar</option>
          <?php foreach ($tipos_problema as $tipo): ?>
            <option value="<?= $tipo ?>"><?= $tipo ?></option>
          <?php endforeach; ?>
          <option value="Otro">Otro...</option>
        </select>
      </div>

      <div class="form-floating mb-3" id="otro_tipo_div" style="display:none;">
        <input type="text" name="otro_tipo" id="otro_tipo" class="form-control" placeholder="Especifique el tipo de problema">
        <label for="otro_tipo">Especifique otro tipo</label>
      </div>

      <div class="form-floating mb-3">
        <textarea name="descripcion" class="form-control" id="descripcion" style="height: 100px" placeholder="Describa el problema..." required></textarea>
        <label for="descripcion">Descripción</label>
      </div>

      <div class="mb-3">
        <label for="prioridad" class="form-label">Prioridad</label>
        <select name="prioridad" id="prioridad" class="form-select border-danger" required>
          <option value="">Seleccionar</option>
          <option value="Alta">Alta 🔴</option>
          <option value="Media">Media 🟠</option>
          <option value="Baja">Baja 🟢</option>
        </select>
      </div>

      <!-- Contacto -->
      <h5 class="text-secondary mt-4">Contacto</h5>

      <div class="mb-3">
        <label for="medio_contacto" class="form-label">Medio de contacto</label>
        <select name="medio_contacto" id="medio_contacto" class="form-select">
          <option value="">Seleccionar</option>
          <option value="WhatsApp">WhatsApp</option>
          <option value="Teléfono">Teléfono</option>
          <option value="Correo">Correo</option>
        </select>
      </div>

      <div class="form-floating mb-3">
        <input type="text" name="numero_incidente" class="form-control" id="numero_incidente" placeholder="Ej: 123456">
        <label for="numero_incidente">Número de Incidente (BESTE, TELMEX, TOTALPLAY)</label>
      </div>

      <div class="mb-4">
        <label for="imagen" class="form-label">Subir imagen (opcional)</label>
        <input type="file" name="imagen" id="imagen" class="form-control" accept="image/*">
      </div>

      <div class="text-end">
        <button type="submit" class="btn btn-success px-4">
          <i class="fas fa-save"></i> Registrar Ticket
        </button>
      </div>
    </form>
  </div>
</section>

<script>
function mostrarCampoSucursal() {
  const origen = document.getElementById('origen').value;
  const grupoSucursal = document.getElementById('grupoSucursal');
  const sucursalSelect = document.getElementById('sucursal_id');

  if (origen === 'Sucursal') {
    grupoSucursal.style.display = 'block';
    sucursalSelect.name = 'sucursal_id';
  } else {
    grupoSucursal.style.display = 'none';
    sucursalSelect.name = 'ignorar_sucursal';
  }
}

function mostrarOtroTipo() {
  const tipo = document.getElementById('tipo_problema').value;
  const otroDiv = document.getElementById('otro_tipo_div');
  otroDiv.style.display = (tipo === 'Otro') ? 'block' : 'none';
}

// Autocompletar nombre del empleado desde número
const inputNumero = document.getElementById("numero_empleado");
inputNumero.addEventListener("blur", function() {
  const numero = this.value.trim();
  if (numero !== '') {
fetch("buscar_nombre_empleado.php?numero=" + numero)

      .then(res => res.json())
      .then(data => {
        document.getElementById("nombre_reporta").value = data.nombre || '';
      });
  }
});
</script>

<?php $conn->close(); ?>
