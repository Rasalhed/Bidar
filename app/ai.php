<?php
declare(strict_types=1);

/**
 * "Ask AI" helper (spec #10-12, #36, #42). Works when the settings file has 'ai_key' (Anthropic API key);
 * until then every AI button shows a friendly "not connected yet" message. 'ai_mock' => true gives fixed answers for tests.
 * Safety rules are enforced twice: in the instructions sent to the model, and by scrub_doses() on whatever comes back.
 */
function ai_enabled(): bool { return (bool)cfg('ai_mock') || (string)cfg('ai_key', '') !== ''; }

const AI_CHAT_DAILY_DEFAULT = 20;

function ai_privileged(array $user): bool
{
    return !empty($user['is_admin']) || !empty($user['expert_level']) || !empty($user['champion']);
}

/** The monthly allowance covers every tool except text advice. */
function ai_limit_for(?array $u): int
{
    if (!$u) return (int)setting('ai_limit_visitor', '1');
    if (ai_privileged($u)) return 100000;
    // Read again at save time in case the admin changed the limit during a reply.
    return max(0,(int)(val("SELECT v FROM settings WHERE k='ai_limit_member'") ?? 5));
}
function ai_key_for(?array $u): string { return $u ? 'u' . $u['id'] : 'ip' . substr(hash('sha256', client_ip() . (string)cfg('install_key', 'x')), 0, 16); }

function ai_used_this_month(?array $u): int
{
    $since = (int)strtotime(date('Y-m-01 00:00:00'));
    if ($u) return (int)val("SELECT COUNT(*) FROM ai_log WHERE user_id = ? AND kind <> 'garden_chat' AND ts >= ?", [$u['id'], $since]);
    return throttle_count('ai:' . ai_key_for(null), 86400 * 31);
}
function ai_allowed(?array $u): bool { return ai_used_this_month($u) < ai_limit_for($u); }
function ai_record(?array $u, string $kind): void
{
    if ($u) q('INSERT INTO ai_log (user_id, kind, ts) VALUES (?,?,?)', [$u['id'], $kind, now()]);
    else throttle_hit('ai:' . ai_key_for(null));
}

// bootstrap sets Asia/Muscat. All gardens draw on their owner's allowances.
// An explicit zero monthly allowance is still the member-wide AI switch.
function ai_chat_status(array $user): array
{
    $privileged=ai_privileged($user);
    $monthly=ai_limit_for($user);
    $limit=$privileged ? $monthly : ($monthly===0 ? 0 :
        max(0,(int)(val("SELECT v FROM settings WHERE k='ai_limit_chat_daily'") ?? AI_CHAT_DAILY_DEFAULT)));
    $used=(int)val("SELECT COUNT(*) FROM ai_log WHERE user_id=? AND kind='garden_chat' AND ts>=?",
        [$user['id'],strtotime('today')]);
    $remaining=max(0,$limit-$used);
    $map_remaining=max(0,$monthly-ai_used_this_month($user));
    $message=$remaining ? '' : t($monthly===0 ? 'ai_disabled' : ($limit===0 ? 'ai_chat_disabled' : 'ai_chat_limit'));
    $map_message=$map_remaining ? '' : t($monthly===0 ? 'ai_disabled' : 'ai_limit');
    return compact('limit','remaining','privileged','message','map_remaining','map_message');
}

function ai_chat_check(array $user,string $kind): void
{
    garden_require(in_array($kind,['garden_chat','farm_map'],true));
    $status=ai_chat_status($user);
    $message=$status[$kind==='farm_map'?'map_message':'message'];
    garden_require($message==='',$message);
}

/** Call inside the same transaction as the turn insert, after chat_lock_map().
 * The owner row serialises different sessions across gardens. No lock is
 * held while waiting for a provider. A rejected save rolls back both rows.
 */
function ai_chat_record(array $user,string $kind): void
{
    garden_require(db()->inTransaction());
    $lock=db_driver()==='mysql'?' FOR UPDATE':'';
    $owner=one('SELECT id,is_admin,expert_level,champion FROM users WHERE id=? AND banned=0'.$lock,[$user['id']]);
    garden_require($owner!==null,t('err_403'));
    ai_chat_check($owner,$kind);
    ai_record($owner,$kind);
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
        . "Do not discuss politics or disputes. Stay on farming.";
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
    if ($r['ok']) { ai_record($u, $kind); $r['text'] = scrub_doses($r['text']); }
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
