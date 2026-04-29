<?php
session_start(); 
include __DIR__ . "/../core/auth.php";        
include __DIR__ . "/../core/init.php";        
include __DIR__ . "/../core/permissions.php"; 
include __DIR__ . "/../core/_header.php";   
// 📡 Conexión
$conn = new mysqli("localhost", "root", "", "inventario", 3307);
if ($conn->connect_error) die("Conexión fallida: " . $conn->connect_error);

// 🧾 Procesar entrega
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $solicitud_id = $_POST['solicitud_id'];
  $entregado_por = $_POST['entregado_por'];
  $fecha_entrega = date("Y-m-d H:i:s");
  $observaciones = $_POST['observaciones'];

  $sql = "INSERT INTO entregas_refaccion (solicitud_id, entregado_por, fecha_entrega, observaciones) VALUES (?, ?, ?, ?)";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("isss", $solicitud_id, $entregado_por, $fecha_entrega, $observaciones);

  if ($stmt->execute()) {
    $conn->query("UPDATE solicitudes_refaccion SET estatus = 'Entregado' WHERE id = $solicitud_id");
    echo '<script>alert("Entrega registrada exitosamente"); window.location="registrar_entrega.php";</script>';
  } else {
    echo '<script>alert("Error al registrar la entrega");</script>';
  }
}

// 🕓 Obtener solicitudes pendientes
$pendientes = $conn->query("SELECT id, sucursal, tipo, marca, modelo FROM solicitudes_refaccion WHERE estatus = 'Solicitado'");
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Registrar Entrega</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">


<section class="content">
  <div class="container-fluid pt-3">
    <div class="card">
      <div class="card-header bg-success text-white">
        <h5 class="mb-0">Registrar Entrega de Refacción</h5>
      </div>
      <div class="card-body">
        <form method="POST">
          <div class="mb-3">
            <label class="form-label">Solicitud</label>
            <select name="solicitud_id" class="form-control" required>
              <option value="">Seleccionar solicitud</option>
              <?php while ($row = $pendientes->fetch_assoc()): ?>
                <option value="<?= $row['id'] ?>">
                  #<?= $row['id'] ?> - <?= htmlspecialchars($row['sucursal']) ?> (<?= $row['tipo'] ?> <?= $row['marca'] ?> <?= $row['modelo'] ?>)
                </option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Entregado por</label>
            <input type="text" name="entregado_por" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Observaciones</label>
            <textarea name="observaciones" class="form-control" rows="3"></textarea>
          </div>
          <button type="submit" class="btn btn-success">
            <i class="fas fa-check-circle me-1"></i> Guardar Entrega
          </button>
        </form>
      </div>
    </div>
  </div>
</section>


<!-- 📦 Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>
