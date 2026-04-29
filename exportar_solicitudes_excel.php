<?php
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=solicitudes_refacciones.xls");
header("Pragma: no-cache");
header("Expires: 0");

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "inventario";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Conexión fallida: " . $conn->connect_error);

$sql = "SELECT * FROM historial_completo ORDER BY fecha_solicitud DESC";
$result = $conn->query($sql);

echo "<table border='1'>";
echo "<tr>
<th>Sucursal</th>
<th>Tipo</th>
<th>Marca</th>
<th>Modelo</th>
<th>Detalle</th>
<th>Fecha Solicitud</th>
<th>Estatus</th>
<th>Entregado Por</th>
<th>Fecha Entrega</th>
<th>Instalado Por</th>
<th>Fecha Instalación</th>
<th>Lugar Instalación</th>
</tr>";

while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>{$row['sucursal']}</td>";
    echo "<td>{$row['tipo']}</td>";
    echo "<td>{$row['marca']}</td>";
    echo "<td>{$row['modelo']}</td>";
    echo "<td>{$row['detalle']}</td>";
    echo "<td>{$row['fecha_solicitud']}</td>";
    echo "<td>{$row['estatus']}</td>";
    echo "<td>{$row['entregado_por']}</td>";
    echo "<td>{$row['fecha_entrega']}</td>";
    echo "<td>{$row['instalado_por']}</td>";
    echo "<td>{$row['fecha_instalacion']}</td>";
    echo "<td>{$row['lugar_instalacion']}</td>";
    echo "</tr>";
}
echo "</table>";
$conn->close();
?>
