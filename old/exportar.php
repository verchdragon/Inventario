<?php
/**
 * Exportar a Excel
 * Genera un archivo Excel con los datos del inventario de sistemas.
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

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=inventario.xls");
header("Pragma: no-cache");
header("Expires: 0");

echo "<table border='1'>";
echo "<tr>
        <th>Familia</th>
        <th>SKU</th>
        <th>Descripción</th>
        <th>Marca</th>
        <th>Modelo</th>
        <th>No. Serie</th>
        <th>Costo</th>
        <th>Usuario</th>
        <th>Asignado</th>
        <th>Sucursal</th>
        <th>Eliminado</th>
        <th>Motivo de Baja</th>
    </tr>";

$sql = "SELECT * FROM equipos";
$result = $conn->query($sql);
while ($row = $result->fetch_assoc()) {
    echo "<tr>
            <td>{$row['familia']}</td>
            <td>{$row['sku']}</td>
            <td>{$row['descripcion']}</td>
            <td>{$row['marca']}</td>
            <td>{$row['modelo']}</td>
            <td>{$row['no_serie']}</td>
            <td>{$row['costo']}</td>
            <td>{$row['usuario']}</td>
            <td>{$row['asignado']}</td>
            <td>{$row['sucursal']}</td>
            <td>{$row['eliminado']}</td>
            <td>{$row['motivo_baja']}</td>
          </tr>";
}

echo "</table>";
$conn->close();
?>
