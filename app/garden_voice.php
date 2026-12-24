<?php
declare(strict_types=1);

function chat_audio_type(string $path): array
{
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($path);
    return match($mime) {
        'audio/webm','video/webm'=>['audio/webm','webm'],
        'audio/mp4','video/mp4','audio/x-m4a'=>['audio/mp4','mp4'],
        'audio/ogg','application/ogg'=>['audio/ogg','ogg'],
        'audio/mpeg'=>['audio/mpeg','mp3'],
        'audio/x-wav','audio/wav'=>['audio/wav','wav'],
        default=>throw new DomainException(L('اختر تسجيلاً صوتياً مدعوماً.','Choose a supported audio recording.')),
    };
}

function chat_transcribe(string $tmp): string
{
    [$mime,$ext]=chat_audio_type($tmp);
    if (cfg('ai_mock')) return L('كيف أعتني بالنخيل؟','How do I care for my date palms?');
    $key=\Bidar\Garden\key();
    garden_require($key!=='' && strpbrk($key,"\r\n")===false && function_exists('curl_init'),ai_error_text('not_connected'));
    $ch=curl_init('https://api.openai.com/v1/audio/transcriptions');
    garden_require((bool)$ch,ai_error_text('failed'));
    curl_setopt_array($ch,[
        CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>[
            'file'=>new CURLFile($tmp,$mime,'question.'.$ext),
            'model'=>cfg('openai_transcription_model','gpt-transcribe'),
        ],
        CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$key],CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>45,
    ]);
    $raw=curl_exec($ch);
    $data=$raw && curl_getinfo($ch,CURLINFO_HTTP_CODE)===200 ? json_decode($raw,true) : null;
    $text=is_string($data['text']??null)?trim($data['text']):'';
    garden_require($text!=='' && mb_strlen($text)<=1800,
        L('تعذّر تحويل التسجيل إلى نص. جرّب رسالة أقصر أو اكتب سؤالك.','Could not transcribe this recording. Try a shorter clip or type your question.'));
    return $text;
}

// The transcript goes only to the editable composer. No audio is copied to uploads or chat history.
function chat_voice(array $user): never
{
    header('Content-Type: application/json');
    try {
        garden_require(post('consent')==='1',L('وافق على مشاركة التسجيل أولاً.','Confirm sharing the recording first.'));
        garden_require(ai_allowed($user),ai_error_text('limit'));
        $file=$_FILES['voice']??[];
        garden_require(($file['error']??null)===UPLOAD_ERR_OK && is_string($tmp=$file['tmp_name']??null)
            && is_uploaded_file($tmp) && filesize($tmp)>0 && filesize($tmp)<=4000000,
            L('اختر تسجيلاً أصغر من 4 ميغابايت.','Choose a recording up to 4 MB.'));
        $limit='chatVoice:'.$user['id'];
        garden_require(throttle_count($limit,300)<5 && throttle_count($limit,86400)<20,
            L('بلغت حد التسجيلات. اكتب سؤالك أو حاول لاحقاً.','Voice limit reached. Type a question or try later.'));
        throttle_hit($limit);
        echo garden_json(['text'=>chat_transcribe($tmp)]);
    } catch(DomainException $e) {
        http_response_code(422);
        echo garden_json(['error'=>$e->getMessage()]);
    }
    exit;
}
