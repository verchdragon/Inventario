<?php
// ============================================================
//  actualizar_equipo.php — versión corregida y estable
// ============================================================

if (session_status() === PHP_SESSION_NONE) session_start();

// 🔹 Ajuste de rutas para cargar correctamente desde /mod_equipos/
require_once __DIR__ . '/../core/init.php';
require_once __DIR__ . '/../core/auth.php';

if (empty($_SESSION['rol']) || $_SESSION['rol'] !== 'super_admin') {
    echo "Acceso denegado.";
    exit;
}

if (!isset($_POST['id'], $_POST['familia'])) {
    echo "Faltan datos obligatorios.";
    exit;
}

$id = intval($_POST['id']);
$familia = trim($_POST['familia']);

// Campos base comunes
$campos = [
    'descripcion' => 's',
    'sku'         => 's',
    'marca'       => 's',
    'modelo'      => 's',
    'no_serie'    => 's',
    'asignado'    => 's',
    'sucursal_id' => 'i'
];

// Agregamos campos específicos por familia
switch (strtolower($familia)) {
    case 'laptop':
    case 'pc':
        $campos += [
            'windows'     => 's',
            'disco_duro'  => 's',
            'ram'         => 's',
            'procesador'  => 's',
            'estado'      => 's'
        ];
        break;
    case 'disco duro':
        $campos += [
            'tipo_disco'  => 's',
            'capacidad'   => 's'
        ];
        break;
    case 'celular':
        $campos += [
            'telefono'       => 's',
            'imei'           => 's',
            'almacenamiento' => 's',
            'ram'            => 's'
        ];
        break;
    case 'monitor':
        $campos += ['tamano' => 's'];
        break;
    case 'memoria ram':
        $campos += ['capacidad' => 's'];
        break;
}

// Leer valores y tipos de parámetros
$paramTypes = '';
$paramValues = [];
$setSQL = [];

foreach ($campos as $campo => $tipo) {
    if (isset($_POST[$campo])) {
        $setSQL[] = "$campo = ?";
        $paramTypes .= $tipo;
        $paramValues[] = $tipo === 'i' ? intval($_POST[$campo]) : trim($_POST[$campo]);
    }
}

// Función para subir imagen desde archivo o base64
function subirFoto($archivo, $base64, $indice, $id_equipo) {
    $target_dir = __DIR__ . "/../uploads/";
    if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
    $fecha_hora = date("Ymd_His");
    $filename = "";

    if (!empty($archivo["name"])) {
        $ext = pathinfo($archivo["name"], PATHINFO_EXTENSION);
        $filename = "equipo_{$id_equipo}_foto{$indice}_archivo_{$fecha_hora}." . $ext;
        move_uploaded_file($archivo["tmp_name"], $target_dir . $filename);
    } elseif (!empty($base64)) {
        $filename = "equipo_{$id_equipo}_foto{$indice}_camara_{$fecha_hora}.png";
        $data = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $base64));
        file_put_contents($target_dir . $filename, $data);
    }

    // Retorna ruta relativa (para guardar en la BD)
    return $filename ? ("uploads/" . $filename) : null;
}

// Subida de fotos
$fotoColumnas = ['foto_registro1', 'foto_registro2', 'foto_registro3'];
for ($i = 1; $i <= 3; $i++) {
    $archivo = $_FILES["foto$i"] ?? null;
    $base64  = $_POST["captured_photo$i"] ?? null;
    $ruta = subirFoto($archivo, $base64, $i, $id);
    if ($ruta) {
        $setSQL[] = "{$fotoColumnas[$i - 1]} = ?";
        $paramTypes .= "s";
        $paramValues[] = $ruta;
    }
}

// Agregamos el WHERE
$setString = implode(", ", $setSQL);
$sql = "UPDATE equipos SET $setString WHERE id = ?";
$paramTypes .= "i";
$paramValues[] = $id;

// Ejecutamos
$stmt = $conn->prepare($sql);
if ($stmt === false) {
    echo "❌ Error preparando la consulta: " . $conn->error;
    exit;
}

$stmt->bind_param($paramTypes, ...$paramValues);

if ($stmt->execute()) {
    echo "<!DOCTYPE html><html><head>";
    echo "<meta charset='UTF-8'>";
    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
    echo "</head><body>";
    echo "<script>
        Swal.fire({
            icon: 'success',
            title: 'Equipo actualizado',
            text: 'Los cambios se guardaron correctamente.',
            confirmButtonColor: '#3085d6',
            confirmButtonText: 'Aceptar'
        }).then(() => {
            window.location.href = 'equipos.php';
        });
    </script>";
    echo "</body></html>";
} else {
    die('❌ Error al ejecutar: ' . $stmt->error);
}

$stmt->close();
$conn->close();
?>
