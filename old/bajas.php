<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventario de Sistemas</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
<div class="container mt-4">
    <h2 class="text-center">Inventario de Sistemas</h2>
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
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php $contador = 1; while ($row = $result->fetch_assoc()) { ?>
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
                        <button class="btn btn-info btn-sm" onclick="showDetails(<?= $row['id'] ?>)">Ver</button>
                        <button class="btn btn-danger btn-sm" onclick="showBaja(<?= $row['id'] ?>)">Baja</button>
                    </td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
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

<!-- Modal de Baja -->
<div class="modal fade" id="bajaModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Dar de Baja</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="bajaDetails"></p>
                <label>Motivo de Baja:</label>
                <textarea class="form-control" id="motivoBaja"></textarea>
                <label>Tomar foto del equipo:</label>
                <video id="videoBaja" width="320" height="240" autoplay style="display:none;"></video>
                <canvas id="canvasBaja" width="320" height="240" style="display:none;"></canvas>
                <button type="button" class="btn btn-secondary mt-2" onclick="startCameraBaja()">Activar Cámara</button>
                <button type="button" class="btn btn-info mt-2" onclick="capturePhotoBaja()">Tomar Foto</button>
                <input type="hidden" id="bajaId">
                <input type="hidden" id="fotoBaja">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger" onclick="confirmBaja()">Confirmar Baja</button>
            </div>
        </div>
    </div>
</div>

<script>
    // Mostrar detalles del equipo
    function showDetails(id) {
        $.post("get_equipo.php", { id: id }, function(data) {
            $("#detailsContent").html(data);
            $("#detailsModal").modal("show");
        });
    }

    // Mostrar modal de baja
    function showBaja(id) {
        $.post("get_equipo.php", { id: id }, function(data) {
            $("#bajaDetails").html(data);
            $("#bajaId").val(id);
            $("#bajaModal").modal("show");
        });
    }

    // Activar cámara para la foto de baja
    function startCameraBaja() {
        navigator.mediaDevices.getUserMedia({ video: true })
            .then(stream => {
                document.getElementById('videoBaja').srcObject = stream;
                document.getElementById('videoBaja').style.display = 'block';
                document.getElementById('canvasBaja').style.display = 'none';
            })
            .catch(err => console.log('Error al acceder a la cámara: ', err));
    }

    // Capturar foto para la baja
    function capturePhotoBaja() {
        let video = document.getElementById('videoBaja');
        let canvas = document.getElementById('canvasBaja');
        let context = canvas.getContext('2d');
        context.drawImage(video, 0, 0, canvas.width, canvas.height);
        let photoData = canvas.toDataURL('image/png');
        document.getElementById('fotoBaja').value = photoData;
        video.style.display = 'none';
        canvas.style.display = 'block';
    }

    // Confirmar baja
    function confirmBaja() {
        let id = $("#bajaId").val();
        let motivo = $("#motivoBaja").val();
        let fotoBaja = $("#fotoBaja").val();

        if (motivo.trim() === "") {
            alert("Debes ingresar un motivo de baja.");
            return;
        }

        if (fotoBaja.trim() === "") {
            alert("Debes tomar una foto del equipo.");
            return;
        }

        $.post("dar_baja.php", { id: id, motivo: motivo, fotoBaja: fotoBaja }, function(response) {
            alert(response);
            location.reload();
        });
    }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $conn->close(); ?>