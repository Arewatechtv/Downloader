<?php
// Returns video info (title, thumbnail, available qualities) as JSON
declare(strict_types=1);
require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'POST only'], 405);

$url = validate_url((string)($_POST['url'] ?? ''));
if (!$url) json_out(['ok' => false, 'error' => 'Link ɗin bai dace ba, ko kuma ba a goyon bayan wannan shafin.'], 400);

[$code, $out, $err] = run_ytdlp(['-J', '--', $url], 60);
$info = json_decode($out, true);
if ($code !== 0 || !is_array($info)) {
    error_log('yt-dlp info error: ' . $err);
    json_out(['ok' => false, 'error' => clean_error($err)], 422);
}

$duration = (int)($info['duration'] ?? 0);
if ($duration > MAX_DURATION) {
    json_out(['ok' => false, 'error' => 'Video ya yi tsawo da yawa (max awa 1).'], 422);
}

// Collect distinct video heights
$heights = [];
foreach ($info['formats'] ?? [] as $f) {
    $h = (int)($f['height'] ?? 0);
    if ($h >= 144 && ($f['vcodec'] ?? 'none') !== 'none') $heights[$h] = true;
}
$heights = array_keys($heights);
rsort($heights);
$heights = array_values(array_filter($heights, fn($h) => in_array($h, [2160, 1440, 1080, 720, 480, 360, 240, 144], true)));
if (!$heights) $heights = [0]; // 0 = "best available"

json_out([
    'ok'        => true,
    'title'     => (string)($info['title'] ?? 'Video'),
    'thumbnail' => (string)($info['thumbnail'] ?? ''),
    'uploader'  => (string)($info['uploader'] ?? ''),
    'duration'  => $duration,
    'heights'   => $heights,
]);
