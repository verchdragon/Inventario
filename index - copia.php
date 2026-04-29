
<?php
include 'layout.php';


/**
 * Página de Inventario con Numeración y Paginación
 * Muestra la lista de equipos con búsqueda, exportación y paginación.
 */

// Conexión a la base de datos
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "inventario";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// Configuración de paginación
$registros_por_pagina = 15;
$pagina_actual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$inicio = ($pagina_actual - 1) * $registros_por_pagina;

// Obtener el total de registros
$total_registros_query = $conn->query("SELECT COUNT(*) as total FROM equipos");
$total_registros = $total_registros_query->fetch_assoc()['total'];
$total_paginas = ceil($total_registros / $registros_por_pagina);

// Consulta para obtener los datos con límite (sin filtrar por eliminado)
$sql = "SELECT * FROM equipos LIMIT $inicio, $registros_por_pagina";
$result = $conn->query($sql);


?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventario de Sistemas</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
	
	<style>
.img-thumb {
  max-width: 100px;
  max-height: 100px;
  cursor: pointer;
  object-fit: cover;
  border: 2px solid #ccc;
  border-radius: 6px;
  transition: transform 0.2s ease;
}
.img-thumb:hover {
  transform: scale(1.05);
}

.modal-img {
  max-width: 100%;
  max-height: 90vh;
  display: block;
  margin: auto;
  object-fit: contain;
}
</style>

</head>
<body>
<div class="container mt-4">
    <h2 class="text-center">Inventario de Sistemas</h2>
    <div class="d-flex justify-content-between mb-3">
        <input type="text" id="searchBox" class="form-control w-25" placeholder="Buscar...">
        <button class="btn btn-success" onclick="exportToExcel()">Exportar a Excel</button>
        <a href="registro.php" class="btn btn-primary">Registrar Nuevo</a>
    </div>
    <table class="table table-striped">
        <thead>
            <tr>
                <th>#</th>
                <th>Familia</th>
                <th>SKU</th>
                <th>Descripción</th>
                <th>Marca</th>
                <th>Modelo</th>
                <th>No. Serie</th>
                <th>Costo</th>
                <th>Usuario</th>
                <th>Asignado</th>
                <th>Estatus</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody id="inventoryTable">
            <?php $contador = $inicio + 1; while ($row = $result->fetch_assoc()) { ?>
                <tr>
                    <td><?= $contador++ ?></td>
                    <td><?= $row["familia"] ?></td>
                    <td><?= $row["sku"] ?></td>
                    <td><?= $row["descripcion"] ?></td>
                    <td><?= $row["marca"] ?></td>
                    <td><?= $row["modelo"] ?></td>
                    <td><?= $row["no_serie"] ?></td>
                    <td><?= $row["costo"] ?></td>
                    <td><?= $row["usuario"] ?></td>
                    <td><?= $row["asignado"] ?></td>
                    <td>
                        <?php if ($row["eliminado"] == 0): ?>
                            <span class="badge bg-success">Activo</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Baja</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <button class="btn btn-info btn-sm" onclick="showDetails(<?= $row['id'] ?>)">Ver</button>
                        <?php if ($row["eliminado"] == 0): ?>
                            <button class="btn btn-danger btn-sm" onclick="showBaja(<?= $row['id'] ?>)">Baja</button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
    
    <!-- Paginación -->
    <nav>
        <ul class="pagination justify-content-center">
            <?php for ($i = 1; $i <= $total_paginas; $i++) { ?>
                <li class="page-item <?= ($i == $pagina_actual) ? 'active' : '' ?>">
                    <a class="page-link" href="index.php?pagina=<?= $i ?>"> <?= $i ?> </a>
                </li>
            <?php } ?>
        </ul>
    </nav>
</div>

<!-- Modal de Detalles -->
<div class="modal fade" id="detailsModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detalles del Equipo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailsContent">
                <!-- Contenido dinámico desde get_equipo.php -->
            </div>
        </div>
    </div>
</div>


<!-- Modal para ver imagen ampliada -->
<div class="modal fade" id="modalAmpliado" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-xl">
    <div class="modal-content bg-dark text-white">
      <div class="modal-header">
        <h5 class="modal-title">Foto del Equipo</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body text-center">
        <img id="imagenAmpliada" class="modal-img" alt="Imagen ampliada">
      </div>
    </div>
  </div>
</div>





<!-- Modal de Baja actualizado -->
<div class="modal fade" id="bajaModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Dar de Baja</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p id="bajaDetails"></p>

        <label><strong>Motivo de Baja:</strong></label>
        <textarea class="form-control mb-3" id="motivoBaja"></textarea>

        <!-- Repetimos estructura para las 3 fotos -->
        <div class="row">
          <!-- FOTO 1 -->
          <div class="col-md-4 text-center">
            <label class="form-label">Foto 1</label><br>
            <video id="videoBaja1" width="100%" height="180" autoplay muted style="display:none;"></video>
            <canvas id="canvasBaja1" width="320" height="240" style="display:none;"></canvas>
            <input type="hidden" id="fotoBaja1">
            <button class="btn btn-secondary btn-sm mt-2" onclick="startCameraBaja(1)">Activar</button>
            <button class="btn btn-info btn-sm mt-2" onclick="capturePhotoBaja(1)">Capturar</button>
          </div>

          <!-- FOTO 2 -->
          <div class="col-md-4 text-center">
            <label class="form-label">Foto 2</label><br>
            <video id="videoBaja2" width="100%" height="180" autoplay muted style="display:none;"></video>
            <canvas id="canvasBaja2" width="320" height="240" style="display:none;"></canvas>
            <input type="hidden" id="fotoBaja2">
            <button class="btn btn-secondary btn-sm mt-2" onclick="startCameraBaja(2)">Activar</button>
            <button class="btn btn-info btn-sm mt-2" onclick="capturePhotoBaja(2)">Capturar</button>
          </div>

          <!-- FOTO 3 -->
          <div class="col-md-4 text-center">
            <label class="form-label">Foto 3</label><br>
            <video id="videoBaja3" width="100%" height="180" autoplay muted style="display:none;"></video>
            <canvas id="canvasBaja3" width="320" height="240" style="display:none;"></canvas>
            <input type="hidden" id="fotoBaja3">
            <button class="btn btn-secondary btn-sm mt-2" onclick="startCameraBaja(3)">Activar</button>
            <button class="btn btn-info btn-sm mt-2" onclick="capturePhotoBaja(3)">Capturar</button>
          </div>
        </div>

        <input type="hidden" id="bajaId">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-danger" onclick="confirmBaja()">Confirmar Baja</button>
      </div>
    </div>
  </div>
</div>


<script>

  function verFotoEnModal(ruta) {
    const img = document.getElementById('imagenAmpliada');
    img.src = ruta;
    const modal = new bootstrap.Modal(document.getElementById('modalAmpliado'));
    modal.show();
  }


    // Búsqueda en tiempo real en la tabla de inventario
    $(document).ready(function() {
        $('#searchBox').on('keyup', function() {
            var value = $(this).val().toLowerCase();
            $('#inventoryTable tr').filter(function() {
                $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
            });
        });
    });

    // Función para exportar la tabla a Excel
    function exportToExcel() {
        window.location.href = 'exportar.php';
    }

    // Mostrar detalles del equipo
    function showDetails(id) {
        $.post("get_equipo.php", { id: id }, function(data) {
            $("#detailsContent").html(data);
            $("#detailsModal").modal("show");
        });
    }

    // Mostrar modal de baja
    function showBaja(id) {
        $("#bajaId").val(id);
        $("#bajaModal").modal("show");
    }

// Activar cámara por índice
function startCameraBaja(index) {
  const video = document.getElementById('videoBaja' + index);
  const canvas = document.getElementById('canvasBaja' + index);

  navigator.mediaDevices.getUserMedia({ video: true }).then(stream => {
    video.srcObject = stream;
    video.style.display = 'block';
    canvas.style.display = 'none';
    video.dataset.streamId = stream.id; // Para luego apagarla si necesitas
  }).catch(err => alert("Error al acceder a la cámara: " + err));
}

// Capturar foto por índice
function capturePhotoBaja(index) {
  const video = document.getElementById('videoBaja' + index);
  const canvas = document.getElementById('canvasBaja' + index);
  const context = canvas.getContext('2d');
  context.drawImage(video, 0, 0, canvas.width, canvas.height);

  const imageData = canvas.toDataURL('image/png');
  document.getElementById('fotoBaja' + index).value = imageData;

  video.style.display = 'none';
  canvas.style.display = 'block';

  // Apagar cámara
  let stream = video.srcObject;
  if (stream) {
    stream.getTracks().forEach(track => track.stop());
    video.srcObject = null;
  }
}


    // Confirmar baja
    function confirmBaja() {
  let id = $("#bajaId").val();
  let motivo = $("#motivoBaja").val();
  let foto1 = $("#fotoBaja1").val();
  let foto2 = $("#fotoBaja2").val();
  let foto3 = $("#fotoBaja3").val();

  if (motivo.trim() === "") {
    alert("Debes ingresar un motivo de baja.");
    return;
  }

  if (foto1.trim() === "") {
    alert("Debes tomar al menos la Foto 1.");
    return;
  }

  $.post("dar_baja.php", {
    id: id,
    motivo: motivo,
    fotoBaja1: foto1,
    fotoBaja2: foto2,
    fotoBaja3: foto3
  }, function(response) {
    alert(response);
    location.reload();
  });
}

</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
$conn->close();
?>