<?php
// Conexión a la base de datos
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "inventario";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Conexión fallida: " . $conn->connect_error);

if (isset($_POST['id'])) {
    $id = $_POST['id'];
    $sql = "SELECT * FROM equipos WHERE id = $id";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();

        echo '<div class="card"><div class="card-body">';
        echo '<h5 class="card-title">' . $row["descripcion"] . '</h5>';
        echo '<p><strong>Familia:</strong> ' . $row["familia"] . '</p>';
        echo '<p><strong>SKU:</strong> ' . $row["sku"] . '</p>';
        echo '<p><strong>Marca:</strong> ' . $row["marca"] . '</p>';
        echo '<p><strong>Modelo:</strong> ' . $row["modelo"] . '</p>';
        echo '<p><strong>No. Serie:</strong> ' . $row["no_serie"] . '</p>';
        echo '<p><strong>Costo:</strong> $' . $row["costo"] . '</p>';
        echo '<p><strong>Usuario:</strong> ' . $row["usuario"] . '</p>';
        echo '<p><strong>Asignado:</strong> ' . $row["asignado"] . '</p>';

        // Fotos según estado (activo o baja)
        if ($row["eliminado"] == 1) {
            echo '<p><strong>Motivo de Baja:</strong> ' . $row["motivo_baja"] . '</p>';

            // Fotos de baja
            $fotos_baja = [
                $row["foto_baja"],
                $row["foto_baja1"],
                $row["foto_baja2"]
            ];

            echo '<div class="row">';
            foreach ($fotos_baja as $index => $foto) {
    if ($foto && file_exists($foto)) {
        echo '
        <div class="col-md-4 text-center mb-2">
            <img src="' . $foto . '" class="img-thumb" onclick="verFotoEnModal(\'' . $foto . '\')">
            <p><strong>Foto Baja ' . ($index + 1) . '</strong></p>
        </div>';
    } else {

                    echo '
                    <div class="col-md-4 text-center mb-2">
                        <img src="uploads/default.jpg" class="img-thumbnail" style="max-height:150px;">
                        <p>Foto no disponible</p>
                    </div>';
                }
            }
            echo '</div>';

        } else {
            // Fotos de registro
            $fotos_registro = [
                $row["foto_registro1"],
                $row["foto_registro2"],
                $row["foto_registro3"]
            ];

            echo '<div class="row">';
            foreach ($fotos_registro as $index => $foto) {
                if ($foto && file_exists($foto)) {
                    echo '
                    <div class="col-md-4 text-center mb-2">
                        <img src="' . $foto . '" class="img-thumbnail" style="cursor:pointer;max-height:150px;" 
                             onclick="mostrarFotoModal(\'' . $foto . '\')">
                        <p><strong>Foto Registro ' . ($index + 1) . '</strong></p>
                    </div>';
                } else {
                    echo '
                    <div class="col-md-4 text-center mb-2">
                        <img src="uploads/default.jpg" class="img-thumbnail" style="max-height:150px;">
                        <p>Foto no disponible</p>
                    </div>';
                }
            }
            echo '</div>';
        }

        // Botón imprimir etiqueta
        echo '
            <button type="button" class="btn btn-primary mt-3" onclick="imprimirEtiqueta()">
                Imprimir Etiqueta
            </button>
            <div id="etiqueta-impresion" style="display:none;">
                <div style="width:6.5cm;height:5cm;border:1px solid #000;padding:4px;font-family:Arial;font-size:16px;">
                    <p><strong>Familia:</strong> ' . $row["familia"] . '</p>
                    <p><strong>SKU:</strong> ' . $row["sku"] . '</p>
                    <p><strong>Marca:</strong> ' . $row["marca"] . '</p>
                    <p><strong>Modelo:</strong> ' . $row["modelo"] . '</p>
                    <p><strong>Serie:</strong> ' . $row["no_serie"] . '</p>
                    <p><strong>Asignado:</strong> ' . $row["asignado"] . '</p>
                    <p><strong>Sucursal:</strong> ' . $row["sucursal"] . '</p>
                </div>
            </div>
        ';

        echo '</div></div>';

    } else {
        echo "<p>No se encontró el equipo.</p>";
    }
} else {
    echo "<p>No se recibió un ID válido.</p>";
}
$conn->close();
?>


<!-- Modal para foto ampliada -->
<div class="modal fade" id="modalFoto" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Foto del Equipo</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body text-center">
        <img id="imagenRegistro" src="" class="img-fluid rounded">
      </div>
    </div>
  </div>
</div>


<!-- Subida de Carta Responsiva -->
<div class="mt-3">
<?php if (!empty($row['carta_responsiva'])): ?>
    <a href="<?php echo $row['carta_responsiva']; ?>" target="_blank" class="btn btn-primary btn-sm">
        Ver Carta Responsiva
    </a>

    <!-- Botón para eliminar carta -->
    <form action="eliminar_carta.php" method="post" onsubmit="return confirmarEliminacionCarta(this);" style="display:inline;">
        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
        <input type="hidden" name="motivo" id="motivo_eliminar_<?php echo $row['id']; ?>">
        <button type="submit" class="btn btn-danger btn-sm ml-2">Eliminar Carta</button>
    </form>

<?php else: ?>
    <!-- Formulario para subir carta -->
    <form action="subir_carta.php" method="post" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
        <div class="form-group">
            <label for="carta_pdf"><strong>Subir Carta Responsiva (PDF):</strong></label>
            <input type="file" name="carta_pdf" accept="application/pdf" class="form-control-file" required>
        </div>
        <button type="submit" class="btn btn-success btn-sm">Subir Carta</button>
    </form>
<?php endif; ?>
</div>

<script>
function confirmarEliminacionCarta(form) {
    var idCampo = form.querySelector("input[name='id']").value;
    var motivo = prompt("¿Por qué deseas eliminar la carta responsiva?");
    if (motivo === null || motivo.trim() === "") {
        alert("Debes ingresar un motivo.");
        return false;
    }
    document.getElementById("motivo_eliminar_" + idCampo).value = motivo;
    return true;
}
</script>

<!-- Script para mostrar y cerrar el modal y para imprimir la etiqueta -->
<!-- Scripts necesarios -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
function mostrarFotoModal(ruta) {
    document.getElementById('imagenRegistro').src = ruta;
    var modal = new bootstrap.Modal(document.getElementById('modalFoto'));
    modal.show();
}

function imprimirEtiqueta() {
    var contenido = `
    <!DOCTYPE html>
    <html>
    <head>
        <title>Etiqueta de Equipo</title>
        <style>
            @page { size: 6.5cm 5cm; margin: 0; padding: 0; }
            body { margin: 0; padding: 5px; font-family: Arial; font-size: 10px; }
        </style>
    </head>
    <body>${document.getElementById('etiqueta-impresion').innerHTML}</body>
    </html>`;
    
    var ventana = window.open('', '_blank');
    ventana.document.write(contenido);
    ventana.document.close();
    ventana.onload = function() {
        ventana.print();
        ventana.close();
    };
}
</script>
