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
/** Tekst z panelu albo wartość domyślna, gdy pola jeszcze nie ma w data/content.json. */
$tx = fn(string $sec, string $key, string $def = ''): string => (string)($c[$sec][$key] ?? $def);
$cta = $tx('hero', 'cta', 'Umów wizytę');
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
  <style>/* Podpis „Beata Pająk”: odchudzona czcionka Allura wbudowana w stronę – wyświetla się od razu, bez mignięcia */@font-face{font-family:"Allura Hero";font-style:normal;font-weight:400;font-display:block;src:url(data:font/woff2;base64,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) format("woff2");unicode-range:U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF}@font-face{font-family:"Allura Hero";font-style:normal;font-weight:400;font-display:block;src:url(data:font/woff2;base64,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) format("woff2");unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD}</style>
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
        <span class="brand__role"><?= e($tx('contact', 'role', 'psychoterapia')) ?></span>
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
          <li><a href="#jak-pracuje">Moje metody</a></li>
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
      <a href="#umow-wizyte" class="btn btn--small btn--red"><?= e($cta) ?></a>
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
      <a href="#jak-pracuje">Moje metody</a>
      <a href="#zakres-pomocy">Zakres pomocy</a>
      <?php if ($reviews > 0): ?><a href="#opinie">Opinie</a><?php endif; ?>
      <a href="#cennik">Cennik</a>
      <a href="#umow-wizyte" class="secbar__cta"><?= e($cta) ?></a>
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
        <?php if ($tx('hero', 'photo_hint', 'Poznaj mnie') !== ''): ?><span class="avatar__hint" aria-hidden="true"><?= e($tx('hero', 'photo_hint', 'Poznaj mnie')) ?></span><?php endif; ?>
      </a>
      <?php if ($c['hero']['badge'] !== ''): ?><span class="badge badge--online"><?= e($c['hero']['badge']) ?></span><?php endif; ?>
    </div>

    <div class="hero__text reveal">
      <p class="eyebrow eyebrow--red"><?= e($c['hero']['eyebrow']) ?></p>
      <h1><?= e($k['name']) ?></h1>
      <p class="lead"><?= t($c['hero']['lead']) ?></p>
      <div class="hero__cta">
        <a href="#umow-wizyte" class="btn btn--red"><?= e($cta) ?></a>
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
      <p class="eyebrow eyebrow--red"><?= e($c['about']['eyebrow']) ?></p>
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
      <?= $c['about']['html2'] ?>
      <?php if ($c['about']['private'] !== ''): ?><p class="private"><?= t($c['about']['private']) ?></p><?php endif; ?>
      <?php if ($c['about']['quote'] !== ''): ?><blockquote class="quote"><?= t($c['about']['quote']) ?></blockquote><?php endif; ?>
    </div>
  </div>
</section>

<!-- ============ JAK PRACUJĘ ============ -->
<section class="section section--photo" id="jak-pracuje">
  <?= $secbg('bg_methods') ?>
  <div class="container">
    <div class="section__head reveal">
      <p class="eyebrow eyebrow--red"><?= e($c['methods']['eyebrow']) ?></p>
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
      <p class="eyebrow eyebrow--red"><?= e($c['help']['eyebrow']) ?></p>
      <h2><?= t($c['help']['title']) ?></h2>
      <?php if ($c['help']['intro'] !== ''): ?><p class="muted"><?= t($c['help']['intro']) ?></p><?php endif; ?>
    </div>
    <div class="cards">
      <?php foreach ($helpItems as $i => $it): $tags = array_filter(array_map('trim', explode(',', $it['tags'] ?? ''))); ?>
      <article id="<?= e($it['id']) ?>" class="card card--red reveal">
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
    <a class="btn btn--ghost" href="<?= e($zl) ?>#profile-reviews" target="_blank" rel="noopener"><?= e($tx('reviews', 'button', 'Przeczytaj opinie na ZnanyLekarz.pl')) ?></a>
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
      <div class="booking__row">
        <ol class="steps">
          <?php foreach ($c['booking']['steps'] as $s): ?><li><strong><?= e($s['title']) ?></strong><span><?= e($s['text']) ?></span></li>
          <?php endforeach; ?>
        </ol>
        <div class="booking__alt">
          <p class="booking__alt-title"><?= e($tx('booking', 'alt_title', 'Wolisz porozmawiać?')) ?></p>
          <a class="booking__alt-link" href="<?= e($tel) ?>"><span class="info__icon info__icon--soft" aria-hidden="true"><?= $phoneSvg ?></span><span><small><?= e($tx('booking', 'alt_label', 'Zadzwoń')) ?></small><?= e($k['phone']) ?></span></a>
        </div>
      </div>
    </div>

    <div class="booking__side reveal">
    <div class="booking__card">
      <div class="zl" id="zl-widget" data-profile="<?= e($zl) ?>">
        <?php if (trim($c['booking']['widget']) !== ''): ?>
        <div class="zl__consent" id="zl-consent">
          <span class="zl__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/><circle cx="12" cy="15" r="1.4"/></svg></span>
          <h3><?= e($tx('booking', 'cal_title', 'Kalendarz wolnych terminów')) ?></h3>
          <p><?= t($tx('booking', 'cal_text', 'Kalendarz dostarcza ZnanyLekarz.pl. Po kliknięciu załadują się jego treści i pliki cookies.')) ?> Szczegóły w <a href="polityka-prywatnosci.php">polityce prywatności</a>.</p>
          <button class="btn btn--red" type="button" id="zl-load"><?= e($tx('booking', 'cal_button', 'Pokaż wolne terminy')) ?></button>
        </div>
        <?php else: ?>
        <!-- Brak kodu widżetu w panelu: informacja zamiast kalendarza -->
        <div class="zl__consent zl__soon" id="zl-consent">
          <span class="zl__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/><circle cx="12" cy="15" r="1.4"/></svg></span>
          <span class="zl__tag">Wkrótce</span>
          <h3><?= e($tx('booking', 'cal_title', 'Kalendarz wolnych terminów')) ?></h3>
          <p><?= t($tx('booking', 'soon_text', 'Kalendarz z wolnymi godzinami pojawi się tutaj po podłączeniu widżetu ZnanyLekarz.pl. Do tego czasu wizytę umówisz bezpośrednio na moim profilu.')) ?></p>
          <a class="btn btn--red" href="<?= e($zl) ?>" target="_blank" rel="noopener"><?= e($tx('booking', 'soon_button', 'Zobacz wolne terminy na ZnanyLekarz.pl')) ?></a>
        </div>
        <?php endif; ?>
        <div class="zl__slot" id="zl-slot" hidden></div>
        <div class="zl__fallback" id="zl-fallback" hidden>
          <p>Nie udało się wyświetlić kalendarza na tej stronie (np. przez blokadę skryptów w przeglądarce).</p>
        </div>
      </div>
      <?php if (trim($c['booking']['widget']) !== ''): ?>
      <a class="btn btn--ghost btn--full zl__direct" href="<?= e($zl) ?>" target="_blank" rel="noopener">
        <?= e($tx('booking', 'direct_button', 'Umów przez ZnanyLekarz.pl')) ?>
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
        <p class="eyebrow eyebrow--red"><?= e($c['contract']['eyebrow']) ?></p>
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
      <p class="eyebrow eyebrow--red"><?= e($c['office']['eyebrow']) ?></p>
      <h2><?= t($c['office']['title']) ?></h2>
      <ul class="info">
        <?php foreach ($c['office']['items'] as $i => $it): ?>
        <li>
          <span class="info__icon info__icon--soft" aria-hidden="true"><svg viewBox="0 0 24 24"><?= $officeIcons[$i % 3] ?></svg></span>
          <div><strong><?= e($it['title']) ?></strong><span><?= e($it['text']) ?></span></div>
          <?php if ($i === 0): ?><a class="btn btn--ghost info__route" href="https://www.google.com/maps/search/?api=1&amp;query=<?= e(rawurlencode($c['office']['map_query'])) ?>" target="_blank" rel="noopener"><?= e($tx('office', 'route_button', 'Wyznacz trasę')) ?></a><?php endif; ?>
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
    </div>
    <div class="office__side">
    <!-- Mapa Google ładuje się dopiero po kliknięciu (RODO: bez zgody nic nie trafia do Google) -->
    <div class="office__map reveal" id="map" data-src="https://maps.google.com/maps?q=<?= e(rawurlencode($c['office']['map_query'])) ?>&amp;z=15&amp;output=embed" data-title="Mapa – <?= e($c['office']['map_query']) ?>">
      <div class="map__consent">
        <span class="zl__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg></span>
        <p class="map__addr"><strong><?= e($k['street']) ?></strong><br><?= e(trim($k['postal'] . ' ' . $k['city'])) ?><?= $k['district'] !== '' ? ', ' . e($k['district']) : '' ?></p>
        <button class="btn btn--ghost" type="button" id="map-load" data-consent-autoload><?= e($tx('office', 'map_button', 'Pokaż mapę')) ?></button>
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
        <span><?= t(rtrim($tx('contactsec', 'consent', 'Wyrażam zgodę na przetwarzanie moich danych w celu odpowiedzi na wiadomość.'), '. ')) ?> (<a href="polityka-prywatnosci.php">polityka prywatności</a>). <em>*</em></span>
      </label>
      <button class="btn btn--red btn--full" type="submit"><?= e($tx('contactsec', 'submit', 'Wyślij wiadomość')) ?></button>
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
  <figure class="lightbox__fig"><img alt="" id="lightbox-img"><figcaption id="lightbox-cap" data-text="<?= e($tx('office', 'lightbox_caption', 'Zapraszam do mojego gabinetu')) ?>"></figcaption></figure>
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
        <li><a href="https://www.google.com/maps/search/?api=1&amp;query=<?= e(rawurlencode($c['office']['map_query'])) ?>" target="_blank" rel="noopener" aria-label="Adres gabinetu – otwórz w Mapach Google (nowa karta)"><?= e($k['street']) ?><br><?= e(trim($k['postal'] . ' ' . $k['city'])) ?><?= $k['district'] !== '' ? ', ' . e($k['district']) : '' ?></a></li>
      </ul>
    </div>

    <nav class="footer__col" aria-label="Menu w stopce">
      <h2 class="footer__h">Na stronie</h2>
      <ul class="footer__list footer__list--2">
        <li><a href="#o-mnie">O mnie</a></li>
        <li><a href="#jak-pracuje">Moje metody</a></li>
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
    <p>© <?= date('Y') ?> <?= e($k['name']) ?> · <?= e($_SERVER['HTTP_HOST'] ?? 'psychoterapia-pajak.pl') ?> · Zrealizował <a class="footer__credit" href="https://www.patryklab.pl" target="_blank" rel="noopener">PatrykLab</a></p>
    <p class="footer__legal"><a class="footer__top" href="polityka-prywatnosci.php">Polityka prywatności</a><a class="footer__top" href="regulamin.php">Regulamin</a><button type="button" class="footer__top" data-cookies-open>Ustawienia cookies</button></p>
    <a href="#top" class="footer__top">Do góry <span aria-hidden="true">↑</span></a>
  </div>
</footer>

<a href="#top" class="to-top" id="to-top" aria-label="Wróć na górę strony" title="Do góry"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 19V5M5.5 11.5 12 5l6.5 6.5"/></svg></a>
<script src="js/main.js?v=<?= (int)@filemtime(__DIR__ . '/js/main.js') ?>" defer></script>
<?php require __DIR__ . '/inc/cookie-banner.php'; ?>
</body>
</html>
