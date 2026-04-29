<?php
session_start(); 
include __DIR__ . "/../core/auth.php";        
include __DIR__ . "/../core/init.php";        
include __DIR__ . "/../core/permissions.php"; 

// 🔧 Normalizador mínimo de rutas guardadas en BD → URL navegable
function inv_url($path) {
    $path = trim((string)$path);
    if ($path === '') return '/inventario/uploads/default.jpg';

    // URL absoluta
    if (preg_match('~^https?://~i', $path)) return $path;

    // Ya empieza con /inventario/...
    if (stripos($path, '/inventario/') === 0) return $path;

    // Empieza con inventario/ (sin slash)
    if (stripos($path, 'inventario/') === 0) return '/' . ltrim($path, '/');

    // Caso típico: uploads/...
    if (stripos($path, 'uploads/') === 0) return '/inventario/' . $path;

    // Cualquier otra relativa → anteponer /inventario/
    return '/inventario/' . ltrim($path, '/');
}

$conn = new mysqli("localhost", "root", "", "inventario", 3307);
if ($conn->connect_error) die("Conexión fallida: " . $conn->connect_error);

if (isset($_POST['id'])) {
    $id = intval($_POST['id']);
    $sql = "SELECT * FROM equipos WHERE id = $id";
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();

        echo '<div class="container-fluid">';
        echo '<h5>' . htmlspecialchars($row["descripcion"]) . '</h5>';
        echo '<div class="row">';
        echo '<div class="col-md-6"><strong>Familia:</strong> ' . htmlspecialchars($row["familia"]) . '</div>';
        echo '<div class="col-md-6"><strong>SKU:</strong> ' . htmlspecialchars($row["sku"]) . '</div>';
        echo '<div class="col-md-6"><strong>Marca:</strong> ' . htmlspecialchars($row["marca"]) . '</div>';
        echo '<div class="col-md-6"><strong>Modelo:</strong> ' . htmlspecialchars($row["modelo"]) . '</div>';
        echo '<div class="col-md-6"><strong>No. Serie:</strong> ' . htmlspecialchars($row["no_serie"]) . '</div>';
        echo '<div class="col-md-6"><strong>Costo:</strong> $' . htmlspecialchars($row["costo"]) . '</div>';
        echo '<div class="col-md-6"><strong>Usuario:</strong> ' . htmlspecialchars($row["usuario"]) . '</div>';
        echo '<div class="col-md-6"><strong>Asignado:</strong> ' . htmlspecialchars($row["asignado"]) . '</div>';
        echo '</div>';

        // Si es baja, mostrar motivo
        if ((int)$row["eliminado"] === 1 && !empty($row["motivo_baja"])) {
            echo '<hr><div class="alert alert-danger"><strong>Motivo de Baja:</strong><br>' . nl2br(htmlspecialchars($row["motivo_baja"])) . '</div>';
        }

        // FOTOS (respetando tu lógica: si es baja, usa fotos de baja; si no, las de registro)
        echo '<hr><h6>Fotos</h6><div class="row">';
        $fotos = ((int)$row["eliminado"] === 1)
            ? [$row["foto_baja"], $row["foto_baja1"], $row["foto_baja2"]]
            : [$row["foto_registro1"], $row["foto_registro2"], $row["foto_registro3"]];

        foreach ($fotos as $index => $fotoRaw) {
            $fotoUrl = inv_url($fotoRaw); // ← normalizamos a /inventario/...
            echo '<div class="col-md-4 mb-3 text-center">';
            echo '<img src="' . htmlspecialchars($fotoUrl) . '" class="img-fluid img-thumb" onclick="mostrarFotoModal(\'' . htmlspecialchars($fotoUrl) . '\')" style="cursor:pointer; max-height:150px; object-fit:cover; border:1px solid #ccc; border-radius:6px;" onerror="this.onerror=null;this.src=\'/inventario/uploads/default.jpg\';">';
            echo '<p class="mt-2">Foto ' . ($index + 1) . '</p>';
            echo '</div>';
        }
        echo '</div>';

        // BOTONES
        echo '<hr><div class="d-flex justify-content-end gap-2">';
        // Abrir la etiqueta en nueva pestaña pasando el ID del equipo
        echo '<a href="/inventario/mod_equipos/etiqueta_equipo.php?id=' . (int)$row['id'] . '" target="_blank" class="btn btn-outline-secondary">Imprimir Etiqueta</a>';
        if ((int)$row["eliminado"] !== 1) {
    echo '<a href="/inventario/mod_equipos/registro.php?id=' . (int)$row['id'] . '" class="btn btn-warning">Editar en Formulario</a>';
}
echo '</div>';



        // CARTA RESPONSIVA (solo normalizamos la URL mostrada)
        echo '<div class="mt-4">';
        if (!empty($row['carta_responsiva'])) {
            $cartaUrl = inv_url($row['carta_responsiva']);
            echo '<a href="' . htmlspecialchars($cartaUrl) . '" target="_blank" class="btn btn-primary btn-sm">Ver Carta</a>';
            if ((int)$row["eliminado"] !== 1) {
                echo '<button type="button" class="btn btn-danger btn-sm ms-2" onclick="abrirModalEliminarCarta(' . (int)$row['id'] . ')">Eliminar Carta</button>';
            }
        } else if ((int)$row["eliminado"] !== 1) {
            echo '<form action="subir_carta.php" method="post" enctype="multipart/form-data" class="mt-3">';
            echo '<input type="hidden" name="id" value="' . (int)$row['id'] . '">';
            echo '<div class="mb-2">';
            echo '<label for="carta_pdf"><strong>Subir Carta Responsiva (PDF):</strong></label>';
            echo '<input type="file" name="carta_pdf" accept="application/pdf" class="form-control" required>';
            echo '</div>';
            echo '<button type="submit" class="btn btn-success btn-sm">Subir Carta</button>';
            echo '</form>';
        }
        echo '</div>';

        // FORMULARIO DE EDICIÓN (solo si no es baja y si es super admin)
        if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'super_admin' && (int)$row["eliminado"] !== 1) {
            echo '<form id="formEditarEquipo" class="mt-4" style="display:none;" method="POST" action="actualizar_equipo.php">';
            echo '<input type="hidden" name="id" value="' . (int)$row['id'] . '">';
            echo '<div class="row">';
            echo '<div class="col-md-6 mb-2"><label>Descripción</label><input type="text" name="descripcion" class="form-control" value="' . htmlspecialchars($row['descripcion']) . '"></div>';
            echo '<div class="col-md-6 mb-2"><label>SKU</label><input type="text" name="sku" class="form-control" value="' . htmlspecialchars($row['sku']) . '"></div>';
            echo '<div class="col-md-6 mb-2"><label>Marca</label><input type="text" name="marca" class="form-control" value="' . htmlspecialchars($row['marca']) . '"></div>';
            echo '<div class="col-md-6 mb-2"><label>Modelo</label><input type="text" name="modelo" class="form-control" value="' . htmlspecialchars($row['modelo']) . '"></div>';
            echo '<div class="col-md-6 mb-2"><label>No. Serie</label><input type="text" name="no_serie" class="form-control" value="' . htmlspecialchars($row['no_serie']) . '"></div>';
            echo '<div class="col-md-6 mb-2"><label>Asignado</label><input type="text" name="asignado" class="form-control" value="' . htmlspecialchars($row['asignado']) . '"></div>';
            echo '</div>';
            echo '<div class="text-end mt-3">';
            echo '<button type="submit" class="btn btn-success">Guardar Cambios</button>';
            echo '</div>';
            echo '</form>';
        }

        echo '</div>'; // cierre container-fluid
    } else {
        echo "<p>No se encontró el equipo.</p>";
    }
} else {
    echo "<p>No se recibió un ID válido.</p>";
}
$conn->close();