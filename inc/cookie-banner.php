<?php
/* Baner cookies – wspólny dla wszystkich stron. Wymaga $c (treści). Obsługa: js/cookies.js */
$ck = $c['cookies'] ?? ['title' => 'Pliki cookies', 'text' => ''];
$ckPrivacy = $ckPrivacy ?? 'polityka-prywatnosci.php';
?>
<div class="cookies" id="cookies" role="dialog" aria-modal="false" aria-labelledby="cookies-title" aria-describedby="cookies-text" hidden>
  <div class="cookies__box">
    <p class="cookies__title" id="cookies-title"><?= e($ck['title']) ?></p>
    <p class="cookies__text" id="cookies-text"><?= e($ck['text']) ?> <a href="<?= e($ckPrivacy) ?>">Polityka prywatności</a></p>
    <div class="cookies__actions">
      <button type="button" class="btn btn--ghost cookies__btn" data-cookies="necessary">Tylko niezbędne</button>
      <button type="button" class="btn btn--red cookies__btn" data-cookies="all">Zgadzam się</button>
    </div>
  </div>
</div>
<script src="js/cookies.js?v=<?= (int)@filemtime(__DIR__ . '/../js/cookies.js') ?>" defer></script>
