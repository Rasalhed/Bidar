<?php
declare(strict_types=1);

/** Member-owned files are removed only after every database write commits. Never use a path from post text. */
function erase_member_account(int $id): void
{
    $files = [];
    garden_tx(function () use ($id,&$files) {
        // This conditional write also locks the account against a concurrent promotion.
        garden_require(q('DELETE FROM users WHERE id=? AND is_admin=0',[$id])->rowCount()===1,
            L('لا يمكن حذف هذا الحساب.', 'This account cannot be deleted.'));
        $targets = [
            'q'=>['SELECT id FROM questions WHERE user_id=?',[$id]],
            'QF'=>['SELECT id FROM questions WHERE user_id=?',[$id]],
            'a'=>['SELECT id FROM answers WHERE user_id=? OR question_id IN (SELECT id FROM questions WHERE user_id=?)',[$id,$id]],
            'l'=>['SELECT id FROM listings WHERE user_id=?',[$id]],
            'DG'=>['SELECT id FROM diagnoses WHERE user_id=?',[$id]],
        ];
        $files=detach_content_links($targets);
        q("DELETE FROM post_translations WHERE kind='expert' AND record_id=?",[$id]);
        q('DELETE FROM seller_documents WHERE request_id IN (SELECT id FROM verif_requests WHERE user_id=?)',[$id]);
        foreach (all("SELECT doc_path FROM verif_requests WHERE user_id=? AND doc_path<>''",[$id]) as $r) $files[] = $r['doc_path'];

        // Leave other people's questions intact, with accurate best answers, reply and vote counts.
        q('UPDATE answers SET helpful_n=CASE WHEN helpful_n>0 THEN helpful_n-1 ELSE 0 END
            WHERE id IN (SELECT answer_id FROM helpful WHERE user_id=?)',[$id]);
        [$answers,$ids] = $targets['a'];
        q("DELETE FROM helpful WHERE answer_id IN ($answers)",$ids);
        q("UPDATE questions SET best_answer=0 WHERE best_answer IN (SELECT id FROM answers WHERE user_id=?)",[$id]);
        q("UPDATE questions SET answers_count=(SELECT COUNT(*) FROM answers WHERE question_id=questions.id AND status='visible' AND user_id<>?)
            WHERE id IN (SELECT question_id FROM answers WHERE user_id=?)",[$id,$id]);
        q('DELETE FROM answers WHERE user_id=? OR question_id IN (SELECT id FROM questions WHERE user_id=?)',[$id,$id]);
        q('DELETE FROM listing_wilayats WHERE listing_id IN (SELECT id FROM listings WHERE user_id=?)',[$id]);
        q('DELETE FROM taps WHERE listing_id IN (SELECT id FROM listings WHERE user_id=?)',[$id]);
        q('DELETE FROM messages WHERE from_id=? OR to_id=?',[$id,$id]);
        q('DELETE FROM orders WHERE buyer_id=? OR seller_id=?',[$id,$id]);
        q('DELETE FROM reviews WHERE expert_id=? OR user_id=?',[$id,$id]);
        q('DELETE FROM expert_lessons WHERE quote_id IN (SELECT id FROM quotes WHERE expert_id=? OR user_id=?)',[$id,$id]);
        q('DELETE FROM quotes WHERE expert_id=? OR user_id=?',[$id,$id]);
        // Shared publications and groups stay available without attributing them to the removed member.
        foreach (['guides'=>'author_id','alerts'=>'author_id','groups_'=>'admin_id','library'=>'reviewed_by',
                  'crop_sections'=>'reviewed_by','diagnoses'=>'confirmed_by','verif_requests'=>'decided_by'] as $table=>$field) {
            q("UPDATE $table SET $field=0 WHERE $field=?",[$id]);
        }
        foreach (['resets','user_prefs','group_members','verif_requests','event_submissions','event_registrations','notifications','points','reports','follows',
                  'helpful','questions','taps','listings','expert_services','diagnoses','ai_log'] as $table) {
            q("DELETE FROM $table WHERE user_id=?",[$id]);
        }
        // The users row is locked above. Retain the key mapping until all of
        // this member's gardens, including their private chat history, are gone.
        $keys = garden_keys($id);
        $marks = implode(',',array_fill(0,count($keys),'?'));
        foreach (GARDEN_OWNER_TABLES as $table) {
            q("DELETE FROM $table WHERE user_id IN ($marks)",$keys);
        }
        foreach ([...GARDEN_OPTIONAL_TABLES,'garden_chat_turns'] as $table) {
            try { q("DELETE FROM $table WHERE user_id IN ($marks)",$keys); }
            catch (PDOException $e) { if (!chat_missing_table($e)) throw $e; }
        }
        q('DELETE FROM garden_spaces WHERE owner_id=?',[$id]);
    });
    remove_stored_files($files);
}

function member_delete_review(int $admin, int $id): string
{
    $token = bin2hex(random_bytes(24));
    $_SESSION['member_delete'] = compact('admin','id','token') + ['expires'=>now()+600];
    return $token;
}

function admin_member_change(array $me, int $id, string $action): string
{
    $admin = (int)$me['id'];
    garden_require(!empty($me['is_admin']) && $admin!==$id && $id>0
        && val('SELECT 1 FROM users WHERE id=? AND is_admin=1 AND banned=0',[$admin])
        && val('SELECT 1 FROM users WHERE id=? AND is_admin=0',[$id])!==null,
        L('اختر حساب عضو عادي.', 'Choose a member account.'));
    if ($action==='delete_member') {
        $review = $_SESSION['member_delete'] ?? [];
        unset($_SESSION['member_delete']);
        garden_require(($review['admin']??null)===$admin && $review['id']===$id && $review['expires']>now()
            && hash_equals($review['token'],post('token')) && post('confirm')==='DELETE',
            L('راجع الحساب وأكّد الحذف من جديد.', 'Review the account and confirm deletion again.'));
        $key = 'member-delete:'.$admin;
        garden_require(throttle_count($key,900)<5,t('err_toomany'));
        $pass = $_POST['password'] ?? '';
        $hash = val('SELECT pass_hash FROM users WHERE id=? AND is_admin=1 AND banned=0',[$admin]);
        if (!is_string($pass) || !is_string($hash) || !password_verify($pass,$hash)) {
            throttle_hit($key);
            throw new DomainException(L('تحقق من كلمة مرور حساب المسؤول.', 'Check your administrator password.'));
        }
        erase_member_account($id);
        return L('حُذف حساب العضو نهائياً.', 'Member account permanently deleted.');
    }
    if ($action==='seller_identity') {
        garden_tx(function () use ($id) {
            $member=expert_application_lock($id);
            garden_require(seller_can_list($member),t('err_403'));
            seller_record_registration($id,post('registered_name'),post('seller_cr_number'),post('cr_checked')==='1');
        });
        return t('saved');
    }
    if ($action==='user') {
        $level = post('expert_level','invalid');
        garden_require($level==='' || isset(expert_levels()[$level]),L('اختر مستوى الخبير.', 'Choose an expert level.'));
        garden_tx(function () use ($admin,$id,$level) {
            $member = expert_application_lock($id);
            // Member controls can edit or revoke an existing grant. All new
            // access must go through the review of a specific seller request.
            $shop=clip(post('shop_name',$member['shop_name']),120);
            $licensed=post('seller_verified')==='1' || ($member['seller_verified'] && post('licence_controls')!=='1');
            garden_require((!$licensed || $member['seller_verified']) && ($shop==='' || $member['shop_name']!=='' || $member['seller_verified']),
                L('على البائع الجديد تقديم طلب مرفق بشهادة السجل التجاري.', 'New sellers must apply with their commercial registration certificate.'));
            $panel = post('panel_agronomists');
            $change = $level!==$member['expert_level'];
            $reviewed = $level!=='' && pref($id,'expert_approved_level')===$level;
            if (($change || ($level!=='' && !$reviewed && $panel!=='')) && expert_application_pending($id)) {
                garden_require($level==='',L('راجع طلب الخبير المعلّق أولاً.', 'Review the pending expert application first.'));
                // Revocation invalidates older profile updates and any open approval page.
                q("UPDATE verif_requests SET status='rejected',decided_by=? WHERE user_id=? AND kind='expert' AND status='open'",
                    [$admin,$id]);
            }
            if ($level==='') {
                // Removing expert access retires its review and founding badge together.
                q("DELETE FROM user_prefs WHERE user_id=? AND k IN ('founding_expert','expert_panel_review','expert_approved_level')",[$id]);
            } else {
                $founding = post('founding_expert')==='1';
                $promote = $founding && pref($id,'founding_expert')!=='1';
                if ($promote || $change || $panel!=='') {
                    garden_require(!$member['banned'],L('الحساب معلّق.', 'This account is suspended.'));
                }
                if ($change || $panel!=='' || ($promote && !$reviewed)) {
                    record_expert_review($id,$admin,$level,$panel);
                }
                set_pref($id,'founding_expert',$founding?'1':'0');
            }
            q('UPDATE users SET expert_level=?, seller_verified=?, shop_name=? WHERE id=? AND is_admin=0',
                [$level,(int)$licensed,$shop,$id]);
            if (!$licensed && $shop==='' && $member['seller_cr_number']!=='') {
                q("UPDATE users SET registered_name='',seller_cr_number='' WHERE id=?",[$id]);
            }
        });
        return t('saved');
    }
    garden_require(in_array($action,['ban','unban'],true));
    $suspend = $action==='ban';
    garden_tx(function () use ($id,$suspend) {
        garden_require(q('UPDATE users SET banned=? WHERE id=? AND is_admin=0 AND banned=?',
            [(int)$suspend,$id,(int)!$suspend])->rowCount()===1,
            L('تغيّرت حالة الحساب. أعد تحميل الصفحة.', 'The account status changed. Refresh the page.'));
        if ($suspend) {
            revoke_user_sessions($id);
            $keys = garden_keys($id);
            $marks = implode(',',array_fill(0,count($keys),'?'));
            q("UPDATE garden_zones SET secret_hash=NULL WHERE user_id IN ($marks)",$keys);
            q("UPDATE garden_runs SET status='cancelled', updated_at=? WHERE user_id IN ($marks) AND status='approved'",[now(),...$keys]);
        }
    });
    return $suspend ? L('عُلّق الحساب وأُلغيت الجلسات واقترانات الأجهزة.', 'Account suspended. Sessions and device pairings revoked.')
        : L('أُعيد تفعيل الحساب. يمكن للعضو تسجيل الدخول مجدداً.', 'Account reactivated. The member can sign in again.');
}

function admin_members(array $me): void
{
    $states = [''=>L('كل الحسابات','All accounts'),'active'=>L('نشط','Active'),
        'suspended'=>L('معلّق','Suspended'),'admin'=>L('مسؤول','Administrator'),
        'panel'=>L('بانتظار تحقّق اللجنة','Awaiting panel verification'),
        'founding'=>L('الخبراء المؤسسون النشطون','Active founding experts')];
    $status = isset($states[qs('status')]) ? qs('status') : '';
    $search = mb_substr(qs('s'),0,190);
    $base = '/admin?'.http_build_query(['tab'=>'users','s'=>$search,'status'=>$status]);
    $back = $base.'&p='.page_no();
    if (is_post()) {
        csrf_check();
        try {
            flash('ok',admin_member_change($me,garden_integer('id'),post('act')));
        } catch (DomainException $e) {
            flash('err',$e->getMessage());
        }
        redirect($back);
    }
    $delete = (int)qs('remove');
    if ($delete) {
        $member = one('SELECT id,name,email FROM users WHERE id=? AND is_admin=0',[$delete]);
        if (!$member) { flash('err',L('الحساب غير متاح.','Account unavailable.')); redirect($back); }
        $token = member_delete_review((int)$me['id'],$delete);
        page(t('delete_account'),view('admin_members',compact('member','token','back')),['noindex'=>true,'back'=>$back]);
        return;
    }
    $where = match ($status) {
        'panel'=>"is_admin=0 AND expert_level IN ('field','certified')
            AND NOT EXISTS (SELECT 1 FROM user_prefs p WHERE p.user_id=users.id AND p.k='expert_approved_level' AND p.v=users.expert_level)",
        'founding'=>"banned=0 AND is_admin=0 AND expert_level IN ('field','certified')
            AND EXISTS (SELECT 1 FROM user_prefs p WHERE p.user_id=users.id AND p.k='expert_approved_level' AND p.v=users.expert_level)
            AND id IN (SELECT user_id FROM user_prefs WHERE k='founding_expert' AND v='1')",
        'admin'=>'is_admin=1','suspended'=>'banned=1','active'=>'banned=0 AND is_admin=0',default=>'1=1',
    };
    $args = [];
    if ($search!=='') {
        $like = '%'.strtr($search,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
        $where .= " AND (name LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!' OR phone LIKE ? ESCAPE '!')";
        $args = [$like,$like,$like];
    }
    $per = 20;
    $total = (int)val("SELECT COUNT(*) FROM users WHERE $where",$args);
    $pg = min(page_no(),max(1,(int)ceil($total/$per)));
    $rows = all("SELECT id,name,email,phone,is_admin,banned,expert_level,seller_verified,shop_name,registered_name,seller_cr_number,created_at FROM users
        WHERE $where ORDER BY id DESC LIMIT $per OFFSET ".(($pg-1)*$per),$args);
    $pager = pager($total,$pg,$per,url($base));
    page(t('admin'),admin_nav('users').view('admin_members',compact('rows','search','status','states','total','pager','back')),['noindex'=>true]);
}
