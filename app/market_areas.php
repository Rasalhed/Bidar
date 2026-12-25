<?php
declare(strict_types=1);

// Keep the first location on the listing, so previously posted ads still
// work without a backfill. Nationwide is explicit and includes future areas.
const MARKET_AREA_FILTER = "(listings.wilayat='all' OR listings.wilayat=? OR EXISTS (
    SELECT 1 FROM listing_wilayats lw WHERE lw.listing_id=listings.id AND lw.wilayat=?))";

function market_area_input(array $input): array
{
    $scope=$input['all_wilayats']??'0';
    if ($scope==='1') return ['all'];
    if ($scope!=='0') return [];
    // Also accept the previous single-select form from an already open tab.
    $ids=$input['wilayats']??[$input['wilayat']??''];
    if (!is_array($ids) || !array_is_list($ids) || count($ids)>count(wilayats())) return [];
    $selected=[];
    foreach ($ids as $slug) {
        if (!is_string($slug) || !isset(wilayats()[$slug])) return [];
        $selected[$slug]=true;
    }
    if (!array_diff_key(oman_wilayats(),$selected)) return ['all'];
    return array_keys($selected);
}

function market_area_error(): string
{
    return L('اختر ولاية واحدة على الأقل أو اختر جميع الولايات.','Select at least one wilayat or choose all wilayats.');
}

/** Within the same transaction as the listing insert or owner-checked update. */
function market_store_extras(int $id,array $areas): void
{
    q('DELETE FROM listing_wilayats WHERE listing_id=?',[$id]);
    foreach (array_slice($areas,1) as $slug) {
        q('INSERT INTO listing_wilayats (listing_id,wilayat) VALUES (?,?)',[$id,$slug]);
    }
}

/** Batch-load the areas after pagination. A listing is always a single result. */
function market_with_areas(array $rows): array
{
    if (!$rows) return [];
    $extras=[];
    foreach (array_chunk(array_column($rows,'id'),500) as $ids) {
        $bind=implode(',',array_fill(0,count($ids),'?'));
        foreach (all("SELECT listing_id,wilayat FROM listing_wilayats WHERE listing_id IN ($bind) ORDER BY wilayat",$ids) as $extra) {
            $extras[$extra['listing_id']][]=$extra['wilayat'];
        }
    }
    foreach ($rows as $i=>$row) {
        $rows[$i]['areas']=array_values(array_filter([$row['wilayat'],...($extras[$row['id']]??[])]));
    }
    return $rows;
}

function market_area_label(array $listing,bool $compact=false): string
{
    $areas=$listing['areas']??[$listing['wilayat']];
    if (in_array('all',$areas,true)) return t('all_wilayats');
    if ($compact && count($areas)>2) {
        $filter=qs('w');
        $first=in_array($filter,$areas,true)?$filter:$areas[0];
        return wilayat_name($first).' +'.(count($areas)-1);
    }
    return implode(dir_attr()==='rtl'?'، ':', ',array_filter(array_map('wilayat_name',$areas)));
}

/** Edit coverage and public contact details without changing photos, orders or moderation status. */
function market_edit_areas(int $id,int $owner): void
{
    if (is_post()) csrf_check();
    $listing=one('SELECT * FROM listings WHERE id=? AND user_id=?',[$id,$owner]);
    if (!$listing) { not_found(); return; }
    $areas=market_with_areas([$listing])[0]['areas'];
    $contact=$listing;
    $err=[];
    if (is_post()) {
        if (post('act')!=='areas' || post('id')!==(string)$id) { not_found(); return; }
        $areas=market_area_input($_POST);
        if (!$areas) $err['wilayat']=market_area_error();
        // Older forms omit contact fields. A submitted empty string explicitly clears one.
        $changes=listing_contact_input($err);
        $contact=$changes+$listing;
        if (!$err) {
            garden_tx(function () use ($id,$owner,$areas,$changes) {
                q('UPDATE listings SET wilayat=?, website=COALESCE(?,website),
                    contact_phone=COALESCE(?,contact_phone), contact_email=COALESCE(?,contact_email)
                    WHERE id=? AND user_id=?',
                    [$areas[0],$changes['website']??null,$changes['contact_phone']??null,$changes['contact_email']??null,$id,$owner]);
                // A concurrent delete can remove the listing between opening and saving.
                if (val('SELECT id FROM listings WHERE id=? AND user_id=?',[$id,$owner])) {
                    market_store_extras($id,$areas);
                }
            });
            flash('ok',t('saved'));
            redirect('/my-listings');
        }
    }
    page(L('تعديل الولايات وبيانات التواصل','Edit wilayats and contact details'),view('market_area_edit',compact('listing','areas','contact','err')),
        ['back'=>'/my-listings','noindex'=>true]);
}
