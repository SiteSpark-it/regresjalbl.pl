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
    if ($verb==='HEAD') { http_response_code(is_writable($dir)&&is_readable($dir.'/events.sqlite')?204:503); exit; }
    if ($verb!=='POST') { http_response_code(405); exit; }
    if (($_SERVER['HTTP_ORIGIN']??'')!=='https://'.$host || ($_SERVER['HTTP_SEC_FETCH_SITE']??'same-origin')!=='same-origin'
        || ($_SERVER['HTTP_DNT']??'')==='1' || ($_SERVER['HTTP_SEC_GPC']??'')==='1'
        || preg_match('/bot|crawl|spider|headless|lighthouse|pagespeed/i',$_SERVER['HTTP_USER_AGENT']??'')
        || !str_starts_with($_SERVER['CONTENT_TYPE']??'','application/json')) { http_response_code(403); exit; }
    $body=file_get_contents('php://input',false,null,0,1025);
    $input=strlen($body)<=1024?json_decode($body,true,4):null;
    if (!is_array($input)) { http_response_code(400); exit; }
    http_response_code(irl_record(irl_db($dir),$input,$domain,$routes,time())?204:422);
} catch (Throwable $err) { http_response_code(503); }
