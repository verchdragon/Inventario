<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Prueba Modal Asignar</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- Bootstrap 4.6 + jQuery -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

  <style>
    body { padding: 2rem; background: #f0f4f8; }
    .btn { font-size: 1rem; }
    .modal .form-group { margin-bottom: 1rem; }
    .modal input.form-control { width: 100%; }
  </style>
</head>
<body>

  <div class="container text-center">
    <h2>Prueba Modal Asignar</h2>
    <button class="btn btn-primary mt-4" data-toggle="modal" data-target="#asignarModal">Abrir Modal</button>
  </div>

  <!-- MODAL DE PRUEBA -->
  <div class="modal fade" id="asignarModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
      <form class="modal-content" onsubmit="return asignarEquipo(event)">
        <div class="modal-header">
          <h5 class="modal-title">Asignar equipo</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label for="usuario"><strong>Usuario</strong> (nombre corto o email)</label>
            <input type="text" class="form-control" id="usuario" name="usuario" required>
          </div>
          <div class="form-group">
            <label for="asignado"><strong>Asignado</strong> (buscar empleado)</label>
            <input type="text" class="form-control" id="asignado" name="asignado" required list="empleados">
            <datalist id="empleados">
              <option value="Juan Pérez"></option>
              <option value="María Gómez"></option>
              <option value="Carlos Ramírez"></option>
            </datalist>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-success">Asignar</button>
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Scripts requeridos -->
  <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.4/dist/jquery.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

  <script>
    function asignarEquipo(e) {
      e.preventDefault();
      const usuario = document.getElementById('usuario').value;
      const asignado = document.getElementById('asignado').value;

      alert("Asignado a: " + asignado + "\nUsuario: " + usuario);
      $('#asignarModal').modal('hide');
      return false;
    }
  </script>
</body>
</html>
