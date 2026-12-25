<?php
declare(strict_types=1);

// These tables use the selected garden key. Account data and the shared weather cache stay intact.
const GARDEN_OWNER_TABLES = [
    'garden_runs','garden_samples','garden_map','garden_zones','garden_calcs','garden_lab',
    'garden_shifts','garden_sites','garden_plans','garden_tasks','garden_log','garden_care',
    'garden_observations','garden_harvests','garden_varieties','care_trees','my_crops','garden_plants','garden_profiles',
];
const GARDEN_OPTIONAL_TABLES = ['garden_water_plans','garden_map_options','garden_landmarks','garden_farm_layouts'];

// Only needed on the confirmation page. A new import must invalidate a review in an older tab.
function garden_delete_summary(int $uid): array
{
    $summary = [];
    foreach ([...GARDEN_OWNER_TABLES,...GARDEN_OPTIONAL_TABLES,'garden_chat_turns'] as $table) {
        $marker = match ($table) {
            'garden_profiles','garden_care','garden_varieties','garden_harvests'=>'updated_at', 'garden_sites'=>'enabled_at',
            'garden_map'=>'plant_id','garden_farm_layouts'=>'created_at','garden_water_plans'=>'revision',
            'garden_map_options','my_crops'=>'user_id',default=>'id',
        };
        $filter = $table==='garden_chat_turns' ? " AND draft<>''" : '';
        try {
            $row = one("SELECT COUNT(*) AS total, MAX($marker) AS latest FROM $table WHERE user_id=?$filter",[$uid]);
        } catch (PDOException $e) {
            if (!chat_missing_table($e) || in_array($table,GARDEN_OWNER_TABLES,true)) throw $e;
            continue;
        }
        if ($row['total']) $summary[$table] = [(int)$row['total'], (int)$row['latest']];
    }
    return $summary;
}

function garden_delete_request(int $uid): array
{
    $summary = garden_delete_summary($uid);
    $token = bin2hex(random_bytes(24));
    $_SESSION['garden_delete'] = compact('uid','token','summary') + ['expires'=>now()+900];
    return compact('token','summary');
}

function garden_delete_confirm(int $uid): void
{
    $review = $_SESSION['garden_delete'] ?? [];
    unset($_SESSION['garden_delete']);
    $expired = L('انتهت صلاحية التأكيد أو تغيّرت الحديقة. راجع بياناتها من جديد.', 'The confirmation expired or the garden changed. Review it again.');
    garden_require(post('act')==='delete_garden' && post('confirm')==='1',
        L('أكّد حذف الحديقة أولاً.', 'Confirm permanent deletion first.'));
    garden_require(($review['uid']??null)===$uid && $review['expires']>now() && $review['summary']
        && hash_equals($review['token'],post('token')), $expired);

    $owner=garden_owner_id($uid);
    garden_require($owner>0,$expired);
    if ($uid<0) chat_storage();
    garden_tx(function() use ($uid,$owner,$review,$expired) {
        chat_lock_map($uid);
        $summary = garden_delete_summary($uid);
        // Incoming sensor readings can continue while a member reads the warning.
        $watched = static fn(array $s)=>array_diff_key($s,['garden_samples'=>true]);
        garden_require($watched($summary)===$watched($review['summary']),$expired);
        foreach (['questions','diagnoses'] as $table) {
            q("UPDATE $table SET plant_id=0 WHERE user_id=? AND plant_id IN
                (SELECT id FROM garden_plants WHERE user_id=?)",[$owner,$uid]);
        }
        if ($uid<0) {
            q('DELETE FROM garden_chat_turns WHERE user_id=?',[$uid]);
            q('DELETE FROM user_prefs WHERE user_id=? AND k=?',[$owner,'care_last:'.(-$uid)]);
            q('DELETE FROM garden_spaces WHERE id=? AND owner_id=?',[-$uid,$owner]);
        } elseif (isset($summary['garden_chat_turns'])) {
            q("UPDATE garden_chat_turns SET draft='', applied=0 WHERE user_id=? AND draft<>''",[$uid]);
        }
        foreach ([...GARDEN_OPTIONAL_TABLES,...GARDEN_OWNER_TABLES] as $table) {
            if (isset($summary[$table])) q("DELETE FROM $table WHERE user_id=?",[$uid]);
        }
    });
    unset($_SESSION['garden_photos'][$uid]);
    if (($_SESSION['garden_active']['key']??null)===$uid) {
        unset($_SESSION['photo_drafts']['heal'],$_SESSION['photo_drafts']['ask']);
        garden_current($owner);
    }
    if (($_SESSION['farm_preview']['uid']??null)===$uid) unset($_SESSION['farm_preview']);
    unset($_SESSION['garden_extract_'.$uid],$_SESSION['zone_key_'.$uid]);
}

function h_garden_delete(): void
{
    header('Cache-Control: private, no-store');
    $owner = (int)require_login()['id'];
    $uid = garden_current($owner);
    $more = count(garden_available($owner))>1;
    if (is_post()) {
        csrf_check();
        try {
            garden_delete_confirm($uid);
            if ($more) {
                flash('ok', L('حُذفت الحديقة وبقيت حدائقك الأخرى.', 'Garden deleted. Your other gardens are unchanged.'));
                redirect('/garden');
            }
            flash('ok', L('حُذفت الحديقة. يمكنك الآن استيراد مخطط جديد.', 'Garden deleted. You can now import a fresh plan.'));
            redirect('/garden/import');
        } catch (DomainException $e) {
            flash('err',$e->getMessage());
            redirect('/garden/delete');
        }
    }
    $review = garden_delete_request($uid);
    $name = val('SELECT name FROM garden_profiles WHERE user_id=?',[$uid]);
    page(L('حذف الحديقة','Delete garden'),view('garden_delete',$review+['name'=>$name,'more'=>$more,'secondary'=>$uid<0]),
        ['noindex'=>true,'back'=>'/garden']);
}

function garden_delete_link(): string
{
    return '<div class="cta"><a class="btn small ghost danger" href="'.e(url('/garden/delete')).'">'
        .icon('trash').e(L('حذف الحديقة','Delete garden')).'</a></div>';
}
