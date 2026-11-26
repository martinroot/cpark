<?php
use function RTB\Update\{acquire_lock, ensure_dirs, load_releases, save_releases, human_dt, unzip_to, diff_against_current, apply_changes, join_root, trace_write};
require_once __DIR__ . '/../lib/update_lib.php';
header('Content-Type: application/json; charset=utf-8');

set_error_handler(function($errno, $errstr, $errfile, $errline){
    $msg = "PHP $errno: $errstr at $errfile:$errline";
    // generic trace file if release id unknown yet
    @file_put_contents(__DIR__.'/../releases/_runtime_errors.log', '['.date('Y-m-d H:i:s')."] $msg\n", FILE_APPEND);
    return false;
});

function resp($arr){ echo json_encode($arr, JSON_UNESCAPED_UNICODE); exit; }

if ($_SERVER['REQUEST_METHOD']!=='POST') resp(['ok'=>false,'error'=>'POST only']);

$zipErr = $_FILES['zip']['error'] ?? UPLOAD_ERR_NO_FILE;
if ($zipErr !== UPLOAD_ERR_OK) {
    $codes = [
        UPLOAD_ERR_INI_SIZE => 'Превышен upload_max_filesize',
        UPLOAD_ERR_FORM_SIZE => 'Превышен MAX_FILE_SIZE',
        UPLOAD_ERR_PARTIAL => 'Загружено частично',
        UPLOAD_ERR_NO_FILE => 'Файл не загружен',
        UPLOAD_ERR_NO_TMP_DIR => 'Нет временной директории',
        UPLOAD_ERR_CANT_WRITE => 'Не удаётся записать на диск',
        UPLOAD_ERR_EXTENSION => 'PHP расширение прервало загрузку',
    ];
    resp(['ok'=>false,'error'=>'Загрузка ZIP: '.$codes[$zipErr]??('код '.$zipErr)]);
}

if (!acquire_lock()) resp(['ok'=>false,'error'=>'Обновление уже выполняется']);

ensure_dirs();
$ts=time();
$id=date('Ymd-His',$ts);
$relDir='releases/'.$id;
$absDir=\RTB\Update\join_root($relDir);
@mkdir($absDir,0775,true);
trace_write($id, "Start update id=$id");

$zipTmp=$absDir.'/upload.zip';
if (!@move_uploaded_file($_FILES['zip']['tmp_name'],$zipTmp)) {
    $e = error_get_last();
    trace_write($id, "move_uploaded_file failed: ".json_encode($e));
    resp(['ok'=>false,'error'=>'Не удалось сохранить ZIP','trace_url'=>"/releases/$id/trace.log"]);
}

trace_write($id, "ZIP saved: ".$zipTmp);

[$ok,$err,$cnt]=unzip_to($zipTmp,$relDir.'/new');
if(!$ok){
    trace_write($id, "unzip error: ".$err);
    resp(['ok'=>false,'error'=>$err,'trace_url'=>"/releases/$id/trace.log"]);
}
trace_write($id, "unzipped files: $cnt");

[$changes,$stats]=diff_against_current($relDir.'/new');
trace_write($id, "diff: scanned={$stats['scanned']} considered={$stats['considered']} will_change=".count($changes));

[$ok2,$errors,$applied]=apply_changes($relDir.'/new',$changes,$relDir);
foreach($errors as $er){ trace_write($id, "apply error: ".$er); }
trace_write($id, "applied: $applied");

$manifest=['id'=>$id,'applied_at'=>human_dt($ts),'files_total_scanned'=>$stats['scanned'],'files_considered'=>$stats['considered'],'files_changed'=>count($changes),'applied'=>$applied,'changes'=>$changes];
@file_put_contents($absDir.'/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));

$list=load_releases(); array_unshift($list,$manifest); save_releases($list);
trace_write($id, "done");

$okFinal = $ok2 && empty($errors);
resp(['ok'=>$okFinal, 'applied'=>$applied, 'release_id'=>$id, 'changed_files'=>array_map(fn($c)=>$c['rel'],$changes), 'trace_url'=>"/releases/$id/trace.log", 'error'=>($okFinal?null:implode('; ',$errors))]);
