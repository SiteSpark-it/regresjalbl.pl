<?php
declare(strict_types=1);
// Served from public_html on each participating site. Only counters live in the private directory.
function irl_dir(): string { return dirname(__DIR__,2).'/.ir-links-v1'; }
function irl_db(string $dir, bool $read=false): PDO {
    $file=$dir.'/events.sqlite';
    if (!is_dir($dir) || is_link($dir) || is_link($file) || ($read && !is_file($file))) throw new RuntimeException('missing store');
    $db=new PDO('sqlite:'.$file,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $db->exec('PRAGMA busy_timeout=2000');
    if ($read) { $db->exec('PRAGMA query_only=ON'); return $db; }
    $db->exec('CREATE TABLE IF NOT EXISTS events (
        ts INTEGER NOT NULL, host TEXT NOT NULL, page TEXT NOT NULL, kind TEXT NOT NULL,
        target TEXT NOT NULL, spot TEXT NOT NULL, method TEXT NOT NULL, channel TEXT NOT NULL,
        route TEXT NOT NULL, n INTEGER NOT NULL DEFAULT 1,
        PRIMARY KEY(ts,host,page,kind,target,spot,method,channel,route)) WITHOUT ROWID;
        CREATE TABLE IF NOT EXISTS recent (token TEXT PRIMARY KEY, ts INTEGER NOT NULL);
        CREATE INDEX IF NOT EXISTS recent_ts ON recent(ts)');
    return $db;
}
// Public article routes are derived from deployed content, never from an event URL.
function irl_article(string $path): bool {
    return strlen($path)<=200 && preg_match('~^/(?:en/|pl/)?(?:blog|baza-wiedzy|artykuly|articles|knowledge-base)/(?:[a-z0-9][a-z0-9_-]*/)*[a-z0-9][a-z0-9_-]*(?:\.html|/)?$~D',$path)
        && !preg_match('~/(?:admin|preview|test|private|draft|backup|panel|404)(?:[./_-]|$)~i',$path);
}
function irl_articles(string $root,string $site,int $now): array {
    $out=[];
    if ($site==='instytutregresji.pl') {
        $base=$root.'/backend/journal/';
        $rows=json_decode((string)file_get_contents($base.'catalog.json'),true,32,JSON_THROW_ON_ERROR);
        if (!$rows || !is_array($rows) || !array_is_list($rows)) throw new RuntimeException('journal');
        foreach ($rows as $item) {
            if (empty($item['post']) || empty($item['ready']) || !is_int($item['at']??null) || $item['at']>$now) continue;
            if (!preg_match('~^[a-z0-9_-]+$~D',$item['key']??'') || !is_file($base.$item['key'].'.json')) continue;
            if (!irl_article($item['pl']) || !irl_article($item['en']) ||
                !str_starts_with($item['pl'],'/blog/') || !str_starts_with($item['en'],'/en/blog/')) continue;
            $out[]=$item['pl'];
            $out[]=$item['en'];
        }
        return $out;
    }
    if ($site==='instytutdusz.pl') {
        $file=(getenv('ID_DATA_DIR') ?: dirname($root).'/instytutdusz_data').'/app.sqlite';
        if (!is_file($file) || is_link($file)) throw new RuntimeException('blog store');
        $db=new PDO('sqlite:'.$file,null,null,[PDO::SQLITE_ATTR_OPEN_FLAGS=>PDO::SQLITE_OPEN_READONLY]);
        $db->exec('PRAGMA query_only=ON; PRAGMA busy_timeout=350');
        foreach ($db->query("SELECT slug FROM posts WHERE status='published'") as $item) {
            if (preg_match('~^[a-z0-9-]+$~D',$item['slug']) && irl_article('/blog/'.$item['slug'])) $out[]='/blog/'.$item['slug'];
        }
    }
    if ($site==='instytutmichaelanewtona.pl') {
        // Use the site's own published PHP post records only inside this site's endpoint.
        if (!is_dir($root.'/content/posts')) throw new RuntimeException('post directory');
        foreach (glob($root.'/content/posts/*.php') as $file) {
            if (is_link($file) || realpath($file)!==str_replace('/',DIRECTORY_SEPARATOR,$file) || !preg_match('~^[a-z0-9-]+\.php$~D',basename($file))) continue;
            $post=(static fn($f)=>include $f)($file);
            if (!empty($post['draft']) || empty($post['title']) || !preg_match('~^[a-z0-9-]+$~D',$post['slug']??'')) continue;
            if (irl_article('/blog/'.$post['slug'])) $out[]='/blog/'.$post['slug'];
        }
        return $out;
    }
    // Static HTML, including Astro directory indexes. No sitemap or HTTP request required.
    foreach (['','en/','pl/'] as $lang) foreach (['blog','baza-wiedzy','artykuly','articles','knowledge-base'] as $area) {
        $folder=$root.'/'.$lang.$area;
        if (!is_dir($folder) || is_link($folder) || realpath($folder)!==str_replace('/',DIRECTORY_SEPARATOR,$folder)) continue;
        $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder,FilesystemIterator::SKIP_DOTS));
        $it->setMaxDepth(4);
        foreach ($it as $file) {
            if ($file->isLink() || !$file->isFile() || $file->getExtension()!=='html') continue;
            $path=preg_replace('~/index\.html$~','/',str_replace('\\','/',substr($file->getPathname(),strlen($root))));
            if (!irl_article($path)) continue;
            $head=file_get_contents($file->getPathname(),false,null,0,65536);
            if ($head===false) throw new RuntimeException('article read');
            $head=explode('</head>',strtolower($head),2)[0];
            if (str_contains($head,'<title') && str_contains($head,'ir-links.js') &&
                !preg_match('~<meta\b[^>]*(noindex|http-equiv\s*=\s*["\x27]?refresh)~',$head)) $out[]=$path;
        }
    }
    return $out;
}
function irl_sync(string $dir,string $site,array $routes,int $now,bool $includeHub=false): array {
    $hub='instytutregresji.pl';
    $updates=[];
    foreach (array_unique($includeHub?[$site,$hub]:[$site]) as $host) {
        if (!isset($routes[$host]) || !preg_match('~^[a-z0-9-]+\.(pl|org)$~D',$host)) continue;
        try {
            $root=realpath(dirname($dir).'/'.$host.'/public_html');
            if (!$root || !is_file($root.'/ir-links.php')) throw new RuntimeException('site');
            $fresh=array_values(array_unique(irl_articles($root,$host,$now)));
            sort($fresh);
            $previous=array_values(array_filter($routes[$host],'irl_article'));
            sort($previous);
            if ($fresh!==$previous || array_intersect($routes[$host],['/panel-analityki.html','/analytics/opt-out.html'])) $updates[$host]=$fresh;
        } catch (Throwable $err) { error_log('ir-links: article source unavailable for '.$host); }
    }
    if (!$updates) return $routes;
    $path=$dir.'/routes.json';
    $lock=fopen($dir.'/routes.lock','c');
    if (!$lock || !flock($lock,LOCK_EX)) throw new RuntimeException('routes lock');
    try {
        $current=json_decode((string)file_get_contents($path),true,32,JSON_THROW_ON_ERROR);
        foreach ($updates as $host=>$paths) {
            // Another publisher may have won the race while we were reading files.
            if ($current[$host]!==$routes[$host]) continue;
            $base=array_filter($current[$host],static fn($p)=>!irl_article($p) && !in_array($p,['/panel-analityki.html','/analytics/opt-out.html'],true));
            $current[$host]=array_values(array_merge($base,$paths));
        }
        if ($current!==$routes) {
            $json=json_encode($current,JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
            $tmp=tempnam($dir,'routes-');
            if (!$tmp || dirname($tmp)!==$dir || !chmod($tmp,0600) ||
                file_put_contents($tmp,$json)!==strlen($json) || !rename($tmp,$path)) throw new RuntimeException('routes write');
        }
        return $current;
    } finally {
        if (!empty($tmp) && is_file($tmp)) unlink($tmp);
        flock($lock,LOCK_UN);
        fclose($lock);
    }
}
function irl_record(PDO $db,array $e,string $site,array $routes,int $now): bool {
    $hub='instytutregresji.pl';
    if (!isset($routes[$site]) || ($e['consent']??null)!==true || count($e)!==9) return false;
    foreach (['page','kind','target','spot','method','channel','route','nonce'] as $k)
        if (!isset($e[$k]) || !is_string($e[$k]) || strlen($e[$k])>200) return false;
    $kind=$e['kind']; $dest=$e['target']; $spot=$e['spot']; $code=$e['route']; $page=$e['page'];
    if (!preg_match('/^[0-9a-f]{24}$/D',$e['nonce']) ||
        !in_array($page,$routes[$site],true) ||
        !in_array($e['channel'],['search','social','ai','other','direct','internal','campaign','network'],true)) return false;
    if ($kind==='arrival') {
        if ($site!==$hub || $dest===$hub || !isset($routes[$dest]) || $spot!=='' || $e['method']!==''
            || ($code!=='' && !preg_match('/^[0-9a-f]{8}$/D',$code))) return false;
    } elseif ($site===$hub) {
        return false;
    } elseif (in_array($kind,['view','read30'],true)) {
        if ($dest.$spot.$code.$e['method']!=='') return false;
    } else {
        if (!in_array($kind,['hub','phone','whatsapp','mail'],true)
            || !in_array($e['method'],['touch','mouse','keyboard','middle','pen','other'],true)
            || !preg_match('/^(nav|header|footer|article|card|hero|contacts|body|direct|form|bar|home_card|home_guide|profile|article_end|home_en|directory|directory_prices|directory_guide|article_guide|home_info|home_local|home_dates)-[1-9][0-9]{0,2}$/D',$spot)) return false;
        if ($kind==='hub') {
            if (!in_array($dest,$routes[$hub],true) || $code!==hash('fnv1a32',implode('|',[$site,$page,$spot,$dest]))) return false;
        } elseif ($dest.$code!=='') return false;
    }
    $db->beginTransaction();
    try {
        $db->exec('DELETE FROM recent WHERE ts<'.($now-300).'; DELETE FROM events WHERE ts<'.($now-56*86400));
        $q=$db->prepare('INSERT OR IGNORE INTO recent VALUES(?,?)');
        $q->execute([hash('sha256',$site.$e['nonce']),$now]);
        if ($q->rowCount()) {
            $q=$db->prepare('INSERT INTO events(ts,host,page,kind,target,spot,method,channel,route)
                VALUES(?,?,?,?,?,?,?,?,?) ON CONFLICT DO UPDATE SET n=n+1');
            $q->execute([$now,$site,$page,$kind,$dest,$spot,$e['method'],$e['channel'],$code]);
        }
        $db->commit();
        return true;
    } catch (Throwable $e) { $db->rollBack(); throw $e; }
}
if (realpath((string)($_SERVER['SCRIPT_FILENAME']??''))!==__FILE__) return;
ini_set('display_errors','0');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('Content-Type: text/plain');
$verb=$_SERVER['REQUEST_METHOD']??'';
$domain=basename(dirname(__DIR__));
$host=strtolower($_SERVER['HTTP_HOST']??'');
if (!in_array($host,[$domain,'www.'.$domain],true)) { http_response_code(404); exit; }
try {
    $dir=irl_dir();
    $routes=json_decode((string)file_get_contents($dir.'/routes.json'),true,32,JSON_THROW_ON_ERROR);
    if (!isset($routes[$domain])) throw new RuntimeException();
    if ($verb==='HEAD') { irl_sync($dir,$domain,$routes,time(),true); http_response_code(is_writable($dir)&&is_readable($dir.'/events.sqlite')?204:503); exit; }
    if ($verb!=='POST') { http_response_code(405); exit; }
    if (($_SERVER['HTTP_ORIGIN']??'')!=='https://'.$host || ($_SERVER['HTTP_SEC_FETCH_SITE']??'same-origin')!=='same-origin'
        || ($_SERVER['HTTP_DNT']??'')==='1' || ($_SERVER['HTTP_SEC_GPC']??'')==='1'
        || preg_match('/bot|crawl|spider|headless|lighthouse|pagespeed/i',$_SERVER['HTTP_USER_AGENT']??'')
        || !str_starts_with($_SERVER['CONTENT_TYPE']??'','application/json')) { http_response_code(403); exit; }
    $body=file_get_contents('php://input',false,null,0,1025);
    $input=strlen($body)<=1024?json_decode($body,true,4):null;
    if (!is_array($input)) { http_response_code(400); exit; }
    $now=time();
    if (($input['consent']??null)===true) {
        try { $routes=irl_sync($dir,$domain,$routes,$now,($input['kind']??'')==='hub'); }
        catch (Throwable $err) { error_log('ir-links: using last valid routes'); }
    }
    http_response_code(irl_record(irl_db($dir),$input,$domain,$routes,$now)?204:422);
} catch (Throwable $err) { http_response_code(503); }
