<?php
declare(strict_types=1);
require __DIR__ . '/inc/core.php';

try {
    $c = content_load();
} catch (Throwable $ex) {
    http_response_code(503);
    exit('Strona jest chwilowo niedostępna.');
}

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

$k   = $c['contact'];
$img = $c['images'];
$tel = tel_href($k['phone']);
$zl  = $k['zl_url'];
$reviews = (int)$k['reviews'];
$reviewsWord = plural_pl($reviews, 'opinia', 'opinie', 'opinii');
$ibanDigits = preg_replace('/\D/', '', $c['pricing']['iban']);
$colors3 = ['blue', 'green', 'red'];
$helpColors = ['blue', 'red', 'green'];
$methodIcons = [
    '<circle cx="12" cy="12" r="3"/><circle cx="12" cy="12" r="8"/>',
    '<path d="M3 12c3-6 6-6 9 0s6 6 9 0"/>',
    '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>',
    '<path d="M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6z"/>',
];
$officeIcons = [
    /* pinezka lokalizacji */
    '<path d="M12 21.25c-.4 0-7.25-5.9-7.25-11.25a7.25 7.25 0 0 1 14.5 0c0 5.35-6.85 11.25-7.25 11.25z"/><circle cx="12" cy="10" r="2.6"/>',
    /* metro: przód wagonu */
    '<rect x="5.5" y="3" width="13" height="14" rx="4"/><path d="M5.5 10.5h13"/><path d="M9.5 6h5"/><circle cx="9" cy="13.75" r=".9"/><circle cx="15" cy="13.75" r=".9"/><path d="M8.5 21l1.6-4M15.5 21l-1.6-4"/>',
    /* sesja online: kamera wideo */
    '<rect x="3" y="6.5" width="12.5" height="11" rx="3"/><path d="M15.5 10.5l4.6-2.7a.6.6 0 0 1 .9.5v7.4a.6.6 0 0 1-.9.5l-4.6-2.7z"/>',
];
$phoneSvg = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1z"/></svg>';

// unikalne kotwice dla pozycji list (menu podrzędne)
$ids = [];
$anchor = function (string $prefix, string $title) use (&$ids): string {
    $id = $prefix . '-' . slug($title);
    $base = $id; $i = 2;
    while (isset($ids[$id])) { $id = $base . '-' . $i++; }
    $ids[$id] = true;
    return $id;
};
$helpItems = array_map(fn($it) => $it + ['id' => $anchor('pomoc', $it['title'])], $c['help']['items']);
$priceGroups = array_map(fn($g) => $g + ['id' => $anchor('cennik', $g['title'])], $c['pricing']['groups']);
$contractItems = array_map(fn($it) => $it + ['id' => $anchor('kontrakt', $it['title'])], $c['contract']['items']);
// Wszystkie punkty jako zwykłe kafelki w dwóch kolumnach (przy nieparzystej liczbie prawa dostaje o jeden więcej)
$contractWide = null;
$half = intdiv(count($contractItems), 2);
$contractCols = [array_slice($contractItems, 0, $half), array_slice($contractItems, $half)];

$prices = [];
foreach ($c['pricing']['groups'] as $g) foreach ($g['items'] as $it) {
    if (preg_match('/\d+/', str_replace(' ', '', $it['price']), $m)) $prices[] = (int)$m[0];
}
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$base = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'psychoterapia-pajak.pl') . '/';
$abs = fn(string $p) => preg_match('~^https?://~', $p) ? $p : $base . ltrim($p, '/');

$ld = [
    '@context' => 'https://schema.org',
    '@type' => 'MedicalBusiness',
    'name' => $k['business'],
    'url' => $base,
    'image' => $abs($img['portrait']['src']),
    'telephone' => preg_replace('/^tel:/', '', $tel),
    'email' => $k['email'],
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => $k['street'], 'postalCode' => $k['postal'], 'addressLocality' => $k['city'], 'addressCountry' => 'PL'],
    'sameAs' => array_values(array_filter([$zl, $k['google_url'] ?? ''])),
];
$ld['hasMap'] = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($c['office']['map_query']);
if ($prices) $ld['priceRange'] = min($prices) . '–' . max($prices) . ' zł';
if ($reviews > 0) $ld['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => str_replace(',', '.', $k['rating']), 'reviewCount' => $reviews, 'bestRating' => 5];

/** Pas ze zdjęciem i cytatem. $mod: modyfikator koloru (forest, clover, poppy). Pusty cytat = brak pasa. */
$band = function (string $key, string $mod, string $grad, bool $fixed) use ($c, $img): string {
    $b = $c[$key] ?? []; $im = $img[$key] ?? null;
    if (trim($b['quote'] ?? '') === '' || !$im) return '';
    $src = $im['src']; $w = webp_of($src);
    $style = 'background-image: ' . $grad . ", url('" . e($src) . "');";
    if ($w) $style .= ' background-image: ' . $grad . ", image-set(url('" . e($w) . "') type('image/webp'), url('" . e($src) . "') type('image/jpeg'));";
    $btn = trim($b['button'] ?? '') !== '' ? '<a href="#umow-wizyte" class="btn btn--light">' . e($b['button']) . '</a>' : '';
    return '<section class="band band--' . $mod . ($fixed ? ' band--fixed' : '') . '" style="' . $style . '">'
         . '<div class="container narrow reveal"><p class="band__quote">' . t($b['quote']) . '</p>' . $btn . '</div></section>';
};
$pathIcons = ['seed', 'sprout', 'plant', 'tree'];
/** Godziny przyjęć: „Poniedziałek – wtorek” → numery dni (1 = pon … 7 = niedz.). */
$dayIdx = function (string $txt): array {
    $names = ['pon' => 1, 'wt' => 2, 'śr' => 3, 'sr' => 3, 'czw' => 4, 'pi' => 5, 'pt' => 5, 'sob' => 6, 'nie' => 7, 'nd' => 7];
    $find = function (string $w) use ($names) { $w = mb_strtolower(trim($w)); foreach ($names as $k => $v) if (str_starts_with($w, $k)) return $v; return 0; };
    $parts = preg_split('/\s*[–—-]\s*/u', $txt);
    $a = $find($parts[0] ?? ''); $b = isset($parts[1]) ? $find($parts[1]) : $a;
    if (!$a || !$b) return [];
    return $a <= $b ? range($a, $b) : array_merge(range($a, 7), range(1, $b));
};
$hours = array_values(array_filter($c['office']['hours'] ?? [], fn($h) => trim($h['days'] ?? '') !== '' && trim($h['from'] ?? '') !== '' && trim($h['to'] ?? '') !== ''));
$hoursJs = [];
$ldDays = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
$ldHours = [];
foreach ($hours as $h) {
    $ds = $dayIdx($h['days']);
    foreach ($ds as $d) $hoursJs[$d] = [trim($h['from']), trim($h['to'])];
    if ($ds) $ldHours[] = ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => array_map(fn($d) => $ldDays[$d], $ds), 'opens' => str_pad(trim($h['from']), 5, '0', STR_PAD_LEFT), 'closes' => str_pad(trim($h['to']), 5, '0', STR_PAD_LEFT)];
}
if ($ldHours) $ld['openingHoursSpecification'] = $ldHours;
if (trim($k['award_label'] ?? '') !== '') $ld['award'] = 'Laureat konkursu ' . $k['award_label'];
/** Rozmyte zdjęcie natury w tle sekcji (miejsce z panelu). */
$secbg = function (string $key) use ($img): string {
    $src = $img[$key]['src'] ?? ''; if ($src === '') return '';
    $w = webp_of($src);
    $st = "background-image: url('" . e($src) . "');";
    if ($w) $st .= " background-image: image-set(url('" . e($w) . "') type('image/webp'), url('" . e($src) . "') type('image/jpeg'));";
    return '<div class="sec-photo" aria-hidden="true"><div class="sec-photo__img" style="' . $st . '"></div></div>';
};
?><!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <script>/* animacje tylko z działającym JS; gdy main.js się nie wczyta w 3 s, treść pokazuje się bez animacji */
    document.documentElement.classList.add("js");
    setTimeout(function () { if (!window.ppReady) document.documentElement.classList.remove("js"); }, 3000);</script>
  <title><?= e($c['seo']['title']) ?></title>
  <meta name="description" content="<?= e($c['seo']['description']) ?>">
  <link rel="icon" href="img/favicon.svg" type="image/svg+xml">
  <link rel="icon" href="img/favicon-32.png" sizes="32x32" type="image/png">
  <link rel="apple-touch-icon" href="img/apple-touch-icon.png">
  <meta name="theme-color" content="#faf8f4">
  <link rel="canonical" href="<?= e($base) ?>">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="pl_PL">
  <meta property="og:title" content="<?= e($c['seo']['title']) ?>">
  <meta property="og:description" content="<?= e($c['seo']['description']) ?>">
  <meta property="og:image" content="<?= e($abs($img['portrait']['src'])) ?>">
  <link rel="preload" href="fonts/roboto-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="fonts/roboto-latin-ext-400-normal.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="css/fonts.css?v=1">
  <link rel="stylesheet" href="css/style.css?v=<?= (int)@filemtime(__DIR__ . '/css/style.css') ?>">
  <script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
</head>
<body>
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
  <defs>
    <symbol id="p-seed" viewBox="0 0 64 64"><path d="M8 50h48"/><path d="M14 56h36" opacity=".5"/><ellipse cx="32" cy="42" rx="9" ry="6.5"/><path d="M30 38c2-2 5-2 7 0" opacity=".6"/></symbol>
    <symbol id="p-sprout" viewBox="0 0 64 64"><path d="M8 50h48"/><path d="M14 56h36" opacity=".5"/><path d="M32 50V30"/><path d="M32 36c-2-8-9-12-16-11 1 8 8 12 16 11z"/><path d="M32 32c2-8 9-12 16-11-1 8-8 12-16 11z"/></symbol>
    <symbol id="p-plant" viewBox="0 0 64 64"><path d="M8 54h48"/><path d="M32 54V14"/><path d="M32 44c-3-7-10-10-17-8 2 7 9 10 17 8z"/><path d="M32 36c3-7 10-10 17-8-2 7-9 10-17 8z"/><path d="M32 26c-3-6-8-9-14-7 2 6 8 9 14 7z"/><path d="M32 18c2-5 6-8 11-7-1 5-6 8-11 7z"/></symbol>
    <symbol id="p-tree" viewBox="0 0 64 64"><path d="M6 58h52"/><path d="M32 58V36M32 44l-7-6M32 41l7-6"/><path d="M32 6c-8 0-14 6-14 12-5 2-8 7-7 12 1 6 7 9 13 8 2 3 5 4 8 4s6-1 8-4c6 1 12-2 13-8 1-5-2-10-7-12 0-6-6-12-14-12z"/></symbol>
  </defs>
</svg>

<a class="skip" href="#o-mnie">Przejdź do treści</a>

<!-- ============ NAGŁÓWEK ============ -->
<header class="header" id="top">
  <div class="container header__inner">
    <a href="#top" class="brand" aria-label="<?= e($k['name']) ?> – strona główna">
      <span class="brand__mark" aria-hidden="true">
        <svg viewBox="0 0 40 40"><path class="mark__lens" d="M20 10.2A11 11 0 0 1 20 29.8A11 11 0 0 1 20 10.2Z"/><circle class="mark__a" cx="15" cy="20" r="11" pathLength="100"/><circle class="mark__b" cx="25" cy="20" r="11" pathLength="100"/></svg>
      </span>
      <span class="brand__text">
        <span class="brand__name"><?= e($k['name']) ?></span>
        <span class="brand__role">psychoterapia</span>
      </span>
    </a>
    <?php if (trim($k['award_label'] ?? '') !== '' && trim($k['award_url'] ?? '') !== ''): ?>
    <a class="award" href="<?= e($k['award_url']) ?>" target="_blank" rel="noopener" title="Laureat konkursu <?= e($k['award_label']) ?> – zobacz wyróżnienie">
      <span class="award__medal" aria-hidden="true"><svg viewBox="0 0 24 24"><path class="award__ribbon" d="M8 2.5l2.4 6.2M16 2.5l-2.4 6.2"/><circle cx="12" cy="14.5" r="6.5"/><path class="award__star" d="M12 10.6l1.15 2.35 2.6.38-1.88 1.83.44 2.58L12 16.52l-2.31 1.22.44-2.58-1.88-1.83 2.6-.38z"/></svg></span>
      <span class="award__text"><small>Laureat</small><?= e($k['award_label']) ?></span>
    </a>
    <?php endif; ?>

    <nav class="nav" id="nav" aria-label="Menu główne">
      <div class="nav__item">
        <a href="#o-mnie" class="nav__top">O mnie</a>
        <button class="sub-toggle" type="button" aria-expanded="false" aria-controls="sub-omnie" aria-label="Pokaż podmenu: O mnie"></button>
        <ul class="sub" id="sub-omnie">
          <li><a href="#o-mnie">Wykształcenie i doświadczenie</a></li>
          <li><a href="#jak-pracuje">Jakie metody</a></li>
          <li><a href="#opinie">Opinie pacjentów</a></li>
        </ul>
      </div>
      <div class="nav__item">
        <a href="#zakres-pomocy" class="nav__top">Zakres pomocy</a>
        <button class="sub-toggle" type="button" aria-expanded="false" aria-controls="sub-pomoc" aria-label="Pokaż podmenu: Zakres pomocy"></button>
        <ul class="sub" id="sub-pomoc">
          <?php foreach ($helpItems as $it): ?><li><a href="#<?= e($it['id']) ?>"><?= e($it['title']) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div class="nav__item">
        <a href="#cennik" class="nav__top">Cennik</a>
        <button class="sub-toggle" type="button" aria-expanded="false" aria-controls="sub-cennik" aria-label="Pokaż podmenu: Cennik"></button>
        <ul class="sub" id="sub-cennik">
          <?php foreach ($priceGroups as $g): ?><li><a href="#<?= e($g['id']) ?>"><?= e($g['title']) ?></a></li>
          <?php endforeach; ?>
          <li><a href="#cennik-platnosc">Płatność i numer konta</a></li>
        </ul>
      </div>
      <div class="nav__item">
        <a href="#kontrakt" class="nav__top">Kontrakt</a>
        <button class="sub-toggle" type="button" aria-expanded="false" aria-controls="sub-kontrakt" aria-label="Pokaż podmenu: Kontrakt"></button>
        <ul class="sub" id="sub-kontrakt">
          <?php foreach ($contractItems as $it): ?><li><a href="#<?= e($it['id']) ?>"><?= e($it['title']) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <a href="#gabinet" class="nav__top">Gabinet</a>
      <a href="#umow-wizyte" class="btn btn--small btn--red">Umów wizytę</a>
    </nav>

    <button class="burger" id="burger" aria-label="Otwórz menu" aria-expanded="false" aria-controls="nav">
      <span></span><span></span><span></span>
    </button>
  </div>
  <div class="readbar" aria-hidden="true"><span id="readbar"></span></div>
  <!-- Pasek sekcji: widoczny na węższych ekranach (tablet, telefon), zawsze pod logo -->
  <nav class="secbar" aria-label="Sekcje strony">
    <div class="secbar__inner" id="secbar">
      <a href="#o-mnie">O mnie</a>
      <a href="#jak-pracuje">Jakie metody</a>
      <a href="#zakres-pomocy">Zakres pomocy</a>
      <?php if ($reviews > 0): ?><a href="#opinie">Opinie</a><?php endif; ?>
      <a href="#cennik">Cennik</a>
      <a href="#umow-wizyte" class="secbar__cta">Umów wizytę</a>
      <a href="#kontrakt">Kontrakt</a>
      <a href="#gabinet">Gabinet</a>
      <?php if (!empty($c['contactsec']['show'])): ?><a href="#kontakt">Kontakt</a><?php endif; ?>
    </div>
  </nav>
</header>

<main>

<!-- ============ HERO ============ -->
<section class="hero">
  <?php if (!empty($img['halo']['src'])): $haloW = webp_of($img['halo']['src']); ?><div class="hero__photo-bg" aria-hidden="true" style="background-image: url('<?= e($img['halo']['src']) ?>');<?php if ($haloW): ?> background-image: image-set(url('<?= e($haloW) ?>') type('image/webp'), url('<?= e($img['halo']['src']) ?>') type('image/jpeg'));<?php endif; ?>"></div><?php endif; ?>
  <div class="hero__bg" aria-hidden="true">
    <span class="blob blob--blue"></span>
    <span class="blob blob--green"></span>
    <span class="blob blob--red"></span>
  </div>

  <div class="container hero__inner">
    <div class="hero__photo reveal">
      <a class="avatar<?= !empty($img['portrait']['custom']) ? ' avatar--custom' : '' ?>" href="#o-mnie" aria-label="<?= e($k['name']) ?> – przejdź do sekcji O mnie">
        <?= picture($img['portrait']['src'], $img['portrait']['alt'], !empty($img['portrait']['custom']) ? 'width="900" height="900" fetchpriority="high"' : 'width="693" height="1024" fetchpriority="high"') ?>
        <span class="avatar__hint" aria-hidden="true">Poznaj mnie</span>
      </a>
      <?php if ($c['hero']['badge'] !== ''): ?><span class="badge badge--online"><?= e($c['hero']['badge']) ?></span><?php endif; ?>
    </div>

    <div class="hero__text reveal">
      <p class="eyebrow"><?= e($c['hero']['eyebrow']) ?></p>
      <h1><?= e($k['name']) ?></h1>
      <p class="lead"><?= t($c['hero']['lead']) ?></p>
      <div class="hero__cta">
        <a href="#umow-wizyte" class="btn btn--red">Umów wizytę</a>
        <a href="<?= e($tel) ?>" class="btn btn--ghost"><?= $phoneSvg ?> <?= e($k['phone']) ?></a>
      </div>
      <?php if ($reviews > 0): ?>
      <a class="rating" href="<?= e($zl) ?>#profile-reviews" target="_blank" rel="noopener">
        <span class="stars" aria-hidden="true">★★★★★</span>
        <span><strong><?= e($k['rating']) ?></strong> · <?= $reviews ?> <?= $reviewsWord ?> pacjentów na ZnanyLekarz.pl</span>
      </a>
      <?php endif; ?>
      <ul class="hero__facts">
        <?php foreach ($c['hero']['facts'] as $f): ?><li><strong><?= e($f['title']) ?></strong><span><?= e($f['text']) ?></span></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</section>

<!-- ============ POWITANIE (puste w panelu = sekcja ukryta) ============ -->
<?php if (trim(strip_tags($c['welcome']['html'] ?? '')) !== ''): ?>
<section class="welcome">
  <div class="container narrow reveal">
    <div class="welcome__text"><?= $c['welcome']['html'] ?></div>
  </div>
</section>
<?php endif; ?>

<!-- ============ PAS Z CYTATEM (las) ============ -->
<?= $band('band', 'forest', 'linear-gradient(rgba(36, 62, 46, .58), rgba(52, 86, 66, .5))', true) ?>

<!-- ============ O MNIE ============ -->
<section class="section" id="o-mnie">
  <div class="container about">
    <div class="about__head reveal">
      <p class="eyebrow eyebrow--green"><?= e($c['about']['eyebrow']) ?></p>
      <h2 class="one-line"><?= t($c['about']['title']) ?></h2>
      <div class="about__media">
        <figure class="about__img">
          <?= picture($img['about']['src'], $img['about']['alt'], 'loading="lazy" decoding="async"') ?>
        </figure>
        <ul class="timeline">
          <?php foreach ($c['about']['timeline'] as $i => $it): ?><li><span class="dot dot--<?= $colors3[$i % 3] ?>"></span><svg class="tl-leaf tl-leaf--<?= $colors3[$i % 3] ?><?= $i % 2 ? ' tl-leaf--alt' : '' ?>" viewBox="0 0 32 32" aria-hidden="true" focusable="false"><path class="tl-leaf__blade" d="M3 29C3 17 10 6 29 3C28 18 19 28 3 29Z"/><path class="tl-leaf__fill" d="M3 29C3 17 10 6 29 3C28 18 19 28 3 29Z"/><path class="tl-leaf__rib" d="M3 29C11 21 18 13 25 7"/></svg><div><strong><?= e($it['title']) ?></strong><small><?= e($it['text']) ?></small></div></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>

    <div class="about__body reveal">
      <?= $c['about']['html'] ?>
      <?php if ($c['about']['quote'] !== ''): ?><blockquote class="quote"><?= t($c['about']['quote']) ?></blockquote><?php endif; ?>
      <?= $c['about']['html2'] ?>
      <?php if ($c['about']['private'] !== ''): ?><p class="private"><?= t($c['about']['private']) ?></p><?php endif; ?>
    </div>
  </div>
</section>

<!-- ============ JAK PRACUJĘ ============ -->
<section class="section section--photo" id="jak-pracuje">
  <?= $secbg('bg_methods') ?>
  <div class="container">
    <div class="section__head reveal">
      <p class="eyebrow"><?= e($c['methods']['eyebrow']) ?></p>
      <h2><?= t($c['methods']['title']) ?></h2>
    </div>
    <div class="methods">
      <?php foreach ($c['methods']['items'] as $i => $it): $col = ['blue', 'green', 'red', 'blue'][$i % 4]; ?>
      <article class="method reveal">
        <span class="method__icon method__icon--<?= $col ?>" aria-hidden="true"><svg viewBox="0 0 24 24"><?= $methodIcons[$i % 4] ?></svg></span>
        <h3><?= e($it['title']) ?></h3>
        <p><?= t($it['text']) ?></p>
      </article>
      <?php endforeach; ?>
    </div>
    <?php $path = array_slice($c['methods']['path'] ?? [], 0, 4); if ($path): ?>
    <div class="growth reveal">
      <h3 class="growth__title"><?= t($c['methods']['path_title'] ?? 'Jak wygląda terapia') ?></h3>
      <?php if (trim($c['methods']['path_sub'] ?? '') !== ''): ?><p class="growth__sub"><?= t($c['methods']['path_sub']) ?></p><?php endif; ?>
      <ol class="growth__list" style="--n: <?= count($path) ?>">
        <?php foreach ($path as $i => $st): ?><li class="growth__step growth__step--<?= $pathIcons[$i] ?>">
          <span class="growth__icon" aria-hidden="true"><svg viewBox="0 0 64 64"><use href="#p-<?= $pathIcons[$i] ?>"/></svg></span>
          <strong><?= e($st['title']) ?></strong>
          <span><?= t($st['text']) ?></span>
        </li>
        <?php endforeach; ?>
      </ol>
    </div>
    <?php endif; ?>
  </div>
</section>

<!-- ============ ZAKRES POMOCY ============ -->
<section class="section" id="zakres-pomocy">
  <div class="container">
    <div class="section__head reveal">
      <p class="eyebrow eyebrow--green"><?= e($c['help']['eyebrow']) ?></p>
      <h2><?= t($c['help']['title']) ?></h2>
      <?php if ($c['help']['intro'] !== ''): ?><p class="muted"><?= t($c['help']['intro']) ?></p><?php endif; ?>
    </div>
    <div class="cards">
      <?php foreach ($helpItems as $i => $it): $tags = array_filter(array_map('trim', explode(',', $it['tags'] ?? ''))); ?>
      <article id="<?= e($it['id']) ?>" class="card card--green reveal">
        <h3><?= e($it['title']) ?></h3>
        <?php if ($it['meta'] !== ''): ?><p class="card__meta"><?= e($it['meta']) ?></p><?php endif; ?>
        <p><?= t($it['text']) ?></p>
        <?php if ($tags): ?><ul class="tags"><?php foreach ($tags as $tg): ?><li><?= e($tg) ?></li><?php endforeach; ?></ul><?php endif; ?>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============ PAS Z KONICZYNĄ ============ -->
<?= $band('band2', 'clover', 'radial-gradient(ellipse 70% 80% at 50% 50%, rgba(16, 34, 22, .66), rgba(16, 34, 22, .32))', true) ?>

<!-- ============ OPINIE ============ -->
<?php if ($reviews > 0): ?>
<section class="section section--photo reviews" id="opinie" aria-labelledby="opinie-h">
  <?= $secbg('bg_reviews') ?>
  <div class="container narrow reveal">
    <p class="eyebrow eyebrow--red"><?= e($c['reviews']['eyebrow']) ?></p>
    <h2 id="opinie-h"><?= e($c['reviews']['title']) ?></h2>
    <div class="reviews__score">
      <span class="reviews__num"><?= e($k['rating']) ?></span>
      <div>
        <span class="stars stars--big" aria-hidden="true">★★★★★</span>
        <p>Średnia ocena <strong><?= e($k['rating']) ?> na 5</strong> z <strong><?= $reviews ?> <?= plural_pl($reviews, 'opinii', 'opinii', 'opinii') ?></strong> na ZnanyLekarz.pl</p>
      </div>
    </div>
    <p class="muted"><?= t($c['reviews']['text']) ?></p>
    <a class="btn btn--ghost" href="<?= e($zl) ?>#profile-reviews" target="_blank" rel="noopener">Przeczytaj opinie na ZnanyLekarz.pl</a>
  </div>
</section>
<?php endif; ?>

<!-- ============ CENNIK ============ -->
<section class="section" id="cennik">
  <div class="container">
    <div class="section__head reveal">
      <p class="eyebrow eyebrow--red"><?= e($c['pricing']['eyebrow']) ?></p>
      <h2><?= t($c['pricing']['title']) ?></h2>
    </div>
    <div class="pricing pricing--one reveal">
      <div class="pricing__lists">
      <?php foreach ($priceGroups as $gi => $g): ?>
      <div id="<?= e($g['id']) ?>" class="price-group">
        <h3><span class="dot dot--green"></span><?= e($g['title']) ?></h3>
        <dl class="price-list">
          <?php foreach ($g['items'] as $it): ?><div><dt><?= e($it['name']) ?><?php if ($it['note'] !== ''): ?> <small><?= e($it['note']) ?></small><?php endif; ?></dt><dd><?= e($it['price']) ?></dd></div>
          <?php endforeach; ?>
        </dl>
      </div>
      <?php endforeach; ?>
      </div>
      <aside id="cennik-platnosc" class="payment">
        <div class="payment__info">
          <h3><?= e($c['pricing']['payment_title']) ?></h3>
          <p><?= t($c['pricing']['payment_text']) ?></p>
        </div>
        <?php if ($ibanDigits !== ''): ?>
        <div class="payment__acc">
        <p class="payment__owner"><?= e($c['pricing']['iban_owner']) ?></p>
        <button class="iban" type="button" data-copy="<?= e($ibanDigits) ?>" title="Kliknij, aby skopiować">
          <span><?= e($c['pricing']['iban']) ?></span>
          <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/></svg>
        </button>
        <p class="iban__msg" aria-live="polite"></p>
        </div>
        <?php endif; ?>
      </aside>
    </div>
  </div>
</section>

<!-- ============ PAS Z MAKAMI ============ -->
<?= $band('band3', 'poppy', 'radial-gradient(ellipse 70% 75% at 50% 50%, rgba(22, 30, 26, .58), rgba(22, 30, 26, .18))', true) ?>

<!-- ============ UMÓW WIZYTĘ (ZnanyLekarz) ============ -->
<section class="section booking section--photo booking--photo" id="umow-wizyte" aria-labelledby="umow-h">
  <?= $secbg('booking') ?>
  <div class="container booking__inner">
    <div class="booking__text reveal">
      <p class="eyebrow eyebrow--red"><?= e($c['booking']['eyebrow']) ?></p>
      <h2 id="umow-h"><?= e($c['booking']['title']) ?></h2>
      <p><?= t($c['booking']['text']) ?></p>
      <ol class="steps">
        <?php foreach ($c['booking']['steps'] as $s): ?><li><strong><?= e($s['title']) ?></strong><span><?= e($s['text']) ?></span></li>
        <?php endforeach; ?>
      </ol>
      <div class="booking__alt">
        <p class="booking__alt-title">Wolisz porozmawiać?</p>
        <a class="booking__alt-link" href="<?= e($tel) ?>"><span class="info__icon info__icon--soft" aria-hidden="true"><?= $phoneSvg ?></span><span><small>Zadzwoń</small><?= e($k['phone']) ?></span></a>
        <a class="booking__alt-link" href="<?= !empty($c['contactsec']['show']) ? '#kontakt' : 'mailto:' . e($k['email']) ?>"><span class="info__icon info__icon--soft" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5.5" width="18" height="13" rx="3"/><path d="M4 7.5l8 5.5 8-5.5"/></svg></span><span><small>Napisz</small><?= e($k['email']) ?></span></a>
      </div>
    </div>

    <div class="booking__side reveal">
    <div class="booking__card">
      <div class="zl" id="zl-widget" data-profile="<?= e($zl) ?>">
        <?php if (trim($c['booking']['widget']) !== ''): ?>
        <div class="zl__consent" id="zl-consent">
          <span class="zl__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/><circle cx="12" cy="15" r="1.4"/></svg></span>
          <h3>Kalendarz wolnych terminów</h3>
          <p>Kalendarz dostarcza ZnanyLekarz.pl. Po kliknięciu załadują się jego treści i pliki cookies. Szczegóły w <a href="polityka-prywatnosci.php">polityce prywatności</a>.</p>
          <button class="btn btn--red" type="button" id="zl-load">Pokaż wolne terminy</button>
        </div>
        <?php else: ?>
        <!-- Brak kodu widżetu w panelu: informacja zamiast kalendarza -->
        <div class="zl__consent zl__soon" id="zl-consent">
          <span class="zl__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/><circle cx="12" cy="15" r="1.4"/></svg></span>
          <span class="zl__tag">Wkrótce</span>
          <h3>Kalendarz wolnych terminów</h3>
          <p>Kalendarz z wolnymi godzinami pojawi się tutaj po podłączeniu widżetu ZnanyLekarz.pl. Do tego czasu wizytę umówisz bezpośrednio na moim profilu.</p>
          <a class="btn btn--red" href="<?= e($zl) ?>" target="_blank" rel="noopener">Zobacz wolne terminy na ZnanyLekarz.pl</a>
        </div>
        <?php endif; ?>
        <div class="zl__slot" id="zl-slot" hidden></div>
        <div class="zl__fallback" id="zl-fallback" hidden>
          <p>Nie udało się wyświetlić kalendarza na tej stronie (np. przez blokadę skryptów w przeglądarce).</p>
        </div>
      </div>
      <?php if (trim($c['booking']['widget']) !== ''): ?>
      <a class="btn btn--ghost btn--full zl__direct" href="<?= e($zl) ?>" target="_blank" rel="noopener">
        Umów przez ZnanyLekarz.pl
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>
      </a>
      <?php endif; ?>
    </div>
    </div>
  </div>
  <template id="zl-widget-code"><?= $c['booking']['widget'] ?></template>
</section>

<!-- ============ KONTRAKT ============ -->
<section class="section section--photo" id="kontrakt">
  <?= $secbg('bg_contract') ?>
  <div class="container contract">
    <div class="contract__top">
      <div class="contract__intro reveal">
        <p class="eyebrow"><?= e($c['contract']['eyebrow']) ?></p>
        <h2><?= e($c['contract']['title']) ?></h2>
        <p><?= t($c['contract']['intro']) ?></p>
        <?php if ($c['contract']['note'] !== ''): ?><p class="muted"><?= t($c['contract']['note']) ?></p><?php endif; ?>
      </div>
      <figure class="contract__img reveal">
        <?= picture($img['office']['src'], $img['office']['alt'], 'width="640" height="480" loading="lazy" decoding="async"') ?>
      </figure>
    </div>
    <div class="accordion reveal">
      <?php foreach ($contractCols as $ci => $col): ?>
      <div class="accordion__col">
        <?php foreach ($col as $ii => $it): ?>
        <details id="<?= e($it['id']) ?>"<?= ($ci === 0 && $ii === 0) ? ' open' : '' ?>>
          <summary><?= e($it['title']) ?></summary>
          <?= $it['html'] ?>
        </details>
        <?php endforeach; ?>
      </div>
      <?php endforeach; ?>
      <?php if ($contractWide): ?>
      <div class="accordion__wide">
        <details id="<?= e($contractWide['id']) ?>">
          <summary><?= e($contractWide['title']) ?></summary>
          <?= $contractWide['html'] ?>
        </details>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ============ GABINET ============ -->
<section class="section" id="gabinet">
  <div class="container office">
    <div class="office__text reveal">
      <p class="eyebrow eyebrow--green"><?= e($c['office']['eyebrow']) ?></p>
      <h2><?= t($c['office']['title']) ?></h2>
      <ul class="info">
        <?php foreach ($c['office']['items'] as $i => $it): ?>
        <li>
          <span class="info__icon info__icon--soft" aria-hidden="true"><svg viewBox="0 0 24 24"><?= $officeIcons[$i % 3] ?></svg></span>
          <div><strong><?= e($it['title']) ?></strong><span><?= e($it['text']) ?></span></div>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php if ($hours): ?>
      <div class="hours" id="godziny" data-hours='<?= e(json_encode($hoursJs)) ?>'>
        <div class="hours__head">
          <h3><?= e($c['office']['hours_title'] ?? 'Godziny przyjęć') ?></h3>
          <span class="hours__now" id="hours-now" hidden></span>
        </div>
        <ul class="hours__list">
          <?php foreach ($hours as $h): ?><li data-days="<?= e(implode(',', $dayIdx($h['days']))) ?>"><span><?= e($h['days']) ?></span><span><?= e(trim($h['from'])) ?>–<?= e(trim($h['to'])) ?></span></li>
          <?php endforeach; ?>
        </ul>
        <?php if (trim($c['office']['hours_note'] ?? '') !== ''): ?><p class="hours__note"><?= t($c['office']['hours_note']) ?></p><?php endif; ?>
      </div>
      <?php endif; ?>
      <a class="btn btn--ghost" href="https://www.google.com/maps/search/?api=1&amp;query=<?= e(rawurlencode($c['office']['map_query'])) ?>" target="_blank" rel="noopener">Wyznacz trasę</a>
    </div>
    <div class="office__side">
    <!-- Mapa Google ładuje się dopiero po kliknięciu (RODO: bez zgody nic nie trafia do Google) -->
    <div class="office__map reveal" id="map" data-src="https://maps.google.com/maps?q=<?= e(rawurlencode($c['office']['map_query'])) ?>&amp;z=15&amp;output=embed" data-title="Mapa – <?= e($c['office']['map_query']) ?>">
      <div class="map__consent">
        <span class="zl__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg></span>
        <p class="map__addr"><strong><?= e($k['street']) ?></strong><br><?= e(trim($k['postal'] . ' ' . $k['city'])) ?><?= $k['district'] !== '' ? ', ' . e($k['district']) : '' ?></p>
        <button class="btn btn--ghost" type="button" id="map-load">Pokaż mapę</button>
        <p class="map__note">Mapę dostarcza Google. Po kliknięciu załadują się jego treści i pliki cookies. <a href="polityka-prywatnosci.php">Polityka prywatności</a></p>
      </div>
    </div>
      <?php $gal = array_values(array_filter([$img['gallery1'] ?? null, $img['gallery2'] ?? null], fn($g) => $g && !empty($g['src']))); if ($gal): ?>
      <div class="gallery">
        <p class="gallery__title"><?= e($c['office']['gallery_title'] ?? 'Zajrzyj do gabinetu') ?></p>
        <div class="gallery__row">
          <?php foreach ($gal as $gi => $g): ?><button class="poster poster--<?= $gi % 2 ? 'b' : 'a' ?>" type="button" data-full="<?= e(webp_of($g['src']) ?: $g['src']) ?>" data-alt="<?= e($g['alt'] ?? '') ?>" aria-label="Powiększ zdjęcie: <?= e($g['alt'] ?? 'gabinet') ?>">
            <?= picture($g['src'], $g['alt'] ?? '', 'loading="lazy" decoding="async"') ?>
            <span class="poster__zoom" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5M11 8.5v5M8.5 11h5"/></svg></span>
          </button>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ============ KONTAKT (włączany w panelu: Kontakt i stopka) ============ -->
<?php if (!empty($c['contactsec']['show'])): ?>
<section class="section section--contact" id="kontakt">
  <div class="container contact">
    <div class="contact__info reveal">
      <p class="eyebrow eyebrow--red"><?= e($c['contactsec']['eyebrow']) ?></p>
      <h2><?= e($c['contactsec']['title']) ?></h2>
      <p><?= t($c['contactsec']['text']) ?></p>
      <a class="contact__line" href="<?= e($tel) ?>">
        <span class="info__icon info__icon--soft" aria-hidden="true"><?= $phoneSvg ?></span>
        <?= e(str_starts_with(preg_replace('/^tel:/', '', $tel), '+48') ? '+48 ' . $k['phone'] : $k['phone']) ?>
      </a>
      <a class="contact__line" href="mailto:<?= e($k['email']) ?>">
        <span class="info__icon info__icon--soft" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg></span>
        <?= e($k['email']) ?>
      </a>
      <a class="contact__line" href="<?= e($zl) ?>" target="_blank" rel="noopener">
        <span class="info__icon info__icon--soft" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M3 9h18M8 2v4M16 2v4"/></svg></span>
        Rezerwacja przez ZnanyLekarz.pl
      </a>
      <p class="signature"><?= e($c['contactsec']['signature']) ?><span><?= e($k['name']) ?></span></p>
    </div>

    <form class="form reveal" id="contact-form" action="kontakt.php" method="post" novalidate>
      <div class="form__row">
        <label for="f-name">Imię i nazwisko <em>*</em></label>
        <input id="f-name" name="name" type="text" autocomplete="name" required maxlength="100">
      </div>
      <div class="form__grid">
        <div class="form__row">
          <label for="f-email">Adres e-mail <em>*</em></label>
          <input id="f-email" name="email" type="email" autocomplete="email" required maxlength="150">
        </div>
        <div class="form__row">
          <label for="f-phone">Telefon</label>
          <input id="f-phone" name="phone" type="tel" autocomplete="tel" maxlength="30">
        </div>
      </div>
      <div class="form__row">
        <label for="f-topic">Temat</label>
        <select id="f-topic" name="topic">
          <?php foreach (array_filter(array_map('trim', explode("\n", $c['contactsec']['topics']))) as $tp): ?><option><?= e($tp) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form__row">
        <label for="f-msg">Treść wiadomości</label>
        <textarea id="f-msg" name="message" rows="5" maxlength="3000"></textarea>
      </div>
      <div class="hp" aria-hidden="true"><label>Strona www<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
      <label class="check">
        <input type="checkbox" name="consent" required>
        <span>Wyrażam zgodę na przetwarzanie moich danych w celu odpowiedzi na wiadomość (<a href="polityka-prywatnosci.php">polityka prywatności</a>). <em>*</em></span>
      </label>
      <button class="btn btn--red btn--full" type="submit">Wyślij wiadomość</button>
      <p class="form__msg" id="form-msg" role="status" aria-live="polite" data-fallback="Nie udało się wysłać. Zadzwoń: <?= e($k['phone']) ?> lub napisz: <?= e($k['email']) ?>"></p>
    </form>
  </div>
</section>
<?php endif; ?>

<!-- ============ PAS Z ŁĄKĄ O ŚWICIE (przed stopką) ============ -->
<?= $band('band4', 'dawn', 'radial-gradient(ellipse 70% 80% at 50% 50%, rgba(18, 24, 18, .5), rgba(18, 24, 18, .12))', true) ?>

<!-- Powiększone zdjęcie gabinetu (lightbox) -->
<dialog class="lightbox" id="lightbox" aria-label="Zdjęcie gabinetu">
  <button class="lightbox__close" type="button" aria-label="Zamknij">×</button>
  <button class="lightbox__nav lightbox__nav--prev" type="button" aria-label="Poprzednie zdjęcie">‹</button>
  <figure class="lightbox__fig"><img alt="" id="lightbox-img"><figcaption id="lightbox-cap"></figcaption></figure>
  <button class="lightbox__nav lightbox__nav--next" type="button" aria-label="Następne zdjęcie">›</button>
</dialog>

</main>

<!-- ============ STOPKA ============ -->
<footer class="footer">
  <div class="container footer__inner">
    <div class="footer__brand">
      <a href="#top" class="footer__logo" aria-label="<?= e($k['name']) ?> – do góry strony">
        <svg viewBox="0 0 40 40" aria-hidden="true"><path class="mark__lens" d="M20 10.2A11 11 0 0 1 20 29.8A11 11 0 0 1 20 10.2Z"/><circle cx="15" cy="20" r="11"/><circle cx="25" cy="20" r="11"/></svg>
        <span class="footer__name"><?= e($k['name']) ?></span>
      </a>
      <p><?= e($k['business']) ?></p>
      <?php if ($reviews > 0): ?>
      <a class="footer__rating" href="<?= e($zl) ?>#profile-reviews" target="_blank" rel="noopener">
        <span class="stars" aria-hidden="true">★★★★★</span> <?= e($k['rating']) ?> · <?= $reviews ?> <?= $reviewsWord ?>
      </a>
      <?php endif; ?>
      <a class="footer__zl" href="<?= e($zl) ?>" target="_blank" rel="noopener">Profil na ZnanyLekarz.pl <span aria-hidden="true">→</span></a>
    </div>

    <div class="footer__col">
      <h2 class="footer__h">Kontakt</h2>
      <ul class="footer__list">
        <li><a href="<?= e($tel) ?>"><?= e($k['phone']) ?></a></li>
        <li><a href="mailto:<?= e($k['email']) ?>"><?= e($k['email']) ?></a></li>
        <li><?= e($k['street']) ?><br><?= e(trim($k['postal'] . ' ' . $k['city'])) ?><?= $k['district'] !== '' ? ', ' . e($k['district']) : '' ?></li>
      </ul>
    </div>

    <nav class="footer__col" aria-label="Menu w stopce">
      <h2 class="footer__h">Na stronie</h2>
      <ul class="footer__list footer__list--2">
        <li><a href="#o-mnie">O mnie</a></li>
        <li><a href="#jak-pracuje">Jakie metody</a></li>
        <li><a href="#zakres-pomocy">Zakres pomocy</a></li>
        <li><a href="#opinie">Opinie</a></li>
        <li><a href="#cennik">Cennik</a></li>
        <li><a href="#umow-wizyte">Umów wizytę</a></li>
        <li><a href="#kontrakt">Kontrakt</a></li>
        <li><a href="#gabinet">Gabinet</a></li>
        <?php if (!empty($c['contactsec']['show'])): ?><li><a href="#kontakt">Kontakt</a></li><?php endif; ?>
      </ul>
    </nav>

    <?php if ($c['footer']['help']): ?>
    <div class="footer__help">
      <h2 class="footer__h"><?= e($c['footer']['help_title']) ?></h2>
      <?php foreach ($c['footer']['help'] as $h): ?><p><?= e($h['label']) ?><br><a class="footer__big" href="<?= e(tel_href($h['number'])) ?>"><?= e($h['number']) ?></a></p>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <div class="container footer__bottom">
    <p>© <?= date('Y') ?> <?= e($k['name']) ?> · <?= e($_SERVER['HTTP_HOST'] ?? 'psychoterapia-pajak.pl') ?> · <a class="footer__top" href="polityka-prywatnosci.php">Polityka prywatności</a></p>
    <a href="#top" class="footer__top">Do góry <span aria-hidden="true">↑</span></a>
  </div>
</footer>

<script src="js/main.js?v=<?= (int)@filemtime(__DIR__ . '/js/main.js') ?>" defer></script>
</body>
</html>
