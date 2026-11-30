<?php
// Downloads the chosen quality to a temp folder, streams it to the user, then deletes it
declare(strict_types=1);
require __DIR__ . '/config.php';

set_time_limit(0);
ignore_user_abort(true);
cleanup_tmp();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('POST only'); }

$url  = validate_url((string)($_POST['url'] ?? ''));
$type = ($_POST['type'] ?? 'video') === 'audio' ? 'audio' : 'video';
$h    = (int)($_POST['height'] ?? 0);
if (!$url) { http_response_code(400); exit('Link bai dace ba.'); }
if (!in_array($h, [0, 144, 240, 360, 480, 720, 1080, 1440, 2160], true)) { http_response_code(400); exit('Quality bai dace ba.'); }
if (!rate_limit_ok()) { http_response_code(429); exit('Ka kai iyakar downloads na awa ɗaya. Jira kaɗan.'); }

$job = TMP_DIR . '/job_' . bin2hex(random_bytes(8));
mkdir($job, 0700, true);
$tpl = $job . '/%(title).80B.%(ext)s';

$args = ['--max-filesize', MAX_FILESIZE, '--restrict-filenames', '-o', $tpl];
if ($type === 'audio') {
    array_push($args, '-f', 'bestaudio/best', '-x', '--audio-format', 'mp3', '--audio-quality', '192K');
} else {
    $f = $h > 0
        ? "bv*[height<={$h}][ext=mp4]+ba[ext=m4a]/bv*[height<={$h}]+ba/b[height<={$h}]/b"
        : 'bv*[ext=mp4]+ba[ext=m4a]/bv*+ba/b';
    array_push($args, '-f', $f, '--merge-output-format', 'mp4');
}
$args[] = '--';
$args[] = $url;

[$code, $out, $err] = run_ytdlp($args, 900);
$files = glob($job . '/*') ?: [];
$file  = $files[0] ?? null;

if ($code !== 0 || !$file || !is_file($file)) {
    error_log('yt-dlp download error: ' . $err);
    array_map('unlink', $files); @rmdir($job);
    http_response_code(422);
    exit(clean_error($err));
}

$name = basename($file);
$mime = $type === 'audio' ? 'audio/mpeg' : 'video/mp4';
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($file));
header('Content-Disposition: attachment; filename="' . $name . '"; filename*=UTF-8\'\'' . rawurlencode($name));
header('X-Content-Type-Options: nosniff');

$fh = fopen($file, 'rb');
while (!feof($fh) && !connection_aborted()) {
    echo fread($fh, 1024 * 256);
    flush();
}
fclose($fh);
unlink($file);
@rmdir($job);
