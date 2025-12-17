<?php
/**
 * Proxy WFS untuk menghindari CORS
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$wfsUrl = 'http://localhost:8085/geoserver/sidoarjo/wfs?' .
          'service=WFS&version=1.0.0&request=GetFeature&' .
          'typeName=sidoarjo:ADMINISTRASIKEC_25K&outputFormat=application/json';

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $wfsUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

if (curl_errno($ch)) {
    http_response_code(500);
    echo json_encode(['error' => 'Gagal mengambil data: ' . curl_error($ch)]);
    curl_close($ch);
    exit;
}

curl_close($ch);

if ($httpCode !== 200) {
    http_response_code($httpCode);
    echo json_encode(['error' => 'GeoServer error: HTTP ' . $httpCode]);
    exit;
}

echo $response;
?>