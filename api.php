<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Cache-Control: public, max-age=60');
if ($_SERVER['REQUEST_METHOD']==='OPTIONS') { http_response_code(204); exit; }
if ($_SERVER['REQUEST_METHOD']!=='GET') { http_response_code(405); header('Allow: GET, OPTIONS'); echo json_encode(['success'=>false,'error'=>'method_not_allowed']); exit; }
function respond(int $status,array $data): never { http_response_code($status); echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }
$uri=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)?:'/';
$path=preg_replace('#^/api/v1/?#','',$uri);
$parts=array_values(array_filter(explode('/',trim($path,'/')),'strlen'));
if(count($parts)<2||$parts[0]!=='apps'||!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/',$parts[1]))respond(404,['success'=>false,'error'=>'not_found']);
$slug=$parts[1];
try {
 $pdo=db();$st=$pdo->prepare('SELECT app_name,slug,package_name,version_name,version_code,icon_path,email,updated_at FROM apps WHERE slug=? LIMIT 1');$st->execute([$slug]);$app=$st->fetch(PDO::FETCH_ASSOC);
 if(!$app)respond(404,['success'=>false,'error'=>'app_not_found']);
 try { $log=$pdo->prepare('INSERT INTO api_requests(app_slug,endpoint,http_status) VALUES(?,?,200)'); $log->execute([$slug,$parts[2]??'app']); } catch(Throwable $ignored) {}
 $base='https://mobilprof.store';$app['icon_url']=$app['icon_path']?$base.$app['icon_path']:null;unset($app['icon_path']);
 $app['privacy_url']=$base.'/privacy/'.rawurlencode($slug);$app['terms_url']=$base.'/terms/'.rawurlencode($slug);$app['api_url']=$base.'/api/v1/apps/'.rawurlencode($slug);
 if(count($parts)===2)respond(200,['success'=>true,'data'=>['app'=>$app,'links'=>['privacy'=>$app['privacy_url'],'terms'=>$app['terms_url']] ]]);
 if(count($parts)===3&&in_array($parts[2],['privacy','terms'],true)){
  $type=$parts[2];$st=$pdo->prepare('SELECT body,email,updated_at FROM pages WHERE slug=? AND page_type=? LIMIT 1');$st->execute([$slug,$type]);$page=$st->fetch(PDO::FETCH_ASSOC);
  if(!$page)respond(404,['success'=>false,'error'=>'policy_not_found']);
  respond(200,['success'=>true,'data'=>['app'=>$app,'type'=>$type,'body'=>$page['body'],'email'=>$page['email'],'updated_at'=>$page['updated_at'],'web_url'=>$app[$type.'_url']]]);
 }
 respond(404,['success'=>false,'error'=>'not_found']);
} catch(Throwable $e) { respond(503,['success'=>false,'error'=>'service_unavailable']); }