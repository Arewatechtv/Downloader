<?php
// ===== MASIF DEV Video Downloader — Settings =====
declare(strict_types=1);

const SITE_NAME     = 'MASIF Downloader';
const YTDLP_BIN     = '/usr/local/bin/yt-dlp';   // `which yt-dlp`
const FFMPEG_DIR    = '/usr/bin';                // folder containing ffmpeg
const TMP_DIR       = __DIR__ . '/tmp';
const MAX_DURATION  = 60 * 60;                   // max video length: 1 hour
const MAX_FILESIZE  = '500M';                    // yt-dlp --max-filesize
const RATE_LIMIT    = 10;                        // downloads per IP...
const RATE_WINDOW   = 3600;                      // ...per hour
const COOKIES_FILE  = '';                        // optional: path to cookies.txt

// Only these sites are accepted
const ALLOWED_HOSTS = [
    'youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'music.youtube.com',
    'facebook.com', 'www.facebook.com', 'fb.watch', 'm.facebook.com',
    'instagram.com', 'www.instagram.com',
    'tiktok.com', 'www.tiktok.com', 'vm.tiktok.com',
    'x.com', 'twitter.com',
];

function json_out(array $data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Validate a URL: must be http(s) and from an allowed host. */
function validate_url(string $url): ?string {
    $url = trim($url);
    if ($url === '' || strlen($url) > 500) return null;
    if (!filter_var($url, FILTER_VALIDATE_URL)) return null;
    $p = parse_url($url);
    if (!in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true)) return null;
    if (!in_array(strtolower($p['host'] ?? ''), ALLOWED_HOSTS, true)) return null;
    return $url;
}

/** Run yt-dlp with an argument array (no shell => no command injection). */
function run_ytdlp(array $args, int $timeout = 120): array {
    $base = [YTDLP_BIN, '--no-playlist', '--no-warnings', '--ffmpeg-location', FFMPEG_DIR];
    if (COOKIES_FILE !== '' && is_file(COOKIES_FILE)) {
        array_push($base, '--cookies', COOKIES_FILE);
    }
    $cmd  = array_merge($base, $args);
    $spec = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $proc = proc_open($cmd, $spec, $pipes);
    if (!is_resource($proc)) return [1, '', 'Could not start yt-dlp'];

    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);
    $out = $err = '';
    $start = time();
    while (true) {
        $out .= stream_get_contents($pipes[1]);
        $err .= stream_get_contents($pipes[2]);
        $st = proc_get_status($proc);
        if (!$st['running']) break;
        if (time() - $start > $timeout) { proc_terminate($proc, 9); $err .= 'Timeout'; break; }
        usleep(100000);
    }
    $out .= stream_get_contents($pipes[1]);
    $err .= stream_get_contents($pipes[2]);
    fclose($pipes[1]); fclose($pipes[2]);
    $code = proc_close($proc);
    if (isset($st) && !$st['running'] && $st['exitcode'] !== -1) $code = $st['exitcode'];
    return [$code, $out, $err];
}

/** Simple per-IP rate limit stored in tmp/. */
function rate_limit_ok(): bool {
    $ip   = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $file = TMP_DIR . '/rl_' . hash('sha256', $ip) . '.json';
    $now  = time();
    $hits = is_file($file) ? (json_decode((string)file_get_contents($file), true) ?: []) : [];
    $hits = array_values(array_filter($hits, fn($t) => $t > $now - RATE_WINDOW));
    if (count($hits) >= RATE_LIMIT) return false;
    $hits[] = $now;
    file_put_contents($file, json_encode($hits), LOCK_EX);
    return true;
}

/** Delete leftover job folders older than 1 hour. */
function cleanup_tmp(): void {
    foreach (glob(TMP_DIR . '/job_*', GLOB_ONLYDIR) ?: [] as $dir) {
        if (filemtime($dir) < time() - 3600) {
            array_map('unlink', glob("$dir/*") ?: []);
            @rmdir($dir);
        }
    }
}

function clean_error(string $err): string {
    if (str_contains($err, 'Sign in to confirm')) return 'YouTube ya toshe server. Duba README (cookies).';
    if (str_contains($err, 'Private video'))      return 'Wannan video private ne.';
    if (str_contains($err, 'Unsupported URL'))    return 'Ba a goyon bayan wannan link ɗin.';
    if (str_contains($err, 'Timeout'))            return 'An daɗe ba a gama ba. Gwada ƙaramar quality.';
    return 'Ba a samu video ɗin ba. Duba link ɗin ka sake gwadawa.';
}
