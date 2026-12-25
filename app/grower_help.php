<?php
declare(strict_types=1);

/**
 * Private peer messages never create a quote, review, contact reveal or public answer.
 * Positive listing IDs belong to Marketplace. A question uses zero and its single
 * reply uses the negative question ID. An empty reply records a decline.
 * Removing either account deletes both messages through the existing cleanup.
 */
function grower_help_notice(): string
{
    return L('لا يتحقق بيدار من خبرة المزارعين المتمرسين. تأخذ بنصائحهم على مسؤوليتك الشخصية.',
        'Bidar does not verify experienced growers. You use their advice at your own risk.');
}

function grower_help_available(int $sender, int $grower): bool
{
    return $sender !== $grower && experienced_grower($grower)
        && (bool)val('SELECT 1 FROM users WHERE id=? AND banned=0', [$sender]);
}

function grower_help_rows(int $uid, ?int $id = null, int $offset = 0): array
{
    $args = [$uid, $uid];
    if ($id !== null) $args[] = $id;
    return all('SELECT m.id, m.from_id, m.to_id, m.body, m.created_at, a.name AS asker, g.name AS grower,
            r.id AS reply_id, r.body AS reply, r.created_at AS replied_at
        FROM messages m JOIN users a ON a.id=m.from_id JOIN users g ON g.id=m.to_id
        LEFT JOIN messages r ON r.listing_id=-m.id AND r.from_id=m.to_id AND r.to_id=m.from_id
        WHERE m.listing_id=0 AND (m.from_id=? OR m.to_id=?)'
        . ($id === null ? '' : ' AND m.id=?')
        . ' ORDER BY COALESCE(r.id,m.id) DESC LIMIT 20 OFFSET '.max(0,$offset), $args);
}

function grower_help_text(string $body): string
{
    $body = trim($body);
    garden_require(mb_check_encoding($body,'UTF-8') && mb_strlen($body) <= 1000 && (bool)preg_match('/\S/u',$body),
        L('اكتب رسالة لا تتجاوز ١٠٠٠ حرف.', 'Enter a message of up to 1,000 characters.'));
    return $body;
}

function grower_help_create(int $sender, int $grower, string $body, bool $accepted): int
{
    garden_require($accepted, L('اقرأ إشعار المسؤولية ووافق عليه أولاً.', 'Read and accept the risk notice first.'));
    $body = grower_help_text($body);
    $id = 0;
    garden_tx(function () use ($sender,$grower,$body,&$id) {
        // Serialise simultaneous submissions before checking the daily limits.
        q('UPDATE users SET name=name WHERE id IN (?,?)', [$sender,$grower]);
        garden_require(grower_help_available($sender,$grower), t('err_404'));
        $recent = all('SELECT to_id FROM messages WHERE listing_id=0 AND from_id=? AND created_at>?', [$sender,now()-86400]);
        garden_require(count($recent)<5, t('err_toomany'));
        garden_require(!in_array($grower, array_map('intval',array_column($recent,'to_id')),true),
            L('أرسلت طلباً لهذا المزارع خلال آخر ٢٤ ساعة. راجع طلباتك.', 'You already asked this grower in the last 24 hours. Check your requests.'));
        $id = ins('INSERT INTO messages (listing_id,from_id,to_id,body,created_at) VALUES (0,?,?,?,?)',
            [$sender,$grower,$body,now()]);
    });
    notify($grower,'replies',['طلب مساعدة فردية جديد','New one-to-one help request'],'','/growers/help/'.$id);
    return $id;
}

function grower_help_respond(int $id, int $grower, string $action, string $body): void
{
    garden_require(in_array($action,['reply','decline'],true), t('err_404'));
    $reply = $action==='reply' ? grower_help_text($body) : '';
    $sender = 0;
    garden_tx(function () use ($id,$grower,$reply,&$sender) {
        // Lock the addressed question so only one response can be recorded.
        q('UPDATE messages SET to_id=to_id WHERE id=? AND listing_id=0 AND to_id=?', [$id,$grower]);
        $row = grower_help_rows($grower,$id)[0] ?? null;
        garden_require($row && (int)$row['to_id']===$grower && $row['reply_id']===null
            && grower_help_available((int)$row['from_id'],$grower), t('err_404'));
        $sender = (int)$row['from_id'];
        ins('INSERT INTO messages (listing_id,from_id,to_id,body,created_at) VALUES (?,?,?,?,?)',
            [-$id,$grower,$sender,$reply,now()]);
    });
    notify($sender,'replies',['تحديث طلب المساعدة الفردية','Your one-to-one help request was updated'],'','/growers/help/'.$id);
}

function h_grower_help_new(int $grower): void
{
    header('Cache-Control: private, no-store');
    $uid = (int)require_login()['id'];
    if (!grower_help_available($uid,$grower)) { not_found(); return; }
    $errors = [];
    if (is_post()) {
        csrf_check();
        try {
            $id = grower_help_create($uid,$grower,post('body'),post('risk')==='1');
            redirect('/growers/help/'.$id);
        } catch (DomainException $e) { $errors[] = $e->getMessage(); }
    }
    $name = (string)val('SELECT name FROM users WHERE id=?',[$grower]);
    $title = L('اطلب مساعدة فردية','Request one-to-one help');
    page($title,view('grower_help_new',compact('name','title','errors')),['back'=>'/growers','noindex'=>true]);
}

function h_grower_help(?int $id = null): void
{
    header('Cache-Control: private, no-store');
    $uid = (int)require_login()['id'];
    $title = grower_help_title();
    if ($id===null) {
        $total = (int)val('SELECT COUNT(*) FROM messages WHERE listing_id=0 AND (from_id=? OR to_id=?)',[$uid,$uid]);
        $page = min(page_no(),max(1,(int)ceil($total/20)));
        $rows = grower_help_rows($uid,null,($page-1)*20);
        page($title,view('grower_help_list',compact('uid','title','rows','page','total')),['back'=>'/growers','noindex'=>true]);
        return;
    }
    $row = grower_help_rows($uid,$id)[0] ?? null;
    if (!$row) { not_found(); return; }
    $errors = [];
    $active = $row['reply_id']===null && grower_help_available((int)$row['from_id'],(int)$row['to_id']);
    if (is_post()) {
        csrf_check();
        if (!$active || $uid!==(int)$row['to_id']) { not_found(); return; }
        try {
            grower_help_respond($id,$uid,post('act'),post('body'));
            redirect('/growers/help/'.$id);
        } catch (DomainException $e) { $errors[] = $e->getMessage(); }
    }
    page($title,view('grower_help',compact('uid','row','active','title','errors')),['back'=>'/growers/help','noindex'=>true]);
}
