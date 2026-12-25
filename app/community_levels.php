<?php
declare(strict_types=1);

// The admin's panel decision is separate from user-submitted profile data.
// Old profile labels alone do not demonstrate that a panel reviewed the evidence.
function approved_expert_sql(string $alias='u'): string
{
    return "$alias.banned=0 AND $alias.expert_level IN ('field','certified') AND EXISTS
        (SELECT 1 FROM user_prefs approval WHERE approval.user_id=$alias.id
        AND approval.k='expert_approved_level' AND approval.v=$alias.expert_level)";
}

function is_expert(?array $u): bool
{
    if (!$u || !empty($u['banned']) || !isset(expert_levels()[$u['expert_level'] ?? ''])) return false;
    $id = (int)($u['uid'] ?? $u['user_id'] ?? $u['aid'] ?? $u['id'] ?? 0);
    return $id > 0 && ($u['approved_level'] ?? pref($id,'expert_approved_level')) === $u['expert_level'];
}

function expert_evidence(string $level): string
{
    return match ($level) {
        'field' => L('تحققت لجنة بيدار من نتائج هذا الخبير في الميدان.', 'Bidar’s panel verified this grower’s practical results.'),
        'certified' => L('تحققت لجنة بيدار من المؤهلات المهنية لهذا الخبير.', 'Bidar’s panel verified this expert’s professional credentials.'),
        default => '',
    };
}

// Recognition is derived from current public contributions, including older answers.
// A member and an answer count at most once each, whatever the number of votes.
const GROWER_MIN_MEMBERS = 5;
const GROWER_MIN_ANSWERS = 3;

function grower_directory(?array $ids=null): array
{
    $where = '';
    $args = [];
    if ($ids !== null) {
        $args = array_values(array_unique(array_map('intval', $ids)));
        if (!$args) return [];
        $where = ' AND u.id IN ('.implode(',',array_fill(0,count($args),'?')).')';
    }
    $expert = approved_expert_sql();
    $people = GROWER_MIN_MEMBERS;
    $answers = GROWER_MIN_ANSWERS;
    $rows = all("SELECT u.id,u.name,u.wilayat,COUNT(DISTINCT v.user_id) AS supporters,
            COUNT(DISTINCT a.id) AS appreciated
        FROM (
            SELECT answer_id,user_id FROM helpful
            UNION ALL
            SELECT b.best_answer AS answer_id,b.user_id FROM questions b
            JOIN answers ba ON ba.id=b.best_answer AND ba.question_id=b.id
        ) v
        JOIN answers a ON a.id=v.answer_id
        JOIN questions q ON q.id=a.question_id
        JOIN users u ON u.id=a.user_id
        JOIN users voter ON voter.id=v.user_id
        JOIN users asker ON asker.id=q.user_id
        WHERE a.status='visible' AND a.is_ai=0 AND q.status='visible' AND q.group_id=0
            AND u.banned=0 AND voter.banned=0 AND asker.banned=0 AND u.id<>v.user_id AND u.id<>q.user_id
            AND NOT ($expert) $where
        GROUP BY u.id,u.name,u.wilayat
        HAVING COUNT(DISTINCT v.user_id)>=$people AND COUNT(DISTINCT a.id)>=$answers
        ORDER BY supporters DESC, appreciated DESC, u.name, u.id", $args);
    return array_column($rows,null,'id');
}

function experienced_grower(int $uid): bool
{
    return $uid>0 && isset(grower_directory([$uid])[$uid]);
}

function grower_title(): string { return L('مزارعون متمرسون','Experienced growers'); }
function grower_label(): string { return L('مزارع متمرّس','Experienced grower'); }
function grower_help_title(): string { return L('المساعدة الفردية','One-to-one help'); }

function grower_rule(): string
{
    return sprintf(L('ينال العضو هذه الصفة عندما يقدّر %d أعضاء مختلفين على الأقل %d إجابات علنية له أو أكثر، باختيار «أفادتني» أو «أفضل إجابة».',
        'Members earn this level when at least %d other members mark at least %d of their public answers as helpful or best.'),
        GROWER_MIN_MEMBERS, GROWER_MIN_ANSWERS);
}

function community_badge(array $u, bool $experienced): string
{
    if (is_expert($u)) return expert_booking_badge($u);
    $seller = !empty($u['seller_verified']) ? t('verified_seller') : '';
    if (!$experienced) return trust('member', $seller);
    return '<span class="grower-badge">'.icon('leaf').e(grower_label()).'</span>';
}

function h_growers(): void
{
    $people = grower_directory();
    $uid = (int)(current_user()['id'] ?? 0);
    page(grower_title(),view('growers',compact('people','uid')),['back'=>'/questions']);
}

// The two membership choices are private profile information. Public grower
// recognition and panel-reviewed expert access are independent of this choice.
function membership_options(): array
{
    return ['member'=>L('عضو','Member'),'experienced'=>grower_label()];
}

function account_membership(array $user): string
{
    if (is_expert($user)) return expert_level_name($user['expert_level']);
    $uid=(int)$user['id'];
    // Older accounts used kind for an occupation and saved the choice as a preference.
    $choice=$user['kind']??'';
    if (!isset(membership_options()[$choice])) $choice=pref($uid,'requested_level');
    return $choice==='experienced' || experienced_grower($uid) ? grower_label() : membership_options()['member'];
}

function application_roles(): array
{
    return [
        'field'=>['leaf',expert_level_name('field'),
            L('قدّم نتائج عملك الميداني لتراجعها اللجنة.', 'Submit your practical results for panel review.')],
        'certified'=>['shield',expert_level_name('certified'),
            L('قدّم مؤهلاتك المهنية لتراجعها اللجنة.', 'Submit your professional credentials for panel review.')],
        'shop'=>['store',L('بائع','Seller'),
            L('بعد موافقة الإدارة، يمكنك نشر إعلانات باسم متجرك.', 'Once approved by an admin, you can post listings under your shop name.')],
    ];
}

// One expert profile can be in review at a time. A shop is independent of it.
function account_applications(array $user): array
{
    $uid=(int)$user['id'];
    $expert=one("SELECT status FROM verif_requests WHERE user_id=? AND kind='expert'
        ORDER BY CASE WHEN status='open' THEN 0 ELSE 1 END, id DESC LIMIT 1",[$uid]);
    $shop=one("SELECT status,cr_number FROM verif_requests WHERE user_id=? AND kind='shop' ORDER BY id DESC LIMIT 1",[$uid]);
    $intent=pref($uid,'requested_level');
    $active=is_expert($user) ? $user['expert_level'] : '';
    $cards=[];
    foreach (application_roles() as $role=>[$icon,$name,$description]) {
        $seller=$role==='shop';
        $approved=$seller ? seller_can_list($user) : $active===$role;
        $status=($seller ? $shop : $expert)['status'] ?? '';
        $path=$seller ? '/seller/apply' : '/expert/apply?level='.$role;
        $action=L('قدّم الآن','Apply now');
        $badge='';
        if ($status==='open') {
            if (!$seller && isset(expert_levels()[$intent]) && $intent!==$role) {
                $description=L('لديك طلب خبير قيد المراجعة بالفعل.','One expert application is already under review.');
                $action='';
                $path='';
            } else {
                $path=$seller ? '/seller/apply' : '/expert/apply';
                if ($seller && $shop['cr_number']==='') {
                    $badge=L('الطلب غير مكتمل','Application incomplete');
                    $action=L('أضف بيانات السجل التجاري','Add your registration details');
                } else {
                    $badge=L('قيد المراجعة','Under review');
                    $action=L('عرض الطلب','View application');
                }
            }
        } elseif ($approved) {
            $badge=L('تمت الموافقة','Approved');
            $action=$seller ? L('عرض الطلب','View application') : L('إدارة الملف','Manage profile');
        } elseif ($status==='rejected' && ($seller || $intent===$role)) {
            $action=L('إعادة التقديم','Apply again');
        }
        $cards[$role]=compact('icon','name','description','path','badge','action');
    }
    return $cards;
}
