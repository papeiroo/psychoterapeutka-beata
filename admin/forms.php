<?php
/**
 * Rysowanie pól formularza na podstawie schematu i walidacja zapisu.
 */
declare(strict_types=1);

function field_name(array $parts): string {
    $n = 'f';
    foreach ($parts as $p) $n .= '[' . $p . ']';
    return $n;
}

function render_field(array $f, $value, array $nameParts, int $depth = 0): string {
    $type = $f['type'];
    $name = field_name($nameParts);
    $id = 'fld-' . substr(md5($name), 0, 10);
    $req = !empty($f['req']) ? ' required' : '';
    $max = isset($f['max']) ? ' maxlength="' . (int)$f['max'] . '"' : '';
    $help = isset($f['help']) ? '<p class="help">' . e($f['help']) . '</p>' : '';
    $label = '<label class="lbl" for="' . $id . '">' . e($f['label']) . (!empty($f['req']) ? ' <em>*</em>' : '') . '</label>';

    switch ($type) {
        case 'list':
            return render_list($f, is_array($value) ? $value : [], $nameParts, $depth);
        case 'textarea':
            $rows = max(2, min(10, (int)ceil(mb_strlen((string)$value) / 70) + 1));
            return '<div class="fld">' . $label . '<textarea id="' . $id . '" name="' . e($name) . '" rows="' . $rows . '"' . $max . $req . '>' . e($value) . '</textarea>' . $help . '</div>';
        case 'code':
            return '<div class="fld">' . $label . '<textarea class="code" id="' . $id . '" name="' . e($name) . '" rows="6" spellcheck="false" maxlength="5000">' . e($value) . '</textarea>' . $help . '</div>';
        case 'rich':
            return '<div class="fld rich" data-rich>' . '<span class="lbl" id="' . $id . '-l">' . e($f['label']) . '</span>'
                . '<div class="rich__bar" role="toolbar" aria-label="Formatowanie">'
                . '<button type="button" data-cmd="bold" title="Pogrubienie"><b>B</b></button>'
                . '<button type="button" data-cmd="italic" title="Kursywa"><i>K</i></button>'
                . '<button type="button" data-cmd="formatBlock" data-val="h3" title="Śródtytuł">Śródtytuł</button>'
                . '<button type="button" data-cmd="insertUnorderedList" title="Lista punktowana">• Lista</button>'
                . '<button type="button" data-cmd="createLink" title="Link">Link</button>'
                . '<button type="button" data-cmd="removeFormat" title="Wyczyść formatowanie">Wyczyść</button>'
                . '</div>'
                . '<div class="rich__area" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="' . $id . '-l">' . $value . '</div>'
                . '<textarea name="' . e($name) . '" hidden>' . e($value) . '</textarea>'
                . '<p class="help">Nowy akapit: Enter. Zaznacz tekst i kliknij B, aby go pogrubić.</p>' . $help . '</div>';
        case 'bool':
            return '<div class="fld"><label class="chk"><input type="hidden" name="' . e($name) . '" value="0"><input type="checkbox" name="' . e($name) . '" value="1"' . (!empty($value) ? ' checked' : '') . '> <span>' . e($f['label']) . '</span></label>' . $help . '</div>';
        case 'int':
            return '<div class="fld fld--short">' . $label . '<input id="' . $id . '" type="number" inputmode="numeric" name="' . e($name) . '" value="' . e($value) . '" min="' . (int)($f['min'] ?? 0) . '" max="' . (int)($f['maxv'] ?? 999999) . '"' . $req . '>' . $help . '</div>';
        default:
            $it = ['email' => 'email', 'url' => 'url', 'tel' => 'tel'][$type] ?? 'text';
            $ac = $type === 'iban' ? ' inputmode="numeric" maxlength="40"' : $max;
            return '<div class="fld">' . $label . '<input id="' . $id . '" type="' . $it . '" name="' . e($name) . '" value="' . e($value) . '"' . $ac . $req . '>' . $help . '</div>';
    }
}

function render_list(array $f, array $items, array $nameParts, int $depth): string {
    $ph = '__i' . $depth . '__';
    $row = function ($item, $idx) use ($f, $nameParts, $depth) {
        $h = '<div class="list__item" data-item><div class="list__head"><span class="list__title">' . e($f['item']) . ' <span data-num></span></span>'
           . '<span class="list__tools">'
           . '<button type="button" class="ico" data-up title="Przesuń wyżej" aria-label="Przesuń wyżej">↑</button>'
           . '<button type="button" class="ico" data-down title="Przesuń niżej" aria-label="Przesuń niżej">↓</button>'
           . '<button type="button" class="ico ico--del" data-del title="Usuń" aria-label="Usuń">Usuń</button>'
           . '</span></div><div class="list__body">';
        foreach ($f['fields'] as $sf) {
            $h .= render_field($sf, $item[$sf['path']] ?? ($sf['type'] === 'list' ? [] : ''), array_merge($nameParts, [$idx, $sf['path']]), $depth + 1);
        }
        return $h . '</div></div>';
    };
    $html = '<fieldset class="list list--d' . $depth . '" data-list data-max="' . (int)($f['max_items'] ?? 50) . '" data-ph="' . $ph . '">'
          . '<legend>' . e($f['label']) . '</legend><div class="list__items" data-items>';
    foreach (array_values($items) as $i => $item) $html .= $row($item, $i);
    $html .= '</div><template data-tpl>' . $row([], $ph) . '</template>'
          . '<button type="button" class="btn-add" data-add>+ Dodaj: ' . e(mb_strtolower($f['item'])) . '</button></fieldset>';
    return $html;
}

/**
 * Odczyt i sprawdzenie wartości z POST. Zwraca wartość albo rzuca InvalidArgumentException.
 */
function parse_field(array $f, $raw, string $where) {
    $label = $where . $f['label'];
    switch ($f['type']) {
        case 'list':
            $out = [];
            foreach (is_array($raw) ? $raw : [] as $item) {
                if (!is_array($item)) continue;
                $row = [];
                foreach ($f['fields'] as $sf) {
                    $row[$sf['path']] = parse_field($sf, $item[$sf['path']] ?? null, $label . ' › ');
                }
                // pomijamy całkiem puste pozycje
                $filled = array_filter($row, fn($v) => is_array($v) ? count($v) > 0 : trim((string)$v) !== '');
                if ($filled) $out[] = $row;
            }
            if (count($out) > ($f['max_items'] ?? 50)) throw new InvalidArgumentException($label . ': za dużo pozycji.');
            return $out;
        case 'rich':
            $v = sanitize_rich(is_string($raw) ? $raw : '');
            if (mb_strlen(strip_tags($v)) > ($f['max'] ?? 5000)) throw new InvalidArgumentException($label . ': tekst jest za długi.');
            return $v;
        case 'code':
            [$code, $err] = sanitize_widget(is_string($raw) ? $raw : '');
            if ($err) throw new InvalidArgumentException($label . ': ' . $err);
            return $code;
        case 'bool':
            return (string)$raw === '1';
        case 'int':
            $v = trim((string)$raw);
            if ($v === '') $v = '0';
            if (!preg_match('/^\d+$/', $v)) throw new InvalidArgumentException($label . ': wpisz liczbę.');
            $n = (int)$v;
            if ($n < ($f['min'] ?? 0) || $n > ($f['maxv'] ?? 999999)) throw new InvalidArgumentException($label . ': liczba poza zakresem.');
            return $n;
    }

    $v = is_string($raw) ? $raw : '';
    $v = str_replace(["\r\n", "\r", "\0"], ["\n", "\n", ''], $v);
    $v = $f['type'] === 'textarea' ? trim(preg_replace('/[ \t]+/', ' ', $v)) : trim(preg_replace('/\s+/u', ' ', $v));
    $v = preg_replace('/[\x{0001}-\x{0008}\x{000B}\x{000C}\x{000E}-\x{001F}\x{007F}]/u', '', $v) ?? '';
    if (!empty($f['req']) && $v === '') throw new InvalidArgumentException($label . ': pole jest wymagane.');
    if (isset($f['max']) && mb_strlen($v) > $f['max']) throw new InvalidArgumentException($label . ': maksymalnie ' . $f['max'] . ' znaków.');
    if ($v === '') return '';

    switch ($f['type']) {
        case 'email':
            if (!filter_var($v, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException($label . ': nieprawidłowy adres e-mail.');
            break;
        case 'url':
            if (!filter_var($v, FILTER_VALIDATE_URL) || !preg_match('~^https://~i', $v)) throw new InvalidArgumentException($label . ': adres musi zaczynać się od https://');
            if (!empty($f['domain'])) {
                $host = strtolower((string)parse_url($v, PHP_URL_HOST));
                if ($host !== $f['domain'] && !str_ends_with($host, '.' . $f['domain'])) throw new InvalidArgumentException($label . ': adres musi być z domeny ' . $f['domain'] . '.');
            }
            break;
        case 'tel':
            if (!preg_match('/^\+?[\d ()-]{3,20}$/', $v)) throw new InvalidArgumentException($label . ': nieprawidłowy numer telefonu.');
            break;
        case 'iban':
            $d = preg_replace('/[\s-]/', '', $v);
            if (str_starts_with(strtoupper($d), 'PL')) $d = substr($d, 2);
            if (!preg_match('/^\d{26}$/', $d)) throw new InvalidArgumentException($label . ': numer konta musi mieć 26 cyfr.');
            // suma kontrolna IBAN (mod 97)
            $chk = substr($d, 2) . '2521' . substr($d, 0, 2);
            $mod = 0;
            foreach (str_split($chk, 7) as $part) $mod = (int)(($mod . $part) % 97);
            if ($mod !== 1) throw new InvalidArgumentException($label . ': numer konta ma błąd (sprawdź cyfry).');
            $v = substr($d, 0, 2) . ' ' . trim(chunk_split(substr($d, 2), 4, ' '));
            break;
    }
    return $v;
}

/* ---------- zdjęcia ---------- */

/** Wczytuje, obraca, kadruje i zapisuje zdjęcie jako JPEG. Zwraca ścieżkę względną. */
function process_upload(array $file, array $slot, string $slotKey, string $fx, string $fy): string {
    if (!isset($file['error']) || is_array($file['error'])) throw new InvalidArgumentException('Nie wybrano pliku.');
    $errs = [UPLOAD_ERR_INI_SIZE => 'Plik jest za duży.', UPLOAD_ERR_FORM_SIZE => 'Plik jest za duży.', UPLOAD_ERR_NO_FILE => 'Nie wybrano pliku.', UPLOAD_ERR_PARTIAL => 'Plik wgrał się tylko częściowo. Spróbuj ponownie.'];
    if ($file['error'] !== UPLOAD_ERR_OK) throw new InvalidArgumentException($errs[$file['error']] ?? 'Błąd wgrywania pliku.');
    if (!is_uploaded_file($file['tmp_name'])) throw new InvalidArgumentException('Nieprawidłowy plik.');
    if ($file['size'] > 10 * 1024 * 1024) throw new InvalidArgumentException('Plik jest za duży (maks. 10 MB).');

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpeg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) throw new InvalidArgumentException('Dozwolone są tylko zdjęcia JPG, PNG lub WEBP.');
    $info = @getimagesize($file['tmp_name']);
    if (!$info || $info[0] < 1 || $info[1] < 1) throw new InvalidArgumentException('Plik nie jest poprawnym zdjęciem.');
    [$w, $h] = $info;
    if ($w * $h > 40_000_000) throw new InvalidArgumentException('Zdjęcie ma zbyt dużą rozdzielczość (maks. 40 Mpx).');
    $minW = min(600, $slot['w']);
    if ($w < $minW / 1.5 || $h < 300) throw new InvalidArgumentException('Zdjęcie jest za małe. Wgraj większe (min. ok. ' . $minW . ' px szerokości).');

    @ini_set('memory_limit', '512M');
    $src = match ($allowed[$mime]) {
        'jpeg' => @imagecreatefromjpeg($file['tmp_name']),
        'png'  => @imagecreatefrompng($file['tmp_name']),
        'webp' => @imagecreatefromwebp($file['tmp_name']),
    };
    if (!$src) throw new InvalidArgumentException('Nie udało się odczytać zdjęcia.');

    // obrót wg EXIF (zdjęcia z telefonu)
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($file['tmp_name']);
        $rot = [3 => 180, 6 => -90, 8 => 90][(int)($exif['Orientation'] ?? 1)] ?? 0;
        if ($rot) { $r = imagerotate($src, $rot, 0); if ($r) { imagedestroy($src); $src = $r; } }
    }
    $w = imagesx($src); $h = imagesy($src);

    // kadrowanie
    $tw = $slot['w']; $th = $slot['h'];
    $sx = 0; $sy = 0; $sw = $w; $sh = $h;
    $pos = ['start' => 0.0, 'top' => 0.18, 'center' => 0.5, 'bottom' => 1.0, 'left' => 0.0, 'right' => 1.0];
    if ($th !== null) {
        $ratio = $tw / $th;
        if ($w / $h > $ratio) { $sw = (int)round($h * $ratio); $sx = (int)round(($w - $sw) * ($pos[$fx] ?? 0.5)); }
        else { $sh = (int)round($w / $ratio); $sy = (int)round(($h - $sh) * ($pos[$fy] ?? 0.5)); }
        $dw = min($tw, $sw); $dh = (int)round($dw / $ratio);
    } else {
        $dw = min($tw, $w); $dh = (int)round($h * $dw / $w);
    }

    $dst = imagecreatetruecolor($dw, $dh);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); // tło dla przezroczystych PNG
    imagecopyresampled($dst, $src, 0, 0, $sx, $sy, $dw, $dh, $sw, $sh);
    imagedestroy($src);
    imageinterlace($dst, true);

    if (!is_dir(UPLOAD_DIR)) @mkdir(UPLOAD_DIR, 0755, true);
    $name = $slotKey . '-' . date('Ymd') . '-' . bin2hex(random_bytes(5)) . '.jpg';
    $ok = imagejpeg($dst, UPLOAD_DIR . '/' . $name, 82);
    if ($ok && function_exists('imagewebp')) {
        @imagewebp($dst, UPLOAD_DIR . '/' . substr($name, 0, -4) . '.webp', 78); // lżejsza wersja dla nowoczesnych przeglądarek
    }
    imagedestroy($dst);
    if (!$ok) throw new RuntimeException('Nie udało się zapisać zdjęcia (uprawnienia katalogu uploads/).');
    return UPLOAD_URL . '/' . $name;
}

/** Usuwa wcześniej wgrany plik (tylko z katalogu uploads/). */
function delete_upload(string $src): void {
    if (!preg_match('~^' . preg_quote(UPLOAD_URL, '~') . '/([a-z]+-\d{8}-[a-f0-9]{10}\.jpg)$~', $src, $m)) return;
    $path = UPLOAD_DIR . '/' . $m[1];
    if (is_file($path)) @unlink($path);
    $webp = substr($path, 0, -4) . '.webp';
    if (is_file($webp)) @unlink($webp);
}
