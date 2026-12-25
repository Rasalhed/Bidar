<?php
declare(strict_types=1);

const SELLER_MAX_DOCUMENT = 5 * 1024 * 1024;
const SELLER_REGISTER_URL = 'https://www.business.gov.om/portal/searchEstablishments';

// This is a format check only. A number by itself proves neither a valid
// registration nor the applicant's connection to the business.
function seller_cr_number(mixed $value): string
{
    $number=is_string($value) ? ascii_digits(trim($value)) : '';
    garden_require(preg_match('/^[0-9]{4,10}$/D',$number) && trim($number,'0')!=='',
        L('أدخل رقم السجل التجاري من ٤ إلى ١٠ أرقام.', 'Enter a commercial registration number of 4 to 10 digits.'));
    return $number;
}

function seller_registered_name(string $name): string
{
    $name=trim($name);
    garden_require(mb_check_encoding($name,'UTF-8') && mb_strlen($name)<=200
        && preg_match('/\p{L}/u',$name) && !preg_match('/[<>\p{Cc}\x{2028}-\x{202e}\x{2066}-\x{2069}]/u',$name),
        L('أدخل اسم البائع كما ورد في السجل التجاري.', 'Enter the seller name exactly as shown on the commercial registration.'));
    return $name;
}

// The public identity belongs to the seller. No listing or member profile
// field supplies either half of it. The caller holds the member lock.
function seller_record_registration(int $uid,string $name,string $number,bool $checked): void
{
    garden_require($checked,L('أكّد مطابقة السجل التجاري أولاً.', 'Confirm the commercial registration check first.'));
    q('UPDATE users SET registered_name=?,seller_cr_number=? WHERE id=? AND is_admin=0',
        [seller_registered_name($name),seller_cr_number($number),$uid]);
}

function seller_public_identity(array $seller): string
{
    if (!empty($seller['banned']) || ($seller['registered_name']??'')==='' || ($seller['seller_cr_number']??'')==='') return '';
    return '<div class="small"><span class="muted">'.e(L('البائع المسجّل','Registered seller')).'</span><br>'
        .'<strong><bdi>'.e($seller['registered_name']).'</bdi></strong><br>'
        .e(L('رقم السجل التجاري','CR number')).' <bdi dir="ltr">'.e($seller['seller_cr_number']).'</bdi></div>';
}

function seller_document_error(): string
{
    return L('اختر ملف PDF أو صورة JPG أو PNG واضحة بحجم لا يزيد على ٥ ميغابايت.',
        'Choose a readable PDF, JPG or PNG file up to 5 MB.');
}

function seller_upload(string $field): ?string
{
    $file=$_FILES[$field]??null;
    if (!$file || ($file['error']??null)===UPLOAD_ERR_NO_FILE) return null;
    garden_require(($file['error']??null)===UPLOAD_ERR_OK && is_string($file['tmp_name']??null)
        && is_uploaded_file($file['tmp_name']) && $file['size']>0 && $file['size']<=SELLER_MAX_DOCUMENT,
        seller_document_error());
    $bytes=@file_get_contents($file['tmp_name'],false,null,0,SELLER_MAX_DOCUMENT+1);
    garden_require(is_string($bytes) && $bytes!=='',seller_document_error());
    return $bytes;
}

// Never trust the filename or browser MIME. Keep the original PDF for review
// of any digital signatures. Strip image metadata by re-encoding photographs.
function seller_document(string $bytes): array
{
    $error=seller_document_error();
    garden_require($bytes!=='' && strlen($bytes)<=SELLER_MAX_DOCUMENT,$error);
    if (str_starts_with($bytes,'%PDF-')) {
        garden_require(preg_match('/^%PDF-(?:1\.[0-7]|2\.0)[\r\n]/D',$bytes)
            && preg_match('/\d+\s+\d+\s+obj\b/',$bytes)
            && preg_match('/startxref\s+\d+\s+%%EOF\s*$/D',substr($bytes,-2048)),$error);
        return ['pdf',$bytes];
    }
    $info=@getimagesizefromstring($bytes);
    garden_require($info && in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG],true)
        && $info[0]>0 && $info[1]>0 && $info[0]*$info[1]<=20000000,$error);
    $image=@imagecreatefromstring($bytes);
    garden_require((bool)$image,$error);
    $scale=min(1,2400/max($info[0],$info[1]));
    $w=max(1,(int)round($info[0]*$scale));
    $h=max(1,(int)round($info[1]*$scale));
    $clean=imagecreatetruecolor($w,$h);
    imagefill($clean,0,0,imagecolorallocate($clean,255,255,255));
    imagecopyresampled($clean,$image,0,0,0,0,$w,$h,$info[0],$info[1]);
    unset($image);
    ob_start();
    $ok=imagejpeg($clean,null,90);
    $jpg=ob_get_clean();
    garden_require($ok && $jpg!=='' && strlen($jpg)<=SELLER_MAX_DOCUMENT,$error);
    return ['jpg',$jpg];
}

function seller_request_complete(array $request): bool
{
    $number=$request['cr_number']??'';
    return preg_match('/^[0-9]{4,10}$/D',$number) && trim($number,'0')!=='' &&
        (bool)($request['has_certificate']??val("SELECT 1 FROM seller_documents
            WHERE request_id=? AND purpose='cr' AND LENGTH(contents)>0",[$request['id']]));
}

function seller_request_documents(int $id,?string $certificate,?string $licence): void
{
    garden_require($certificate!==null && $certificate!=='',
        L('أرفق شهادة السجل التجاري.', 'Upload your commercial registration certificate.'));
    foreach (['cr'=>$certificate,'licence'=>$licence] as $purpose=>$bytes) {
        if ($bytes===null) continue;
        [$ext,$clean]=seller_document($bytes);
        $st=db()->prepare('INSERT INTO seller_documents (request_id,purpose,extension,contents) VALUES (?,?,?,?)');
        $st->bindValue(1,$id,PDO::PARAM_INT);
        $st->bindValue(2,$purpose);
        $st->bindValue(3,$ext);
        $st->bindValue(4,$clean,PDO::PARAM_LOB);
        $st->execute();
    }
}

function h_seller_document(): void
{
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    header('X-Robots-Tag: noindex, nofollow');
    header('Referrer-Policy: no-referrer');
    require_admin();
    $purpose=qs('purpose');
    if (!in_array($purpose,['cr','licence'],true) || is_post()) { not_found(); return; }
    $row=one("SELECT d.extension,d.contents FROM seller_documents d JOIN verif_requests v ON v.id=d.request_id
        WHERE v.status='open' AND v.kind IN ('shop','seller') AND v.id=? AND d.purpose=?",[(int)qs('id'),$purpose]);
    if (!$row || !in_array($row['extension'],['pdf','jpg'],true)) { not_found(); return; }
    $name=$purpose==='cr'?'commercial-registration':'licence';
    header("Content-Security-Policy: default-src 'none'; sandbox");
    header('Content-Type: '.($row['extension']==='pdf'?'application/pdf':'image/jpeg'));
    header('Content-Disposition: attachment; filename="'.$name.'.'.$row['extension'].'"');
    header('Content-Length: '.strlen($row['contents']));
    echo $row['contents'];
}

function seller_missing_message(): string
{
    return L('أضف رقم السجل التجاري وشهادته لإكمال هذا الطلب.',
        'Add your commercial registration number and certificate to complete this application.');
}
