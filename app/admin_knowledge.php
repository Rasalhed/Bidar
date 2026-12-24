<?php
declare(strict_types=1);

function knowledge_types(): array
{
    return ['protocol'=>L('البروتوكولات','Protocols'),'problem'=>L('الأمراض والآفات','Diseases & pests'),'crop'=>L('الأنواع والعناية','Species & care')];
}

function knowledge_fields(string $type): array
{
    return $type==='problem' ? [
        'symptoms'=>L('العلامات المميزة','What to look for'),'causes'=>L('الأسباب','Possible causes'),
        'prevention'=>L('الوقاية','Prevention'),'treatment'=>L('الخطوة التالية دون جرعات','Next steps without doses'),
    ] : ['body'=>$type==='crop' ? L('المحتوى','Guide text') : L('متى وكيف يُستخدم','When and how to use this protocol')];
}

function knowledge_save(string $type,string $edit,int $uid): string
{
    garden_require(isset(knowledge_types()[$type]));
    $existing = $edit!=='' ? (knowledge_entries($type)[$edit]??null) : null;
    $stale = L('تغيّر السجل. أعد فتحه قبل الحفظ.','This entry changed. Reopen it before saving.');
    garden_require($edit==='' || ($existing && (string)$existing['revision']===post('revision')),$stale);
    $state = post('state');
    garden_require(in_array($state,['draft','published','archived'],true));
    $pub = $state==='published';
    $ai = $pub && post('ai_ok')==='1';
    $source = post('source_url');
    garden_require(($source==='' && !$ai) || knowledge_source_url($source),
        L('أضف رابط مصدر صالحاً يبدأ بـ https لاستخدامه في المساعد.','Use a valid HTTPS source link. A source is required for assistant use.'));
    $section = $type==='crop' ? ($existing['section']??post('section')) : '';
    $profile = $section==='profile';
    $crop = $type==='crop' && $existing ? $existing['crop'] : post('crop');
    $slug = strtolower(post('slug'));
    $fields = knowledge_fields($type);
    $titles = $type!=='crop' || $profile;
    $v = [];
    foreach (['en','ar'] as $l) {
        $title = $titles ? post('title_'.$l) : '';
        garden_require(mb_strlen($title)<=160 && (!$titles || !$pub || $title!==''),
            L('أدخل العنوان بالعربية والإنجليزية قبل النشر.','Enter both Arabic and English titles before publishing.'));
        $v['title_'.$l] = $title;
        foreach ($fields as $base=>$_) {
            $text = post($base.'_'.$l);
            garden_require(mb_strlen($text)<=6000 && (!$pub || $base!==array_key_first($fields) || $text!==''),
                L('أدخل النص الأساسي باللغتين قبل النشر. الحد الأقصى 6000 حرف لكل حقل.','Add the main text in both languages to publish. Each field allows 6,000 characters.'));
            $v[$base.'_'.$l] = $text;
        }
    }
    if ($type==='crop') {
        garden_require(isset(sec_names()[$section]));
        if (!$crop && $profile && !$existing) {
            garden_require(preg_match('/^[a-z]{2,30}$/D',$slug)===1 && !isset(crops()[$slug]),
                L('أدخل رمز نوع جديداً بحروف إنجليزية فقط.','Use 2 to 30 English letters for a new species code.'));
            $crop = $slug;
        } else garden_require(isset(page_crops()[$crop]) || ($profile && $existing),
            L('اختر نوع النبات.','Choose a species.'));
        $ref = $crop.'-'.$section;
    } else {
        garden_require($crop==='' || isset(crops()[$crop]));
        $ref = $existing['ref'] ?? ($slug ?: slugify($v['title_en']));
        garden_require(preg_match('/^[a-z0-9][a-z0-9-]{0,79}$/D',$ref)===1,
            L('أضف رمزاً إنجليزياً فريداً.','Use a short English code with letters, digits and hyphens.'));
    }
    if (!$existing) garden_require(!isset(knowledge_entries($type)[$ref]),L('السجل موجود بالفعل. اختر تعديله.','This entry exists. Open it to edit.'));
    $kind = post('kind');
    if ($type==='problem') garden_require(in_array($kind,['disease','pest','disorder'],true));
    $now = now();
    $values = [$crop,$v['title_ar'],$v['title_en'],$type==='protocol'?$v['body_ar']:null,$type==='protocol'?$v['body_en']:null,
        $source,$state,(int)$ai,$uid,$now,$type,$ref];
    garden_tx(function () use ($values,$existing,$type,$ref,$stale,$v,$kind,$pub,$crop,$section,$now) {
        if ($existing['revision']??0) {
            $updated = q('UPDATE knowledge_items SET crop=?,title_ar=?,title_en=?,body_ar=?,body_en=?,source_url=?,state=?,ai_ok=?,
                editor_id=?,updated_at=?,revision=revision+1 WHERE entry_type=? AND ref=? AND revision=?',[...$values,$existing['revision']]);
            garden_require($updated->rowCount()===1,$stale);
        } else {
            try {
                q('INSERT INTO knowledge_items (crop,title_ar,title_en,body_ar,body_en,source_url,state,ai_ok,editor_id,updated_at,entry_type,ref)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',$values);
            } catch (PDOException $e) {
                if ($e->getCode()==='23000') throw new DomainException($stale);
                throw $e;
            }
        }
        // Publication is an editorial decision. A changed text needs a fresh expert review.
        if ($type==='problem') {
            $args = [$crop,$kind,$v['title_ar'],$v['title_en'],$v['symptoms_ar'],$v['symptoms_en'],$v['causes_ar'],$v['causes_en'],
                $v['prevention_ar'],$v['prevention_en'],$v['treatment_ar'],$v['treatment_en'],(int)$pub,$ref];
            if ($existing) q('UPDATE library SET crop=?,kind=?,name_ar=?,name_en=?,symptoms_ar=?,symptoms_en=?,causes_ar=?,causes_en=?,
                prevention_ar=?,prevention_en=?,treatment_ar=?,treatment_en=?,published=?,reviewed_by=0 WHERE slug=?',$args);
            else q('INSERT INTO library (crop,kind,name_ar,name_en,symptoms_ar,symptoms_en,causes_ar,causes_en,prevention_ar,prevention_en,
                treatment_ar,treatment_en,published,slug,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',[...$args,$now]);
        } elseif ($type==='crop') {
            $args = [$v['body_ar'],$v['body_en'],$now,$crop,$section];
            if ($existing) q('UPDATE crop_sections SET body_ar=?,body_en=?,updated_at=?,reviewed_by=0 WHERE crop=? AND section=?',$args);
            else q('INSERT INTO crop_sections (body_ar,body_en,updated_at,crop,section) VALUES (?,?,?,?,?)',$args);
        }
    });
    unset($GLOBALS['knowledge_species']);
    return $ref;
}

function admin_knowledge(array $me): void
{
    $type = qs('type','protocol');
    if (!isset(knowledge_types()[$type])) { not_found(); return; }
    $edit = qs('edit');
    $adding = qs('new')==='1';
    $error = '';
    $url = '/admin?tab=knowledge&type='.$type;
    if (is_post()) {
        csrf_check();
        try {
            $saved = knowledge_save($type,$edit,(int)$me['id']);
            flash('ok',t('saved'));
            redirect($url.'&edit='.rawurlencode($saved));
        } catch (DomainException $e) { $error=$e->getMessage(); }
    }
    $entries = knowledge_entries($type);
    if ($edit!=='' && !isset($entries[$edit])) { not_found(); return; }
    $row = $entries[$edit] ?? [];
    if ($error) {
        foreach ($_POST as $key=>$text) if (is_string($text) && $key!=='csrf') $row[$key]=$text;
        $row['ai_ok'] = post('ai_ok')==='1';
    }
    $q = qs('s');
    $states = ['published'=>L('منشور','Published'),'draft'=>L('مسوّدة','Draft'),'archived'=>L('مؤرشف','Archived')];
    $filter = qs('state');
    $matches = array_filter($entries,static function($r) use($q,$filter) {
        if ($filter!=='' && ($filter==='ai' ? !$r['ai_ok'] : $filter!==$r['state'])) return false;
        return $q==='' || mb_stripos(implode(' ',[$r['ref'],$r['title_ar'],$r['title_en'],crop_name($r['crop']),$r['source_url']]),$q)!==false;
    });
    $vars = compact('type','edit','adding','row','error','q','filter','states','matches','url');
    page(t('admin'),admin_nav('knowledge').view('admin_knowledge',$vars),['noindex'=>true]);
}
