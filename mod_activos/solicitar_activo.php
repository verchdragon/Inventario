<?php
session_start(); 
include __DIR__ . "/../core/auth.php";        
include __DIR__ . "/../core/init.php";        
include __DIR__ . "/../core/permissions.php"; 
include __DIR__ . "/../core/_header.php";   
?>

<div class="container mt-4">
  <h2 class="mb-4">Solicitud de Activo Fijo</h2>
  <form action="guardar_solicitud_activo.php" method="POST" class="mt-4">
   <!-- Botones de navegación -->
  <div class="mb-3 d-flex gap-2">
    <a href="activo_fijo.php" class="btn btn-secondary">Panel Principal</a>
    <a href="solicitar_activo.php" class="btn btn-primary">Solicitar Activo</a>
    <a href="aprobar_solicitudes.php" class="btn btn-warning">Aprobaciones</a>
    <a href="recepcion_activo.php" class="btn btn-info">Recepción</a>
    
  </div>
  <div class="row">
    <div class="col-md-6">
      <label>Sucursal destino</label>
      <input type="text" name="sucursal_destino" class="form-control" required>

      <label class="mt-3">Responsable</label>
      <input type="text" name="responsable" class="form-control" required>

      <label class="mt-3">Puesto</label>
      <input type="text" name="puesto" class="form-control" required>

      <label class="mt-3">Folio</label>
      <input type="text" name="folio" class="form-control" required>

      <label class="mt-3">Precio</label>
      <input type="number" step="0.01" name="precio" class="form-control" required>
    </div>

    <div class="col-md-6">
      <label>Tipo de equipo</label>
      <input type="text" name="tipo_equipo" class="form-control" required>

      <label class="mt-3">RAM</label>
      <input type="text" name="ram" class="form-control" required>

      <label class="mt-3">Disco</label>
      <input type="text" name="disco" class="form-control" required>

      <label class="mt-3">Procesador</label>
      <input type="text" name="procesador" class="form-control" required>

      <label class="mt-3">Motivo</label>
      <textarea name="motivo" class="form-control" rows="2" required></textarea>

      <label class="mt-3">Comentarios</label>
      <textarea name="comentarios" class="form-control" rows="2"></textarea>
    </div>
  </div>

  <div class="text-center mt-4">
    <button type="submit" class="btn btn-primary">Enviar Solicitud</button>
  </div>
</form>

</div>
