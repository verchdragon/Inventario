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




// Generar nuevo folio
function generarNuevoFolio($conn) {
    $sql = "SELECT folio FROM solicitudes_refaccion ORDER BY id DESC LIMIT 1";
    $result = $conn->query($sql);
    if ($result && $row = $result->fetch_assoc()) {
        $ultimo = intval(substr($row['folio'], 4));
        return 'SOL-' . str_pad($ultimo + 1, 6, '0', STR_PAD_LEFT);
    } else {
        return 'SOL-000001';
    }
}

// Guardar solicitud
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $folio    = $_POST['folio'];
    $sucursal = $_POST['sucursal'];
    $tipo     = $_POST['tipo'];
    $marca    = $_POST['marca'];
    $modelo   = $_POST['modelo'];
    $detalle  = $_POST['detalle'];
    $fecha    = date("Y-m-d H:i:s");

    $stmt = $conn->prepare("INSERT INTO solicitudes_refaccion (folio, sucursal, tipo, marca, modelo, detalle, fecha_solicitud, estatus) VALUES (?, ?, ?, ?, ?, ?, ?, 'Solicitado')");
    $stmt->bind_param("sssssss", $folio, $sucursal, $tipo, $marca, $modelo, $detalle, $fecha);
    if ($stmt->execute()) {
        $mensaje = "*Nueva Solicitud de Refacción*\n" .
            "*Folio:* $folio\n" .
            "*Sucursal:* $sucursal\n" .
            "*Tipo:* $tipo\n" .
            "*Marca:* $marca\n" .
            "*Modelo:* $modelo\n" .
            "*Detalle:* $detalle\n\n" .
            "*Fecha:* " . date("d/m/Y H:i");

        $numero = "5218115215811";
        $wa_url = "https://wa.me/$numero?text=" . urlencode($mensaje);
        echo "<script>
            window.open('$wa_url', '_blank');
            setTimeout(function() {
                window.location = 'solicitud_refaccion.php';
            }, 500);
        </script>";
        exit;
    } else {
        echo "<script>alert('Error al guardar la solicitud');</script>";
    }
}
$folioNuevo = generarNuevoFolio($conn);
?>

<section class="content">
  <div class="container-fluid pt-3">
    <div class="mb-3">
      <button type="button" class="btn btn-outline-primary me-2" data-bs-toggle="modal" data-bs-target="#modalReenviar">
        <i class="fab fa-whatsapp"></i> Reenviar por Folio
      </button>
      <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalEliminar">
        Eliminar por Folio
      </button>
    </div>

    <div class="card">
      <div class="card-header bg-primary text-white">
        <h5 class="card-title mb-0">Solicitar Refacción</h5>
      </div>
      <div class="card-body">
        <form method="POST" autocomplete="off">
          <input type="hidden" name="folio" value="<?= $folioNuevo ?>">

          <div class="mb-3">
            <label class="form-label">Sucursal</label>
            <select name="sucursal" class="form-control" required>
              <option value="">Seleccionar</option>
              <?php
              $res = $conn->query("SELECT nombre FROM sucursales ORDER BY nombre ASC");
              while ($suc = $res->fetch_assoc()):
              ?>
                <option value="<?= htmlspecialchars($suc['nombre']) ?>"><?= htmlspecialchars($suc['nombre']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label">Tipo de Refacción</label>
            <select name="tipo" class="form-control" required>
              <option value="">Seleccionar</option>
              <option>Disco Duro</option>
              <option>Teclado</option>
              <option>Mouse</option>
              <option>Monitor</option>
              <option>Impresora</option>
              <option>Cámara</option>
              <option>Lector de Huellas</option>
              <option>Boletas</option>
              <option>Memoria RAM</option>
              <option>Otro</option>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label">Marca</label>
            <input type="text" name="marca" class="form-control">
          </div>

          <div class="mb-3">
            <label class="form-label">Modelo</label>
            <input type="text" name="modelo" class="form-control">
          </div>

          <div class="mb-3">
            <label class="form-label">Detalle adicional</label>
            <textarea name="detalle" class="form-control" rows="3"></textarea>
          </div>

          <button type="submit" class="btn btn-success">
            <i class="fab fa-whatsapp"></i> Enviar por WhatsApp
          </button>
        </form>
      </div>
    </div>
  </div>
  
</section>



<!-- Modal Reenviar -->
<div class="modal fade" id="modalReenviar" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Reenviar Solicitud por Folio</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="buscarFolioForm">
          <div class="input-group mb-3">
            <input type="text" id="folioInput" class="form-control" placeholder="Ej: SOL-000027" required>
            <button class="btn btn-primary" type="submit">Buscar</button>
          </div>
        </form>

        <div id="datosSolicitud" style="display:none;">
          <hr>
          <p><strong>Sucursal:</strong> <span id="sucursal"></span></p>
          <p><strong>Tipo:</strong> <span id="tipo"></span></p>
          <p><strong>Marca:</strong> <span id="marca"></span></p>
          <p><strong>Modelo:</strong> <span id="modelo"></span></p>
          <p><strong>Detalle:</strong> <span id="detalle"></span></p>
          <p><strong>Fecha:</strong> <span id="fecha"></span></p>
          <a href="#" target="_blank" id="btnWhatsApp" class="btn btn-success mt-3">
            Reenviar por WhatsApp
          </a>
        </div>

        <div id="msgError" class="alert alert-danger mt-3" style="display:none;"></div>
      </div>
    </div>
  </div>
</div>

<!-- Modal Eliminar -->
<div class="modal fade" id="modalEliminar" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title">Eliminar Solicitud</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="buscarEliminarForm">
          <div class="input-group mb-3">
            <input type="text" id="folioEliminarInput" class="form-control" placeholder="Ej: SOL-000027" required>
            <button class="btn btn-danger" type="submit">Buscar</button>
          </div>
        </form>

        <div id="datosEliminar" style="display:none;">
          <hr>
          <p><strong>Sucursal:</strong> <span id="eliminar_sucursal"></span></p>
          <p><strong>Tipo:</strong> <span id="eliminar_tipo"></span></p>
          <p><strong>Marca:</strong> <span id="eliminar_marca"></span></p>
          <p><strong>Modelo:</strong> <span id="eliminar_modelo"></span></p>
          <p><strong>Detalle:</strong> <span id="eliminar_detalle"></span></p>
          <p><strong>Fecha:</strong> <span id="eliminar_fecha"></span></p>

          <button class="btn btn-danger mt-3" onclick="confirmarEliminar()">Eliminar definitivamente</button>
        </div>

        <div id="msgEliminarError" class="alert alert-danger mt-3" style="display:none;"></div>
      </div>
    </div>
  </div>
</div>

<!-- Bootstrap JS (necesario para modales) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.getElementById('buscarFolioForm')?.addEventListener('submit', function(e) {
  e.preventDefault();
  const folio = document.getElementById('folioInput').value.trim();

  fetch('buscar_folio_refaccion.php?folio=' + encodeURIComponent(folio))
    .then(res => res.json())
    .then(data => {
      if (data.error) {
        document.getElementById('msgError').style.display = 'block';
        document.getElementById('msgError').textContent = data.error;
        document.getElementById('datosSolicitud').style.display = 'none';
      } else {
        document.getElementById('msgError').style.display = 'none';
        document.getElementById('datosSolicitud').style.display = 'block';

        document.getElementById('sucursal').textContent = data.sucursal;
        document.getElementById('tipo').textContent = data.tipo;
        document.getElementById('marca').textContent = data.marca;
        document.getElementById('modelo').textContent = data.modelo;
        document.getElementById('detalle').textContent = data.detalle;
        document.getElementById('fecha').textContent = data.fecha;

        const msg = `*Nueva Solicitud de Refacción*\n*Folio:* ${data.folio}\n*Sucursal:* ${data.sucursal}\n*Tipo:* ${data.tipo}\n*Marca:* ${data.marca}\n*Modelo:* ${data.modelo}\n*Detalle:* ${data.detalle}\n\n*Fecha:* ${data.fecha}`;
        const url = `https://wa.me/5218115215811?text=${encodeURIComponent(msg)}`;
        document.getElementById('btnWhatsApp').href = url;
      }
    });
});

let folioAEliminar = '';

document.getElementById('buscarEliminarForm')?.addEventListener('submit', function(e) {
  e.preventDefault();
  folioAEliminar = document.getElementById('folioEliminarInput').value.trim();

  fetch('buscar_folio_refaccion.php?folio=' + encodeURIComponent(folioAEliminar))
    .then(res => res.json())
    .then(data => {
      if (data.error) {
        document.getElementById('msgEliminarError').style.display = 'block';
        document.getElementById('msgEliminarError').textContent = data.error;
        document.getElementById('datosEliminar').style.display = 'none';
      } else {
        document.getElementById('msgEliminarError').style.display = 'none';
        document.getElementById('datosEliminar').style.display = 'block';

        document.getElementById('eliminar_sucursal').textContent = data.sucursal;
        document.getElementById('eliminar_tipo').textContent = data.tipo;
        document.getElementById('eliminar_marca').textContent = data.marca;
        document.getElementById('eliminar_modelo').textContent = data.modelo;
        document.getElementById('eliminar_detalle').textContent = data.detalle;
        document.getElementById('eliminar_fecha').textContent = data.fecha;
      }
    });
});

function confirmarEliminar() {
  if (confirm('¿Estás seguro de eliminar el folio ' + folioAEliminar + '? Esta acción no se puede deshacer.')) {
    window.location = 'eliminar_refaccion.php?folio=' + encodeURIComponent(folioAEliminar);
  }
}
</script>

<?php $conn->close(); ?>
