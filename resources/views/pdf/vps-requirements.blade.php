<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
<meta charset="UTF-8">
<title>VPS Deployment Requirements</title>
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
  code { font-family: 'Courier New', monospace; font-size: 9.5pt; background: #f2f5f3; padding: 1px 5px; border-radius: 3px; }
  .footer-note { margin-top: 22pt; border-top: 1px solid #c9d4cd; padding-top: 8pt; color: #52605a; font-size: 9.5pt; }
</style>
</head>
<body>
<div class="header-band">
  <h1>VPS Deployment Requirements</h1>
  <div class="meta">Worker Testing Platform (wpdf) — Production Hosting Specification · Version 1.0</div>
</div>

<h2>1. Overview</h2>
<p>
  This document specifies the infrastructure required to run the Worker Testing Platform (<b>wpdf</b>)
  in production on a single virtual private server (VPS). The platform is a self-contained
  Laravel web application with <b>no external services</b> — no cloud APIs, no third-party
  integrations, and no mandatory internet egress. In the intended deployment it is reached
  exclusively over a <b>local area network (LAN)</b> by one device per station plus a local server.
</p>
<div class="callout">
  <b>Key constraints that shape these requirements:</b>
  <ul>
    <li>PDF generation runs <b>headless Chrome</b> (via <code>spatie/browsershot</code>) on the server — Chrome and Arabic fonts
        must be installed on the VPS, not only on the client devices.</li>
    <li>The queue, cache, session, and queue-log stores use the <b>database driver</b> by default — so MySQL is a
        mandatory component, not optional.</li>
    <li>Worker images and passports are stored in a <b>private storage</b> directory that must be blocked from direct
        web access.</li>
  </ul>
</div>

<h2>2. Server Sizing (VPS hardware)</h2>
<h3>2.1 Minimum — pilot / single-shift operation</h3>
<table>
  <tr><th style="width:34%">Component</th><th>Specification</th></tr>
  <tr><td>CPU</td><td>2 vCPU (2.0 GHz or better)</td></tr>
  <tr><td>RAM</td><td>4 GB</td></tr>
  <tr><td>Storage</td><td>50 GB SSD</td></tr>
  <tr><td>Network</td><td>LAN. 100 Mbps if any external reach is needed</td></tr>
</table>

<h3>2.2 Recommended — full operation toward 1,000 workers/day</h3>
<table>
  <tr><th style="width:34%">Component</th><th>Specification</th></tr>
  <tr><td>CPU</td><td>4 vCPU (2.0 GHz or better)</td></tr>
  <tr><td>RAM</td><td>8 GB</td></tr>
  <tr><td>Storage</td><td>150–200 GB SSD</td></tr>
  <tr><td>Network</td><td>LAN + 100 Mbps</td></tr>
</table>
<div class="callout-warn">
  <b>Storage is the main consumer.</b> Each worker produces about 5 images (JPEG/PNG, hard cap 5&nbsp;MB each,
  realistically 1–2&nbsp;MB) plus one PDF — roughly <b>10&nbsp;MB per worker</b>. At 1,000 workers/day that is
  about <b>10&nbsp;GB/day</b>. Plan long-term retention or attach external storage (NAS/local S3-protocol)
  once daily volume is confirmed in Phase 2.
</div>

<h2>3. Operating System &amp; Software Stack</h2>
<p>Base image: <b>Ubuntu 24.04 LTS</b> (server). Install the following:</p>
<table>
  <tr><th style="width:26%">Package</th><th style="width:16%">Version</th><th>Notes</th></tr>
  <tr><td>PHP-FPM</td><td>8.3+</td><td>Required extensions: <code>bcmath ctype curl dom fileinfo iconv intl mbstring pdo_mysql openssl tokenizer xml zip</code></td></tr>
  <tr><td>Composer</td><td>2.x</td><td>For dependency install (run once on the server)</td></tr>
  <tr><td>Nginx</td><td>Latest stable</td><td>Web server. (Caddy is an acceptable alternative.)</td></tr>
  <tr><td>MySQL Server</td><td>8.0 / 8.4</td><td>Stack is locked to MySQL 8. Used for data <em>and</em> cache/session/queue stores.</td></tr>
  <tr><td>Google Chrome / Chromium</td><td>Latest stable</td><td><b>Required</b> for PDF generation (headless). The app hard-codes the binary path <code>/usr/bin/google-chrome-stable</code> — either install Google Chrome so it lands on that path, or add a symlink from the installed Chrome/Chromium to that exact path.</td></tr>
  <tr><td>Arabic fonts</td><td>Noto + IBM Plex Arabic</td><td><b>Required</b> — Arabic diacritics (tashkeel) in the PDF only render correctly when the server has the fonts installed.</td></tr>
  <tr><td>Node.js</td><td>20 LTS</td><td>Needed once to run <code>npm ci &amp;&amp; npm run build</code> and publish compiled Tailwind/Livewire assets.</td></tr>
  <tr><td>Supervisor</td><td>—</td><td>Run <code>queue:work</code> and the scheduler as always-on processes.</td></tr>
  <tr><td>UFW</td><td>—</td><td>Firewall. Open 80/443 (or 22 for SSH). Keep everything else closed.</td></tr>
  <tr><td>systemd + NTP</td><td>—</td><td>Time sync matters for the per-station timestamps printed in the PDF.</td></tr>
</table>
<div class="callout">
  <b>Why Chrome on the server?</b> Both PDF generators (the per-worker case report and any document export)
  render HTML through Browsershot. Without headless Chrome on the VPS, PDF generation fails even though the
  web UI works fine.
</div>

<h2>4. Application Setup (one-time)</h2>
<ol>
  <li>Clone the repository to a dedicated directory, e.g. <code>/var/www/wpdf</code>.</li>
  <li>Set a production <code>.env</code> (see §5), then <code>composer install --no-dev --optimize-autoloader</code>.</li>
  <li>Build frontend assets once: <code>npm ci &amp;&amp; npm run build</code> (no dev server needed in production).</li>
  <li>Create the database user and schema: <code>php artisan migrate --force</code>, then <code>php artisan storage:link</code> is <b>not</b> used (private disk) — the private directory must stay unwritable by the web.</li>
  <li>Add the seed/admin data and a super-admin user, then verify login in a browser over the LAN.</li>
</ol>

<h2>5. Environment Variables (production values)</h2>
<table>
  <tr><th style="width:30%">Key</th><th>Value / Notes</th></tr>
  <tr><td><code>APP_ENV</code></td><td><code>production</code></td></tr>
  <tr><td><code>APP_DEBUG</code></td><td><code>false</code></td></tr>
  <tr><td><code>APP_URL</code></td><td>LAN base URL, e.g. <code>http://10.0.0.20</code> (or https if TLS is used)</td></tr>
  <tr><td><code>DB_CONNECTION</code></td><td><code>mysql</code></td></tr>
  <tr><td><code>DB_HOST / DB_PORT / DB_DATABASE / DB_USERNAME / DB_PASSWORD</code></td><td>Dedicated MySQL database and least-privilege user</td></tr>
  <tr><td><code>SESSION_DRIVER</code></td><td><code>database</code></td></tr>
  <tr><td><code>CACHE_STORE</code></td><td><code>database</code></td></tr>
  <tr><td><code>QUEUE_CONNECTION</code></td><td><code>database</code></td></tr>
  <tr><td><code>FILESYSTEM_DISK</code></td><td>Keep default (local); worker images must go to the private storage path</td></tr>
  <tr><td><code>WPDF_CENTER_NAME</code></td><td>Official center name printed in PDFs / exports</td></tr>
</table>

<h2>6. Web Server (Nginx) &amp; Security</h2>
<ul>
  <li>Point the document root at <code>/var/www/wpdf/public</code>. Route all non-file requests to <code>index.php</code> via <code>fastcgi_pass</code> to the PHP-FPM socket.</li>
  <li><b>Block direct access</b> to <code>/storage</code>, <code>/.env</code>, <code>/vendor</code>, and the private images directory. Example: deny <code>location ~ ^/(storage|vendor|\.env)</code>.</li>
  <li>Image access is only served through auth-protected, role-gated application routes — never directly from disk.</li>
  <li>Set <code>client_max_body_size 8m;</code> to allow the in-app image upload cap (5&nbsp;MB) plus overhead.</li>
  <li>Firewall: allow HTTP/HTTPS (and SSH from an admin workstation only). If LAN-only, no public inbound ports are required.</li>
  <li>Optional but recommended: TLS with a local/self-signed or Let's Encrypt certificate if any HTTPS access is wanted.</li>
</ul>

<h2>7. Background Processes (Supervisor)</h2>
<ul>
  <li><code>queue:work</code> — process jobs (PDF generation and any queued work): <code>php artisan queue:work --tries=3 --sleep=1</code></li>
  <li><code>schedule:work</code> — run the Laravel scheduler:<code>php artisan schedule:work</code></li>
  <li>Cron fallback (if not using <code>schedule:work</code>): <code>* * * * * php /var/www/wpdf/artisan schedule:run &gt;/dev/null 2&gt;&amp;1</code></li>
</ul>

<h2>8. Backups &amp; Operations</h2>
<ul>
  <li><b>Daily backup</b> of the MySQL database (<code>mysqldump</code>) <em>and</em> the entire <code>storage/app/private</code> directory (worker images).</li>
  <li>Store backups on a separate volume or off-box location. Retain at least 7 daily + 4 weekly.</li>
  <li>Monitor: PHP-FPM errors (systemd/journal), queue table growth, and free disk space (alert &lt; 20%).</li>
  <li>Restart procedure: <code>composer install --no-dev</code>, <code>php artisan migrate --force</code> if schema changed, then reload PHP-FPM and Nginx.</li>
</ul>

<h2>9. Client Devices (outside the VPS)</h2>
<ul>
  <li>One device per station (PC or tablet) with a modern browser and a camera for capture.</li>
  <li>All devices must be on the same LAN as the VPS and reach it via the <code>APP_URL</code>.</li>
  <li>No client-side build or server software is required on the station devices — they only consume the web app.</li>
</ul>

<div class="footer-note">
  Worker Testing Platform (wpdf) — VPS Deployment Requirements · Version 1.0 · Internal documentation.
</div>
</body>
</html>
