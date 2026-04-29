<?php
// Conexión a la base de datos
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "inventario";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// Consulta para obtener los datos del inventario
$sql = "SELECT * FROM equipos";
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
                <th>Familia</th>
                <th>SKU</th>
                <th>Descripción</th>
                <th>Marca</th>
                <th>Modelo</th>
                <th>No. Serie</th>
                <th>Costo</th>
                <th>Usuario</th>
                <th>Asignado</th>
            </tr>
        </thead>
        <tbody id="inventoryTable">
            <?php while ($row = $result->fetch_assoc()) { ?>
                <tr>
                    <td><?= $row["familia"] ?></td>
                    <td><?= $row["sku"] ?></td>
                    <td><?= $row["descripcion"] ?></td>
                    <td><?= $row["marca"] ?></td>
                    <td><?= $row["modelo"] ?></td>
                    <td><?= $row["no_serie"] ?></td>
                    <td><?= $row["costo"] ?></td>
                    <td><?= $row["usuario"] ?></td>
                    <td><?= $row["asignado"] ?></td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
</div>
<script>
    $(document).ready(function() {
        $('#searchBox').on('keyup', function() {
            var value = $(this).val().toLowerCase();
            $('#inventoryTable tr').filter(function() {
                $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
            });
        });
    });

    function exportToExcel() {
        window.location.href = 'exportar.php';
    }
</script>
</body>
</html>
<?php
$conn->close();
?>
