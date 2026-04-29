<?php
require_once 'conexion.php';

// Obtener las zonas para el select
$zonas = [];
$query = "SELECT id, nombre FROM zonas";
$result = $conn->query($query);
while ($row = $result->fetch_assoc()) {
    $zonas[] = $row;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Registrar Sucursal</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
<?php include 'layout.php'; ?>

<div class="content-wrapper p-4">
  <div class="container-fluid">
    <h3 class="mb-4 text-primary">Registrar Nueva Sucursal</h3>
    <form action="guardar_sucursal.php" method="post">
      <div class="row">
        <div class="col-md-6 mb-3">
          <label for="zona" class="form-label">Zona</label>
          <select name="zona_id" class="form-control" required>
            <option value="">Seleccionar zona</option>
            <?php foreach ($zonas as $zona): ?>
              <option value="<?= $zona['id'] ?>"><?= $zona['nombre'] ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6 mb-3">
          <label for="nombre" class="form-label">Nombre de la Sucursal</label>
          <input type="text" name="nombre" class="form-control" required>
        </div>
      </div>
      <div class="row">
        <div class="col-md-6 mb-3">
          <label for="gerente" class="form-label">Gerente</label>
          <input type="text" name="gerente" class="form-control">
        </div>
        <div class="col-md-6 mb-3">
          <label for="subgerente" class="form-label">Subgerente</label>
          <input type="text" name="subgerente" class="form-control">
        </div>
      </div>
      <div class="row">
        <div class="col-md-6 mb-3">
          <label for="telefono" class="form-label">Teléfono</label>
          <input type="text" name="telefono" class="form-control">
        </div>
        <div class="col-md-6 mb-3">
          <label for="correo" class="form-label">Correo</label>
          <input type="email" name="correo" class="form-control">
        </div>
      </div>
      <div class="row">
        <div class="col-md-6 mb-3">
          <label for="facebook" class="form-label">Facebook</label>
          <input type="text" name="facebook" class="form-control">
        </div>
        <div class="col-md-6 mb-3">
          <label for="direccion" class="form-label">Dirección</label>
          <textarea name="direccion" class="form-control" rows="2"></textarea>
        </div>
      </div>
      <div class="row">
        <div class="col-md-6 mb-3">
          <label for="anydesk_principal" class="form-label">Anydesk Principal</label>
          <input type="text" name="anydesk_principal" class="form-control">
        </div>
        <div class="col-md-6 mb-3">
          <label for="anydesk_secundario" class="form-label">Anydesk Secundario</label>
          <input type="text" name="anydesk_secundario" class="form-control">
        </div>
      </div>
      <div class="text-end">
        <button type="submit" class="btn btn-primary">Guardar Sucursal</button>
      </div>
    </form>
  </div>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
