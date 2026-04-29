<?php
include 'auth.php';

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "inventario";
$conn = new mysqli("localhost", "root", "", "inventario", 3307);

if ($conn->connect_error) die("Conexión fallida: " . $conn->connect_error);

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id'])) {
    $id = intval($_POST['id']);
    $sql = "SELECT id, nombre, gerente, subgerente, telefono, correo, facebook, direccion, anydesk_principal, anydesk_secundario
        FROM sucursales WHERE id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($sucursal = $result->fetch_assoc()) {
        ?>
        <!-- Vista SOLO LECTURA -->
        <div id="vistaSucursal">
            <div class="row">
                <div class="col-md-6"><strong>Supervisor:</strong> <?= $sucursal['gerente'] ?></div>
                <div class="col-md-6"><strong>Subgerente:</strong> <?= $sucursal['subgerente'] ?></div>
                <div class="col-md-6"><strong>Teléfono:</strong> <?= $sucursal['telefono'] ?></div>
                <div class="col-md-6"><strong>Correo:</strong> <?= $sucursal['correo'] ?></div>
                <div class="col-md-6"><strong>Facebook:</strong> <?= $sucursal['facebook'] ?></div>
                <div class="col-md-12"><strong>Dirección:</strong> <?= $sucursal['direccion'] ?></div>
                <div class="col-md-6"><strong>Anydesk Principal:</strong> <?= $sucursal['anydesk_principal'] ?></div>
                <div class="col-md-6"><strong>Anydesk Secundario:</strong> <?= $sucursal['anydesk_secundario'] ?></div>
                <div class="col-md-12 mt-3 text-center">
                    <a href="https://wa.me/52<?= preg_replace('/[^0-9]/', '', $sucursal['telefono']) ?>" target="_blank" class="btn btn-success">
                        <i class="fab fa-whatsapp"></i> Abrir WhatsApp
                    </a>
                </div>
            </div>
            <div class="text-end mt-3">
                <button class="btn btn-warning" onclick='mostrarFormularioEdicion(<?= $sucursal['id'] ?>)'>Editar</button>
            </div>
        </div>

        <!-- FORMULARIO DE EDICIÓN (oculto al inicio) -->
        <div id="formSucursalEdit" style="display:none;">
            <form id="formEditarSucursal">
                <input type="hidden" name="id" value="<?= $id ?>">
                <div class="row">
                    <?php
                    $campos = [
                        'gerente', 'subgerente', 'telefono', 'correo',
                        'facebook', 'anydesk_principal', 'anydesk_secundario'
                    ];
                    foreach ($campos as $campo): ?>
                        <div class="col-md-6 mb-3">
                            <label><?= ucfirst($campo) ?></label>
                            <input type="text" name="<?= $campo ?>" class="form-control" value="<?= $sucursal[$campo] ?>">
                        </div>
                    <?php endforeach; ?>
                    <div class="col-md-12 mb-3">
                        <label>Dirección</label>
                        <textarea name="direccion" class="form-control"><?= $sucursal['direccion'] ?></textarea>
                    </div>
                </div>

                <div class="text-end">
                    <button type="button" class="btn btn-primary" onclick="guardarCambiosSucursal()">Guardar Cambios</button>
                    <button type="button" class="btn btn-secondary" onclick="cancelarEdicion()">Cancelar</button>
                </div>
            </form>
        </div>
        <?php
    } else {
        echo "<p class='text-danger'>Sucursal no encontrada.</p>";
    }

    $stmt->close();
}
$conn->close();
