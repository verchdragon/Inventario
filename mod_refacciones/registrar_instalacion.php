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




// Registrar instalación
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $entrega_id = $_POST['entrega_id'];
  $instalado_por = $_POST['instalado_por'];
  $lugar_instalacion = $_POST['lugar_instalacion'];
  $observaciones = $_POST['observaciones'];
  $fecha_instalacion = date("Y-m-d H:i:s");

  $check = $conn->query("SELECT id FROM instalaciones_refaccion WHERE entrega_id = $entrega_id");
  if ($check->num_rows > 0) {
    echo '<script>alert("Esta entrega ya fue registrada como instalada."); window.location="registrar_instalacion.php";</script>';
    exit;
  }

  $sql = "INSERT INTO instalaciones_refaccion (entrega_id, instalado_por, fecha_instalacion, lugar_instalacion, observaciones)
          VALUES (?, ?, ?, ?, ?)";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("issss", $entrega_id, $instalado_por, $fecha_instalacion, $lugar_instalacion, $observaciones);

  if ($stmt->execute()) {
    $conn->query("UPDATE solicitudes_refaccion 
                  SET estatus='Instalado' 
                  WHERE id = (SELECT solicitud_id FROM entregas_refaccion WHERE id = $entrega_id)");
    echo '<script>alert("Instalación registrada exitosamente"); window.location="registrar_instalacion.php";</script>';
  } else {
    echo '<script>alert("Error al registrar la instalación");</script>';
  }
}

$sql = "
SELECT e.id AS entrega_id, s.sucursal, s.tipo, s.marca, s.modelo, s.detalle
FROM entregas_refaccion e
JOIN solicitudes_refaccion s ON s.id = e.solicitud_id
LEFT JOIN instalaciones_refaccion i ON i.entrega_id = e.id
WHERE i.id IS NULL
ORDER BY e.fecha_entrega DESC";
$result = $conn->query($sql);
?>

<section class="content">
  <div class="container-fluid pt-3">
    <div class="card">
      <div class="card-header bg-primary text-white">
        <h5 class="mb-0">Registrar Instalación</h5>
      </div>
      <div class="card-body">
        <?php if ($result->num_rows > 0): ?>
          <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
              <thead class="table-light">
                <tr>
                  <th>ID</th>
                  <th>Sucursal</th>
                  <th>Tipo</th>
                  <th>Marca</th>
                  <th>Modelo</th>
                  <th>Detalle</th>
                  <th>Instalar En</th>
                  <th>Acción</th>
                </tr>
              </thead>
              <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                  <form method="POST" class="align-middle">
                    <input type="hidden" name="entrega_id" value="<?= $row['entrega_id'] ?>">
                    <td><?= $row['entrega_id'] ?></td>
                    <td><?= htmlspecialchars($row['sucursal']) ?></td>
                    <td><?= htmlspecialchars($row['tipo']) ?></td>
                    <td><?= htmlspecialchars($row['marca']) ?></td>
                    <td><?= htmlspecialchars($row['modelo']) ?></td>
                    <td><?= htmlspecialchars($row['detalle']) ?></td>
                    <td style="min-width:250px;">
                      <select name="lugar_instalacion" class="form-select mb-1" required>
                        <option value="">Seleccionar sucursal</option>
                        <?php
                        $sucursales = $conn->query("SELECT nombre FROM sucursales ORDER BY nombre ASC");
                        while ($suc = $sucursales->fetch_assoc()):
                        ?>
                          <option value="<?= htmlspecialchars($suc['nombre']) ?>"><?= htmlspecialchars($suc['nombre']) ?></option>
                        <?php endwhile; ?>
                      </select>
                      <input type="text" name="instalado_por" class="form-control mb-1" required placeholder="Responsable">
                      <textarea name="observaciones" class="form-control" placeholder="Observaciones"></textarea>
                    </td>
                    <td><button type="submit" class="btn btn-success btn-sm">Guardar</button></td>
                  </form>
                </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="alert alert-info">No hay entregas pendientes de instalación.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php $conn->close(); ?>
