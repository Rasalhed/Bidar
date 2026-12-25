<?php /** Listing: photo, price, place, seller, one contact button. */ $id = (int)$r['id']; $chem = $r['category'] === 'chem'; ?>
<div class="split"><div class="stack">
<div class="lhero"><?php if ($ph): ?><a href="<?= e(photo_url($ph[0]['path'])) ?>" target="_blank" rel="noopener"><img src="<?= e(photo_url($ph[0]['path'])) ?>" alt="<?= e($r['title']) ?>"></a><?php else: ?><?= no_photo() ?><?php endif; ?></div>
<?php if (count($ph) > 1): ?><div class="gallery"><?php foreach (array_slice($ph, 1) as $p): ?><a href="<?= e(photo_url($p['path'])) ?>" target="_blank" rel="noopener" aria-label="<?= e(L('افتح الصورة', 'Open photo')) ?>"><img src="<?= e(photo_url($p['path'])) ?>" alt="" loading="lazy"></a><?php endforeach; ?></div><?php endif; ?>
<div class="group"><?php if (in_array($r['status'], ['sold', 'pending'], true)): ?><span class="badge warn"><?= e(t('st_' . $r['status'])) ?></span><?php endif; ?><h1 dir="auto"><?= e($r['title']) ?></h1><p class="price big"><?= price_text($r) ?></p><p class="muted"><?= icon('pin') ?> <span class="sr"><?= e(L('متوفر في','Available in')) ?></span> <?= e(implode(' · ', array_filter([market_area_label($r), $r['pickup'] ? implode('، ', array_filter(array_map(fn($k) => isset(pickups()[$k]) ? L(...pickups()[$k]) : '', explode(',', $r['pickup'])))) : '', ago((int)$r['created_at'])]))) ?></p></div>
<div class="prose" dir="auto"><?= nl2p($r['description']) ?></div>
<?php if ($chem): ?><div class="notice"><strong><?= e(t('f_ministry_reg')) ?>:</strong> <span dir="ltr"><?= e($r['ministry_reg']) ?></span><br><?= e(t('chem_label_note')) ?></div><?php endif; ?>
</div>
<aside class="stack">
<div class="card who"><span class="av"><?= e(initial($seller)) ?></span><div><b><?= e($seller) ?></b><?php if ($r['seller_verified']): ?><span class="badge ok"><?= icon('shield') ?><?= e(L('بائع موثّق', 'Verified seller')) ?></span><?php elseif (is_expert($r)): ?><span class="badge ok"><?= icon('shield') ?><?= e(expert_level_name($r['expert_level'])) ?></span><?php else: ?><small><?= e(L('لم يوثّق بيدار هذا البائع', 'Not verified by Bidar')) ?></small><?php endif; ?></div></div>
<div class="contact">
<?php if ($me && $own): ?><a class="btn" href="<?= e(url('/my-listings')) ?>"><?= e(L('إدارة إعلاني', 'Manage my listing')) ?></a>
<?php elseif ($me && $r['status'] === 'active' && $r['phone'] === ''): ?><p class="muted"><?= e(L('لم يضف البائع رقم هاتف.', 'The seller hasn’t added a phone number.')) ?></p>
<?php elseif ($me && $r['status'] === 'active' && $tap): ?><a class="btn" href="<?= e('https://wa.me/' . $r['phone'] . '?text=' . rawurlencode(sprintf(t('wa_text'), $r['title'], (string)cfg('base_url', '') . url('/market/' . $id)))) ?>" target="_blank" rel="noopener"><?= icon('chat') ?><?= e(L('واتساب', 'WhatsApp')) ?></a><a class="btn ghost" href="tel:+<?= e($r['phone']) ?>"><?= e(L('اتصل', 'Call')) ?></a>
<?php elseif ($me && $r['status'] === 'active'): ?><a class="btn" href="<?= e(url('/market/' . $id . '?tap=1')) ?>"><?= icon('chat') ?><?= e(L('تواصل مع البائع', 'Contact the seller')) ?></a>
<?php elseif ($me): ?><span class="muted"><?= e(t('st_sold')) ?></span>
<?php else: ?><a class="btn" href="<?= e(url('/login?next=' . rawurlencode('/market/' . $id))) ?>"><?= e(t('login_to_contact')) ?></a><?php endif; ?></div>
<?php if ($me && !$own && $r['status'] === 'active' && !$chem): ?><p class="small"><a href="<?= e(url('/orders/new/' . $id)) ?>"><?= e(L('أو سجّل طلباً عبر بيدار', 'Or record an order through Bidar')) ?></a> — <?= e(L('يؤكده الطرفان، دون أي دفع عبر بيدار.', 'both sides confirm it; no payment goes through Bidar.')) ?></p><?php endif; ?>
<p class="muted small"><?= e(t('market_notice')) ?></p><p><?= report_link('l', $id) ?></p></aside></div>
