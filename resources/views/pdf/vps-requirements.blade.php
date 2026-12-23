<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
<meta charset="UTF-8">
<title>VPS Deployment Requirements — Windows</title>
<style>
  @page { size: A4; margin: 18mm 16mm 16mm 16mm; }
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body { font-family: 'IBM Plex Sans', 'Segoe UI', Arial, sans-serif; font-size: 11pt; color: #191c1e; direction: ltr; }
  h1 { font-size: 24pt; color: #101b30; }
  h2 { font-size: 15pt; color: #004328; margin: 18pt 0 8pt; page-break-after: avoid; }
  h3 { font-size: 12pt; color: #101b30; margin: 12pt 0 5pt; page-break-after: avoid; }
  p, li { line-height: 1.65; }
  ul, ol { margin: 0 0 10pt 20pt; }
  li { margin-bottom: 4pt; }
  table { border-collapse: collapse; width: 100%; margin: 8pt 0 12pt; page-break-inside: avoid; }
  th { background: #101b30; color: #fff; font-size: 10.5pt; padding: 6px 9px; text-align: left; }
  td { font-size: 10.5pt; padding: 5px 9px; border: 1px solid #c9d4cd; line-height: 1.5; }
  .callout { background: #eef4f0; border-left: 3px solid #004328; padding: 7px 10px; margin: 10pt 0; font-size: 10.5pt; }
  .callout-warn { background: #fdf3e2; border-left: 3px solid #c9821a; padding: 7px 10px; margin: 10pt 0; font-size: 10.5pt; color: #6d4a12; }
  .header-band { background: linear-gradient(135deg, #004328, #101b30); color: #fff; padding: 20px 26px; border-radius: 6px; margin-bottom: 18px; }
  .header-band h1 { color: #fff; font-size: 22pt; }
  .header-band .meta { color: #d5e0f8; font-size: 10pt; margin-top: 6px; }
  code { font-family: 'Consolas', 'Courier New', monospace; font-size: 9.5pt; background: #f2f5f3; padding: 1px 5px; border-radius: 3px; }
  pre { font-family: 'Consolas', 'Courier New', monospace; font-size: 9.5pt; background: #f2f5f3; padding: 8px 10px; border-radius: 4px; margin: 6pt 0 10pt; line-height: 1.5; white-space: pre-wrap; word-break: break-all; }
  .footer-note { margin-top: 22pt; border-top: 1px solid #c9d4cd; padding-top: 8pt; color: #52605a; font-size: 9.5pt; }
</style>
</head>
<body>
<div class="header-band">
  <h1>VPS Deployment Requirements — Windows</h1>
  <div class="meta">Worker Testing Platform (wpdf) — Production Hosting Specification on Windows Server · Version 2.1</div>
</div>

<h2>1. Overview</h2>
<p>
  This document specifies the infrastructure required to run the Worker Testing Platform (<b>wpdf</b>)
  in production on a single Windows virtual machine (VPS / cloud Windows server). The platform is a self-contained
  Laravel web application with <b>no external services</b> — no cloud APIs, no third-party
  integrations, and no mandatory internet egress. In the intended deployment it is reached
  exclusively over a <b>local area network (LAN)</b> by one device per station plus a local server.
</p>
<div class="callout">
  <b>Key constraints that shape these requirements:</b>
  <ul>
    <li>PDF generation runs <b>headless Chrome</b> (via <code>spatie/browsershot</code>) on the server — Google Chrome and Arabic fonts
        must be installed on the Windows server, not only on the client devices. The Chrome binary path is
        configured in <code>.env</code> via <code>WPDF_CHROME_PATH</code>.</li>
    <li>The queue, cache, session, and queue-log stores use the <b>database driver</b> by default — so MySQL is a
        mandatory component, not optional.</li>
    <li>Worker images and passports are stored in a <b>private storage</b> directory that must be blocked from direct
        web access.</li>
    <li>Windows is not the stack's dev environment (developed on Laravel Sail/Docker-Linux): verify every step
        below on a throwaway Windows VM before cutting over, especially headless Chrome, permissions, and
        line-ending handling.</li>
  </ul>
</div>

<h2>2. Server Sizing (VPS hardware)</h2>
<h3>2.1 Minimum — pilot / single-shift operation</h3>
<table>
  <tr><th style="width:34%">Component</th><th>Specification</th></tr>
  <tr><td>OS</td><td>Windows Server 2022 Datacenter / Standard (or Windows 11 for a single-site box)</td></tr>
  <tr><td>CPU</td><td>2 vCPU (2.0 GHz or better)</td></tr>
  <tr><td>RAM</td><td>4 GB</td></tr>
  <tr><td>Storage</td><td>80 GB SSD (PNG images are bulkier than the old JPEG path)</td></tr>
  <tr><td>Network</td><td>LAN. 100 Mbps if any external reach is needed</td></tr>
</table>

<h3>2.2 Recommended — full operation toward 1,000 workers/day</h3>
<table>
  <tr><th style="width:34%">Component</th><th>Specification</th></tr>
  <tr><td>OS</td><td>Windows Server 2022 Datacenter / Standard</td></tr>
  <tr><td>CPU</td><td>4 vCPU (2.0 GHz or better)</td></tr>
  <tr><td>RAM</td><td>8 GB</td></tr>
  <tr><td>Storage</td><td>300–400 GB SSD (PNG images roughly 2–3× the old JPEG footprint)</td></tr>
  <tr><td>Network</td><td>LAN + 100 Mbps</td></tr>
</table>
<div class="callout-warn">
  <b>Storage is the main consumer.</b> Each worker produces 5 captured images plus one PDF.
  The app now <b>re-encodes every captured document to lossless PNG before storing it</b> (the camera
  upload path runs <code>imagepng()</code> server-side, so the on-disk file is always <code>.png</code>),
  so each image is meaningfully larger than the old JPEG path. Plan on each PNG being
  <b>~1–3&nbsp;MB</b> (up to the enforced 5&nbsp;MB cap per image) — realistically about
  <b>10–15&nbsp;MB of images per worker</b>, plus one PDF (kept small: the PDF re-compresses the images
  back to JPEG and is capped at ~310&nbsp;KB). At 1,000 workers/day that is roughly
  <b>10–15&nbsp;GB/day</b>. Plan long-term retention or attach an extra volume / NAS share
  once daily volume is confirmed in Phase 2.
</div>

<h2>3. Software Stack (Windows Server)</h2>
<p>Install the following on the Windows VM (order matters — PHP before Composer, MySQL before the app):</p>
<table>
  <tr><th style="width:24%">Component</th><th style="width:16%">Version</th><th>Notes</th></tr>
  <tr><td>Windows Server</td><td>2022 64-bit</td><td>Enable <b>IIS</b>, <b>.NET 4.6/8 runtime</b> (for IIS), and the Windows features <b>Web-Scripting-Tools</b> and <b>Management-Snippets</b>. For the queue worker, <b>WinSW</b> (Windows Service Wrapper) or NSSM is the standard way to run a PHP CLI binary as a Windows service.</td></tr>
  <tr><td>PHP</td><td>8.3+ (64-bit, nts, VC15/VC16 x64 zip)</td><td>Required extensions: <code>bcmath ctype curl dom fileinfo iconv intl mbstring pdo_mysql openssl tokenizer xml zip gd</code> (<code>gd</code> is <b>required in production</b> — the app re-encodes every captured image to PNG via <code>imagepng()</code> on save, and the PDF generator re-compresses images to JPEG via <code>imagejpeg()</code>). Edit <code>php.ini</code>: set <code>upload_max_filesize=8M</code>, <code>post_max_size=10M</code>, <code>memory_limit=256M</code>, enable <code>fileinfo</code>, set <code>date.timezone="Asia/Riyadh"</code>.</td></tr>
  <tr><td>Composer</td><td>2.x</td><td>Install the Windows binary once; run <code>composer install --no-dev --optimize-autoloader</code> from the app root.</td></tr>
  <tr><td>IIS + PHP-CGI</td><td>IIS 10 (built-in) + PHP-CGI handler</td><td>Web server. Add the IIS role with ASP role services, drop <code>php-cgi.exe</code> registration (via the PHP installer's IIS option or manual <code>web.config</code>), and route all non-file requests through <code>index.php</code>. Alternatively use <b>Laragon Server</b>/<b>Wasabe</b> (Nginx-for-Windows wrappers) if IIS config is undesired — but IIS is the native, supported choice.</td></tr>
  <tr><td>MySQL Server</td><td>8.0 / 8.4</td><td>Install the Windows MSI (defaults the <code>MySQL80</code> service). Stack is locked to MySQL 8. Used for data <em>and</em> cache/session/queue stores. Create one dedicated database and one least-privilege user for the app.</td></tr>
  <tr><td>Google Chrome (Stable)</td><td>Latest stable, x64</td><td><b>Required</b> for PDF generation (headless). After install, set <code>WPDF_CHROME_PATH=C:\Program Files\Google\Chrome\Application\chrome.exe</code> in <code>.env</code>. Launch tests must pass: <code>chrome.exe --headless=new --no-sandbox --disable-gpu --print-to-pdf=... test.html</code> from a non-interactive service session.</td></tr>
  <tr><td>Arabic fonts</td><td>IBM Plex Arabic + Noto Naskh Arabic</td><td><b>Required</b> — install the TTFs system-wide (copy to <code>C:\Windows\Fonts</code> or use the font installer) so headless Chrome renders tashkeel/diacritics correctly. Segoe UI is preinstalled and covers Latin; Plex/Noto cover Arabic.</td></tr>
  <tr><td>Node.js</td><td>20 LTS, x64 MSIs</td><td>Needed once to run <code>npm ci &amp;&amp; npm run build</code> and publish compiled Tailwind/Livewire assets.</td></tr>
  <tr><td>WinSW (or NSSM)</td><td>Latest</td><td>Runs <code>php artisan queue:work</code> (and the scheduler) as an always-on <b>Windows service</b> with auto-restart.</td></tr>
  <tr><td>Windows Defender Firewall</td><td>built-in</td><td>Open inbound TCP <b>80</b> (and <b>443</b> if TLS) on the LAN profile only. Keep 3389 (RDP) reachable from an admin workstation only. Everything else closed.</td></tr>
  <tr><td>Windows Time Service</td><td>built-in</td><td>Keep <b>W32Time</b> running synchronised (to a domain/parent source). Time sync matters for the per-station timestamps printed in the PDF.</td></tr>
  <tr><td>Windows Task Scheduler</td><td>built-in</td><td>Runs the minute-level <code>schedule:run</code> job and the daily backup task (see §7 and §8).</td></tr>
</table>
<div class="callout">
  <b>Why Chrome on the server?</b> Both PDF generators (the per-worker case report and any document export)
  render HTML through Browsershot. Without headless Chrome installed on the Windows server, PDF generation fails
  even though the web UI works fine. The path is read from <code>config('wpdf.chrome_path')</code>
  (<code>WPDF_CHROME_PATH</code> in <code>.env</code>), so it can be pointed at any installed Chrome/Chromium
  binary without code changes.
</div>

<h2>4. Application Setup (one-time)</h2>
<ol>
  <li>Copy the repository to a dedicated directory owned by a dedicated Windows account, e.g.
      <code>C:\wpdf</code> (avoid spaces in the path). Grant full control to that account and to the IIS app-pool identity
      (<code>IIS App\wpdf</code>) on <code>C:\wpdf\storage</code> and <code>C:\wpdf\bootstrap\cache</code>.</li>
  <li>Create a production <code>.env</code> (see §5) from <code>.env.example</code>, then run
      <code>composer install --no-dev --optimize-autoloader</code>.</li>
  <li>Build frontend assets once: <code>npm ci &amp;&amp; npm run build</code> (no dev server needed in production).</li>
  <li>Create the dedicated MySQL database and user, then run <code>php artisan migrate --force</code>.
      Do <b>not</b> run <code>php artisan storage:link</code> — worker images must stay in the private
      <code>storage/app/private</code> disk and be served only through role-gated app routes.</li>
  <li>Configure IIS: website root = <code>C:\wpdf\public</code>, PHP-CGI handler on <code>php-cgi.exe</code>,
      rewrite rule for <code>index.php</code>. Add the admin user via the admin UI (no open registration).</li>
  <li>Verify login and PDF generation over the LAN in a real browser before going live.</li>
</ol>

<h2>5. Environment Variables (production values)</h2>
<table>
  <tr><th style="width:32%">Key</th><th>Value / Notes</th></tr>
  <tr><td><code>APP_ENV</code></td><td><code>production</code></td></tr>
  <tr><td><code>APP_DEBUG</code></td><td><code>false</code></td></tr>
  <tr><td><code>APP_KEY</code></td><td>Generate with <code>php artisan key:generate</code></td></tr>
  <tr><td><code>APP_URL</code></td><td>LAN base URL, e.g. <code>http://10.0.0.20</code> (or https if a LAN wildcard cert is used)</td></tr>
  <tr><td><code>DB_CONNECTION</code></td><td><code>mysql</code></td></tr>
  <tr><td><code>DB_HOST / DB_PORT / DB_DATABASE / DB_USERNAME / DB_PASSWORD</code></td><td><code>127.0.0.1</code> / <code>3306</code> + dedicated MySQL database and least-privilege user</td></tr>
  <tr><td><code>SESSION_DRIVER</code></td><td><code>database</code></td></tr>
  <tr><td><code>CACHE_STORE</code></td><td><code>database</code></td></tr>
  <tr><td><code>QUEUE_CONNECTION</code></td><td><code>database</code></td></tr>
  <tr><td><code>FILESYSTEM_DISK</code></td><td>Keep default (local); worker images must go to the private storage path</td></tr>
  <tr><td><code>WPDF_CENTER_NAME</code></td><td>Official center name printed in PDFs / exports</td></tr>
  <tr><td><code>WPDF_CHROME_PATH</code></td><td><code>C:\Program Files\Google\Chrome\Application\chrome.exe</code> (or the actual installed path to <code>chrome.exe</code>)</td></tr>
</table>

<h2>6. IIS &amp; Security</h2>
<ul>
  <li>Point the IIS website physical path at <code>C:\wpdf\public</code>. Add a URL Rewrite rule that forwards all non-file requests to <code>/index.php</code> via the PHP-CGI handler.</li>
  <li><b>Block direct access</b> to <code>storage</code>, <code>vendor</code>, and the hidden <code>.env</code>. IIS will not serve <code>.env</code> because the site root is <code>public\</code> (it is not reachable); additionally deny listing of <code>C:\wpdf\public</code> and ensure no reverse path can reach <code>C:\wpdf\storage</code>.</li>
  <li>Image access is only served through auth-protected, role-gated application routes — never directly from disk.</li>
  <li>IIS request filtering + PHP config: set <code>upload_max_filesize=8M</code> and <code>post_max_size=10M</code> to allow the in-app image upload cap (5&nbsp;MB) plus overhead. In the IIS site's <code>requestFiltering</code> also raise <code>maxAllowedContentLength</code> to ~10&nbsp;MB.</li>
  <li>Run the app under a <b>dedicated low-privilege Windows account</b> (the app-pool identity), NOT as <code>LocalSystem</code>.</li>
  <li>Windows Firewall (LAN profile): allow inbound TCP 80 (and 443 if used). RDP 3389 only from the admin workstation. No public inbound ports if LAN-only.</li>
  <li>Danger zones to harden: disable <b>WebDAV</b> (if installed), disable directory browsing, set the pool to <code>AlwaysRun</code> off, and keep <code>AnonymousAuthentication</code> enabled only for the app site.</li>
</ul>

<h2>7. Background Processes (Windows services)</h2>
<ul>
  <li><b>Queue worker</b> — create a Windows service (via WinSW or NSSM) that runs:
      <pre>C:\php\php.exe C:\wpdf\artisan queue:work --tries=3 --sleep=1</pre>
      with auto-restart on failure. This worker processes PDF generation and any queued work.</li>
  <li><b>Scheduler</b> — create a scheduled task that runs every minute:
      <pre>C:\php\php.exe C:\wpdf\artisan schedule:run</pre>
      (Single-instance only; do not run both a <code>schedule:work</code> service <em>and</em> a task at the same time.)</li>
</ul>

<h2>8. Backups &amp; Operations</h2>
<ul>
  <li><b>Daily backup</b> of the MySQL database (<code>mysqldump</code>) <em>and</em> the entire <code>storage/app/private</code> directory (worker images) via a scheduled task:
      <pre>mysqldump -U wpdf -p wpdf &gt; C:\backups\wpdf-YYYYMMDD.sql
robocopy "C:\wpdf\storage\app\private" "E:\backups\wpdf-private" /MIR</pre></li>
  <li>Store backups on a separate volume (e.g. <code>E:\</code>) or a NAS share. Retain at least 7 daily + 4 weekly.</li>
  <li>Monitor: IIS logs, Windows Event Viewer (PHP errors), queue table growth (<code>SELECT COUNT(*) FROM jobs;</code>), and free disk space (alert below 20%).</li>
  <li>Upgrade procedure: <code>git pull</code> (or copy the new release), <code>composer install --no-dev</code>, run <code>php artisan migrate --force</code> if the schema changed, then <code>iisreset</code> and restart the queue service.</li>
</ul>

<h2>9. Client Devices (outside the VPS)</h2>
<ul>
  <li>One device per station (PC or tablet) with a modern browser and a camera for capture.</li>
  <li>All devices must be on the same LAN as the Windows VM and reach it via the <code>APP_URL</code>.</li>
  <li>No client-side build or server software is required on the station devices — they only consume the web app.</li>
</ul>

<h2>10. Windows-Specific Watch-Outs</h2>
<ul>
  <li><b>Line endings</b> — keep the repository on <code>.git</code> with <code>core.autocrlf=false</code> (or use <code>.gitattributes</code>), so PHP files stay LF and Windows tools don't rewrite them.</li>
  <li><b>Paths with spaces</b> — put the app at <code>C:\wpdf</code> (no spaces). IIS + PHP-CGI + Composer all handle spaces poorly.</li>
  <li><b>Service session</b> — headless Chrome inside a Windows service runs in session 0 (no desktop). Test PDF generation from an elevated <code>cmd.exe</code> running as the service account <em>before</em> registering the service. Add <code>--no-sandbox</code> and <code>--disable-gpu</code> (already passed by the app) if Chrome complains.</li>
  <li><b>Temp folder size</b> — Chrome writes large temp files during PDF rendering. Ensure <code>C:\Windows\Temp</code> (and the service user's temp) has at least 1&nbsp;GB free, and that the service account has <code>WRITE_DAC</code> on it.</li>
  <li><b>Certificate</b> — if the app must be HTTPS, import a self-signed or LAN-issued certificate into the IIS certificate store and bind it to the site. The app does not call any external API, so no code changes are needed for TLS.</li>
  <li><b>Time / NTP</b> — Windows Server syncs via W32Time by default; make sure the domain/parent source is reachable so PDF timestamps stay accurate.</li>
</ul>

<div class="footer-note">
  Worker Testing Platform (wpdf) — VPS Deployment Requirements (Windows) · Version 2.1 · Internal documentation.
</div>
</body>
</html>
