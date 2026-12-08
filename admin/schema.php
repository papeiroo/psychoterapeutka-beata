<?php
/**
 * Opis zakładek panelu i pól do edycji. Na tej podstawie panel rysuje formularze
 * i sprawdza zapisywane dane. Ścieżka "a.b" = klucz w data/content.json.
 *
 * Typy pól: text, textarea, rich (tekst z pogrubieniem/listami), email, url, tel,
 *           iban, int, code (kod widżetu), list (powtarzalne pozycje, mogą się zagnieżdżać).
 */
declare(strict_types=1);

function f(string $path, string $type, string $label, array $opt = []): array {
    return ['path' => $path, 'type' => $type, 'label' => $label] + $opt;
}

function admin_schema(): array {
    return [
        'dane' => [
            'label' => 'Dane kontaktowe',
            'intro' => 'Telefon, e-mail, adres i numer konta. Zmiana tutaj zmienia je w całej stronie (nagłówek, kontakt, stopka). Na ten e-mail przychodzą wiadomości z formularza.',
            'fields' => [
                f('contact.name', 'text', 'Imię i nazwisko', ['max' => 80, 'req' => true]),
                f('contact.business', 'text', 'Nazwa gabinetu', ['max' => 120]),
                f('contact.phone', 'tel', 'Telefon', ['help' => 'Np. 503 360 215', 'req' => true]),
                f('contact.email', 'email', 'E-mail (tu przychodzą wiadomości z formularza)', ['req' => true]),
                f('contact.street', 'text', 'Ulica i numer lokalu', ['max' => 120]),
                f('contact.postal', 'text', 'Kod pocztowy', ['max' => 10]),
                f('contact.city', 'text', 'Miasto', ['max' => 60]),
                f('contact.district', 'text', 'Dzielnica', ['max' => 60]),
                f('contact.role', 'text', 'Podpis pod imieniem w logo', ['max' => 40, 'help' => 'Np. psychoterapia']),
                f('contact.award_label', 'text', 'Wyróżnienie przy logo (np. Złota Firma 2026)', ['max' => 40, 'help' => 'Puste = bez odznaki przy logo.']),
                f('contact.award_url', 'text', 'Link do strony wyróżnienia', ['max' => 300]),
                f('contact.google_url', 'text', 'Link do wizytówki Google', ['max' => 300, 'help' => 'Np. https://share.google/… – pomaga Google powiązać stronę z wizytówką.']),
                f('pricing.iban_owner', 'text', 'Odbiorca przelewu', ['max' => 120]),
                f('pricing.iban', 'iban', 'Numer konta', ['help' => '26 cyfr, spacje są dozwolone']),
                f('contact.zl_url', 'url', 'Adres profilu na ZnanyLekarz.pl', ['domain' => 'znanylekarz.pl', 'req' => true]),
                f('seo.title', 'text', 'Tytuł strony w Google', ['max' => 70, 'help' => 'Najlepiej do 60 znaków.']),
                f('seo.description', 'textarea', 'Opis strony w Google', ['max' => 300, 'help' => 'Najlepiej 120–160 znaków.']),
            ],
        ],
        'start' => [
            'label' => 'Góra strony i powitanie',
            'intro' => 'Pierwszy ekran strony obok zdjęcia, powitanie i pas z cytatem na zdjęciu lasu.',
            'fields' => [
                f('hero.eyebrow', 'text', 'Mały napis nad imieniem', ['max' => 80]),
                f('hero.lead', 'textarea', 'Tekst pod imieniem', ['max' => 400]),
                f('hero.badge', 'text', 'Plakietka przy zdjęciu', ['max' => 40, 'help' => 'Puste = bez plakietki.']),
                f('hero.photo_hint', 'text', 'Napis na zdjęciu po najechaniu myszką', ['max' => 30, 'help' => 'Np. Poznaj mnie']),
                f('hero.cta', 'text', 'Napis na przyciskach „Umów wizytę” (menu i góra strony)', ['max' => 30, 'req' => true]),
                f('hero.facts', 'list', 'Trzy wyróżniki pod przyciskami', ['item' => 'Wyróżnik', 'max_items' => 4, 'fields' => [
                    f('title', 'text', 'Nagłówek', ['max' => 40]),
                    f('text', 'text', 'Opis', ['max' => 60]),
                ]]),
                f('welcome.html', 'rich', 'Powitanie', ['max' => 1500, 'help' => 'Puste = sekcja powitania jest ukryta na stronie.']),
                f('band.quote', 'textarea', 'Cytat na zdjęciu', ['max' => 300]),
                f('band.button', 'text', 'Napis na przycisku pod cytatem', ['max' => 40]),
                f('band2.quote', 'textarea', 'Cytat na zdjęciu z koniczyną (pod „Zakresem pomocy”)', ['max' => 300, 'help' => 'Puste = pas jest ukryty.']),
                f('band2.button', 'text', 'Przycisk pod cytatem z koniczyną', ['max' => 40, 'help' => 'Puste = bez przycisku.']),
                f('band3.quote', 'textarea', 'Cytat na zdjęciu z makami (przed „Umów wizytę”)', ['max' => 300, 'help' => 'Puste = pas jest ukryty.']),
                f('band3.button', 'text', 'Przycisk pod cytatem z makami', ['max' => 40, 'help' => 'Puste = bez przycisku.']),
                f('band4.quote', 'textarea', 'Cytat na zdjęciu łąki (przed stopką)', ['max' => 300, 'help' => 'Puste = pas jest ukryty.']),
                f('band4.button', 'text', 'Przycisk pod cytatem na łące', ['max' => 40, 'help' => 'Puste = bez przycisku.']),
            ],
        ],
        'omnie' => [
            'label' => 'O mnie',
            'fields' => [
                f('about.eyebrow', 'text', 'Mały napis nad nagłówkiem', ['max' => 40]),
                f('about.title', 'text', 'Nagłówek', ['max' => 80]),
                f('about.timeline', 'list', 'Wykształcenie i doświadczenie', ['item' => 'Pozycja', 'max_items' => 10, 'fields' => [
                    f('title', 'text', 'Nazwa', ['max' => 100]),
                    f('text', 'text', 'Opis', ['max' => 140]),
                ]]),
                f('about.html', 'rich', 'Tekst – część 1', ['max' => 5000]),
                f('about.html2', 'rich', 'Tekst – część 2 (ciąg dalszy)', ['max' => 5000, 'help' => 'Może zostać puste.']),
                f('about.private', 'textarea', 'Prywatnie (pod tekstem, kursywą)', ['max' => 400, 'help' => 'Puste = bez tego akapitu.']),
                f('about.quote', 'textarea', 'Wyróżniony cytat (na końcu sekcji)', ['max' => 300, 'help' => 'Puste = bez cytatu.']),
            ],
        ],
        'metody' => [
            'label' => 'Moje metody',
            'fields' => [
                f('methods.eyebrow', 'text', 'Mały napis nad nagłówkiem', ['max' => 40]),
                f('methods.title', 'text', 'Nagłówek', ['max' => 80]),
                f('methods.items', 'list', 'Metody', ['item' => 'Metoda', 'max_items' => 8, 'fields' => [
                    f('title', 'text', 'Nazwa', ['max' => 60]),
                    f('text', 'textarea', 'Opis', ['max' => 500]),
                ]]),
                f('methods.path_title', 'text', 'Nagłówek ścieżki „Jak wygląda terapia”', ['max' => 80]),
                f('methods.path_sub', 'text', 'Podtytuł pod nagłówkiem ścieżki', ['max' => 120, 'help' => 'Puste = bez podtytułu.']),
                f('methods.path', 'list', 'Etapy terapii (nasiono → kiełek → roślina → drzewo)', ['item' => 'Etap', 'max_items' => 4, 'help' => 'Pusta lista = ścieżka jest ukryta.', 'fields' => [
                    f('title', 'text', 'Nazwa', ['max' => 40]),
                    f('text', 'textarea', 'Opis', ['max' => 200]),
                ]]),
            ],
        ],
        'pomoc' => [
            'label' => 'Zakres pomocy',
            'intro' => 'Każda pozycja pojawia się też w menu „Zakres pomocy”.',
            'fields' => [
                f('help.eyebrow', 'text', 'Mały napis nad nagłówkiem', ['max' => 40]),
                f('help.title', 'text', 'Nagłówek', ['max' => 80]),
                f('help.intro', 'textarea', 'Tekst pod nagłówkiem', ['max' => 300]),
                f('help.items', 'list', 'Formy pomocy', ['item' => 'Forma pomocy', 'max_items' => 8, 'fields' => [
                    f('title', 'text', 'Nazwa', ['max' => 80, 'req' => true]),
                    f('meta', 'text', 'Liczba spotkań', ['max' => 80]),
                    f('text', 'textarea', 'Opis', ['max' => 700]),
                    f('tags', 'text', 'Słowa kluczowe (oddziel przecinkami)', ['max' => 150]),
                ]]),
            ],
        ],
        'opinie' => [
            'label' => 'Opinie',
            'intro' => 'Ocenę i liczbę opinii przepisz z profilu ZnanyLekarz. Liczba 0 ukrywa ocenę na stronie.',
            'fields' => [
                f('contact.rating', 'text', 'Średnia ocena', ['max' => 4, 'help' => 'Np. 5,0']),
                f('contact.reviews', 'int', 'Liczba opinii', ['min' => 0, 'maxv' => 99999]),
                f('reviews.eyebrow', 'text', 'Mały napis nad nagłówkiem', ['max' => 40]),
                f('reviews.title', 'text', 'Nagłówek', ['max' => 80]),
                f('reviews.text', 'textarea', 'Tekst', ['max' => 300]),
                f('reviews.button', 'text', 'Napis na przycisku do opinii', ['max' => 50]),
            ],
        ],
        'cennik' => [
            'label' => 'Cennik',
            'intro' => 'Grupy cen (np. „Spotkania indywidualne”) i pozycje w nich. Numer konta zmienisz w „Dane kontaktowe”.',
            'fields' => [
                f('pricing.eyebrow', 'text', 'Mały napis nad nagłówkiem', ['max' => 40]),
                f('pricing.title', 'text', 'Nagłówek', ['max' => 80]),
                f('pricing.groups', 'list', 'Grupy cennika', ['item' => 'Grupa', 'max_items' => 6, 'fields' => [
                    f('title', 'text', 'Nazwa grupy', ['max' => 60, 'req' => true]),
                    f('items', 'list', 'Pozycje', ['item' => 'Pozycja', 'max_items' => 15, 'fields' => [
                        f('name', 'text', 'Usługa', ['max' => 90, 'req' => true]),
                        f('note', 'text', 'Czas / dopisek', ['max' => 40, 'help' => 'Np. 50 minut']),
                        f('price', 'text', 'Cena', ['max' => 20, 'help' => 'Np. 240 zł']),
                    ]]),
                ]]),
                f('pricing.payment_title', 'text', 'Płatność – nagłówek', ['max' => 40]),
                f('pricing.payment_text', 'textarea', 'Płatność – tekst', ['max' => 400]),
            ],
        ],
        'wizyta' => [
            'label' => 'Umów wizytę (ZnanyLekarz)',
            'intro' => 'Kalendarz wolnych terminów z ZnanyLekarz. Kod widżetu skopiuj z panelu ZnanyLekarz i wklej poniżej. Bez kodu przycisk prowadzi na Twój profil.',
            'fields' => [
                f('booking.eyebrow', 'text', 'Mały napis nad nagłówkiem', ['max' => 40]),
                f('booking.title', 'text', 'Nagłówek', ['max' => 80]),
                f('booking.text', 'textarea', 'Tekst', ['max' => 500]),
                f('booking.steps', 'list', 'Kroki rezerwacji', ['item' => 'Krok', 'max_items' => 5, 'fields' => [
                    f('title', 'text', 'Krok', ['max' => 60]),
                    f('text', 'text', 'Dopisek', ['max' => 80]),
                ]]),
                f('booking.alt_title', 'text', 'Ramka z telefonem – nagłówek', ['max' => 40, 'help' => 'Np. Wolisz porozmawiać?']),
                f('booking.alt_label', 'text', 'Ramka z telefonem – mały napis nad numerem', ['max' => 30]),
                f('booking.cal_title', 'text', 'Okienko kalendarza – nagłówek', ['max' => 60]),
                f('booking.cal_text', 'textarea', 'Okienko kalendarza – tekst przed kliknięciem (gdy kod widżetu jest wklejony)', ['max' => 300, 'help' => 'Link do polityki prywatności dopisuje się sam.']),
                f('booking.cal_button', 'text', 'Okienko kalendarza – przycisk', ['max' => 40]),
                f('booking.direct_button', 'text', 'Przycisk pod kalendarzem (link do profilu)', ['max' => 50]),
                f('booking.soon_text', 'textarea', 'Okienko kalendarza – tekst, gdy kodu widżetu jeszcze nie ma', ['max' => 300]),
                f('booking.soon_button', 'text', 'Okienko kalendarza – przycisk, gdy kodu jeszcze nie ma', ['max' => 60]),
                f('booking.widget', 'code', 'Kod widżetu ZnanyLekarz', ['help' => 'Wklej cały kod z panelu ZnanyLekarz (zwykle zaczyna się od <a … class="zl-url" …>). Puste = przycisk prowadzi do profilu.']),
            ],
        ],
        'kontrakt' => [
            'label' => 'Kontrakt terapeutyczny',
            'intro' => 'Punkty kontraktu pojawiają się jako rozwijane pytania i w menu „Kontrakt”.',
            'fields' => [
                f('contract.eyebrow', 'text', 'Mały napis nad nagłówkiem', ['max' => 40]),
                f('contract.title', 'text', 'Nagłówek', ['max' => 80]),
                f('contract.intro', 'textarea', 'Wstęp', ['max' => 800]),
                f('contract.note', 'textarea', 'Dopisek pod wstępem', ['max' => 400]),
                f('contract.items', 'list', 'Punkty kontraktu', ['item' => 'Punkt', 'max_items' => 16, 'fields' => [
                    f('title', 'text', 'Tytuł', ['max' => 60, 'req' => true]),
                    f('html', 'rich', 'Treść', ['max' => 2500]),
                ]]),
            ],
        ],
        'gabinet' => [
            'label' => 'Gabinet',
            'fields' => [
                f('office.eyebrow', 'text', 'Mały napis nad nagłówkiem', ['max' => 40]),
                f('office.title', 'text', 'Nagłówek', ['max' => 100]),
                f('office.items', 'list', 'Informacje o gabinecie', ['item' => 'Informacja', 'max_items' => 3, 'fields' => [
                    f('title', 'text', 'Nagłówek', ['max' => 60]),
                    f('text', 'text', 'Opis', ['max' => 100]),
                ]]),
                f('office.hours_title', 'text', 'Nagłówek godzin przyjęć', ['max' => 60]),
                f('office.hours', 'list', 'Godziny przyjęć', ['item' => 'Dzień', 'max_items' => 7, 'help' => 'Dni wpisz słownie, np. „Poniedziałek – wtorek” albo „Środa”. Godziny w formacie 9:00. Pusta lista = sekcja godzin ukryta.', 'fields' => [
                    f('days', 'text', 'Dzień lub zakres dni', ['max' => 40]),
                    f('from', 'text', 'Od (np. 9:00)', ['max' => 5]),
                    f('to', 'text', 'Do (np. 15:00)', ['max' => 5]),
                ]]),
                f('office.hours_note', 'text', 'Dopisek pod godzinami', ['max' => 120]),
                f('office.map_query', 'text', 'Adres dla mapy i trasy', ['max' => 160, 'help' => 'Najlepiej nazwa gabinetu z Google i adres.']),
                f('office.route_button', 'text', 'Przycisk „Wyznacz trasę”', ['max' => 30]),
                f('office.map_button', 'text', 'Przycisk „Pokaż mapę”', ['max' => 30]),
                f('office.gallery_title', 'text', 'Nagłówek nad zdjęciami gabinetu', ['max' => 60]),
                f('office.lightbox_caption', 'text', 'Podpis pod powiększonym zdjęciem', ['max' => 80, 'help' => 'Puste = podpisem jest opis zdjęcia.']),
            ],
        ],
        'prywatnosc' => [
            'label' => 'Polityka prywatności',
            'intro' => 'Treść strony „Polityka prywatności” (link w stopce). Przycisk „Śródtytuł” robi nagłówek punktu. Tekst to szablon – warto, by sprawdził go prawnik.',
            'fields' => [
                f('privacy.title', 'text', 'Tytuł strony', ['max' => 80, 'req' => true]),
                f('privacy.updated', 'text', 'Data ostatniej aktualizacji', ['max' => 40, 'help' => 'Np. grudzień 2026']),
                f('privacy.html', 'rich', 'Treść', ['max' => 30000]),
            ],
        ],
        'regulamin' => [
            'label' => 'Regulamin',
            'intro' => 'Treść strony „Regulamin” (link w stopce). Tekst to szablon – warto, by sprawdził go prawnik.',
            'fields' => [
                f('terms.title', 'text', 'Tytuł strony', ['max' => 80, 'req' => true]),
                f('terms.updated', 'text', 'Data ostatniej aktualizacji', ['max' => 40, 'help' => 'Np. grudzień 2026']),
                f('terms.html', 'rich', 'Treść', ['max' => 30000]),
            ],
        ],
        'cookies' => [
            'label' => 'Baner cookies',
            'intro' => 'Tekst okienka o plikach cookies, które pojawia się przy pierwszej wizycie na stronie.',
            'fields' => [
                f('cookies.title', 'text', 'Nagłówek', ['max' => 80, 'req' => true]),
                f('cookies.text', 'textarea', 'Tekst', ['max' => 500, 'req' => true]),
            ],
        ],
        'kontakt' => [
            'label' => 'Kontakt i stopka',
            'fields' => [
                f('contactsec.show', 'bool', 'Pokaż sekcję „Kontakt” z formularzem nad stopką', ['help' => 'Wyłączone = sekcji nie ma na stronie; telefon i e-mail są w stopce i w „Umów wizytę”.']),
                f('contactsec.eyebrow', 'text', 'Mały napis nad nagłówkiem', ['max' => 40]),
                f('contactsec.title', 'text', 'Nagłówek', ['max' => 60]),
                f('contactsec.text', 'textarea', 'Tekst', ['max' => 400]),
                f('contactsec.signature', 'text', 'Podpis (nad imieniem)', ['max' => 60]),
                f('contactsec.topics', 'textarea', 'Tematy do wyboru w formularzu (każdy w nowej linii)', ['max' => 800]),
                f('contactsec.consent', 'textarea', 'Tekst zgody pod formularzem', ['max' => 300, 'help' => 'Link do polityki prywatności dopisuje się sam.']),
                f('contactsec.submit', 'text', 'Napis na przycisku wysyłania', ['max' => 30]),
                f('footer.help_title', 'text', 'Stopka: nagłówek pomocy w kryzysie', ['max' => 60]),
                f('footer.help', 'list', 'Stopka: telefony pomocy', ['item' => 'Telefon', 'max_items' => 4, 'fields' => [
                    f('label', 'text', 'Opis', ['max' => 60]),
                    f('number', 'tel', 'Numer'),
                ]]),
            ],
        ],
    ];
}

/** Miejsca na zdjęcia: wymiary docelowe (szer. x wys.; wys. null = bez kadrowania). */
function image_slots(): array {
    return [
        'portrait' => ['label' => 'Zdjęcie w kółku (góra strony)', 'w' => 900, 'h' => 900, 'fy' => 'top',
                       'help' => 'Najlepiej zdjęcie portretowe z twarzą. Kadrujemy do kwadratu (wyświetla się w kółku).',
                       'default' => ['src' => 'img/ja-693x1024.jpg', 'alt' => 'Beata Pająk – psychoterapeutka']],
        'halo'     => ['label' => 'Rozmyte tło górnej części strony', 'w' => 1600, 'h' => null, 'fy' => 'center',
                       'help' => 'Spokojne, poziome zdjęcie natury (łąka, kwiaty, liście). Wyświetla się rozmyte, za zdjęciem w kółku i tekstem.', 'default' => ['src' => 'img/Kwiaty.jpg', 'alt' => '']],
        'about'    => ['label' => 'Zdjęcie w sekcji „O mnie”', 'w' => 800, 'h' => 1000, 'fy' => 'center',
                       'help' => 'Pionowe (4:5), z zaokrągloną górą.', 'default' => ['src' => 'img/Motyl.jpg', 'alt' => '']],
        'band'     => ['label' => 'Tło pasa z cytatem', 'w' => 1920, 'h' => null, 'fy' => 'center',
                       'help' => 'Szerokie zdjęcie krajobrazu. Przyciemniamy je, żeby tekst był czytelny.', 'default' => ['src' => 'img/Las.jpg', 'alt' => '']],
        'band2'    => ['label' => 'Tło pasa z koniczyną', 'w' => 1920, 'h' => null, 'fy' => 'center',
                       'help' => 'Szerokie, zielone zdjęcie. Przyciemniamy je na zielono, żeby tekst był czytelny.', 'default' => ['src' => 'img/Koniczyna.jpg', 'alt' => '']],
        'band3'    => ['label' => 'Tło pasa z makami', 'w' => 1920, 'h' => null, 'fy' => 'center',
                       'help' => 'Szerokie zdjęcie łąki lub kwiatów.', 'default' => ['src' => 'img/Mak.jpg', 'alt' => '']],
        'bg_methods'  => ['label' => 'Rozmyte tło sekcji „Moje metody”', 'w' => 1600, 'h' => null, 'fy' => 'center',
                       'help' => 'Zdjęcie natury. Na stronie jest mocno rozmyte i rozjaśnione.', 'default' => ['src' => 'img/Las.jpg', 'alt' => '']],
        'bg_reviews'  => ['label' => 'Rozmyte tło sekcji „Opinie”', 'w' => 1600, 'h' => null, 'fy' => 'center',
                       'help' => 'Zdjęcie natury. Na stronie jest mocno rozmyte i rozjaśnione.', 'default' => ['src' => 'img/Kwiaty.jpg', 'alt' => '']],
        'bg_contract' => ['label' => 'Rozmyte tło sekcji „Kontrakt”', 'w' => 1600, 'h' => null, 'fy' => 'center',
                       'help' => 'Zdjęcie natury. Na stronie jest mocno rozmyte i rozjaśnione.', 'default' => ['src' => 'img/Kwiaty.jpg', 'alt' => '']],
        'band4'    => ['label' => 'Tło pasa przed stopką (łąka z kwiatami)', 'w' => 1920, 'h' => null, 'fy' => 'center',
                       'help' => 'Szerokie zdjęcie krajobrazu, najlepiej o świcie lub zachodzie.', 'default' => ['src' => 'img/Laka.jpg', 'alt' => '']],
        'booking'  => ['label' => 'Zdjęcie w sekcji „Umów wizytę”', 'w' => 1400, 'h' => null, 'fy' => 'center',
                       'help' => 'Jasne, spokojne zdjęcie (np. herbata, poranek). Wyświetla się na całym tle sekcji, z jasną mgiełką pod tekstem.', 'default' => ['src' => 'img/Herbata.jpg', 'alt' => '']],
        'office'   => ['label' => 'Zdjęcie gabinetu (sekcja „Kontrakt”)', 'w' => 1280, 'h' => 960, 'fy' => 'center',
                       'help' => 'Poziome (4:3). Tu warto wgrać prawdziwe zdjęcie gabinetu.',
                       'default' => ['src' => 'img/gabinet-pokoj.jpg', 'alt' => 'Gabinet psychoterapii: turkusowe fotele, czarny stolik, lampa, dużo roślin przy oknie i obraz z polem lawendy']],
        'gallery1' => ['label' => 'Galeria gabinetu – zdjęcie 1 (sekcja „Gabinet”)', 'w' => 1600, 'h' => null, 'fy' => 'center',
                       'help' => 'Miniatura jak plakat; po kliknięciu powiększa się.', 'default' => ['src' => 'img/gabinet-pokoj.jpg', 'alt' => 'Gabinet psychoterapii: turkusowe fotele, czarny stolik, lampa, dużo roślin przy oknie i obraz z polem lawendy']],
        'gallery2' => ['label' => 'Galeria gabinetu – zdjęcie 2 (sekcja „Gabinet”)', 'w' => 1600, 'h' => null, 'fy' => 'center',
                       'help' => 'Miniatura jak plakat; po kliknięciu powiększa się.', 'default' => ['src' => 'img/gabinet-fotel.jpg', 'alt' => 'Gabinet: turkusowy fotel z poduszką, rośliny i obraz z polem lawendy na ścianie']],
    ];
}
