<?php
// Conexión a la base de datos
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "inventario";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Obtener datos del formulario
    $familia = $_POST["familia"];
    $sku = $_POST["sku"];
    $revision = $_POST["revision"];
    $contrato = $_POST["contrato"];
    $descripcion = $_POST["descripcion"];
    $marca = $_POST["marca"];
    $modelo = $_POST["modelo"];
    $no_serie = $_POST["no_serie"];
    $costo = $_POST["costo"];
    $usuario = $_POST["usuario"];
    $asignado = $_POST["asignado"];
    $sucursal = $_POST["sucursal"];
    $fecha_ingreso = $_POST["fecha_ingreso"];

    function subirFoto($archivo, $base64, $indice) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $fecha_hora = date("Ymd_His");
        $filename = "";

        if (!empty($archivo["name"])) {
            $ext = pathinfo($archivo["name"], PATHINFO_EXTENSION);
            $filename = "foto_archivo_{$indice}_{$fecha_hora}." . $ext;
            move_uploaded_file($archivo["tmp_name"], $target_dir . $filename);
        } elseif (!empty($base64)) {
            $filename = "foto_camara_{$indice}_{$fecha_hora}.png";
            $data = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $base64));
            file_put_contents($target_dir . $filename, $data);
        }

        return $filename ? ($target_dir . $filename) : "";
    }

    $foto1 = subirFoto($_FILES["foto1"], $_POST["captured_photo1"], 1);
    $foto2 = subirFoto($_FILES["foto2"], $_POST["captured_photo2"], 2);
    $foto3 = subirFoto($_FILES["foto3"], $_POST["captured_photo3"], 3);

    $sql = "INSERT INTO equipos (familia, sku, revision, contrato, descripcion, marca, modelo, no_serie, costo, usuario, asignado, sucursal, fecha_ingreso, foto_registro1, foto_registro2, foto_registro3) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "ssssssssdsssssss",
        $familia, $sku, $revision, $contrato, $descripcion, $marca, $modelo, $no_serie, $costo, $usuario, $asignado, $sucursal, $fecha_ingreso, 
        $foto1, $foto2, $foto3
    );

    if ($stmt->execute()) {
        echo "<script>alert('Equipo registrado correctamente'); window.location='index.php';</script>";
    } else {
        echo "<script>alert('Error: ".$stmt->error."');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Equipo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h2 class="text-center">Registrar Equipo con 3 Fotos</h2>
    <form method="POST" enctype="multipart/form-data">
        <!-- Campos del formulario -->
        <input type="text" name="familia" class="form-control mb-2" placeholder="Familia" required>
        <input type="text" name="sku" class="form-control mb-2" placeholder="SKU" required>
        <input type="text" name="revision" class="form-control mb-2" placeholder="Revisión">
        <input type="text" name="contrato" class="form-control mb-2" placeholder="Contrato">
        <input type="datetime-local" name="fecha_ingreso" class="form-control mb-2" required>
        <textarea name="descripcion" class="form-control mb-2" placeholder="Descripción" required></textarea>
        <input type="text" name="marca" class="form-control mb-2" placeholder="Marca" required>
        <input type="text" name="modelo" class="form-control mb-2" placeholder="Modelo" required>
        <input type="text" name="no_serie" class="form-control mb-2" placeholder="Número Serie" required>
        <input type="number" step="0.01" name="costo" class="form-control mb-2" placeholder="Costo" required>
        <input type="text" name="usuario" class="form-control mb-2" placeholder="Usuario" required>
        <input type="text" name="asignado" class="form-control mb-2" placeholder="Asignado" required>
        <input type="text" name="sucursal" class="form-control mb-2" placeholder="Sucursal" required>

        <!-- Fotos -->
        <?php for($i=1; $i<=3; $i++): ?>
        <div class="mb-3">
            <label>Foto <?= $i ?></label>
            <input type="file" name="foto<?= $i ?>" class="form-control mb-2">
            <button type="button" class="btn btn-secondary btn-sm" onclick="activarCamara(<?= $i ?>)">Usar Cámara Foto <?= $i ?></button>
            <input type="hidden" id="captured_photo<?= $i ?>" name="captured_photo<?= $i ?>">
            <div id="preview<?= $i ?>" class="mt-2"></div>
        </div>
        <?php endfor; ?>

        <button class="btn btn-primary">Registrar</button>
        <a href="index.php" class="btn btn-secondary">Cancelar</a>
    </form>
</div>

<script>
function activarCamara(i) {
    // Crear elementos de video, canvas y botón
    const video = document.createElement('video');
    const canvas = document.createElement('canvas');
    const btnCaptura = document.createElement('button');
    btnCaptura.textContent = "Tomar Foto";
    btnCaptura.className = "btn btn-primary btn-sm mt-2";

    // Obtener contenedor para mostrar video y botón
    const preview = document.getElementById('preview' + i);
    preview.innerHTML = '';
    preview.appendChild(video);
    preview.appendChild(btnCaptura);

    // Acceso a la cámara
    navigator.mediaDevices.getUserMedia({ video: true })
    .then(stream => {
        video.srcObject = stream;
        video.play();

        // Al hacer clic en "Tomar Foto"
        btnCaptura.onclick = () => {
            // Establecer tamaño del canvas según el video
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;

            // Capturar imagen desde video al canvas
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

            // Obtener la imagen en formato base64
            const imageData = canvas.toDataURL('image/png');

            // Guardar imagen capturada en input oculto
            document.getElementById('captured_photo' + i).value = imageData;

            // Mostrar la vista previa de la imagen capturada
            preview.innerHTML = `<img src="${imageData}" class="img-fluid rounded shadow">`;

            // Detener la cámara
            stream.getTracks().forEach(track => track.stop());
        };
    })
    .catch(err => {
        alert("Cámara no disponible: " + err);
    });
}
</script>

</body>
</html>

<?php $conn->close(); ?>