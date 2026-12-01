<?php
// Brand & design system reference (logo downloads, colours, type, components)
require 'includes/init.php';
$pageTitle = 'Brand & Design System';
$noindex = true;
require 'includes/header.php';
$colors = [
    ['Lagoon', '#0E5C63', 'Primary — headings, links, icons, footer'],
    ['Deep Lagoon', '#0A3F44', 'Primary dark — hover states, needle'],
    ['Ember', '#F26B3A', 'Accent — primary buttons, highlights'],
    ['Ink', '#14213D', 'Text & dark sections'],
    ['Seafoam', '#7FD3CC', 'Accent on dark backgrounds'],
    ['Mist', '#E6F2F1', 'Soft backgrounds, chips'],
    ['Sand', '#FAF8F6', 'Page background'],
    ['Slate', '#5B6B7A', 'Secondary text'],
];
$files = ['ketamineadvisor-logo.svg' => 'Logo — light background (SVG)', 'ketamineadvisor-logo.png' => 'Logo — light background (PNG)',
          'ketamineadvisor-logo-dark.svg' => 'Logo — dark background (SVG)', 'ketamineadvisor-logo-dark.png' => 'Logo — dark background (PNG)',
          'ketamineadvisor-mark.svg' => 'Icon only (SVG)', 'ketamineadvisor-mark-512.png' => 'Icon only (PNG 512)',
          'ketamineadvisor-mark-white.svg' => 'Icon — on colour (SVG)', 'favicon.svg' => 'Favicon (SVG)', 'favicon-32.png' => 'Favicon (PNG 32)',
          'apple-touch-icon.png' => 'App icon (PNG 180)', 'icon-512.png' => 'App icon (PNG 512)'];
?>
<section class="page-head">
  <div class="container">
    <div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / Brand</div>
    <h1>Ketamine Advisor brand &amp; design system</h1>
    <p>The building blocks used across the platform. Change colours and logo any time in Admin › Settings › Branding.</p>
  </div>
</section>
<div class="container section ds">
  <h2 class="reveal">Logo</h2>
  <p class="muted">The mark is an open ring — a "C" for care — with a compass needle pointing out through the opening: guidance that leads somewhere. The ember half points toward care; the deep half anchors it.</p>
  <div class="ds-logos reveal">
    <div style="background:#fff"><img src="<?= url('assets/brand/ketamineadvisor-logo.svg') ?>" alt="Ketamine Advisor logo"></div>
    <div style="background:#14213D"><img src="<?= url('assets/brand/ketamineadvisor-logo-dark.svg') ?>" alt="Ketamine Advisor logo on dark"></div>
    <div style="background:#E6F2F1"><img src="<?= url('assets/brand/ketamineadvisor-mark.svg') ?>" alt="" style="width:96px !important;height:96px !important"></div>
    <div style="background:#0E5C63"><img src="<?= url('assets/brand/ketamineadvisor-mark-white.svg') ?>" alt="" style="width:96px !important;height:96px !important"></div>
  </div>
  <div class="ds-dl reveal"><?php foreach ($files as $f => $l): ?><a href="<?= url('assets/brand/' . $f) ?>" download><i class="fa-solid fa-download"></i> <?= e($l) ?></a><?php endforeach; ?></div>
  <p class="small muted">Clear space: keep at least the needle's width around the logo. Minimum size: 24px for the icon, 120px wide for the full logo. Don't recolour the needle or rotate the mark.</p>

  <h2 class="reveal" style="margin-top:48px">Colour</h2>
  <div class="ds-colors">
    <?php foreach ($colors as [$n, $hex, $use]): ?>
      <div class="ds-color reveal"><span style="background:<?= $hex ?>"></span><b><?= $n ?></b><code><?= $hex ?></code><small class="muted"><?= $use ?></small></div>
    <?php endforeach; ?>
  </div>
  <div class="ds-gradients reveal"><span class="g1">Lagoon → Ink</span><span class="g2">Mist glow</span><span class="g3">Ember accent</span></div>

  <h2 class="reveal" style="margin-top:48px">Typography</h2>
  <div class="ds-type reveal">
    <div><small class="muted">Headings — Plus Jakarta Sans 700/800</small><h1 style="margin:6px 0">Find trusted care</h1><h2 style="margin:6px 0">Section heading</h2><h3 style="margin:6px 0">Card heading</h3></div>
    <div><small class="muted">Body — Open Sans 400/600 · 16px / 1.65</small><p>Compare clinics, clinicians and therapists by location, conditions treated, telehealth and insurance options.</p><span class="eyebrow">Eyebrow label</span></div>
  </div>

  <h2 class="reveal" style="margin-top:48px">Buttons &amp; components</h2>
  <div class="ds-row reveal">
    <a class="btn" href="#">Primary action</a> <a class="btn btn-light" href="#">Secondary</a> <a class="btn btn-teal" href="#">Teal</a>
    <span class="pill"><i class="fa-solid fa-circle-check"></i> Verified</span> <span class="pill pill-accent">Featured</span> <span class="badge-demo">Demo</span>
    <span class="chip">Telehealth <i class="fa-solid fa-xmark"></i></span>
  </div>
  <div class="grid grid-3 reveal-stagger" style="margin-top:24px">
    <div class="card"><div class="stat-icon"><i class="fa-solid fa-magnifying-glass"></i></div><h3 style="margin-top:12px">Card</h3><p class="muted">Soft border, 16px radius, lift on hover.</p></div>
    <div class="card"><div class="stat-icon"><i class="fa-solid fa-shield-halved"></i></div><h3 style="margin-top:12px">Icons</h3><p class="muted">Font Awesome 6, duotone feel via soft tinted tiles.</p></div>
    <div class="card"><div class="stat-icon"><i class="fa-solid fa-wave-square"></i></div><h3 style="margin-top:12px">Motion</h3><p class="muted">Reveal on scroll, 600ms ease-out. Disabled for reduced-motion users.</p></div>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
