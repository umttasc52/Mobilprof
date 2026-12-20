<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Cache-Control: no-store');
$method=$_SERVER['REQUEST_METHOD']??'GET';
if($method==='OPTIONS'){http_response_code(204);exit;}
$uri=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)?:'/';
$path=preg_replace('#^/api/v1/?#','',$uri);
$parts=array_values(array_filter(explode('/',trim((string)$path,'/')),'strlen'));
if(count($parts)<2||$parts[0]!=='apps'||!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/',$parts[1])){http_response_code(404);echo json_encode(['success'=>false,'error'=>'not_found']);exit;}
$slug=$parts[1];$endpoint=$parts[2]??'app';
function respond(int $status,array $data):never{http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
try{
 $pdo=db();
 $pdo->exec("CREATE TABLE IF NOT EXISTS app_errors (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, app_slug VARCHAR(160) NOT NULL, level VARCHAR(12) NOT NULL DEFAULT 'error', message VARCHAR(4000) NOT NULL, stack TEXT NULL, source VARCHAR(100) NULL, app_version VARCHAR(50) NULL, device VARCHAR(180) NULL, is_read TINYINT(1) NOT NULL DEFAULT 0, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(id), KEY idx_app_errors_slug_created(app_slug,created_at), KEY idx_app_errors_read(app_slug,is_read)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
 $pdo->exec("CREATE TABLE IF NOT EXISTS api_error_rate_limits (app_slug VARCHAR(160) NOT NULL, ip_hash CHAR(64) NOT NULL, window_started_at DATETIME NOT NULL, request_count SMALLINT UNSIGNED NOT NULL DEFAULT 1, PRIMARY KEY(app_slug,ip_hash), KEY idx_api_error_rate_window(window_started_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
 $st=$pdo->prepare('SELECT app_name,slug,package_name,version_name,version_code,email,updated_at,play_store_url,admob_app_id,admob_banner_id,admob_interstitial_id,admob_rewarded_id,admob_native_id,admob_app_open_id FROM apps WHERE slug=? LIMIT 1');
 $st->execute([$slug]);$row=$st->fetch(PDO::FETCH_ASSOC);
 if(!$row)respond(404,['success'=>false,'error'=>'app_not_found']);
 if($endpoint==='errors'){
  if($method!=='POST')respond(405,['success'=>false,'error'=>'method_not_allowed']);
  $raw=file_get_contents('php://input');
  if(strlen((string)$raw)>12000)respond(413,['success'=>false,'error'=>'payload_too_large']);
  $input=json_decode((string)$raw,true);
  if(!is_array($input))respond(400,['success'=>false,'error'=>'invalid_json']);
  if(!hash_equals((string)$row['package_name'],trim((string)($input['package_name']??''))))respond(403,['success'=>false,'error'=>'package_mismatch']);
  // Package names identify apps; they are not authentication secrets.
  // Limit each source IP to 60 error reports per app per rolling minute.
  $ipHash=hash('sha256',(string)($_SERVER['REMOTE_ADDR']??'unknown'));
  $rate=$pdo->prepare("INSERT INTO api_error_rate_limits(app_slug,ip_hash,window_started_at,request_count) VALUES(?,?,NOW(),1) ON DUPLICATE KEY UPDATE request_count=IF(window_started_at<DATE_SUB(NOW(),INTERVAL 1 MINUTE),1,request_count+1),window_started_at=IF(window_started_at<DATE_SUB(NOW(),INTERVAL 1 MINUTE),NOW(),window_started_at)");
  $rate->execute([$slug,$ipHash]);
  $rateCheck=$pdo->prepare('SELECT request_count FROM api_error_rate_limits WHERE app_slug=? AND ip_hash=? LIMIT 1');
  $rateCheck->execute([$slug,$ipHash]);
  if((int)$rateCheck->fetchColumn()>60)respond(429,['success'=>false,'error'=>'rate_limited','retry_after'=>60]);
  $level=strtolower(trim((string)($input['level']??'error')));
  if(!in_array($level,['error','warning','fatal','info'],true))$level='error';
  $message=trim((string)($input['message']??''));
  if($message==='')respond(400,['success'=>false,'error'=>'message_required']);
  $message=mb_substr($message,0,4000,'UTF-8');
  $stack=mb_substr((string)($input['stack']??''),0,7000,'UTF-8');
  $source=mb_substr((string)($input['source']??'android'),0,100,'UTF-8');
  $version=mb_substr((string)($input['version']??$row['version_name']),0,50,'UTF-8');
  $device=mb_substr((string)($input['device']??''),0,180,'UTF-8');
  $st=$pdo->prepare('INSERT INTO app_errors(app_slug,level,message,stack,source,app_version,device,created_at) VALUES(?,?,?,?,?,?,?,NOW())');
  $st->execute([$slug,$level,$message,$stack,$source,$version,$device]);
  respond(201,['success'=>true,'id'=>(int)$pdo->lastInsertId()]);
 }
 if($method!=='GET')respond(405,['success'=>false,'error'=>'method_not_allowed']);
 $base='https://mobilprof.store';
 $app=['app_name'=>$row['app_name'],'slug'=>$row['slug'],'package_name'=>$row['package_name'],'version_name'=>$row['version_name'],'version_code'=>(int)$row['version_code'],'email'=>$row['email'],'updated_at'=>$row['updated_at'],'play_store_url'=>$row['play_store_url'],'admob'=>['app_id'=>$row['admob_app_id'],'banner_id'=>$row['admob_banner_id'],'interstitial_id'=>$row['admob_interstitial_id'],'rewarded_id'=>$row['admob_rewarded_id'],'native_id'=>$row['admob_native_id'],'app_open_id'=>$row['admob_app_open_id']],'privacy_url'=>$base.'/privacy/'.rawurlencode($slug),'terms_url'=>$base.'/terms/'.rawurlencode($slug),'api_url'=>$base.'/api/v1/apps/'.rawurlencode($slug)];
 if(count($parts)===2)respond(200,['success'=>true,'data'=>['app'=>$app,'links'=>['privacy'=>$app['privacy_url'],'terms'=>$app['terms_url']]]]);
 if(count($parts)===3&&in_array($endpoint,['privacy','terms'],true)){
  $st=$pdo->prepare('SELECT body,email,updated_at FROM pages WHERE slug=? AND page_type=? LIMIT 1');$st->execute([$slug,$endpoint]);$page=$st->fetch(PDO::FETCH_ASSOC);
  if(!$page)respond(404,['success'=>false,'error'=>'policy_not_found']);
  respond(200,['success'=>true,'data'=>['app'=>$app,'type'=>$endpoint,'body'=>$page['body'],'email'=>$page['email'],'updated_at'=>$page['updated_at'],'web_url'=>$app[$endpoint.'_url']]]);
 }
 respond(404,['success'=>false,'error'=>'not_found']);
}catch(Throwable $e){error_log('MobilProf API: '.$e->getMessage());respond(503,['success'=>false,'error'=>'service_unavailable']);}
