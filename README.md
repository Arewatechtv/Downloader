# MASIF Downloader: Yadda Ake Saka Shi

## 1. Abin da kake buƙata
- **VPS** (Ubuntu 22/24), misali Contabo, Hetzner ko DigitalOcean (~$5/wata).
  Shared cPanel hosting **ba zai yi aiki ba**: yana hana `proc_open` kuma ba shi da ffmpeg.
- PHP 8.1+, Apache ko Nginx, **yt-dlp**, **ffmpeg**.

## 2. Installation (a kan VPS)
```bash
sudo apt update
sudo apt install -y apache2 php libapache2-mod-php ffmpeg python3-pip
sudo pip install -U yt-dlp --break-system-packages   # ko: sudo apt install yt-dlp
which yt-dlp ffmpeg                                   # duba hanyoyinsu
```
Sai ka saka fayilolin a `/var/www/html/` sannan:
```bash
sudo chown -R www-data:www-data /var/www/html/tmp
sudo a2enmod rewrite && sudo systemctl restart apache2
```
A `config.php`, gyara `YTDLP_BIN` da `FFMPEG_DIR` su dace da sakamakon `which`.

Idan Apache ne, a `/etc/apache2/apache2.conf` ka saka `AllowOverride All` don `.htaccess` ya yi aiki.

## 3. Muhimman abubuwa
- **Sabunta yt-dlp kowane mako**: YouTube yana canza tsarinsa akai-akai.
  Saka cron: `0 4 * * 1 pip install -U yt-dlp --break-system-packages`
- **"Sign in to confirm you're not a bot"**: YouTube yana toshe IPs na datacenter.
  Mafita: fitar da `cookies.txt` daga browser (extension "Get cookies.txt LOCALLY"),
  ka saka shi a waje da public folder, sannan ka saka hanyarsa a `COOKIES_FILE`.
  Yi amfani da account na gwaji, ba babban account ɗinka ba.
- Ƙara `max_execution_time = 900` a php.ini don manyan videos.

## 4. Doka da kuɗi
- Downloading daga YouTube ya saɓa wa **Terms of Service** ɗinsu, kuma sauke abin da ba naka ba yana iya keta copyright.
- **Google AdSense ba ya amincewa** da shafukan YouTube downloader. Ka yi amfani da wasu ad networks (Adsterra, PropellerAds) ko premium plan.
- Ka saka shafin **DMCA/Contact** don amsa korafe-korafe.
