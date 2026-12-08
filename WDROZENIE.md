# Wdrożenie strony psychoterapia-pajak.pl krok po kroku

Strona to zwykłe pliki PHP bez bazy danych. Treści są w `data/content.json`, a zdjęcia wgrane w panelu trafiają do `uploads/`.
Obecna strona (WordPress) działa już na hostingu z PHP, więc najpewniej **nie trzeba kupować nowego hostingu**.

## 0. Czego potrzebujesz
- Dostęp do panelu hostingu, na którym stoi obecna strona (login od pani Beaty albo od osoby, która robiła stary WordPress).
- Program FTP (np. FileZilla) albo menedżer plików w panelu hostingu.
- Pliki strony: na GitHubie **Code → Download ZIP** (https://github.com/papeiroo/psychoterapeutka-beata) i rozpakuj.

## 1. Sprawdź hosting
W panelu hostingu sprawdź:
- **PHP 8.1 lub nowszy** (jeśli jest starszy, przełącz wersję w panelu, zwykle to jedno kliknięcie),
- serwer **Apache albo LiteSpeed** (obsługują pliki `.htaccess`; tak jest u większości polskich hostingów: cyber_Folks, home.pl, LH.pl, Zenbox, nazwa.pl).
  Na samym nginx pliki `.htaccess` nie działają i katalog `data/` byłby widoczny z internetu. Wtedy daj znać, przygotuję konfigurację.
- **certyfikat SSL** (Let's Encrypt) dla domeny i subdomeny.

## 2. Kopia starej strony
W panelu hostingu zrób kopię zapasową starej strony (pliki + baza danych WordPressa) i pobierz ją na komputer. Nic nie kasujemy, dopóki nowa strona nie działa.

## 3. Najpierw subdomena testowa (bez przerwy w działaniu strony)
1. Utwórz w panelu subdomenę, np. `nowa.psychoterapia-pajak.pl`, z osobnym katalogiem (np. `nowa/`). Włącz dla niej SSL.
2. Wgraj do tego katalogu pliki z ZIP-a **bez** tych plików (są tylko do podglądu na GitHubie / dla nas):
   `index.html`, `polityka-prywatnosci.html`, `regulamin.html`, `.nojekyll`, `README.md`, `WDROZENIE.md`, `INSTRUKCJA-PANELU.md`, `Instrukcja-panelu-Beata-Pajak.pdf`.
   Koniecznie wgraj pliki ukryte zaczynające się od kropki: `.htaccess`, `data/.htaccess`, `inc/.htaccess`, `uploads/.htaccess`
   (w FileZilli: Serwer → Wymuś pokazywanie ukrytych plików).
3. Uprawnienia: katalogi `data/` i `uploads/` muszą być zapisywalne przez PHP (zwykle 755 dla katalogów, 644 dla plików, nic nie trzeba zmieniać).

## 4. Konto do panelu
1. W menedżerze plików utwórz plik `data/setup.key` i wpisz w nim dowolny losowy ciąg min. 20 znaków (np. z generatora haseł). Nie wysyłaj go nikomu.
2. Wejdź na `https://nowa.psychoterapia-pajak.pl/admin/`, wpisz ten ciąg, potem login i hasło (min. 10 znaków, litery i cyfry).
   Najlepiej, żeby hasło ustawiła pani Beata przy Tobie albo zmieniła je potem w zakładce **Zmiana hasła**. Hasła nie wysyłaj mailem ani SMS-em.
3. Plik `setup.key` usuwa się sam po utworzeniu konta.

## 5. Testy na subdomenie
- [ ] Strona wygląda jak podgląd na GitHub Pages (komputer i telefon).
- [ ] `https://nowa.psychoterapia-pajak.pl/data/content.json` i `/data/users.json` pokazują **403 Forbidden** (to ważne: dane są zablokowane).
- [ ] Panel: zmień jakiś tekst, zapisz, sprawdź na stronie, potem cofnij w zakładce **Poprzednie wersje**.
- [ ] Panel: wgraj próbne zdjęcie w zakładce **Zdjęcia** i przywróć pierwotne.
- [ ] 5 błędnych logowań = blokada 15 min (można pominąć).
- [ ] Formularz kontaktowy (jeśli włączony w zakładce **Kontakt i stopka**): wyślij wiadomość testową i sprawdź, czy doszła na pajak.beata1@onet.pl, także w SPAM-ie.
  Jeśli nie dochodzi: załóż w panelu hostingu skrzynkę `formularz@psychoterapia-pajak.pl` (adres nadawcy z `kontakt.php`). Gdy dalej nie działa, przerobię wysyłkę na SMTP.

## 6. Przełączenie domeny
Gdy wszystko działa:
1. W panelu hostingu zmień katalog główny domeny `psychoterapia-pajak.pl` na katalog nowej strony (albo przenieś stare pliki WordPressa do kopii i wgraj nowe w ich miejsce).
   Zmiana katalogu to najszybszy i najbezpieczniejszy sposób: powrót do starej strony to zmiana jednego ustawienia.
2. Sprawdź `https://psychoterapia-pajak.pl/` i `https://psychoterapia-pajak.pl/admin/` oraz stare adresy, np. `/cennik/` (powinny przekierować do sekcji nowej strony).
3. Bazę WordPressa i stare pliki usuń dopiero po kilku tygodniach spokojnego działania.

## 7. Po uruchomieniu
- Google Search Console: dodaj domenę i zgłoś `https://psychoterapia-pajak.pl/sitemap.xml`.
- Wizytówka Google i profil ZnanyLekarz: sprawdź, czy link do strony jest aktualny.
- Kalendarz ZnanyLekarz: pani Beata generuje kod widżetu w swoim panelu ZnanyLekarz i wkleja go w panelu strony (zakładka **Umów wizytę**).
- Daj pani Beacie `Instrukcja-panelu-Beata-Pajak.pdf`.

## 8. Późniejsze aktualizacje kodu (WAŻNE)
Przy wgrywaniu nowej wersji z GitHuba **nigdy nie nadpisuj**:
- `data/` (tam są treści, które pani Beata zmieniła w panelu, konto i kopie),
- `uploads/` (zdjęcia wgrane w panelu).

Wgrywaj tylko zmienione pliki kodu: `index.php`, `admin/`, `inc/`, `css/`, `js/`, `img/`, `fonts/`, `*.php`, `.htaccess`.
Nowe pola panelu mają w kodzie wartości domyślne, więc działają także ze starszym `data/content.json`.
