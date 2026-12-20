<?php
/* AIT Camera auto-update. Run by cron only:
   /usr/local/php8.3/bin/php /home/www/camera.bigairnetworks.com/update.php
   Checks GitHub for a new version and copies index.html and sw.js into this folder. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$REPO   = 'cmann6-bit/ait-camera';      // GitHub "owner/repository"
$BRANCH = 'main';
$TOKEN  = '';                // only needed if the repository is private
$FILES  = ['index.html', 'sw.js', 'update.php'];   // update.php updates itself too
$dir = __DIR__; $state = "$dir/.deploy-sha"; $logf = "$dir/.deploy.log";
function logm($m){ global $logf; file_put_contents($logf, date('Y-m-d H:i:s')." $m\n", FILE_APPEND); }
function get($url, $accept = 'application/vnd.github+json'){ global $TOKEN, $lastErr;
  $h = ['User-Agent: ait-camera-updater', "Accept: $accept"];
  if ($TOKEN) $h[] = "Authorization: Bearer $TOKEN";
  $c = curl_init($url);
  curl_setopt_array($c, [CURLOPT_RETURNTRANSFER=>1, CURLOPT_FOLLOWLOCATION=>1, CURLOPT_TIMEOUT=>30, CURLOPT_CONNECTTIMEOUT=>15, CURLOPT_IPRESOLVE=>CURL_IPRESOLVE_V4, CURLOPT_HTTPHEADER=>$h]);
  $b = curl_exec($c); $code = curl_getinfo($c, CURLINFO_HTTP_CODE); $err = curl_error($c); curl_close($c);
  $lastErr = "HTTP $code" . ($err ? " $err" : '');
  return $code === 200 ? $b : false; }
function fetchFile($f, $sha){ global $REPO, $lastErr;
  // GitHub API first (same server as the version check), raw.githubusercontent.com as a backup
  $b = get("https://api.github.com/repos/$REPO/contents/$f?ref=$sha", 'application/vnd.github.raw');
  if ($b !== false) return $b; $e1 = $lastErr;
  $b = get("https://raw.githubusercontent.com/$REPO/$sha/$f", '*/*');
  if ($b === false) $lastErr = "api: $e1, raw: $lastErr";
  return $b; }
$j = get("https://api.github.com/repos/$REPO/commits/$BRANCH");
if ($j === false) { logm("could not reach GitHub ($lastErr)"); exit(1); }
$sha = json_decode($j, true)['sha'] ?? '';
if (!preg_match('/^[0-9a-f]{40}$/', $sha)) { logm('bad reply from GitHub'); exit(1); }
if (is_file($state) && trim(file_get_contents($state)) === $sha) exit(0);   // already up to date
$new = [];
foreach ($FILES as $f) {
  $b = fetchFile($f, $sha);
  if ($b === false || strlen($b) < 100) { logm("download failed: $f ($lastErr)"); exit(1); }
  $new[$f] = $b; }
if (strpos($new['index.html'], 'AIT Camera') === false) { logm('index.html check failed, not updating'); exit(1); }
if (strpos($new['update.php'], '<?php') !== 0) { logm('update.php check failed, not updating'); exit(1); }
foreach ($new as $f => $b) {               // write to a temp file, then swap in
  $tmp = "$dir/.$f.tmp";
  if (file_put_contents($tmp, $b) === false || !rename($tmp, "$dir/$f")) { logm("write failed: $f"); exit(1); } }
file_put_contents($state, $sha);
preg_match("/const VER='([^']+)'/", $new['index.html'], $m);
logm('updated to '.($m[1] ?? substr($sha, 0, 7)));
