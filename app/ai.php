<?php
declare(strict_types=1);

/**
 * "Ask AI" helper (spec #10-12, #36, #42). Works when the settings file has 'ai_key' (Anthropic API key);
 * until then every AI button shows a friendly "not connected yet" message. 'ai_mock' => true gives fixed answers for tests.
 * Safety rules are enforced twice: in the instructions sent to the model, and by scrub_doses() on whatever comes back.
 */
function ai_enabled(): bool { return (bool)cfg('ai_mock') || (string)cfg('ai_key', '') !== ''; }

const AI_CHAT_DAILY_DEFAULT = 20;
const AI_TOOLS_DAILY_DEFAULT = 5;

function ai_privileged(array $user): bool
{
    return !empty($user['is_admin']) || is_expert($user) || !empty($user['champion']);
}

/** A saved monthly cap must not become a daily cap. Preserve an explicit
 * shutdown until an admin sets the new daily allowance. Read fresh on save. */
function ai_daily_tool_limit(): int
{
    $limits=array_column(all("SELECT k,v FROM settings WHERE k IN ('ai_limit_tools_daily','ai_limit_member')"),'v','k');
    if (isset($limits['ai_limit_tools_daily'])) return max(0,(int)$limits['ai_limit_tools_daily']);
    if (isset($limits['ai_limit_member']) && (int)$limits['ai_limit_member']<=0) return 0;
    return AI_TOOLS_DAILY_DEFAULT;
}

function ai_limit_for(?array $u): int
{
    if (!$u) return (int)setting('ai_limit_visitor', '1');
    return ai_privileged($u) ? 100000 : ai_daily_tool_limit();
}
function ai_key_for(?array $u): string { return $u ? 'u' . $u['id'] : 'ip' . substr(hash('sha256', client_ip() . (string)cfg('install_key', 'x')), 0, 16); }

// bootstrap sets Asia/Muscat. A member shares these counts across gardens.
function ai_tools_used_today(array $user): int
{
    return (int)val("SELECT COUNT(*) FROM ai_log WHERE user_id=? AND kind<>'garden_chat' AND ts>=?",
        [$user['id'],strtotime('today')]);
}
function ai_allowed(?array $u): bool
{
    $used=$u ? ai_tools_used_today($u) : throttle_count('ai:' . ai_key_for(null), 86400 * 31);
    return $used < ai_limit_for($u);
}
// Serialize the final check across tools, sessions and gardens. No lock
// is held while waiting for an AI response.
function ai_lock_owner(array $user): ?array
{
    garden_require(db()->inTransaction());
    $lock=db_driver()==='mysql'?' FOR UPDATE':'';
    return one('SELECT id,is_admin,expert_level,champion FROM users WHERE id=? AND banned=0'.$lock,[$user['id']]);
}

function ai_record_tool(?array $user,string $kind): bool
{
    if (!$user) {
        throttle_hit('ai:' . ai_key_for(null));
        return true;
    }
    $saved=false;
    garden_tx(function() use ($user,$kind,&$saved) {
        $owner=ai_lock_owner($user);
        if (!$owner || !ai_allowed($owner)) return;
        ai_log_use($owner,$kind);
        $saved=true;
    });
    return $saved;
}

function ai_log_use(array $owner,string $kind): void
{
    q('INSERT INTO ai_log (user_id,kind,ts) VALUES (?,?,?)',[$owner['id'],$kind,now()]);
}

// Setting the tool allowance to zero switches off all AI for regular members.
function ai_chat_status(array $user): array
{
    $privileged=ai_privileged($user);
    $tool_limit=ai_limit_for($user);
    $limit=$privileged ? $tool_limit : ($tool_limit===0 ? 0 :
        max(0,(int)(val("SELECT v FROM settings WHERE k='ai_limit_chat_daily'") ?? AI_CHAT_DAILY_DEFAULT)));
    $used=(int)val("SELECT COUNT(*) FROM ai_log WHERE user_id=? AND kind='garden_chat' AND ts>=?",
        [$user['id'],strtotime('today')]);
    $remaining=max(0,$limit-$used);
    $map_remaining=max(0,$tool_limit-ai_tools_used_today($user));
    $message=$remaining ? '' : t($tool_limit===0 ? 'ai_disabled' : ($limit===0 ? 'ai_chat_disabled' : 'ai_chat_limit'));
    $map_message=$map_remaining ? '' : t($tool_limit===0 ? 'ai_disabled' : 'ai_limit');
    return compact('limit','remaining','privileged','message','tool_limit','map_remaining','map_message');
}

function ai_chat_check(array $user,string $kind): void
{
    garden_require(in_array($kind,['garden_chat','farm_map'],true));
    $status=ai_chat_status($user);
    $message=$status[$kind==='farm_map'?'map_message':'message'];
    garden_require($message==='',$message);
}

/** Chat and map replies are counted inside the transaction that saves the turn. */
function ai_chat_record(array $user,string $kind): void
{
    $owner=ai_lock_owner($user);
    garden_require($owner!==null,t('err_403'));
    ai_chat_check($owner,$kind);
    ai_log_use($owner,$kind);
}

/** Remove anything that looks like a pesticide/chemical dose or mixing rate. */
function scrub_doses(string $s): string
{
    $note = L('[اسأل خبيراً موثقاً أو اتبع الملصق]', '[ask a verified expert or follow the label]');
    $units = '(?:ml|mL|ML|cc|g|gm|gr|kg|mg|l|L|ltr|litres?|liters?|grams?|kilograms?|millilit(?:er|re)s?|teaspoons?|tablespoons?|tsp|tbsp|ppm|مل|ملل|سم3|جم|غم|غرام|جرام|كجم|كغ|لتر|ل|جزء|मिलीलीटर|मिली|मि\.?ली\.?|ग्राम|लीटर|मिग्रा|ملی لیٹر|ملی گرام|گرام|لیٹر|মিলিলিটার|মিলি|গ্রাম|লিটার|মিগ্রা)';
    $s = preg_replace('/\d+(?:[.,٫]\d+)?\s*(?:-|–|إلى|to)?\s*(?:\d+(?:[.,٫]\d+)?)?\s*' . $units . '\s*(?:\/|per|for each|প্রতি|প্রতি লিটার|प्रति|فی|لكل|في كل|\\\\)\s*[^\s,.;،]{0,14}/u', $note, $s) ?? $s;
    $s = preg_replace('/[٠-٩]+\s*' . $units . '\s*(?:\/|لكل|في كل)\s*[^\s,.;،]{0,14}/u', $note, $s) ?? $s;
    return $s;
}

function ai_system_prompt(string $kind): string
{
    $l = language_name();
    $base = "You are Bidar's farming helper for growers and home gardeners in Oman (hot, dry, saline soils and water). Reply in $l, in plain simple words, short. "
        . "Always say you are an AI suggestion. Say clearly when you are unsure and ask for a clearer photo or more details. "
        . "NEVER give pesticide, fungicide, insecticide or other chemical doses, mixing rates or spray schedules; do not name a product dose. If chemicals might be needed say only the TYPE of treatment and tell the person to ask a verified expert or a licensed shop and to follow the product label. "
        . "Prefer natural, biological and cultural measures first. Never give fertiliser amounts; explain what the result means and refer to a verified expert. "
        . "Never name Oman's agriculture ministry in public replies or claim that a public body or university endorses or partners with Bidar. Do not discuss politics or disputes. Stay on farming.";
    if ($kind === 'heal') $base .= " The user sends photos of a sick plant. Answer ONLY as compact JSON with keys: diagnosis (short name), library_hint (English slug from: red-palm-weevil, dubas-bug, lime-witches-broom, mango-malformation, powdery-mildew, date-mite, citrus-leafminer, fruit-fly, whitefly, salinity-stress, iron-chlorosis, root-rot or empty), confidence (low, medium or high), second (second possibility or empty), explanation (2-4 short sentences), treatment_types (array from: natural, biological, cultural, chemical).";
    if ($kind === 'lab') $base .= ' The user sends a soil or water lab report. Explain salinity, pH and nutrients in plain words: what is high, what is low, why it matters for trees in Oman. No amounts of fertiliser.';
    return $base;
}

/** One call. $images are absolute JPEG/PNG paths. Returns ['ok'=>bool,'text'=>string,'error'=>string]. */
function ai_call(string $kind, string $prompt, array $images = []): array
{
    if (cfg('ai_mock')) {
        if ($kind === 'heal') return ['ok' => true, 'text' => json_encode(['diagnosis' => 'Possible Dubas bug', 'library_hint' => 'dubas-bug', 'confidence' => 'medium', 'second' => 'Date mite', 'explanation' => 'Sticky honeydew and sooty leaves suggest sap-sucking insects. Apply 5 ml per litre of X weekly.', 'treatment_types' => ['natural', 'biological', 'chemical']]), 'error' => ''];
        return ['ok' => true, 'text' => 'This is an AI suggestion. Test answer: spray 10 ml/litre every week.', 'error' => ''];
    }
    $key = (string)cfg('ai_key', '');
    if ($key === '') return ['ok' => false, 'text' => '', 'error' => 'not_connected'];
    $content = [];
    foreach (array_slice($images, 0, 4) as $img) {
        $data = @file_get_contents($img);
        if ($data === false) continue;
        $content[] = ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => (str_ends_with(strtolower($img), '.png') ? 'image/png' : 'image/jpeg'), 'data' => base64_encode($data)]];
    }
    $content[] = ['type' => 'text', 'text' => $prompt];
    $body = json_encode(['model' => (string)cfg('ai_model', 'claude-haiku-5-5'), 'max_tokens' => 700, 'system' => ai_system_prompt($kind), 'messages' => [['role' => 'user', 'content' => $content]]]);
    $ch = curl_init('https://api.anthropic.com/v1/messages');
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 45,
        CURLOPT_HTTPHEADER => ['content-type: application/json', 'x-api-key: ' . $key, 'anthropic-version: 2023-06-01']]);
    $r = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    if ($r === false || $code !== 200) return ['ok' => false, 'text' => '', 'error' => 'failed'];
    $j = json_decode((string)$r, true);
    $text = '';
    foreach (($j['content'] ?? []) as $blk) if (($blk['type'] ?? '') === 'text') $text .= $blk['text'];
    return $text === '' ? ['ok' => false, 'text' => '', 'error' => 'failed'] : ['ok' => true, 'text' => $text, 'error' => ''];
}

/** Wrapper that applies limits, records the use, scrubs doses. */
function ai_run(?array $u, string $kind, string $prompt, array $images = []): array
{
    if (!ai_enabled()) return ['ok' => false, 'text' => '', 'error' => 'not_connected'];
    if (!ai_allowed($u)) return ['ok' => false, 'text' => '', 'error' => 'limit'];
    $r = ai_call($kind, $prompt, $images);
    if ($r['ok']) {
        if (!ai_record_tool($u,$kind)) return ['ok'=>false,'text'=>'','error'=>'limit'];
        $r['text'] = scrub_doses($r['text']);
    }
    return $r;
}

function ai_error_text(string $err): string
{
    if ($err==='limit') {
        $user=current_user();
        if (ai_limit_for($user)<=0) return t('ai_disabled');
        return t($user?'ai_limit':'ai_guest_limit');
    }
    return t($err==='not_connected'?'ai_not_connected':'ai_failed');
}

/** Decode the JSON answer of the 'heal' kind safely. */
function ai_parse_heal(string $text): array
{
    if (preg_match('/\{.*\}/su', $text, $m)) { $j = json_decode($m[0], true); if (is_array($j)) {
        return ['diagnosis' => scrub_doses((string)($j['diagnosis'] ?? '')), 'library_hint' => preg_replace('/[^a-z-]/', '', (string)($j['library_hint'] ?? '')),
            'confidence' => in_array($j['confidence'] ?? '', ['low', 'medium', 'high'], true) ? $j['confidence'] : 'low', 'second' => scrub_doses((string)($j['second'] ?? '')),
            'explanation' => scrub_doses((string)($j['explanation'] ?? '')), 'treatment_types' => array_values(array_intersect((array)($j['treatment_types'] ?? []), ['natural', 'biological', 'cultural', 'chemical']))];
    } }
    return ['diagnosis' => '', 'library_hint' => '', 'confidence' => 'low', 'second' => '', 'explanation' => scrub_doses($text), 'treatment_types' => []];
}
