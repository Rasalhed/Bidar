<?php
declare(strict_types=1);

function forum_delete_path(int $id, ?int $answer=null, bool $account=false): string
{
    return '/questions/'.$id.($answer===null?'':'/answers/'.$answer).'/delete'.($account?'?from=account':'');
}

function forum_delete_label(bool $group, bool $reply): string
{
    if ($reply) return L('حذف الرد','Delete reply');
    return $group ? L('حذف المنشور','Delete post') : L('حذف السؤال','Delete question');
}

function forum_delete_link(array $question, ?int $answer=null, bool $account=false): string
{
    $label=forum_delete_label((bool)$question['group_id'],$answer!==null);
    $path=forum_delete_path((int)$question['id'],$answer,$account);
    return '<a class="link danger forum-delete" rel="nofollow" href="'.e(url($path)).'">'
        .icon('trash').e($account?t('delete'):$label).'</a>';
}

function forum_row(array $question): string
{
    $viewer=current_user();
    $mine=$viewer && (int)$viewer['id']===(int)$question['user_id'];
    return '<div class="forum-row">'.q_row($question).($mine?forum_delete_link($question):'').'</div>';
}

// The author of a question can remove the whole discussion. Each reply
// author can remove only their own reply, within its original discussion.
function forum_delete_target(int $id, ?int $answer, int $member, bool $lock=false): ?array
{
    $suffix=$lock && db_driver()==='mysql'?' FOR UPDATE':'';
    if ($answer!==null) {
        return one("SELECT a.body AS excerpt,q.group_id FROM questions q JOIN answers a ON a.question_id=q.id
            WHERE q.id=? AND a.id=? AND a.user_id=? AND q.status='visible'".$suffix,[$id,$answer,$member]);
    }
    return one('SELECT title AS excerpt,group_id FROM questions WHERE id=? AND user_id=?'.$suffix,[$id,$member]);
}

function forum_remove(int $id, ?int $answer, int $member): ?array
{
    $target=null;
    $files=[];
    garden_tx(function () use ($id,$answer,$member,&$target,&$files) {
        $target=forum_delete_target($id,$answer,$member,true);
        if (!$target) return;
        $thread='/questions/'.$id;
        $answers=$answer===null ? ['SELECT id FROM answers WHERE question_id=?',[$id]]
            : ['SELECT id FROM answers WHERE question_id=? AND id=? AND user_id=?',[$id,$answer,$member]];
        $targets=['a'=>$answers];
        if ($answer===null) {
            $targets['q']=$targets['QF']=['SELECT id FROM questions WHERE id=? AND user_id=?',[$id,$member]];
        }
        $files=detach_content_links($targets);
        [$subjects,$ids]=$answers;
        q("DELETE FROM helpful WHERE answer_id IN ($subjects)",$ids);
        if ($answer!==null) {
            q('DELETE FROM answers WHERE question_id=? AND id=? AND user_id=?',[$id,$answer,$member]);
            q("UPDATE questions SET best_answer=CASE WHEN best_answer=? THEN 0 ELSE best_answer END,
                answers_count=(SELECT COUNT(*) FROM answers WHERE question_id=? AND status='visible'),
                last_activity=COALESCE((SELECT MAX(created_at) FROM answers WHERE question_id=? AND status='visible'),created_at)
                WHERE id=?",[$answer,$id,$id,$id]);
            q("DELETE FROM notifications WHERE type='replies' AND link=?",[$thread.'#a'.$answer]);
        } else {
            q("DELETE FROM notifications WHERE type='replies' AND (link=? OR link LIKE ?)",[$thread,$thread.'#a%']);
            q('DELETE FROM answers WHERE question_id=?',[$id]);
            q('DELETE FROM questions WHERE id=? AND user_id=?',[$id,$member]);
        }
    });
    remove_stored_files($files);
    return $target;
}

function h_forum_delete(int $id, ?int $answer): void
{
    header('Cache-Control: private, no-store');
    $member=(int)require_login()['id'];
    if (is_post()) csrf_check();
    $confirmed=is_post() && post('confirm')==='1';
    $target=$confirmed ? forum_remove($id,$answer,$member) : forum_delete_target($id,$answer,$member);
    if (!$target) { not_found(); return; }

    $reply=$answer!==null;
    $group=(bool)$target['group_id'];
    $account=!$reply && qs('from')==='account';
    $thread='/questions/'.$id;
    if ($confirmed) {
        flash('ok',$reply ? L('حُذف ردك.','Your reply was deleted.') :
            ($group ? L('حُذف منشورك.','Your post was deleted.') : L('حُذف سؤالك.','Your question was deleted.')));
        if ($reply) redirect($thread);
        if ($account) redirect('/account');
        if ($group) {
            $slug=val("SELECT slug FROM groups_ WHERE id=? AND status='active'",[$target['group_id']]);
            redirect($slug?'/groups/'.$slug:'/groups');
        }
        redirect('/questions');
    }
    $label=forum_delete_label($group,$reply);
    $back=$account?'/account':$thread.($reply?'#a'.$answer:'');
    $action=forum_delete_path($id,$answer,$account);
    $excerpt=clip($target['excerpt'],240);
    page($label,view('forum_delete',compact('label','group','reply','excerpt','action','back')),['noindex'=>true,'back'=>$back]);
}
