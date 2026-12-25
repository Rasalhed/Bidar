<?php
declare(strict_types=1);

// Account-level, independent of the selected garden. A new scope requires a
// new key. Old one-message consent fields never grant ongoing permission.
const CHAT_TERMS_KEY = 'openai_chat_terms_v1';

function chat_terms_enabled(int $account): bool
{
    return (int)pref($account,CHAT_TERMS_KEY)>0;
}

function chat_terms_choice(int $account,bool $accept): void
{
    set_pref($account,CHAT_TERMS_KEY,(string)($accept ? now() : -now()));
}

function chat_terms_accept_once(int $account): void
{
    if (post('chat_terms')!=='1') return;
    garden_tx(static function () use ($account) {
        $lock=db_driver()==='mysql' ? ' FOR UPDATE' : '';
        garden_require((bool)val("SELECT id FROM users WHERE id=?$lock",[$account]));
        // A stale composer must not restore permission after withdrawal.
        if (pref($account,CHAT_TERMS_KEY)==='') chat_terms_choice($account,true);
    });
}

function chat_terms_check(int $account): void
{
    garden_require(chat_terms_enabled($account),L('فعّل مشاركة محادثات الذكاء الاصطناعي هنا أو في حسابي أولاً.',
        'Enable AI chat sharing here or in My Account first.'));
}
