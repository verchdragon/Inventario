<?php
// /inventario/mod_equipos/drive_proxy.php
// Proxy simple para mostrar imágenes de Google Drive como si fueran del mismo dominio.

$id = $_GET['id'] ?? '';
if (!preg_match('/^[a-zA-Z0-9_-]{10,}$/', $id)) {
  http_response_code(400);
  exit('bad id');
}

// Usamos thumbnail porque suele evitar confirmaciones y devuelve imagen directa
$url = "https://drive.google.com/thumbnail?id=" . $id . "&sz=w1600";

$ch = curl_init($url);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_FOLLOWLOCATION => true,
  CURLOPT_TIMEOUT => 15,
  CURLOPT_HEADER => true,
  CURLOPT_USERAGENT => 'Mozilla/5.0'
]);

$resp = curl_exec($ch);
if ($resp === false) {
  http_response_code(502);
  exit('fetch failed');
}

$headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
$headersRaw = substr($resp, 0, $headerSize);
$body = substr($resp, $headerSize);
curl_close($ch);

// Detectar content-type
$contentType = 'image/jpeg';
foreach (explode("\r\n", $headersRaw) as $h) {
  if (stripos($h, 'Content-Type:') === 0) {
    $contentType = trim(substr($h, strlen('Content-Type:')));
    break;
  }
}

// Si por alguna razón Drive devuelve HTML (bloqueo), corta
if (stripos($contentType, 'text/html') !== false) {
  http_response_code(403);
  exit('drive blocked (permissions/workspace)');
}

header("Content-Type: $contentType");
header("Cache-Control: public, max-age=86400");
echo $body;
