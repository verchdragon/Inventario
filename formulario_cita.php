<?php
include 'init.php';
include 'auth.php';
include 'layout.php';

$fecha = $_GET['fecha'] ?? date('Y-m-d');
$sucursales = $conn->query("SELECT id, nombre FROM sucursales ORDER BY nombre ASC");
?>

<div class="card mt-3">
  <div class="card-header bg-dark text-white">Agendar Visita</div>
  <div class="card-body">
    <form action="guardar_cita.php" method="POST">
      <div class="row g-3">
        <div class="col-md-4">
          <label>Fecha</label>
          <input type="date" name="fecha" class="form-control" value="<?= $fecha ?>" required>
        </div>
        <div class="col-md-4">
          <label>Hora</label>
          <input type="time" name="hora" class="form-control" required>
        </div>
        <div class="col-md-4">
          <label>Sucursal</label>
          <select name="sucursal_id" class="form-control" required>
            <option value="">Seleccione...</option>
            <?php while ($s = $sucursales->fetch_assoc()): ?>
              <option value="<?= $s['id'] ?>"><?= $s['nombre'] ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label>Motivo</label>
          <input type="text" name="motivo" class="form-control" required>
        </div>
        <div class="col-md-6">
          <label>Estado</label>
          <select name="estado" class="form-control">
            <option value="Programada">Programada</option>
            <option value="Reprogramada">Reprogramada</option>
            <option value="Cancelada">Cancelada</option>
          </select>
        </div>
        <div class="col-12">
          <label>Observaciones</label>
          <textarea name="observaciones" class="form-control"></textarea>
        </div>
        <div class="col-12 text-end">
          <button class="btn btn-success" type="submit">Guardar Cita</button>
          <a href="index.php" class="btn btn-secondary">Cancelar</a>
        </div>
      </div>
    </form>
  </div>
</div>