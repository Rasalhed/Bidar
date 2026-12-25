<?php
declare(strict_types=1);

// A device has access only to its own zone. No account session/CSRF authority.
function garden_gateway(string $secret,array $data): array
{
    garden_require((bool)preg_match('/^[0-9a-f]{64}$/D',$secret));
    $owner = garden_owner_sql('z.user_id');
    $z=one("SELECT z.* FROM garden_zones z JOIN users u ON u.id=$owner WHERE z.secret_hash=? AND u.banned=0",[hash('sha256',$secret)]);
    garden_require((bool)$z);
    $key='gardenDevice:'.$z['id'];
    garden_require(throttle_count($key,60)<12);
    throttle_hit($key);
    $op=$data['action']??'';
    if ($op==='reading') {
        garden_sample_save($z,$data,'sensor');
        return ['stored'=>true];
    }
    if ($op==='schedule') {
        $r=one("SELECT * FROM garden_runs WHERE user_id=? AND zone_id=? AND status='approved' AND start_at>=? ORDER BY start_at LIMIT 1",
            [$z['user_id'],$z['id'],now()-300]);
        $schedule=null;
        if ($r && garden_run_safe($z,$r)) {
            $schedule=['id'=>(int)$r['id'],'start_at'=>(int)$r['start_at'],'seconds'=>(int)$r['seconds'],
                'litres'=>(float)$r['litres'],'expires_at'=>(int)$r['start_at']+300];
        }
        // An advisory for local confirmation, never a command to open a valve.
        return ['schedule'=>$schedule,'local_confirmation_required'=>true];
    }
    garden_require($op==='report' && is_int($data['id']??null) && in_array($data['status']??null,['completed','skipped'],true));
    $r=garden_record((int)$z['user_id'],'runs',$data['id']);
    garden_require((int)$r['zone_id']===(int)$z['id'] && $r['status']==='approved'
        && ($data['status']==='skipped' || now()>=$r['start_at']));
    garden_require(q("UPDATE garden_runs SET status=?,updated_at=? WHERE id=? AND user_id=? AND zone_id=? AND status='approved'",
        [$data['status'],now(),$r['id'],$z['user_id'],$z['id']])->rowCount()===1);
    return ['recorded'=>true];
}

function garden_device(): void
{
    header('Cache-Control: private, no-store');
    header('Content-Type: application/json; charset=utf-8');
    $tls=in_array(strtolower($_SERVER['HTTPS']??''),['on','1'],true);
    if (!is_post() || !$tls || (int)($_SERVER['CONTENT_LENGTH']??0)>2048
        || strtolower(trim(explode(';',$_SERVER['CONTENT_TYPE']??'')[0]))!=='application/json'){
        http_response_code(400); echo '{"error":"https_json_post_required"}'; return;
    }
    try {
        $raw=file_get_contents('php://input',false,null,0,2049);
        garden_require(is_string($raw) && strlen($raw)<=2048);
        $data=json_decode($raw,true,6);
        garden_require(is_array($data));
        echo garden_json(garden_gateway($_SERVER['HTTP_X_BIDAR_DEVICE']??'',$data));
    } catch (Throwable $e) {
        http_response_code(403);
        echo '{"error":"rejected"}';
    }
}
