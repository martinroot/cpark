<?php
use function RTB\Update\{rollback_release, load_releases, save_releases, human_dt, trace_write};
require_once __DIR__ . '/../lib/update_lib.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD']!=='POST') { http_response_code(405); echo json_encode(['ok'=>false,'error'=>'POST only']); exit; }
$action=$_POST['action']??''; if($action!=='rollback'){ echo json_encode(['ok'=>false,'error'=>'unknown action']); exit; }

$id=$_POST['id']??''; if($id===''){ echo json_encode(['ok'=>false,'error'=>'no id']); exit; }

trace_write($id, "rollback requested");
[$ok,$errors,$restored]=rollback_release($id);
if($ok){
    $list=load_releases(); foreach($list as &$r){ if(($r['id']??null)===$id){ $r['rolled_back_at']=human_dt(); break; } } save_releases($list);
    trace_write($id, "rollback ok restored=$restored");
    echo json_encode(['ok'=>true, 'restored'=>$restored], JSON_UNESCAPED_UNICODE);
} else {
    foreach($errors as $er){ trace_write($id, "rollback error: ".$er); }
    echo json_encode(['ok'=>false, 'error'=>implode('; ',$errors)], JSON_UNESCAPED_UNICODE);
}
