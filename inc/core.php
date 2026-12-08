<?php
/**
 * Wspólne funkcje strony i panelu: odczyt/zapis treści, escapowanie, oczyszczanie HTML.
 * Treści leżą w data/content.json (bez bazy danych). Katalog data/ jest zablokowany .htaccess.
 */
declare(strict_types=1);

const ROOT_DIR     = __DIR__ . '/..';
const DATA_DIR     = ROOT_DIR . '/data';
const CONTENT_FILE = DATA_DIR . '/content.json';
const BACKUP_DIR   = DATA_DIR . '/backup';
const UPLOAD_DIR   = ROOT_DIR . '/uploads';
const UPLOAD_URL   = 'uploads';
const BACKUP_KEEP  = 30;

mb_internal_encoding('UTF-8');

function content_load(): array {
    $raw = @file_get_contents(CONTENT_FILE);
    $data = $raw !== false ? json_decode($raw, true) : null;
    if (!is_array($data)) {
        throw new RuntimeException('Nie można odczytać pliku z treścią strony.');
    }
    return $data;
}

/** Zapis atomowy (plik tymczasowy + rename) z kopią poprzedniej wersji. */
function content_save(array $data): void {
    if (!is_dir(BACKUP_DIR)) { @mkdir(BACKUP_DIR, 0750, true); }
    if (is_file(CONTENT_FILE)) {
        copy(CONTENT_FILE, BACKUP_DIR . '/content-' . date('Ymd-His') . '-' . bin2hex(random_bytes(2)) . '.json');
        $old = glob(BACKUP_DIR . '/content-*.json') ?: [];
        sort($old);
        foreach (array_slice($old, 0, max(0, count($old) - BACKUP_KEEP)) as $f) { @unlink($f); }
    }
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $tmp = CONTENT_FILE . '.tmp' . bin2hex(random_bytes(3));
    if (file_put_contents($tmp, $json, LOCK_EX) === false || !rename($tmp, CONTENT_FILE)) {
        @unlink($tmp);
        throw new RuntimeException('Nie udało się zapisać zmian (brak uprawnień do zapisu w katalogu data/).');
    }
}

/** Escapowanie tekstu do HTML. */
function e($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Tekst z miękkimi spacjami po jednoliterowych spójnikach (typografia polska). */
function t($v): string {
    return preg_replace('/(?<=\s|^)([aiouwzAIOUWZ]) /u', '$1&nbsp;', e($v));
}

function slug(string $s): string {
    $map = ['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z'];
    $s = strtr(mb_strtolower($s), $map);
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    return trim($s, '-') ?: 'pozycja';
}

/** Numer telefonu do linku tel: (dla 9 cyfr dopisuje +48). */
function tel_href(string $phone): string {
    $d = preg_replace('/[^\d+]/', '', $phone);
    if (preg_match('/^\d{9}$/', $d)) { $d = '+48' . $d; }
    return 'tel:' . $d;
}

/** Polska odmiana: 1 opinia, 2–4 opinie, 5+ opinii. */
function plural_pl(int $n, string $one, string $few, string $many): string {
    if ($n === 1) return $one;
    $m10 = $n % 10; $m100 = $n % 100;
    return ($m10 >= 2 && $m10 <= 4 && ($m100 < 12 || $m100 > 14)) ? $few : $many;
}

/**
 * Oczyszczanie prostego HTML z edytora: zostają tylko akapity, pogrubienie, kursywa,
 * listy, przełamania i bezpieczne linki. Wszystko inne jest usuwane (tekst zostaje).
 */
function sanitize_rich(string $html): string {
    $html = trim($html);
    if ($html === '') return '';
    $allowed = ['p' => [], 'br' => [], 'strong' => [], 'em' => [], 'ul' => [], 'ol' => [], 'li' => [], 'a' => ['href'], 'h3' => []];
    $rename  = ['b' => 'strong', 'i' => 'em', 'div' => 'p', 'h2' => 'h3', 'h4' => 'h3'];

    $doc = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><body>' . $html . '</body>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
    libxml_clear_errors();
    $body = $doc->getElementsByTagName('body')->item(0);
    if (!$body) return '';

    $out = new DOMDocument('1.0', 'UTF-8');
    $root = $out->createElement('root');
    $out->appendChild($root);

    $walk = function (DOMNode $src, DOMNode $dst) use (&$walk, $out, $allowed, $rename) {
        foreach ($src->childNodes as $n) {
            if ($n instanceof DOMText) {
                $dst->appendChild($out->createTextNode($n->nodeValue));
                continue;
            }
            if (!$n instanceof DOMElement) continue;
            $tag = strtolower($n->nodeName);
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'template'], true)) continue;
            $tag = $rename[$tag] ?? $tag;
            if (!isset($allowed[$tag])) { $walk($n, $dst); continue; }
            $el = $out->createElement($tag);
            if ($tag === 'a') {
                $href = trim($n->getAttribute('href'));
                // linki zewnętrzne (https), mail, telefon, kotwice i podstrony tej strony (np. polityka-prywatnosci.php)
                if (!preg_match('~^(https?://|mailto:|tel:|#|[a-z0-9_-]+\.(php|html)(#[a-z0-9_-]*)?$)~i', $href)) { $walk($n, $dst); continue; }
                $el->setAttribute('href', $href);
                if (preg_match('~^https?://~i', $href)) {
                    $el->setAttribute('target', '_blank');
                    $el->setAttribute('rel', 'noopener');
                }
            }
            $dst->appendChild($el);
            $walk($n, $el);
        }
    };
    $walk($body, $root);

    $res = '';
    foreach ($root->childNodes as $c) { $res .= $out->saveHTML($c); }
    // luźny tekst poza akapitem owijamy w <p>
    $res = trim(preg_replace('~<p>\s*</p>~', '', $res));
    if ($res !== '' && !preg_match('~^<(p|ul|ol|h3)\b~', $res)) { $res = '<p>' . $res . '</p>'; }
    return $res;
}

/**
 * Kod widżetu ZnanyLekarz: dopuszczamy tylko adresy z domen ZnanyLekarz/Docplanner.
 * Zwraca [kod, błąd].
 */
function sanitize_widget(string $code): array {
    $code = trim(str_replace("\0", '', $code));
    if ($code === '') return ['', null];
    if (mb_strlen($code) > 5000) return [null, 'Kod widżetu jest za długi.'];
    if (stripos($code, '</template') !== false) return [null, 'Kod zawiera niedozwolony znacznik.'];
    if (preg_match('~\bon[a-z]+\s*=~i', $code)) return [null, 'Kod zawiera niedozwolone atrybuty (on…=).'];
    if (preg_match('~javascript:|data:text|<\s*(iframe|object|embed|form|link|meta|style)\b~i', $code)) {
        return [null, 'Kod zawiera niedozwolone elementy.'];
    }
    $okHost = '~^([a-z0-9-]+\.)*(znanylekarz\.pl|docplanner\.com|docplanner\.pl)$~i';
    preg_match_all('~(?:https?:)?//([a-z0-9.-]+)~i', $code, $m);
    foreach ($m[1] as $host) {
        if (!preg_match($okHost, $host)) {
            return [null, 'Kod odwołuje się do obcej domeny (' . $host . '). Dozwolone są tylko adresy ZnanyLekarz / Docplanner.'];
        }
    }
    if (!preg_match('~znanylekarz|docplanner~i', $code)) {
        return [null, 'To nie wygląda na kod widżetu ZnanyLekarz.'];
    }
    return [$code, null];
}

/** Ścieżka do wersji WebP obok pliku (jeśli istnieje), inaczej null. */
function webp_of(string $src): ?string {
    if (!preg_match('~\.(jpe?g|png)$~i', $src)) return null;
    $w = preg_replace('~\.(jpe?g|png)$~i', '.webp', $src);
    return is_file(ROOT_DIR . '/' . $w) ? $w : null;
}

/** <picture> z WebP i zapasowym JPG. $attrs: gotowe atrybuty dla <img> (już escapowane). */
function picture(string $src, string $alt, string $attrs = ''): string {
    $img = '<img src="' . e($src) . '" alt="' . e($alt) . '"' . ($attrs !== '' ? ' ' . $attrs : '') . '>';
    $w = webp_of($src);
    return $w ? '<picture><source srcset="' . e($w) . '" type="image/webp">' . $img . '</picture>' : $img;
}

