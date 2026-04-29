<?php
session_start(); 
include __DIR__ . "/core/auth.php";        
include __DIR__ . "/core/init.php";        
include __DIR__ . "/core/permissions.php"; 
include __DIR__ . "/core/_header.php";   

if (!in_array($_SESSION['rol'], ['admin', 'super_admin'])) {
    header("Location: inicio_usuario.php");
    exit;

}

$result = $conn->query("
  SELECT cr.*, e.carta_responsiva
FROM cartas_responsivas cr
LEFT JOIN equipos e ON cr.id_equipo = e.id
ORDER BY cr.fecha_creacion DESC

");


$cartas = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $cartas[] = $row;
    }
}


?>


<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Listado de Cartas Responsivas</title>
    <link rel="stylesheet" href="../assets/adminlte/plugins/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="../assets/adminlte/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
    
        <h1 class="mb-4">📋 Cartas Responsivas Generadas</h1>

        <table class="table table-bordered table-hover">
            <thead class="thead-dark">
                <tr>
				
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Puesto</th>
                    <th>Equipo</th>
                    <th>Fecha</th>
                    <th>PDF</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cartas as $carta): ?>
                    <tr>
                        <td><?= $carta['id'] ?></td>
                        <td><?= htmlspecialchars($carta['nombre']) ?></td>
                        <td><?= htmlspecialchars($carta['puesto']) ?></td>
                        <td><?= htmlspecialchars($carta['tipo']) ?></td>
                        <td><?= date('d/m/Y', strtotime($carta['fecha_creacion'])) ?></td>
                        <td>
                            <?php
$ruta = $carta['carta_responsiva']; // viene desde la tabla equipos

if (!empty($ruta) && file_exists($ruta)) {
    echo '<a href="' . $ruta . '" target="_blank" class="btn btn-sm btn-success">
            <i class="fas fa-file-pdf"></i> Ver
          </a>';
} else {
    echo '<span class="badge badge-warning">No disponible</span>';
}
?>


                        </td>
                        <td>
                           <a href="reimprimir_carta.php?id=<?= $carta['id'] ?>" class="btn btn-sm btn-warning" target="_blank">

                                <i class="fas fa-sync-alt"></i> Reimprimir
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($cartas)): ?>
                    <tr><td colspan="7" class="text-center">No hay cartas generadas aún.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/adminlte/dist/js/adminlte.min.js"></script>
</body>
</html>
