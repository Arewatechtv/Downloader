<?php require __DIR__ . '/config.php'; ?>
<!DOCTYPE html>
<html lang="ha">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= SITE_NAME ?> — Sauke Video Cikin Sauƙi</title>
<meta name="description" content="Sauke videos naka daga YouTube, Facebook, TikTok da Instagram a MP4 ko MP3.">
<style>
  :root { --bg:#0f172a; --card:#1e293b; --accent:#22c55e; --text:#e2e8f0; --muted:#94a3b8; --err:#f87171; }
  * { box-sizing:border-box; margin:0; padding:0; }
  body { font-family:system-ui,-apple-system,"Segoe UI",sans-serif; background:var(--bg); color:var(--text); min-height:100vh; display:flex; flex-direction:column; align-items:center; padding:24px 16px; }
  header { text-align:center; margin:24px 0 28px; }
  h1 { font-size:1.9rem; } h1 span { color:var(--accent); }
  header p { color:var(--muted); margin-top:8px; }
  .card { background:var(--card); border-radius:16px; padding:20px; width:100%; max-width:620px; box-shadow:0 10px 30px rgba(0,0,0,.3); }
  form { display:flex; gap:8px; flex-wrap:wrap; }
  input[type=url] { flex:1; min-width:220px; padding:14px; border-radius:10px; border:1px solid #334155; background:#0f172a; color:var(--text); font-size:1rem; }
  button { padding:14px 20px; border:0; border-radius:10px; background:var(--accent); color:#052e16; font-weight:700; font-size:1rem; cursor:pointer; }
  button:disabled { opacity:.6; cursor:wait; }
  .msg { margin-top:14px; color:var(--muted); min-height:1.2em; }
  .msg.err { color:var(--err); }
  #result { display:none; margin-top:20px; gap:16px; }
  #result img { width:100%; border-radius:12px; aspect-ratio:16/9; object-fit:cover; background:#0f172a; }
  #result h2 { font-size:1.1rem; margin:12px 0 4px; }
  #result small { color:var(--muted); }
  .opts { display:grid; grid-template-columns:repeat(auto-fill,minmax(120px,1fr)); gap:8px; margin-top:14px; }
  .opts button { background:#334155; color:var(--text); font-weight:600; }
  .opts button.mp3 { background:#7c3aed; color:#fff; }
  footer { margin-top:auto; padding-top:32px; color:var(--muted); font-size:.85rem; text-align:center; max-width:620px; }
</style>
</head>
<body>
<header>
  <h1>🎬 <span>MASIF</span> Downloader</h1>
  <p>Sanya link na YouTube, Facebook, TikTok ko Instagram</p>
</header>

<main class="card">
  <form id="f">
    <input type="url" id="url" placeholder="https://youtube.com/watch?v=..." required>
    <button id="go">Nemo</button>
  </form>
  <div class="msg" id="msg"></div>

  <div id="result">
    <img id="thumb" alt="">
    <h2 id="title"></h2>
    <small id="meta"></small>
    <div class="opts" id="opts"></div>
  </div>
</main>

<footer>
  Ka sauke abubuwan da kai ne mai su, ko kana da izinin mai shi kawai.
  Mutunta haƙƙin mallaka (copyright). &copy; <?= date('Y') ?> MASIF DEV
</footer>

<script>
const $ = id => document.getElementById(id);
const msg = (t, err=false) => { $('msg').textContent = t; $('msg').className = 'msg' + (err ? ' err' : ''); };
const fmt = s => s ? `${Math.floor(s/60)}:${String(s%60).padStart(2,'0')}` : '';
let currentUrl = '';

$('f').addEventListener('submit', async e => {
  e.preventDefault();
  currentUrl = $('url').value.trim();
  $('go').disabled = true; $('result').style.display = 'none';
  msg('Ana nema... ⏳');
  try {
    const r = await fetch('api.php', { method:'POST', body:new URLSearchParams({ url: currentUrl }) });
    const d = await r.json();
    if (!d.ok) throw new Error(d.error);
    $('thumb').src = d.thumbnail;
    $('title').textContent = d.title;
    $('meta').textContent = [d.uploader, fmt(d.duration)].filter(Boolean).join(' • ');
    const opts = $('opts'); opts.innerHTML = '';
    d.heights.forEach(h => opts.append(makeBtn(h ? `MP4 ${h}p` : 'MP4 Best', 'video', h)));
    opts.append(makeBtn('🎵 MP3', 'audio', 0, 'mp3'));
    $('result').style.display = 'block';
    msg('Zaɓi quality da kake so:');
  } catch (err) { msg(err.message || 'An samu matsala.', true); }
  $('go').disabled = false;
});

function makeBtn(label, type, height, cls='') {
  const b = document.createElement('button');
  b.type = 'button'; b.textContent = label; if (cls) b.className = cls;
  b.onclick = () => startDownload(type, height, b);
  return b;
}

async function startDownload(type, height, btn) {
  document.querySelectorAll('.opts button').forEach(x => x.disabled = true);
  msg('Ana shirya file ɗinka... wannan na iya ɗaukar minti ɗaya ko fiye ⏳');
  try {
    const r = await fetch('download.php', { method:'POST',
      body:new URLSearchParams({ url: currentUrl, type, height }) });
    if (!r.ok) throw new Error(await r.text());
    const blob = await r.blob();
    const cd = r.headers.get('Content-Disposition') || '';
    const name = decodeURIComponent((cd.match(/filename\*=UTF-8''([^;]+)/) || [])[1] || (type==='audio'?'audio.mp3':'video.mp4'));
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob); a.download = name;
    document.body.append(a); a.click(); a.remove();
    setTimeout(() => URL.revokeObjectURL(a.href), 60000);
    msg('✅ An gama! Duba Downloads ɗinka.');
  } catch (err) { msg(err.message || 'Download bai yi nasara ba.', true); }
  document.querySelectorAll('.opts button').forEach(x => x.disabled = false);
}
</script>
</body>
</html>
