<?php
/**
 * Panel administracyjny psychoterapia-pajak.pl
 * Jedno wejście: index.php?a=akcja (POST) albo index.php?s=zakładka (widok).
 */
declare(strict_types=1);
require __DIR__ . '/lib.php';
require __DIR__ . '/schema.php';
require __DIR__ . '/forms.php';

admin_boot();

$schema = admin_schema();
$slots  = image_slots();
$action = $_GET['a'] ?? '';
$isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';

/* ================= AKCJE (POST) ================= */
if ($isPost) {
    // Za duży plik: PHP czyści $_POST, więc nie ma tokenu. Dajemy czytelny komunikat.
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('Plik jest za duży dla serwera. Wybierz mniejsze zdjęcie (do 10 MB).', 'err');
        redirect('s=zdjecia');
    }
    csrf_check();

    /* --- pierwsze uruchomienie: utworzenie konta --- */
    if ($action === 'setup') {
        if (user_get()) redirect('');
        if ($wait = login_locked()) {
            flash('Za dużo nieudanych prób. Spróbuj ponownie za ' . (int)ceil($wait / 60) . ' min.', 'err');
            redirect('');
        }
        $key = is_file(SETUP_KEY) ? trim((string)file_get_contents(SETUP_KEY)) : '';
        if ($key === '' || !hash_equals($key, trim((string)($_POST['key'] ?? '')))) {
            login_failed();
            flash('Nieprawidłowy klucz instalacyjny.', 'err');
            redirect('');
        }
        $login = trim((string)($_POST['login'] ?? ''));
        $p1 = (string)($_POST['pass'] ?? ''); $p2 = (string)($_POST['pass2'] ?? '');
        if (!preg_match('/^[\w.@-]{3,40}$/u', $login)) { flash('Login: 3–40 znaków, bez spacji.', 'err'); redirect(''); }
        if ($err = password_problem($p1, $p2)) { flash($err, 'err'); redirect(''); }
        user_save($login, $p1);
        @unlink(SETUP_KEY);
        session_regenerate_id(true);
        $_SESSION = ['uid' => $login, 'started' => time(), 'last' => time()];
        flash('Konto utworzone. Witaj w panelu!');
        redirect('');
    }

    /* --- logowanie --- */
    if ($action === 'login') {
        if ($wait = login_locked()) {
            flash('Za dużo nieudanych prób. Spróbuj ponownie za ' . (int)ceil($wait / 60) . ' min.', 'err');
            redirect('');
        }
        $u = user_get();
        $login = trim((string)($_POST['login'] ?? ''));
        $pass = (string)($_POST['pass'] ?? '');
        $hash = $u['hash'] ?? '$2y$10$.jYxuRhhdla9Y6CIM.3gjOmPwLjTkzqz3t2w6c3cuo9ikJRzbiiei'; // stała ścieżka czasowa
        $ok = password_verify($pass, $hash) && $u && hash_equals($u['user'], $login);
        if (!$ok) {
            login_failed();
            usleep(random_int(200000, 500000));
            flash('Nieprawidłowy login lub hasło.', 'err');
            redirect('');
        }
        login_ok();
        if (password_needs_rehash($u['hash'], PASSWORD_DEFAULT)) user_save($u['user'], $pass);
        session_regenerate_id(true);
        $_SESSION = ['uid' => $u['user'], 'started' => time(), 'last' => time()];
        redirect('');
    }

    if (!logged_in()) redirect('');

    /* --- wylogowanie --- */
    if ($action === 'logout') {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('Wylogowano.', 'info');
        redirect('');
    }

    /* --- zapis zakładki --- */
    if ($action === 'save') {
        $sec = (string)($_POST['section'] ?? '');
        if (!isset($schema[$sec])) redirect('');
        try {
            $c = content_load();
            $post = $_POST['f'] ?? [];
            foreach ($schema[$sec]['fields'] as $fd) {
                $path = explode('.', $fd['path']);
                $val = parse_field($fd, path_get(is_array($post) ? $post : [], $path), '');
                $ref = &path_ref($c, $path);
                $ref = $val;
                unset($ref);
            }
            content_save($c);
            flash('Zapisano. Zmiany są już widoczne na stronie.');
        } catch (InvalidArgumentException $ex) {
            $_SESSION['draft'][$sec] = $_POST['f'] ?? [];
            flash('Nie zapisano: ' . $ex->getMessage(), 'err');
        } catch (Throwable $ex) {
            flash('Błąd zapisu: ' . $ex->getMessage(), 'err');
        }
        redirect('s=' . rawurlencode($sec));
    }

    /* --- zdjęcia --- */
    if ($action === 'image') {
        $key = (string)($_POST['slot'] ?? '');
        if (!isset($slots[$key])) redirect('s=zdjecia');
        $slot = $slots[$key];
        try {
            $c = content_load();
            $cur = $c['images'][$key] ?? $slot['default'] + ['custom' => false];
            $alt = trim(preg_replace('/\s+/u', ' ', (string)($_POST['alt'] ?? '')));
            if (mb_strlen($alt) > 200) throw new InvalidArgumentException('Opis zdjęcia: maksymalnie 200 znaków.');
            $msg = 'Zapisano opis zdjęcia.';

            if (!empty($_POST['restore'])) {
                if (!empty($cur['custom'])) delete_upload($cur['src']);
                $cur = $slot['default'] + ['custom' => false];
                $msg = 'Przywrócono pierwotne zdjęcie.';
            } elseif (isset($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $fx = in_array($_POST['fx'] ?? '', ['left', 'center', 'right'], true) ? $_POST['fx'] : 'center';
                $fy = in_array($_POST['fy'] ?? '', ['start', 'top', 'center', 'bottom'], true) ? $_POST['fy'] : $slot['fy'];
                $new = process_upload($_FILES['photo'], $slot, $key, $fx, $fy);
                if (!empty($cur['custom'])) delete_upload($cur['src']);
                $cur['src'] = $new;
                $cur['custom'] = true;
                $msg = 'Zdjęcie podmienione. Zmniejszyliśmy je i wykadrowaliśmy automatycznie.';
            }
            if (empty($_POST['restore'])) $cur['alt'] = $alt;
            $c['images'][$key] = $cur;
            content_save($c);
            flash($msg);
        } catch (InvalidArgumentException $ex) {
            flash('Nie zapisano: ' . $ex->getMessage(), 'err');
        } catch (Throwable $ex) {
            flash('Błąd: ' . $ex->getMessage(), 'err');
        }
        redirect('s=zdjecia#slot-' . $key);
    }

    /* --- przywracanie kopii --- */
    if ($action === 'restore') {
        $file = basename((string)($_POST['file'] ?? ''));
        $path = BACKUP_DIR . '/' . $file;
        if (!preg_match('/^content-\d{8}-\d{6}-[a-f0-9]{4}\.json$/', $file) || !is_file($path)) {
            flash('Nie znaleziono kopii.', 'err');
            redirect('s=kopie');
        }
        $data = json_decode((string)file_get_contents($path), true);
        if (!is_array($data) || !isset($data['contact'])) { flash('Kopia jest uszkodzona.', 'err'); redirect('s=kopie'); }
        content_save($data);
        flash('Przywrócono wersję z ' . backup_label($file) . '. Poprzedni stan też trafił do kopii.');
        redirect('s=kopie');
    }

    /* --- zmiana hasła --- */
    if ($action === 'password') {
        $u = user_get();
        if (!$u || !password_verify((string)($_POST['old'] ?? ''), $u['hash'])) {
            login_failed();
            flash('Obecne hasło jest nieprawidłowe.', 'err');
            redirect('s=haslo');
        }
        if ($err = password_problem((string)($_POST['pass'] ?? ''), (string)($_POST['pass2'] ?? ''))) {
            flash($err, 'err'); redirect('s=haslo');
        }
        user_save($u['user'], (string)$_POST['pass']);
        session_regenerate_id(true);
        flash('Hasło zmienione.');
        redirect('s=haslo');
    }

    redirect('');
}

function backup_label(string $file): string {
    if (!preg_match('/content-(\d{4})(\d{2})(\d{2})-(\d{2})(\d{2})(\d{2})/', $file, $m)) return $file;
    return "{$m[3]}.{$m[2]}.{$m[1]}, godz. {$m[4]}:{$m[5]}";
}

/* ================= WIDOKI ================= */
$view = logged_in() ? (string)($_GET['s'] ?? 'start') : (user_get() ? 'login' : 'setup');
$menu = array_map(fn($s) => $s['label'], $schema) + ['zdjecia' => 'Zdjęcia', 'kopie' => 'Poprzednie wersje', 'haslo' => 'Zmiana hasła'];
if (logged_in() && !isset($menu[$view])) $view = 'start';

$title = ['login' => 'Logowanie', 'setup' => 'Pierwsze uruchomienie'][$view] ?? $menu[$view];
$assetV = (int)@filemtime(__DIR__ . '/assets/admin.js') . (int)@filemtime(__DIR__ . '/assets/admin.css');
?><!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($title) ?> · Panel strony</title>
  <link rel="stylesheet" href="assets/admin.css?v=<?= $assetV ?>">
</head>
<body class="<?= logged_in() ? 'is-app' : 'is-auth' ?>">

<?php if (!logged_in()): ?>
<main class="auth">
  <div class="auth__card">
    <p class="brand">Panel strony<span>psychoterapia-pajak.pl</span></p>
    <?php foreach (flashes() as [$t, $m]): ?><p class="msg msg--<?= e($t) ?>" role="alert"><?= e($m) ?></p><?php endforeach; ?>

    <?php if ($view === 'login'): ?>
      <h1>Zaloguj się</h1>
      <form method="post" action="index.php?a=login" class="stack">
        <?= csrf_field() ?>
        <div class="fld"><label class="lbl" for="l">Login</label><input id="l" name="login" autocomplete="username" required autofocus></div>
        <div class="fld"><label class="lbl" for="p">Hasło</label><input id="p" type="password" name="pass" autocomplete="current-password" required></div>
        <button class="btn btn--primary btn--full">Zaloguj</button>
      </form>
      <p class="small muted">Zapomniałaś hasła? Skontaktuj się z osobą, która opiekuje się stroną.</p>

    <?php elseif (is_file(SETUP_KEY)): ?>
      <h1>Utwórz konto</h1>
      <p class="small">Ten ekran pojawia się tylko raz. Wpisz klucz instalacyjny od osoby, która wdrożyła stronę, i ustaw swój login oraz hasło.</p>
      <form method="post" action="index.php?a=setup" class="stack">
        <?= csrf_field() ?>
        <div class="fld"><label class="lbl" for="k">Klucz instalacyjny</label><input id="k" name="key" autocomplete="off" required></div>
        <div class="fld"><label class="lbl" for="l">Login</label><input id="l" name="login" autocomplete="username" required></div>
        <div class="fld"><label class="lbl" for="p">Hasło (min. <?= MIN_PASS_LEN ?> znaków, litery i cyfry)</label><input id="p" type="password" name="pass" autocomplete="new-password" minlength="<?= MIN_PASS_LEN ?>" required></div>
        <div class="fld"><label class="lbl" for="p2">Powtórz hasło</label><input id="p2" type="password" name="pass2" autocomplete="new-password" required></div>
        <button class="btn btn--primary btn--full">Utwórz konto</button>
      </form>
    <?php else: ?>
      <h1>Panel nie jest skonfigurowany</h1>
      <p class="small">Brak konta administratora i klucza instalacyjnego. Osoba wdrażająca stronę musi utworzyć plik <code>data/setup.key</code> z losowym kluczem (instrukcja w README).</p>
    <?php endif; ?>
  </div>
</main>

<?php else: ?>
<header class="top">
  <button class="top__menu" type="button" data-nav-toggle aria-expanded="false" aria-controls="side">Menu</button>
  <p class="brand">Panel strony<span>psychoterapia-pajak.pl</span></p>
  <div class="top__right">
    <a class="btn btn--ghost" href="../" target="_blank" rel="noopener">Zobacz stronę ↗</a>
    <form method="post" action="index.php?a=logout"><?= csrf_field() ?><button class="btn btn--link">Wyloguj</button></form>
  </div>
</header>

<div class="app">
  <nav class="side" id="side" aria-label="Sekcje">
    <p class="side__h">Treści strony</p>
    <?php foreach ($schema as $k => $s): ?><a href="?s=<?= e($k) ?>"<?= $view === $k ? ' aria-current="page"' : '' ?>><?= e($s['label']) ?></a><?php endforeach; ?>
    <p class="side__h">Inne</p>
    <a href="?s=zdjecia"<?= $view === 'zdjecia' ? ' aria-current="page"' : '' ?>>Zdjęcia</a>
    <a href="?s=kopie"<?= $view === 'kopie' ? ' aria-current="page"' : '' ?>>Poprzednie wersje</a>
    <a href="?s=haslo"<?= $view === 'haslo' ? ' aria-current="page"' : '' ?>>Zmiana hasła</a>
  </nav>

  <main class="main" id="main">
    <h1><?= e($title) ?></h1>
    <?php foreach (flashes() as [$t, $m]): ?><p class="msg msg--<?= e($t) ?>" role="<?= $t === 'err' ? 'alert' : 'status' ?>"><?= e($m) ?></p><?php endforeach; ?>

    <?php if (isset($schema[$view])):
        $sec = $schema[$view];
        $c = content_load();
        $draft = $_SESSION['draft'][$view] ?? null; unset($_SESSION['draft'][$view]);
    ?>
      <?php if (!empty($sec['intro'])): ?><p class="intro"><?= e($sec['intro']) ?></p><?php endif; ?>
      <form method="post" action="index.php?a=save" class="stack" data-form>
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="<?= e($view) ?>">
        <?php foreach ($sec['fields'] as $fd):
            $path = explode('.', $fd['path']);
            $val = $draft !== null ? path_get($draft, $path) : path_get($c, $path);
            if ($val === null) $val = $fd['type'] === 'list' ? [] : '';
            echo render_field($fd, $val, $path);
        endforeach; ?>
        <div class="savebar">
          <button class="btn btn--primary">Zapisz zmiany</button>
          <span class="savebar__hint" data-dirty hidden>Masz niezapisane zmiany</span>
        </div>
      </form>

    <?php elseif ($view === 'zdjecia'): $c = content_load(); ?>
      <p class="intro">Wgraj zdjęcie z komputera lub telefonu (JPG, PNG, WEBP, do 10 MB). Strona sama je zmniejszy i wykadruje. Przed zapisem zobaczysz podgląd kadru.</p>
      <div class="slots">
      <?php foreach ($slots as $key => $s): $cur = $c['images'][$key] ?? $s['default']; $ratio = $s['h'] ? $s['w'] . ' / ' . $s['h'] : '16 / 9'; ?>
        <form class="slot" id="slot-<?= e($key) ?>" method="post" action="index.php?a=image" enctype="multipart/form-data" data-slot data-ratio="<?= e($ratio) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="slot" value="<?= e($key) ?>">
          <input type="hidden" name="MAX_FILE_SIZE" value="10485760">
          <h2><?= e($s['label']) ?></h2>
          <p class="help"><?= e($s['help']) ?></p>
          <div class="slot__preview slot__preview--<?= e($key) ?>">
            <img src="../<?= e($cur['src']) ?>" alt="" data-preview>
          </div>
          <div class="fld"><label class="lbl" for="ph-<?= e($key) ?>">Nowe zdjęcie</label>
            <input id="ph-<?= e($key) ?>" type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-file></div>
          <?php if ($s['h']): ?>
          <div class="row2">
            <div class="fld"><label class="lbl" for="fy-<?= e($key) ?>">Kadr w pionie</label>
              <select id="fy-<?= e($key) ?>" name="fy" data-fy>
                <option value="start">Sama góra</option>
                <option value="top"<?= $s['fy'] === 'top' ? ' selected' : '' ?>>Góra (twarz)</option>
                <option value="center"<?= $s['fy'] === 'center' ? ' selected' : '' ?>>Środek</option>
                <option value="bottom">Dół</option>
              </select></div>
            <div class="fld"><label class="lbl" for="fx-<?= e($key) ?>">Kadr w poziomie</label>
              <select id="fx-<?= e($key) ?>" name="fx" data-fx>
                <option value="left">Lewo</option><option value="center" selected>Środek</option><option value="right">Prawo</option>
              </select></div>
          </div>
          <?php endif; ?>
          <div class="fld"><label class="lbl" for="alt-<?= e($key) ?>">Opis zdjęcia (dla osób niewidomych i Google)</label>
            <input id="alt-<?= e($key) ?>" name="alt" maxlength="200" value="<?= e($cur['alt'] ?? '') ?>"></div>
          <div class="slot__btns">
            <button class="btn btn--primary">Zapisz</button>
            <?php if (!empty($cur['custom'])): ?><button class="btn btn--link" name="restore" value="1" data-confirm="Przywrócić pierwotne zdjęcie?">Przywróć pierwotne</button><?php endif; ?>
          </div>
        </form>
      <?php endforeach; ?>
      </div>

    <?php elseif ($view === 'kopie'):
        $files = glob(BACKUP_DIR . '/content-*.json') ?: [];
        rsort($files); ?>
      <p class="intro">Każdy zapis tworzy kopię poprzedniej wersji (ostatnie <?= BACKUP_KEEP ?>). Jeśli coś pójdzie nie tak, przywróć wcześniejszą wersję. Zdjęcia nie są tu cofane.</p>
      <?php if (!$files): ?><p>Nie ma jeszcze kopii. Pojawią się po pierwszym zapisie.</p><?php else: ?>
      <ul class="backups">
        <?php foreach ($files as $f): $b = basename($f); ?>
        <li><span>Wersja z <?= e(backup_label($b)) ?></span>
          <form method="post" action="index.php?a=restore"><?= csrf_field() ?><input type="hidden" name="file" value="<?= e($b) ?>">
            <button class="btn btn--ghost btn--sm" data-confirm="Przywrócić wersję z <?= e(backup_label($b)) ?>?">Przywróć</button></form></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>

    <?php elseif ($view === 'haslo'): ?>
      <form method="post" action="index.php?a=password" class="stack narrow">
        <?= csrf_field() ?>
        <div class="fld"><label class="lbl" for="o">Obecne hasło</label><input id="o" type="password" name="old" autocomplete="current-password" required></div>
        <div class="fld"><label class="lbl" for="p">Nowe hasło (min. <?= MIN_PASS_LEN ?> znaków, litery i cyfry)</label><input id="p" type="password" name="pass" autocomplete="new-password" minlength="<?= MIN_PASS_LEN ?>" required></div>
        <div class="fld"><label class="lbl" for="p2">Powtórz nowe hasło</label><input id="p2" type="password" name="pass2" autocomplete="new-password" required></div>
        <button class="btn btn--primary">Zmień hasło</button>
      </form>
    <?php endif; ?>
  </main>
</div>
<?php endif; ?>

<script src="assets/admin.js?v=<?= $assetV ?>" defer></script>
</body>
</html>
