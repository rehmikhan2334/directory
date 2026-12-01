<?php
// Manage Listing steps (shared by account/listing.php and account/photos.php).
// Requires $p (member profile row) and $me.
$__lid = (int)$me['id'];
$steps = [
    'basic'      => ['Practice details', 'fa-solid fa-house-medical', 'Your practice name, contact person and how patients can reach you.'],
    'location'   => ['Location', 'fa-solid fa-location-dot', 'Your address and the pin patients see on the map.'],
    'categories' => ['Categories', 'fa-solid fa-layer-group', 'What kind of provider you are and the services you offer.'],
    'care'       => ['Conditions', 'fa-solid fa-notes-medical', 'The conditions you treat and your availability.'],
    'photo'      => ['Photos', 'fa-solid fa-image', 'Your logo and the cover image at the top of your listing.'],
    'about'      => ['About', 'fa-solid fa-align-left', 'Describe your practice and your experience.'],
    'hours'      => ['Hours', 'fa-regular fa-clock', 'Opening hours and your online booking link.'],
    'social'     => ['Social media', 'fa-solid fa-share-nodes', 'Links to your social media profiles.'],
    'gallery'    => ['Gallery', 'fa-solid fa-images', 'Photos of your space and team.'],
];
$stepDone = [
    'basic'      => !empty($p['company']) && !empty($p['phone']),
    'location'   => !empty($p['city_id']) && ($p['lat'] ?? null) !== null,
    'categories' => (bool)db_val("SELECT COUNT(*) FROM member_categories WHERE user_id = ?", [$__lid]),
    'care'       => (bool)db_val("SELECT COUNT(*) FROM member_treatments WHERE user_id = ?", [$__lid]),
    'photo'      => !empty($p['logo']),
    'about'      => rich_text_length($p['about'] ?? '') >= 100,
    'hours'      => !empty($p['hours']),
    'social'     => (bool)array_filter([$p['facebook'] ?? '', $p['instagram'] ?? '', $p['linkedin'] ?? '', $p['twitter'] ?? '', $p['youtube'] ?? '', $p['tiktok'] ?? '']),
    'gallery'    => (bool)db_val("SELECT COUNT(*) FROM member_photos WHERE user_id = ?", [$__lid]),
];

// Steps locked by the member's plan (excluded from progress)
$stepLocked = ['social' => !plan_allows($myPlan ?? null, 'social')];
foreach ($stepLocked as $__k => $__l) if ($__l) unset($stepDone[$__k]);

function listing_stepper(array $steps, string $current): void
{
    global $stepDone, $stepLocked, $p;
    $total = count($steps) - count(array_filter($stepLocked));
    $done = count(array_filter($stepDone));
    $pct = (int)round($done / max(1, $total) * 100);
    echo '<div class="wiz-top"><div class="wiz-progress"><div><b>' . $pct . '%</b> complete <span class="muted">· ' . $done . ' of ' . $total . ' steps</span></div>';
    if (!empty($p['slug'])) echo '<a class="ka-more" href="' . url('profile.php?slug=' . urlencode($p['slug'])) . '" target="_blank">Preview listing <i class="fa-solid fa-arrow-up-right-from-square"></i></a>';
    echo '</div><div class="wiz-bar"><span style="width:' . $pct . '%"></span></div></div>';
    echo '<nav class="wiz-steps" aria-label="Listing steps">';
    $i = 0;
    foreach ($steps as $k => [$label, $icon]) {
        $i++;
        $href = $k === 'gallery' ? url('account/photos.php') : url('account/listing.php?section=' . $k);
        $locked = !empty($stepLocked[$k]);
        $cls = ($k === $current ? ' current' : '') . (!empty($stepDone[$k]) ? ' done' : '') . ($locked ? ' locked' : '');
        echo '<a class="wiz-step' . $cls . '" href="' . $href . '"' . ($k === $current ? ' aria-current="step"' : '') . '>'
           . '<span class="ws-dot">' . ($locked ? '<i class="fa-solid fa-lock"></i>' : (!empty($stepDone[$k]) && $k !== $current ? '<i class="fa-solid fa-check"></i>' : $i)) . '</span>'
           . '<span class="ws-label">' . e($label) . '</span></a>';
    }
    echo '</nav>';
    echo '<script>(function(){var c=document.querySelector(".wiz-step.current");if(c&&c.parentNode.scrollWidth>c.parentNode.clientWidth)c.parentNode.scrollLeft=c.offsetLeft-40;})();</script>';
}
