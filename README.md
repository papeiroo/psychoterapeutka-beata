# psychoterapia-pajak.pl

Strona gabinetu psychoterapii Beaty Pająk z własnym panelem do edycji treści (PHP, bez bazy danych).

## Wymagania serwera
- PHP 8.1+ z rozszerzeniami: `gd`, `fileinfo`, `dom`, `mbstring`, `json` (standard na polskich hostingach).
- Apache z `.htaccess` (mod_rewrite, mod_headers). Na nginx przenieś reguły z plików `.htaccess` do konfiguracji.
- HTTPS (certyfikat Let's Encrypt). Panel bez HTTPS przekierowuje na HTTPS.
- Działająca funkcja `mail()` albo podmiana w `kontakt.php` na SMTP (PHPMailer).

## Struktura
| Ścieżka | Co to jest |
|---|---|
| `index.php` | strona (szablon), treści czyta z `data/content.json` |
| `admin/` | panel: logowanie, edycja treści, cennik, zdjęcia, kopie, hasło |
| `admin/schema.php` | lista zakładek i pól panelu (tu dodaje się nowe pola) |
| `inc/core.php` | wspólne funkcje: zapis treści, oczyszczanie HTML, walidacja kodu widżetu |
| `data/content.json` | wszystkie treści strony |
| `data/backup/` | automatyczne kopie po każdym zapisie (30 ostatnich) |
| `uploads/` | zdjęcia wgrane w panelu (już zmniejszone, JPG) |
| `kontakt.php` | formularz kontaktowy (adres odbiorcy z panelu; sekcja domyślnie ukryta) |
| `polityka-prywatnosci.php` | polityka prywatności (treść edytowana w panelu) |
| `img/*.webp` | lżejsze wersje zdjęć; panel przy wgrywaniu zapisuje JPG + WebP |

## Wdrożenie (pierwszy raz)
Pełna instrukcja krok po kroku (subdomena testowa, testy, przełączenie domeny, aktualizacje): **[WDROZENIE.md](WDROZENIE.md)**. Skrót:

1. Wgraj pliki na serwer (bez `_zrodlo/` i `CLAUDE.md`).
2. Nadaj PHP prawo zapisu do `data/` i `uploads/` (zwykle 755 dla katalogów, właściciel = użytkownik PHP).
3. Utwórz klucz instalacyjny (jednorazowy):
   ```
   php -r "echo bin2hex(random_bytes(12));" > data/setup.key
   ```
   albo wgraj plik `data/setup.key` z dowolnym losowym ciągiem (min. 20 znaków).
4. Wejdź na `https://psychoterapia-pajak.pl/admin/`, wpisz klucz i ustaw login oraz hasło pani Beaty.
   Klucz usuwa się sam po utworzeniu konta. Hasła nie zapisujemy nigdzie poza panelem (w pliku jest tylko hash).
5. Sprawdź: `https://…/data/content.json` i `https://…/data/users.json` muszą zwracać 403.

## Zapomniane hasło
Usuń `data/users.json`, utwórz nowy `data/setup.key` (punkt 3) i ustaw konto ponownie. Treści zostają.

## RODO
- Strona nie ustawia własnych cookies analitycznych ani reklamowych; brak Google Fonts (czcionki lokalnie).
- Kalendarz ZnanyLekarz i mapa Google ładują się dopiero po kliknięciu, dlatego baner cookies nie jest potrzebny.
- Treść polityki prywatności to szablon do weryfikacji przez prawnika (panel → Polityka prywatności).

## Przekierowania ze starej strony
`.htaccess` przekierowuje (301) stare adresy WordPressa: `/zakres-pomocy/`, `/cennik/`, `/kontrakt-terapeutyczny/`, `/gabinet/`, `/kontakt/` na sekcje nowej strony.

## Bezpieczeństwo (co jest zrobione)
- Hasło: `password_hash` (bcrypt/argon), min. 10 znaków, litery i cyfry.
- Sesja: ciasteczko `HttpOnly`, `Secure`, `SameSite=Strict`, nowe ID po logowaniu, wylogowanie po 2 h bezczynności.
- CSRF: token przy każdym formularzu panelu.
- Limit logowania: 5 błędnych prób w 15 min = blokada na 15 min (per IP).
- Zdjęcia: tylko JPG/PNG/WEBP do 10 MB, sprawdzany typ pliku, ponowne zapisanie przez GD (usuwa metadane i ewentualny ukryty kod), losowe nazwy, w `uploads/` wyłączone wykonywanie PHP.
- Teksty z edytora: dozwolone tylko akapity, pogrubienie, kursywa, listy i linki https/mailto/tel oraz do podstron tej strony (np. polityka-prywatnosci.php).
- Kod widżetu ZnanyLekarz: tylko adresy z domen znanylekarz.pl / docplanner.com, bez atrybutów `on…`.
- Nagłówki: CSP i `X-Frame-Options` w panelu, HSTS, `nosniff`; `data/` i `inc/` zablokowane.
- Repozytorium jest publiczne: `.gitignore` wyklucza konto, klucz, kopie i wgrane zdjęcia.

## Widżet ZnanyLekarz
Kod generuje pani Beata w swoim panelu na ZnanyLekarz i wkleja w panelu strony (zakładka „Umów wizytę”).
Kalendarz ładuje się dopiero po kliknięciu „Pokaż wolne terminy” (zgoda na skrypty zewnętrzne, RODO).
Bez kodu przycisk prowadzi na profil. Gdy skrypt się nie załaduje, zostaje przycisk „Umów przez ZnanyLekarz.pl”.

## Podgląd na GitHub Pages
GitHub Pages nie uruchamia PHP, dlatego w repo są `index.html`, `polityka-prywatnosci.html` i `regulamin.html`: statyczny zrzut strony wygenerowany z `index.php`
(formularz i panel tam nie działają). Na hostingu `.htaccess` ustawia `index.php` jako stronę startową i blokuje `index.html`.
Po zmianach odśwież zrzut:
```
php -S 127.0.0.1:8790 &
FIX='s/polityka-prywatnosci\.php/polityka-prywatnosci.html/g; s/regulamin\.php/regulamin.html/g'
curl -s -H "Host: psychoterapia-pajak.pl" http://127.0.0.1:8790/ | sed "$FIX" > index.html
curl -s -H "Host: psychoterapia-pajak.pl" http://127.0.0.1:8790/polityka-prywatnosci.php | sed "$FIX" > polityka-prywatnosci.html
curl -s -H "Host: psychoterapia-pajak.pl" http://127.0.0.1:8790/regulamin.php | sed "$FIX" > regulamin.html
```

## Test lokalny
```
php -S 127.0.0.1:8790
```
i wejdź na http://127.0.0.1:8790/ oraz /admin/ (na localhost panel działa bez HTTPS).

## Regulamin, polityka prywatności, baner cookies
- `regulamin.php` i `polityka-prywatnosci.php` – treści w `data/content.json` (`terms`, `privacy`), edycja w panelu (zakładki „Regulamin”, „Polityka prywatności”).
- Baner cookies: `inc/cookie-banner.php` + `js/cookies.js`, tekst w panelu (zakładka „Baner cookies”). Wybór w localStorage `pp-cookies` (`all` / `necessary`). „Zgadzam się” ładuje automatycznie elementy z `data-consent-autoload` (mapa Google). Link „Ustawienia cookies” w stopce (`data-cookies-open`) otwiera baner ponownie.
- Dane firmy (CEIDG): NIP 5272338951, REGON 385983895. Adres rejestrowy celowo NIE jest podany na stronie – tylko adres gabinetu.
