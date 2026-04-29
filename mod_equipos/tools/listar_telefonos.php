<?php
// listar_telefonos.php
// Mapea tus nombres “PRESTAR SUC …” a la sucursal en BD y saca su teléfono.

// --- Carga conexión (con fallbacks de ruta) ---
$ok = false;
$paths = [
    __DIR__ . '/../core/init.php',   // si el archivo está en inventario/mod_equipos/
    __DIR__ . '/../../core/init.php' // si el archivo está en inventario/mod_equipos/tools/
];
foreach ($paths as $p) {
    if (is_file($p)) { require_once $p; $ok = true; break; }
}
if (!$ok) {
    http_response_code(500);
    die("No se pudo cargar core/init.php. Ajusta la ruta en el script.");
}

// --- Lista que tú pasaste (puedes editarla aquí) ---
$entradas = [
"PRESTAR SUC CASA BLANCA DCC Q6",
"PRESTAR SUC AYUTLA DCC Q6",
"PRESTAR SUC CUMBRES DCC",
"PRESTAR SUC REVOLUCION Q6 DCC",
"PRESTAR SUC HILARIO DCC Q6",
"PRESTAR SUC GONZALITOS Q6 DCC",
"PRESTAR SUC JUAN ESCUTIA DCC Q6",
"PRESTAR SUC SOLIDARIDAD DCC Q6",
"PRESTAR SUC APOPDACA III DCC Q6",
"PRESTAR SUC APODACA II DCC Q6",
"PRESTAR SUC APODACA I DCC Q6",
"PRESTAR SUC ALAMOS DCC Q6",
"PRESTAR SUC JARDINES DCC Q6",
"PRESTAR SUC GUADALUPE DCC Q6",
"PRESTAR SUC ELOY CAVAZOS DCC",
"PRESTAR SUC ALLENDE DCC Q6",
"PRESTAR SUC PABLO LIVAS II DCC Q6",
"PRESTAR SUC VASCONCELOS DCC Q6",
"PRESTAR SUC LOPEZ MATEOS DCC Q6",
"PRESTAR SUC MANUEL ORDO#EZ DCC Q6",
"PRESTAR SUC MONTEMORELOS DCC Q6",
"PRESTAR SUC ACAPULCO DCC Q6",
"PRESTAR SUC MEXICO DCC Q6",
"PRESTAR SUC SAN SEBASTIAN DCC Q6",
"PRESTAR SUC SAN RAFAEL DCC Q6",
"PRESTAR SUC ESCOBEDO DCC",
"PRESTAR SUC BALCONES DCC Q6",
"PRESTAR SUC UNIVERSIDA DCC",
"PRESTAR SUC CHIHUAHUA DCC",
"PRESTAR SUC SAN JERONIMO DCC",
"PRESTAR SUC DIEGO DIAZ DCC",
"PRESTAR SUC GARCIA DCC",
"PRESTAR SUC ROSARIO DCC",
"PRESTAR SUC SATELITE DCC"
];

// --- Utilidades de normalización ---
function quitarAcentos($str) {
    $t = [
        'á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ä'=>'a','ë'=>'e','ï'=>'i','ö'=>'o','ü'=>'u',
        'Á'=>'A','É'=>'E','Í'=>'I','Ó'=>'O','Ú'=>'U','Ä'=>'A','Ë'=>'E','Ï'=>'I','Ö'=>'O','Ü'=>'U','ñ'=>'n','Ñ'=>'N'
    ];
    return strtr($str, $t);
}
function romanosAArabigos($s) {
    // I, II, III -> 1,2,3 (solo estas, por tu caso)
    $s = preg_replace('/\bIII\b/i', '3', $s);
    $s = preg_replace('/\bII\b/i',  '2', $s);
    $s = preg_replace('/\bI\b/i',   '1', $s);
    return $s;
}
function normalizar($s) {
    $s = quitarAcentos($s);
    $s = strtolower($s);
    $s = romanosAArabigos($s);
    // quita ruido típico
    $s = preg_replace('/\b(prestar|suc|sucursal|dcc|q6)\b/i', ' ', $s);
    $s = str_replace(['#','-','_','.'], ' ', $s);
    $s = preg_replace('/\s+/', ' ', $s);
    $s = trim($s);
    return $s;
}

// --- Trae todas las sucursales de BD ---
$all = [];
$res = $conn->query("SELECT id, nombre, telefono FROM sucursales");
if ($res) {
    while ($r = $res->fetch_assoc()) {
        $all[] = [
            'id'       => (int)$r['id'],
            'nombre'   => (string)$r['nombre'],
            'telefono' => (string)($r['telefono'] ?? '')
        ];
    }
} else {
    http_response_code(500);
    die("Error al consultar sucursales: " . $conn->error);
}

// Precalcular nombres normalizados de BD
foreach ($all as $k => $r) {
    $all[$k]['norm'] = normalizar($r['nombre']);
}

// --- Matching por similitud ---
function mejorMatch($targetNorm, $list) {
    $best = null;
    $bestScore = -INF;

    foreach ($list as $row) {
        $cand = $row['norm'];

        // 1) similar_text ratio (0..100)
        similar_text($targetNorm, $cand, $pct);
        // 2) Levenshtein inverso como “bonus”
        $lev = levenshtein($targetNorm, $cand);
        $len = max(1, max(strlen($targetNorm), strlen($cand)));
        $bonus = 100 * (1 - min(1, $lev / $len)); // 0..100

        // 3) Pequeño boost si un LIKE obvio
        $likeBoost = (strpos($cand, $targetNorm) !== false || strpos($targetNorm, $cand) !== false) ? 10 : 0;

        $score = $pct * 0.7 + $bonus * 0.25 + $likeBoost;

        if ($score > $bestScore) {
            $bestScore = $score;
            $best = $row + ['_score' => $score];
        }
    }
    return $best;
}

// --- Salida ---
header('Content-Type: text/plain; charset=utf-8');

foreach ($entradas as $raw) {
    $norm = normalizar($raw);
    $match = mejorMatch($norm, $all);

    $tel = trim((string)($match['telefono'] ?? ''));
    if ($tel === '') $tel = 'SIN TEL';

    // Línea en tu formato requerido:
    // NOMBRE ORIGINAL — TELÉFONO   (y sugerencia del nombre real en BD por si hay dudas)
    echo $raw . " — " . $tel;

    // (opcional) muestra entre paréntesis a cuál sucursal de BD empató:
    echo "    [BD: " . ($match['nombre'] ?? '¿?') . "]";

    echo PHP_EOL;
}
