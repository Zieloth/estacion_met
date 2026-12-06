<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $code, array $body)
{
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(405, ['ok' => false, 'error' => 'Usa el método POST.']);
}

$key = $_SERVER['HTTP_X_API_KEY'] ?? '';
if (!hash_equals(API_KEY, $key)) {
    respond(401, ['ok' => false, 'error' => 'Clave de API inválida.']);
}

$raw = file_get_contents('php://input', false, null, 0, 4096);
$in  = json_decode($raw === false ? '' : $raw, true);
if (!is_array($in)) {
    respond(400, ['ok' => false, 'error' => 'El cuerpo debe ser JSON válido.']);
}

// Rangos físicos aceptados para cada variable
$limits = [
    'temperature' => [-40, 80],
    'humidity'    => [0, 100],
    'pressure'    => [300, 1100],   // hPa (cubre estaciones de alta montaña)
    'rain_pct'    => [0, 100],
    'uv_index'    => [0, 16],
];

$device = $in['device_id'] ?? '';
if (!is_string($device) || !preg_match('/^[A-Za-z0-9_-]{1,32}$/', $device)) {
    respond(422, ['ok' => false, 'error' => 'device_id inválido.']);
}

$values = [];
foreach ($limits as $field => [$min, $max]) {
    $v = $in[$field] ?? null;
    if ((!is_int($v) && !is_float($v)) || !is_finite((float) $v) || $v < $min || $v > $max) {
        respond(422, ['ok' => false, 'error' => "Valor inválido o fuera de rango: $field."]);
    }
    $values[$field] = (float) $v;
}

try {
    $pdo = db();
    $ts  = time();

    $stmt = $pdo->prepare(
        'INSERT INTO readings (device_id, ts, temperature, humidity, pressure, rain_pct, uv_index)
         VALUES (:device, :ts, :temperature, :humidity, :pressure, :rain_pct, :uv_index)'
    );
    $stmt->execute([
        ':device'      => $device,
        ':ts'          => $ts,
        ':temperature' => $values['temperature'],
        ':humidity'    => $values['humidity'],
        ':pressure'    => $values['pressure'],
        ':rain_pct'    => $values['rain_pct'],
        ':uv_index'    => $values['uv_index'],
    ]);
    $id = (int) $pdo->lastInsertId();

    // Limpieza ocasional de registros antiguos (aprox. 1 de cada 200 envíos)
    if (random_int(1, 200) === 1) {
        $pdo->prepare('DELETE FROM readings WHERE ts < :limit')
            ->execute([':limit' => $ts - RETENTION_DAYS * 86400]);
    }

    respond(201, ['ok' => true, 'id' => $id, 'ts' => $ts]);
} catch (Throwable $e) {
    error_log('receive.php: ' . $e->getMessage());
    respond(500, ['ok' => false, 'error' => 'Error interno al guardar el registro.']);
}
