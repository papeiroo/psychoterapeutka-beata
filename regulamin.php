<?php
declare(strict_types=1);
require __DIR__ . '/inc/core.php';
try { $c = content_load(); } catch (Throwable $ex) { http_response_code(503); exit('Strona jest chwilowo niedostępna.'); }
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
$k = $c['contact'];
$p = $c['terms'] ?? ['title' => 'Regulamin', 'updated' => '', 'html' => ''];
$v = fn(string $f) => (int)@filemtime(__DIR__ . '/' . $f);
?><!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($p['title']) ?> – <?= e($k['name']) ?></title>
  <meta name="description" content="<?= e($p['title']) ?> gabinetu <?= e($k['business']) ?>: zasady korzystania ze strony, umawiania i odwoływania wizyt oraz płatności.">
  <link rel="icon" href="img/favicon.svg" type="image/svg+xml">
  <link rel="icon" href="img/favicon-32.png" sizes="32x32" type="image/png">
  <link rel="apple-touch-icon" href="img/apple-touch-icon.png">
  <link rel="stylesheet" href="css/fonts.css?v=<?= $v('css/fonts.css') ?>">
  <link rel="stylesheet" href="css/style.css?v=<?= $v('css/style.css') ?>">
</head>
<body>
<header class="header is-scrolled legal-header" id="top">
  <div class="container header__inner">
    <a href="./" class="brand" aria-label="<?= e($k['name']) ?> – strona główna">
      <span class="brand__mark" aria-hidden="true"><svg viewBox="0 0 40 40"><path class="mark__lens" d="M20 10.2A11 11 0 0 1 20 29.8A11 11 0 0 1 20 10.2Z"/><circle class="mark__a" cx="15" cy="20" r="11" pathLength="100"/><circle class="mark__b" cx="25" cy="20" r="11" pathLength="100"/></svg></span>
      <span class="brand__text"><span class="brand__name"><?= e($k['name']) ?></span><span class="brand__role">psychoterapia</span></span>
    </a>
    <a href="./#umow-wizyte" class="btn btn--small btn--red">Umów wizytę</a>
  </div>
</header>
<main class="legal">
  <div class="container">
    <a class="legal__back" href="./">← Wróć na stronę główną</a>
    <h1><?= e($p['title']) ?></h1>
    <?php if (($p['updated'] ?? '') !== ''): ?><p class="legal__meta">Ostatnia aktualizacja: <?= e($p['updated']) ?></p><?php endif; ?>
    <?= $p['html'] ?>
  </div>
</main>
<footer class="footer">
  <div class="container footer__bottom footer__bottom--solo">
    <p>© <?= date('Y') ?> <?= e($k['name']) ?> · <?= e($k['business']) ?> · Zrealizował <a class="footer__credit" href="https://www.patryklab.pl" target="_blank" rel="noopener">PatrykLab</a></p>
    <p class="footer__legal"><a class="footer__top" href="polityka-prywatnosci.php">Polityka prywatności</a><a class="footer__top" href="regulamin.php">Regulamin</a><button type="button" class="footer__top" data-cookies-open>Ustawienia cookies</button></p>
    <a href="#top" class="footer__top">Do góry <span aria-hidden="true">↑</span></a>
  </div>
</footer>
<?php require __DIR__ . '/inc/cookie-banner.php'; ?>
</body>
</html>
