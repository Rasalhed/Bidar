<?php
declare(strict_types=1);

require_once __DIR__.'/seller_applications.php';

// Each proposal belongs to the existing verification queue. The discriminator
// keeps older plain-text requests readable. Requested levels are private intent
// only. Neither the profile nor the signup preference can grant a role.
const EXPERT_APPLICATION_FORMAT = 'profile-v1';

function expert_application_pending(int $uid): ?array
{
    return one("SELECT * FROM verif_requests WHERE user_id=? AND kind='expert' AND status='open' ORDER BY id DESC LIMIT 1",[$uid]);
}

function expert_application_fields(array $values): array
{
    $fields = [];
    if (array_key_exists('requested_level',$values)) {
        $intent = $values['requested_level'];
        garden_require(is_string($intent) && isset(expert_levels()[$intent]),
            L('اختر مستوى الخبير.', 'Choose an expert level.'));
        $fields['requested_level'] = $intent;
    }
    foreach (['expert_title'=>120,'expert_bio'=>360,'expert_specialties'=>255,'note'=>800] as $key=>$limit) {
        $value = $values[$key] ?? '';
        garden_require(is_string($value) && mb_check_encoding($value,'UTF-8') && mb_strlen($value)<=$limit
            && !preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f\x{202a}-\x{202e}\x{2066}-\x{2069}]/u',$value),
            L('راجع طول النص والأحرف المستخدمة.', 'Check the text length and remove any unsupported characters.'));
        $fields[$key] = trim($value);
    }
    garden_require(mb_strlen($fields['expert_bio'])>=20 && preg_match('/\p{L}/u',$fields['expert_bio']),
        L('اكتب نبذة من 20 إلى 360 حرفاً عن خبرتك.', 'Write a summary of your experience in 20 to 360 characters.'));
    $tags = [];
    foreach (preg_split('/[,،;؛\n]+/u',$fields['expert_specialties']) as $part) {
        $tag = trim(preg_replace('/\s+/u',' ',$part));
        if ($tag==='') continue;
        garden_require(mb_strlen($tag)<=40 && preg_match('/\p{L}/u',$tag),
            L('استخدم كلمات لا تتجاوز 40 حرفاً لكل تخصّص.', 'Use up to 40 characters of text for each expertise tag.'));
        $tags[mb_strtolower($tag)] ??= $tag;
    }
    $fields['expert_specialties'] = implode(', ',$tags);
    garden_require(count($tags)>=1 && count($tags)<=8 && mb_strlen($fields['expert_specialties'])<=255,
        L('أضف من تخصّص واحد إلى 8 تخصّصات في حدود 255 حرفاً.', 'Add 1 to 8 expertise tags within 255 characters.'));
    return $fields;
}

function expert_application_read(array $request): ?array
{
    if ($request['kind']!=='expert' || $request['level']!==EXPERT_APPLICATION_FORMAT) return null;
    $fields = json_decode((string)$request['note'],true);
    garden_require(is_array($fields),L('تعذّرت قراءة الطلب.', 'Could not read this application.'));
    return expert_application_fields($fields);
}

// Lock the account before testing for competing submissions or decisions.
// This write is portable between SQLite and MySQL and leaves the role unchanged.
function expert_application_lock(int $uid): array
{
    q('UPDATE users SET expert_level=expert_level WHERE id=? AND is_admin=0',[$uid]);
    $member = one('SELECT id,banned,expert_level,kind,shop_name,seller_verified,registered_name,seller_cr_number FROM users WHERE id=? AND is_admin=0',[$uid]);
    garden_require((bool)$member,L('اختر حساب عضو عادي.', 'Choose a member account.'));
    return $member;
}

function expert_application_submit(int $uid,array $values): void
{
    $profile = expert_application_fields($values);
    garden_tx(function () use ($uid,$profile) {
        $user = expert_application_lock($uid);
        garden_require(!$user['banned'],t('err_403'));
        garden_require(!expert_application_pending($uid),
            L('طلبك قيد المراجعة بالفعل.', 'Your application is already under review.'));
        $key = 'verif:'.$uid;
        garden_require(throttle_count($key,86400)<3,t('err_toomany'));
        throttle_hit($key);
        if (isset($profile['requested_level'])) {
            // Old accounts stored membership only in this preference. Keep their
            // selection when the expert request replaces it.
            if (!isset(membership_options()[$user['kind']])) {
                $choice=pref($uid,'requested_level');
                if (isset(membership_options()[$choice])) q('UPDATE users SET kind=? WHERE id=?',[$choice,$uid]);
            }
            set_pref($uid,'requested_level',$profile['requested_level']);
        } else {
            // Older forms did not send this field. Preserve any existing intent.
            $intent = pref($uid,'requested_level');
            if (isset(expert_levels()[$intent])) $profile['requested_level'] = $intent;
        }
        q("INSERT INTO verif_requests (user_id,kind,level,note,status,created_at) VALUES (?,'expert',?,?,'open',?)",
            [$uid,EXPERT_APPLICATION_FORMAT,garden_json($profile),now()]);
    });
}

// Called under the member lock by both admin approval paths. The panel decision
// is attested by the administrator, never by the applicant or a public profile.
function record_expert_review(int $uid, int $admin, string $level, string $agronomists): void
{
    garden_require(isset(expert_levels()[$level]),L('اختر مستوى الخبير.', 'Choose an expert level.'));
    garden_require(in_array($agronomists,['2','3'],true), L('أكّد مراجعة اللجنة قبل منح صلاحيات الخبير.',
        'Confirm the panel review before granting expert access.'));
    set_pref($uid,'expert_approved_level',$level);
    set_pref($uid,'expert_panel_review',garden_json([
        'level'=>$level, 'admin'=>$admin, 'at'=>now(), 'agronomists'=>(int)$agronomists,
        'basis'=>$level==='field'?'results':'credentials',
    ]));
}

function active_founding_experts(): int
{
    return (int)val("SELECT COUNT(*) FROM users u JOIN user_prefs p ON p.user_id=u.id
        JOIN user_prefs a ON a.user_id=u.id AND a.k='expert_approved_level' AND a.v=u.expert_level
        WHERE p.k='founding_expert' AND p.v='1' AND u.banned=0 AND u.is_admin=0
        AND u.expert_level IN ('field','certified')");
}

// Both the admin queue and the previous verification route use the same
// decision. A requested level on a legacy application grants no privileges.
function expert_application_decide(array $me,int $id,bool $approve,string $level='',string $agronomists='',bool $founding=false,bool $crChecked=false,string $registeredName=''): array
{
    $admin = (int)$me['id'];
    $stale = L('تمت مراجعة هذا الطلب أو لم يعد متاحاً.', 'This request has already been reviewed or is unavailable.');
    garden_require(!empty($me['is_admin']) && val('SELECT 1 FROM users WHERE id=? AND is_admin=1 AND banned=0',[$admin]),t('err_403'));
    $request = one("SELECT * FROM verif_requests WHERE id=? AND status='open'",[$id]);
    garden_require($request && (int)$request['user_id']!==$admin && in_array($request['kind'],['expert','seller','shop'],true),$stale);
    $uid = (int)$request['user_id'];
    garden_tx(function () use ($admin,$uid,$request,$approve,$level,$agronomists,$founding,$id,$stale,$crChecked,$registeredName) {
        $user = expert_application_lock($uid);
        garden_require(!$approve || !$user['banned'],L('الحساب معلّق.', 'This account is suspended.'));
        garden_require(q("UPDATE verif_requests SET status=?,decided_by=? WHERE id=? AND user_id=? AND status='open'",
            [$approve?'approved':'rejected',$admin,$id,$uid])->rowCount()===1,$stale);
        if (in_array($request['kind'],['seller','shop'],true)) {
            if ($approve) {
                garden_require(seller_request_complete($request),seller_missing_message());
                garden_require($user['seller_cr_number']==='' || $user['seller_cr_number']===$request['cr_number'],
                    L('يختلف هذا السجل عن السجل المحفوظ. راجع بيانات البائع في صفحة الأعضاء قبل الموافقة.',
                        'This registration differs from the one already on file. Check the seller’s details in Members before approving.'));
                seller_record_registration($uid,$registeredName,$request['cr_number'],$crChecked);
            }
            q('DELETE FROM seller_documents WHERE request_id=?',[$id]);
        }
        if (!$approve) return;
        if ($request['kind']==='shop') {
            $shop = seller_application_read($request);
            // A licence may have been approved separately while this request was open.
            garden_require(q("UPDATE users SET shop_name=? WHERE id=? AND shop_name=''",
                [$shop['shop_name'],$uid])->rowCount()===1,$stale);
            return;
        }
        if ($request['kind']==='seller') {
            q('UPDATE users SET seller_verified=1 WHERE id=?',[$uid]);
            return;
        }
        record_expert_review($uid,$admin,$level,$agronomists);
        if ($founding) set_pref($uid,'founding_expert','1');
        $profile = expert_application_read($request);
        if ($profile) {
            q('UPDATE users SET expert_level=?,expert_title=?,expert_bio=?,expert_specialties=? WHERE id=?',
                [$level,$profile['expert_title'],$profile['expert_bio'],$profile['expert_specialties'],$uid]);
        } else {
            q('UPDATE users SET expert_level=? WHERE id=?',[$level,$uid]);
        }
        // Older clients could create more than one open submission.
        q("UPDATE verif_requests SET status='rejected',decided_by=? WHERE user_id=? AND kind='expert' AND status='open'",[$admin,$uid]);
    });
    return $request;
}

function h_expert_apply(): void
{
    $u = require_login();
    header('Cache-Control: private, no-store');
    $uid = (int)$u['id'];
    $err = [];
    $latest = one("SELECT * FROM verif_requests WHERE user_id=? AND kind='expert' ORDER BY id DESC LIMIT 1",[$uid]);
    $pending = expert_application_pending($uid);
    $profile = array_intersect_key($u,array_flip(['expert_title','expert_bio','expert_specialties'])) + ['note'=>''];
    if ($pending || ($latest['status']??'')==='rejected') {
        try { $profile = expert_application_read($pending ?: $latest) ?? $profile; }
        catch (DomainException $e) { $err[] = $e->getMessage(); }
    }
    if (!$pending && !is_post() && isset(expert_levels()[qs('level')])) {
        $profile['requested_level']=qs('level');
    }
    if (is_post()) {
        csrf_check();
        if ($pending) redirect('/expert/apply');
        foreach (['expert_title','expert_bio','expert_specialties','note'] as $key) $profile[$key]=post($key);
        $profile['requested_level']=post('requested_level');
        try {
            expert_application_submit($uid,$profile);
            redirect('/expert/apply');
        } catch (DomainException $e) { $err[] = $e->getMessage(); }
    }
    $title = is_expert($u) ? L('الملف المهني','Expert profile') : L('قدّم طلبك كخبير','Apply as an expert');
    page($title,view('expert_apply',compact('title','u','pending','profile','latest','err')),['noindex'=>true,'back'=>'/account']);
}
