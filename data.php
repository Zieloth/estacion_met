<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const METRICS = ['temperature', 'humidity', 'pressure', 'rain_pct', 'uv_index'];
$ranges = ['1h' => 3600, '24h' => 86400, '7d' => 604800, '30d' => 2592000];

$range = $_GET['range'] ?? '24h';
if (!is_string($range) || !isset($ranges[$range])) {
    $range = '24h';
}
$span  = $ranges[$range];
$now   = time();
$since = $now - $span;

// Cada serie se reduce a unos 240 puntos promediando por intervalos de tiempo
$bucket = max(60, intdiv($span, 240));

try {
    $pdo  = db();
    $cols = implode(', ', METRICS);

    $latest = $pdo->query("SELECT ts, device_id, $cols FROM readings ORDER BY ts DESC LIMIT 1")->fetch() ?: null;

    // Mínimo, promedio y máximo del rango, calculados sobre los datos sin promediar
    $aggs = [];
    foreach (METRICS as $m) {
        $aggs[] = "MIN($m) AS {$m}_min, AVG($m) AS {$m}_avg, MAX($m) AS {$m}_max";
    }
    $stmt = $pdo->prepare('SELECT COUNT(*) AS n, ' . implode(', ', $aggs) . ' FROM readings WHERE ts >= :since');
    $stmt->execute([':since' => $since]);
    $row = $stmt->fetch();

    $stats = [];
    foreach (METRICS as $m) {
        $stats[$m] = $row['n'] > 0
            ? ['min' => round((float) $row["{$m}_min"], 2), 'avg' => round((float) $row["{$m}_avg"], 2), 'max' => round((float) $row["{$m}_max"], 2)]
            : null;
    }

    $avgs = [];
    foreach (METRICS as $m) {
        $avgs[] = "AVG($m) AS $m";
    }
    $stmt = $pdo->prepare(
        'SELECT (ts / ' . $bucket . ') * ' . $bucket . ' AS t, ' . implode(', ', $avgs) . '
         FROM readings WHERE ts >= :since
         GROUP BY ts / ' . $bucket . ' ORDER BY t'
    );
    $stmt->execute([':since' => $since]);
    $series = array_map(static function (array $r): array {
        $out = ['t' => (int) $r['t']];
        foreach (METRICS as $m) {
            $out[$m] = round((float) $r[$m], 2);
        }
        return $out;
    }, $stmt->fetchAll());

    $recent = $pdo->query("SELECT ts, $cols FROM readings ORDER BY ts DESC LIMIT 15")->fetchAll();

    echo json_encode([
        'server_time' => $now,
        'range'       => $range,
        'latest'      => $latest,
        'stats'       => $stats,
        'series'      => $series,
        'recent'      => $recent,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('data.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'No se pudo leer la base de datos.']);
}
