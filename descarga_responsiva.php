<?php
if (isset($_GET['file']) && isset($_GET['name'])) {
    // Sanitizar inputs
    $filename = basename($_GET['file']); // Elimina rutas externas tipo ../../
    $nombre = htmlspecialchars($_GET['name'], ENT_QUOTES, 'UTF-8');

    $upload_dir = realpath(__DIR__ . '/../uploads/carta_sin_firma');
    $filepath = $upload_dir . DIRECTORY_SEPARATOR . $filename;

    // Validar que el archivo está dentro del directorio permitido
    if (file_exists($filepath) && strpos(realpath($filepath), $upload_dir) === 0) {
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <title>Descargar Carta Responsiva</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        </head>
        <body class="container mt-5">
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success text-center" role="alert">
                    ✅ La carta responsiva de <strong><?= $nombre ?></strong> fue guardada con éxito.
                </div>
            <?php endif; ?>
            <div class="text-center">
                <a href="../uploads/carta_sin_firma/<?= urlencode($filename) ?>" class="btn btn-primary" download>
                    Descargar Carta
                </a>
                <a href="listar_cartas.php" class="btn btn-secondary ms-2">Volver al listado</a>
            </div>
        </body>
        </html>
        <?php
    } else {
        echo "<p class='text-danger text-center mt-5'>❌ Error: El archivo no existe o acceso denegado.</p>";
    }
} else {
    echo "<p class='text-danger text-center mt-5'>❌ Error: Parámetros inválidos.</p>";
}
?>
