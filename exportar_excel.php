<?php
include 'conexion.php';

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=credenciales.xls");
header("Pragma: no-cache");
header("Expires: 0");

$result = $conn->query("SELECT * FROM credenciales ORDER BY id DESC");

echo "<table border='1'>";
echo "<tr>
        <th>Nombre</th>
        <th>Acceso</th>
        <th>Usuario</th>
        <th>Password</th>
        <th>Observaciones</th>
        <th>Fecha Registro</th>
      </tr>";

while ($row = $result->fetch_assoc()) {
    echo "<tr>
            <td>{$row['nombre']}</td>
            <td>{$row['acceso']}</td>
            <td>{$row['usuario']}</td>
            <td>{$row['password']}</td>
            <td>{$row['observaciones']}</td>
            <td>{$row['fecha_registro']}</td>
          </tr>";
}

echo "</table>";

$conn->close();
?>
