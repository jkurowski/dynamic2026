# dynamic-cms — notatki projektu

## ZASADA: zmiany w bazie
- NIE używamy migracji Laravela. Zmiany struktury i danych → pliki `.sql` w `database/sql/` (nazwa `RRRR_MM_DD_NN_opis.sql`).
- Uruchamianie (2026-10-02): panel **/admin/sql** (tylko rola Administrator: lista plików, „Wykonaj wszystkie oczekujące”, „Oznacz jako wykonany”) albo `php artisan sql:wykonaj` (`--lista`, `--oznacz`). Wykonane pliki w tabeli `sql_wykonane` (zakładana sama przy pierwszym użyciu) - każdy plik raz, po kolei, stop na pierwszym błędzie (plik z błędem zostaje „czeka”). Kod: `App\Services\SqlPliki` (dzieli plik na zapytania z pominięciem średników w tekstach i komentarzach), `Admin\Sql\IndexController`, `Console\Commands\SqlWykonaj`. ALTER/CREATE nie cofają się - przed wykonaniem kopia bazy.
- Po dodaniu nowego pliku i puszczeniu go lokalnie RĘCZNIE (mysql) → `php artisan sql:wykonaj --oznacz`, albo od razu `php artisan sql:wykonaj`. Lokalnie wszystkie pliki do `04_sekcje` oznaczone.
- Baza docelowa NIE ma typu JSON → kolumny JSON jako TEXT (cast 'array'), bez `whereJsonContains`/`JSON_*` w zapytaniach. `rodo_rules.forms` zmienione na TEXT (plik 01 poprawiony, lokalnie ALTER), `RodoRules::scopeForForm` szuka kodu formularza przez `LIKE '%"kod"%'`.
- Test 2026-10-02: kopia lar_dynamic z cofniętymi zmianami (58 tabel) → `sql:wykonaj` wykonał wszystkie 11 plików bez błędów (polskie znaki OK), drugie uruchomienie nic nie robi.
- Wykonane lokalnie (2026-10-01): `01_rodo_rules_zawezanie`, `02_clients_is_random_email`, `03_rodo_rules_teksty_dynamic`, `04_pages_front`, `05_aktualnosci` (articles.category + pages id 5), `06_articles_old_id_default` (naprawa 500 przy dodawaniu artykułu), `07_activity_log_nazwa_inwestycji`; 2026-10-02: `01_rodo_rules_link_polityki` (zastąpione przez 02), `02_polityka_prywatnosci` (pages id 6 + link w klauzuli RODO na /polityka-prywatnosci), `03_biura` (cities: address/map_link/file, phone i working_hours TEXT + dane 2 biur), `04_sekcje` (tabela sekcje + uprawnienia sekcja-list/sekcja-edit).

## Repozytorium
- `origin` = https://github.com/jkurowski/dynamic2026.git (od 2026-10-01). Historia zaczyna się od nowa — pierwszy commit `Start projektu dynamic-cms`. Historia Kaltera (kalter2024) tylko lokalnie na gałęzi `kalter-history`, nie wypychać jej do origin.
- `public/remove/` jest w .gitignore (pliki do ręcznego usunięcia).

## Baza danych
- MySQL (Laragon, root bez hasła), baza **`lar_dynamic`** — kopia bazy Kaltera, wyczyszczona z danych i nieużywanych tabel (2026-10-01). 60 tabel.
- Settings (`App\Models\Settings`) to nie tabela, tylko plik `storage/app/settings.json` (Spatie Valuestore).
- Modele, których tabel NIE MA w `lar_dynamic` (moduły wyłączone / do decyzji — wejście w te ekrany panelu da błąd SQL):
  `Board` (boards), `Contact`, `Contract`, `ContractTemplate`, `EmailTemplate`, `EmailTemplateSection`, `Event` (kalendarz CRM),
  `FacebookPage`, `File` (files — ~45 odwołań), `InvestmentTemplates`, `Issue`, `IssueFile`, `Map`, `Note`, `Offer`,
  `Payment`, `PaymentSchedule`, `Recipient`, `Section`, `Template`.

## Środowisko lokalne
- URL: **https**://dynamic-cms.test (Laragon, Apache, PHP 8.2, Laravel 10.48). Vhost `C:/laragon/etc/apache2/sites-enabled/auto.dynamic-cms.test.conf` → ROOT musi wskazywać `.../dynamic-cms/public` (Laragon domyślnie ustawił katalog projektu — wtedy widać listing plików i `.env`).
- Logowanie działa TYLKO po https: `config/session.php` ma `secure=true` i `same_site=none`, po http ciasteczko sesji nie wraca (419 przy logowaniu).
- `.env` lokalny (nie w repo): APP_URL=https://dynamic-cms.test, DB_DATABASE=lar_dynamic, MAIL_MAILER=log.
- `public/.htaccess` jest w .gitignore — lokalnie standardowy plik Laravela.
- Tabela `migrations` w `lar_dynamic` jest pusta (71 migracji „Pending”) — NIE uruchamiać `php artisan migrate`, bo będzie tworzyć istniejące tabele.
- `config/broadcasting.php`: dodane połączenia `log` i `null` (bez nich `package:discover` się wywracał przy BROADCAST_DRIVER=log).

## Stan panelu (test 2026-10-01, wszystkie GET /admin/* bez parametrów jako Administrator)
- Działa (200): strony, galeria, slider, użytkownicy, role, artykuły, boksy, miasta, ustawienia/SEO/social/popup, logi, RODO, external-leads, CRM (klienci, kontakty, zgłoszenia, inbox, statystyki, lejek, kalendarz, oferty), DeveloPro (inwestycje, składniki ceny, firmy, punkty sprzedaży).
- 500 przez brak tabel w `lar_dynamic`: `/admin/file` (files), `/admin/map` (maps), `/admin/contract` (contracts), `/admin/job` (jobofferts), `/admin/settings/facebook` (facebook_pages), `/admin/email/generator` i `/admin/mass-mail` (email_templates), `/admin/crm/jobs` (jobs), `/admin/crm/board` (boards), oraz tabele danych w CRM: kontakty (contacts), zgłoszenia (issues), oferty (offers), kalendarz (events) — sam ekran się otwiera, tabela/kalendarz rzuca błąd.
- 500 bez znaczenia: `*/convert` i `floor/updateids` (konwersja ze starej bazy `old_mysql`), oraz `index`/`create` z `Route::resource` bez tych metod w kontrolerze.
- Zostawione `dd()` w kodzie: `Admin/User/IndexController.php:206` (trasa `admin/user/roles`), `Admin/Crm/Client/IndexController.php:56`, `Facebook/IndexController.php:51`.

## Menu panelu (`admin/layout.blade.php`)
- Usunięte z menu (2026-10-01): Mapa, Oferty pracy, Boksy, Kontakty, Statystyki. Statystyki (`admin/crm/statistics`) — tylko z menu, kod modułu zostaje.
- USUNIĘTE CAŁKOWICIE z kodu (2026-10-01): Mapa (`Map`), Oferty pracy (`Job`, tabela jobofferts), Boksy (`Boxes`), Kontakty CRM (`Contact`), Facebook (`/admin/settings/facebook` + OAuth `auth/facebook/*`, `FacebookPage`, helpery `FbAppInfo`/`FbGetPages`), Pola własne / Słowniki (`/admin/crm/custom-fields`, `CustomField`).
  Razem z kontrolerami, modelami, repozytoriami, requestami, widokami, migracjami (contacts, custom_fields, facebook_pages), zakładkami w ustawieniach/RODO/CRM, grupą ziggy `contact`, wpisem `box` w config/images.php.
  Front: martwe `Front/MapController`, `Front/LocationController` i widoki `front/map`, `front/location` usunięte; z `kariera.blade.php` usunięta sekcja ofert pracy; z homepage usunięte `$boxes`.
  Formularz użytkownika: usunięte pole „Miasto” (lista z custom_fields); kolumna `users.city` w bazie zostaje.
  UWAGA: `admin/crm/jobs` to kolejka zadań Laravela — NIE jest modułem ofert pracy, zostaje.
  Baza: tabele `boxes` i `custom_fields` usunięte (DROP), uprawnienia `box-*` usunięte z `permissions` i `role_has_permissions`, tłumaczenia usunięte. `lar_dynamic` ma teraz 58 tabel.
- Usunięte z górnej belki: Kalendarz, Nowy klient, Nowa oferta + `#modalNewUser` i skrypt modala nowego klienta (`btn-add-user`, `initModal`).
- Menu teraz: CMS (Strony, Aktualności, Slider, Galeria, Użytkownicy, Blokada dostępu, Ustawienia), DeveloCRM (Miasta = biura sprzedaży, Inwestycje, Leads).

## Usunięte widoki starego frontu (2026-10-01, ręcznie)
- 45 widoków: `components/*` (formularze kontaktowe, karty lokali/inwestycji, iframes), `email-templates-json-parser/blocks/*`, `front/email-template-preview`, `front/howtobuy`, `front/offer`, `layouts/iframe`, `layouts/partials/*` (poza header/footer/inline/page-header), `shared/forms/form-note`.
- Panel bez nowych błędów. Do kodu, który nadal wskazuje na usunięte widoki (zadziała dopiero po wpięciu nowego frontu albo do usunięcia):
  front: `Front/HowToBuyController`, `Front/Offer/IndexController`, `Front/EmailTemplatePreviewController`, `front/iframe/*` + `app/View/Components/Iframes/*`, `front/developro/*`, `front/clipboard`, `front/gallery/show`, `front/menupage/kariera`, `layouts/homepage` (cta);
  panel: `app/Helpers/EmailTemplatesJsonParser/Blocks/*` i podgląd w `admin/email/generator/form` (generator i tak bez tabeli email_templates), `admin/crm/issue/show` (shared.forms.form-note; tabela issues nie istnieje);
  `Page::mainmenu()` / `Page::sidemenu()` — nieużywane.

## Usunięte moduły — etap 2 (2026-10-01)
- **Oferty CRM** (`Admin/Crm/Offer`, `Offer`, `OfferRepository`, `OfferService`, `OfferStatus`, `OfferSend`, job `OffersSmsReminder` + wpis w harmonogramie, widok `emails/offer`, panel klienta `Front/Client/Offer`, zakładka „Oferty” w CRM, relacja `Client::offers()`).
- **Zgłoszenia** (`Admin/Crm/Issue`, `Issue`, `IssueFile`, `IssueFileObserver`, `IssueRepository`, `IssueService`, `IssueStatus`, modal `crm/modal/issue`).
- **Generator maili i Mass-mail** (`Admin/Email/GeneratorController`, `Admin/MassMail`, `EmailTemplate(Section)`, observery, repozytorium, `EmailGeneratorService`, cały `app/Helpers/EmailTemplatesJsonParser`, widoki `admin/email`, `admin/mass-mail`, `emails/mass-mail`, `public/js/template-generator*.js`).
- **Szablony maili inwestycji** (`InvestmentTemplates`, widok `investment/templates`, trasy get/update-templates — metod i tak nie było, `template_id` z `$fillable` Investment).
- **Iframe inwestycji** (`Admin/Developro/Iframe`, `Front/IframePageController`, `IframeContactMiddleware`, `IframesRoutesTrait`, `app/View/Components/Iframes/*`, widoki `front/iframe`).
- Front: `HowToBuyController`, `Front/Offer`, `EmailTemplatePreviewController`, `front/menupage/kariera.blade.php`.
- Migracje usuniętych tabel (offers, issues*, issue_files, email_templates*, investment_templates, template_id w investments). W bazie tych tabel i tak nie było.
- `createIframeFromButton()` (app/Helpers/CreateIframeFromButton.php) ZOSTAJE — to osadzanie modelu 3D lokalu, nie moduł iframe.
- Panel po zmianach: 534 trasy, brak nowych błędów.

## Front (nowy szablon) — zasady i mapa sekcji
Zasada: sekcje powtarzające się na kilku podstronach → komponenty Blade `x-...` (anonimowe, `resources/views/components`). Header i footer → `resources/views/layouts/partials`.

### Zasoby (skopiowane z dynamic-front 2026-10-01)
- `public/css/style.css` (+ `style.min.css`), `public/js/{glowny,animacje,formularz,kalkulator,karuzele,mapa,slider,aktualnosci,aktualnosci-domowa}.js`, `public/img/` (222 pliki), `public/fonty/` (Inter).
- Źródła LESS: `resources/less/front/*.less` (31 plików, `style.less` = same importy). Kompilacja: `npx lessc resources/less/front/style.less public/css/style.css` (url-e `../img`, `../fonty` zostają bez zmian i pasują do public/css).
- Bootstrap i jQuery z lokalnych plików CMS (`css/bootstrap.min.css` 5.3.8, `js/jquery.min.js` 3.7.1, `js/bootstrap.bundle.min.js`), nie z CDN.
- W `slider.js`, `karuzele.js`, `aktualnosci.js` ścieżki `img/` zmienione na `/img/` (inaczej psują się na podstronach w podkatalogach).
- Strona NIE jest wielojęzyczna — trasy frontu bez prefiksu języka (`/finansowanie`, nie `/pl/finansowanie`). Grupa Front w `routes/web.php` nie ma już `{locale?}`; z sygnatur metod kontrolerów `Front/*` usunięty parametr `$lang`/`$locale` (Laravel przekazuje parametry trasy po kolei — zostawiony `$locale` dostawałby wartość `{uri}`).
- Linki przez `route()`: `route('index')`, `route('contact')`, `route('aktualnosci.index')`, strony statyczne `route('menu.show', ['uri' => 'finansowanie'])`.
- Trasy frontu zaczynające się od parametru (`{uri}` menu.show, `{slug}/{page}`, `{slug}/d/{property}`, `{property}/notifications`) mają `where(... '(?!admin(?:/|$))...')` — web.php ładuje się PRZED admin.php, bez tego przechwytywały `/admin/...`.
- Z `routes/admin.php` usunięta zdublowana trasa `{uri}` → MenuController (nadpisywała `menu.show`).

### Wspólne sekcje szablonu (analiza wszystkich 10 stron)
| Sekcja | Gdzie w szablonie | W CMS |
|---|---|---|
| Nagłówek + menu mobilne (offcanvas) | wszystkie | `layouts/partials/header.blade.php` (menu z tablicy, aktywna pozycja z `request()->is()`) |
| Stopka | wszystkie | `layouts/partials/footer.blade.php` (menu z tablicy, aktywna pozycja z adresu) |
| Kontakt z formularzem (`section.kontakt`) — identyczna | index, finansowanie, inwestycja, lokal, poznaj-nas, wykończenie | `<x-sekcje.kontakt />` (form → `route('contact.send')` + @csrf; nazwy pól z szablonu: imie, telefon, email, wiadomosc, zgoda-rodo — NIE pasują jeszcze do ContactFormRequest) |
| Kafle Finansowanie / Wykończenie | index (`div.kafle`), inwestycja (`section.kafle.oferta-uzupelniajaca`) | `<x-sekcje.kafle />`, na inwestycji `<x-sekcje.kafle tag="section" class="oferta-uzupelniajaca" aria-label="Dodatkowe usługi" />` |
| Sterowanie mapy (GPS + zoom) — identyczne | index, inwestycja, kontakt | `<x-mapa-sterowanie />` |
| Etykieta sekcji (pinezka + napis) | ~40× na wszystkich | `<x-etykieta class="...">TEKST</x-etykieta>` |
| Przycisk „pigułka” ze strzałką | ~16× | `<x-przycisk-pigulka href="..." class="na-tle">TEKST</x-przycisk-pigulka>` (bez href → span) |
| Ikony SVG: daszek, strzałka przycisku, telefon | nagłówek, wyszukiwarka, hero, formularz | `<x-ikona.daszek />`, `<x-ikona.strzalka />`, `<x-ikona.telefon />` |
| Karta aktualności (karuzela) | index | `<x-karta-aktualnosci :tytul :zajawka :data :link :kategoria :obrazek :webp />` |
| Hero podstrony `section.fin-hero` (ten sam szkielet, inna treść) | finansowanie, poznaj-nas, wykończenie (+ podobny `inwestycja-hero`) | `<x-hero-podstrony class="hero-finansowanie" :sciezka="['Finansowanie' => null]" zdjecie="fin-hero" alt="...">treść kolumny</x-hero-podstrony>` |
| Pasek boczny (FB, IG, motyw, ulubione) — identyczny | wszystkie 10 | `<x-pasek-boczny />` |
| Zdjęcie po lewej + kolumna tekstu `section.partner-wykonczenia` | wykończenie (partner), poznaj-nas (`partner-misja`, `partner-o-nas`) | `<x-sekcje.zdjecie-tekst class="partner-misja" zdjecie="poznaj-misja" alt="...">treść</x-sekcje.zdjecie-tekst>` (opcjonalnie szerokosc/wysokosc, domyślnie 1370×750) |
| Okruszki `nav.okruszki` | wszystkie podstrony | `<x-okruszki :sciezka="['Inwestycje' => route(...), 'Nazwa' => null]" />` („Strona główna” dokładana sama) |
| DO ZROBIENIA: nagłówek podstrony `section.naglowek-strony` (okruszki już są) | aktualnosci, inwestycje, kontakt, lokal, wyszukiwarka (+ okruszki też w fin-hero) | planowane `<x-naglowek-strony>`, `<x-okruszki>` |
| DO ZROBIENIA: nagłówek galerii `naglowek-galerii` | inwestycja, wykończenie (różna treść) | do decyzji |
| Liczby: `section.liczby` (index) vs `section.liczby-firmy` (poznaj-nas) | — | różne, NIE wspólne (index: inline) |
| Wyszukiwarka-pasek (index) vs filtry (wyszukiwarka.html) | — | różne |

### Layouty frontu
- `layouts/front.blade.php` — wspólny (head z SEO, header, footer, skrypty). SEO jak w starym CMS: `@section('seo_title')`, `seo_description`, `seo_robots`, albo `meta_title` → tytuł „{page_title} - {meta_title}”. Klasa body: `@section('body_class', '...')`.
- `layouts/homepage.blade.php` → extends front, body `strona-glowna`. `layouts/page.blade.php` → extends front (podstrony).
- Skrypty wspólne w layoucie: jquery, bootstrap, (stack scripts), animacje.js, glowny.js. Skrypty strony: `@push('scripts')`.

### Strony statyczne (MenuController)
- Rekord w `pages` (model `Page` — observer ustawia slug/uri z tytułu) + widok `resources/views/front/menupage/{uri}.blade.php`. `Front/MenuController@index` (trasa `menu.show`, `/{uri}`) szuka aktywnej strony po `uri`; ma własny widok → ten widok, nie ma → ogólny `front/menupage/strona-tekstowa` (H1 = „Nagłówek H1” albo tytuł, „Sub-Tytuł” = wstęp, treść z edytora; sekcja `po_tresci` dla widoków dziedziczących). Nowe strony tekstowe (regulamin itd.) można więc dodawać samym panelem.
- Panel Strony: pole „Treść” jest opcjonalne (`PageFormRequest`) — strony z własnym widokiem nie mają treści w bazie, a wcześniej nie dało się ich zapisać.
- Finansowanie (2026-10-01): `pages.id=1`, uri `finansowanie`, meta z szablonu; widok `front/menupage/finansowanie.blade.php` (hero, kalkulator raty — js/kalkulator.js, partner kredytowy, kontakt). Struktura HTML = `dynamic-front/finansowanie.html` (329 znaczników, 0 różnic).
- Wykończenie pod klucz (2026-10-01): `pages.id=2`, uri `wykonczenie-pod-klucz`, widok `front/menupage/wykonczenie-pod-klucz.blade.php` (hero, korzyści, partner Complex, galeria realizacji — js/karuzele.js, kontakt). Struktura = szablon (320 znaczników, 0 różnic).
- Poznaj nas (2026-10-01): `pages.id=3`, uri `poznaj-nas`, widok `front/menupage/poznaj-nas.blade.php` (hero, liczby firmy, misja i o nas przez `x-sekcje.zdjecie-tekst`, cytat, nagrody, historia firmy — js/karuzele.js, kontakt). Struktura = szablon (351 znaczników, 0 różnic).
- Stopka: menu z tablicy `$menuStopki`, klasa `aktywny` wyliczana z adresu (jak w szablonie na bieżącej podstronie).
- Konwerter użyty do podstron: scratchpad `podstrona.py` (zamienia img/ → asset(), linki .html → route(), etykiety/pigułki/hero/zdjęcie-tekst/kontakt/kafle → komponenty). Wywołanie: `python podstrona.py <plik> "<Nazwa>" <body_class|""> <js1,js2>`.

### Strona główna (2026-10-01)
- `layouts/homepage.blade.php` (body `strona-glowna` — wymagane przez motyw jasny), `front/homepage/index.blade.php`.
- Podpięte do CMS: slider hero (Slider), aktualności (karuzela), formularz kontaktowy. Nadal statyczne z makiety: wyszukiwarka, inwestycje w sprzedaży, mapa inwestycji, liczby, o nas.
- Weryfikacja: HTML strony głównej ma tę samą strukturę co `dynamic-front/index.html` (622 znaczniki, 0 różnic w tekście; jedyna różnica — „Inwestycje” nie są aktywne na stronie głównej). 81 zasobów → 200.

## Biura sprzedaży = panel Miasta (`/admin/city`, tabela `cities`, 2026-10-02)
- Wyświetlane na froncie: boksy na stronie Kontakt (`front/contact/index`), zakładki biur w `<x-sekcje.kontakt>` (strona główna, Finansowanie, Wykończenie, Poznaj nas), pinezki na mapie biur (Kontakt). Źródło: `City::biura()` (aktywne, wg `sort`; raz na żądanie).
- Pola w panelu: Aktywne (tak/nie), Nazwa (tłumaczona), Adres / Godziny otwarcia / Telefon (mini TinyMCE, `forced_root_block: ''` → linie jako `<br>`, bez `<p>`), Link do Google Maps („Wyznacz trasę”), Kod QR (PNG + WebP bezstratnie, `uploads/biura/`, max 400 px; puste = `img/kod-qr.png` z szablonu; checkbox „Usuń kod QR”), lat, lng, Kolejność. Stare kolumny cities (email, phone2, address_line_*, contact_*, footer, short_message, completed) zostają w bazie, usunięte z formularza.
- Telefon: w zakładkach numery zamieniane na linki `tel:` (`City::telefonZLinkami()`), na stronie Kontakt jak wpisano.
- Mapa biur: `City::pozycjaNaMapie()` przelicza lat/lng na % na obrazku `img/mapa.jpg` — kalibracja liniowa na 2 punktach w `config/mapa.php` (pinezki biur z szablonu + współrzędne z OpenStreetMap). Mapa okazała się w przybliżeniu geograficzna (skala zgodna z cos 52°). Przy zmianie obrazka mapy — nowe punkty kalibracji.
- Teksty generowane: zakładka „Biuro {nazwa}”, dymek na mapie „Biuro Sprzedaży {nazwa}” (w szablonie „Biuro w Warszawie” — odmiany nie da się wyliczyć z nazwy).
- `cities` używają też inwestycje (`investments.city_id`, lista miast w formularzu inwestycji) — dlatego rozbudowa tej tabeli, nie nowa.
- Test 2026-10-02: panel (lista, formularz, zapis z QR, usunięcie QR, walidacja) w transakcji; Chrome Windows — boksy Kontakt, pinezki 52.4%/42.3% i 44.6%/78.3% (= szablon), przełączanie zakładek na Poznaj nas, konsola czysta. Struktura stron = szablon.

## Slider hero na stronie głównej (2026-10-02)
- Panel → Slider: Tytuł (duży napis), Lokalizacja (pole `text`, mały napis nad tytułem), Przycisk: adres (`link`, puste = lista inwestycji), napis (`link_button`, puste = „Zobacz inwestycję”), otwieranie (`link_target`), zdjęcie + ALT, Status (1 = aktywny), kolejność (sortowanie listy). Wyciemnienie/kolor ukryte (nieużywane w nowym szablonie).
- Zdjęcie: kadr 5:3 jak w szablonie — `config('images.slider.rozmiary')` 1920×1152, 1280×768, 768×461, każdy JPG (q85) + WebP (q80): `uploads/slider/{szer}/plik.jpg` i `uploads/slider/{szer}/webp/plik.webp`, miniatura do panelu `uploads/slider/thumbs/` 400×240. Kod: `SliderService::upload`, usuwanie plików `Slider::usunPliki()` (observer `deleted`, podmiana zdjęcia).
- Front: `Slider::slajdyHero()` → aktywne slajdy z panelu, a gdy brak — 4 slajdy z makiety. Pierwszy renderuje Blade (SEO), cała lista w `window.slajdyHero` dla `public/js/slider.js` (nie ma już tablicy na sztywno w JS). Przełączanie podmienia srcset (WebP/JPG), ALT, lokalizację, tytuł, link, target i napis przycisku; licznik „1 / N” z liczby slajdów.
- Test 2026-10-02 (Chrome Windows): 2 slajdy z panelu — przełączanie OK, konsola czysta; po usunięciu slajdów pliki skasowane, strona wraca do slajdów z makiety. W bazie 0 slajdów.

## Ustalenia z klientem — Aktualności (poczta, folder „Dynamic Investment”, maile 20.05–21.08.2026)
- Umowa, Załącznik nr 1 (Etap 1): klient sam edytuje w CMS treści, grafiki, **aktualności**, dane kontaktowe i treść raty. Do tego instrukcja CMS i jedno szkolenie.
- 15.07 (decyzja): podstrona Aktualności i publikowanie zostają, ale **na start nie ma ich w menu głównym**. Dostęp przez sekcję na stronie głównej i link w stopce (tak jest w szablonie). Pozycję w menu można przywrócić, jeśli będą publikować regularnie.
- Strona główna: desktop — karuzela ze strzałkami (wpisów może być więcej niż 3); mobile (09.08) — tylko 1 wpis.
- Klient przewiduje rzadkie publikacje, więc sekcja musi dobrze wyglądać przy 1–3 wpisach. Treści dostarcza klient, obecne teksty to draft.
- NIE ustalono w mailach: kategorii/plakietek, pól wpisu, paginacji, filtrów, SEO. Źródło: Figma (desktop 9tV8G3SpEvQRq4vmZG3osH, podstrona Aktualności node 802-175; mobile 6hOLzQF6peoLxnX9C8i59d) albo szablon `dynamic-front/aktualnosci.html` — lub dopytać klienta.

## Formularze kontaktowe — wzorzec z C:\laragon\www\poligonowa (analiza 2026-10-01)
Uwaga: w poligonowa poprawki formularzy są NIEZACOMMITOWANE (git log ich nie pokazuje) — źródłem jest drzewo robocze.
- Jeden formularz dla wszystkich kontekstów (kontakt, inwestycja, lokal, schowek) → `POST /kontakt` (`contact.send`), throttle 10/min. Kontroler `Front/Contact/IndexController@send` → `store()`.
- Różnice kontekstów = ukryte pola: `page` (nazwa strony → client_msg.source), `investment_id`, `property_id`, `back`, `clipboard`. Budynek/piętro/lokal backend bierze z modelu Property (nie z formularza).
- „Wyślij i wróć” = ukryte pole `back=1` → `redirect()->back()->with('success')`; bez niego → `redirect()->route('contact')`.
- Klient: `ClientRepository::createClient` — `firstOrNew` po e-mailu (brak e-maila → `noemail_{uuid}@example.com`, `is_random_email`), `ClientMessage` z `user_id=0` (Skrzynka szuka 0), `arguments` (cast array): investment/building/floor/property_id, rooms, area + UTM.
- RODO: `ClientObserver` czyta pola `rule_{id}` z żądania → `client_rules` (status 1/2, duration z `rodo_rules.time`, ip, referer, tekst klauzuli). Bez `rule_*` NIE tworzy zgód (w dynamic-cms obecny observer tworzy fałszywe zgody 1–3 — do naprawy). Klauzule w formularzu z `RodoRules::forFormAndInvestment()`, walidacja `requiredForFormAndInvestment()` (ten sam zestaw).
- Mail do biura: `NotificationRecipients` (office_emails inwestycji, inaczej `page_email`), `ChatSend`. Powiadomienie w panelu: `PropertyNotification` / `ContactNotification` (trait `DescribesFormSubmission`).
- reCAPTCHA v3 tylko gdy klucze w panelu (`ReCaptchaV3::isConfigured()`).
- Pomijamy (zależne od usuniętych modułów / opcjonalne): `LeadAutoResponder` (EmailTemplate), RemarketingPayload, LeadAssigner, touchpoints, CampaignTracker.
### Wdrożone w dynamic-cms (2026-10-01)
- Decyzje: jedno pole „Imię i nazwisko” (`name`), telefon wymagany, e-mail opcjonalny (brak → `noemail_{uuid}@example.com` + `clients.is_random_email=1`), klauzule RODO z bazy. BEZ: auto-maila do klienta, remarketingu, przypisywania handlowca, UTM/ścieżki kampanii.
- `Front\ContactController`: `index` (strona Kontakt, `pages.uri=kontakt`), `send` (wszystkie formularze), `property` (stara trasa, zgodność), `store` → `ClientRepository::createClient` + mail `ChatSend` (adresaci `Services\Mail\NotificationRecipients`: office_emails inwestycji, inaczej `page_email` z ustawień) + powiadomienie w panelu (lokal → `PropertyNotification`, inwestycja → `ContactNotification`, inaczej użytkownicy z rolą „Administrator”).
- `ContactFormRequest`: name, phone, email (nullable), message, page, back, investment_id, property_id; reCAPTCHA tylko gdy klucze w panelu; `rule_{id}` wymagane = te same klauzule co w widoku (`RodoRules::requiredForFormAndInvestment`).
- `ClientRepository::createClient`: `client_msg.user_id=0`, `source` = pole `page`, `arguments` (JSON jako tekst — panel czyta `json_decode`) z lokalu (investment/building/floor/property_id, rooms, area) albo `investment_id` z formularza; zgodność z ProcessLeads/API/panelem zachowana.
- `ClientObserver` (z poligonowa): zgody tylko z pól `rule_*`; przy ponownym zgłoszeniu stare zgody → status 2 + canceled_at.
- Widoki: `<x-formularz-kontaktowy strona="" :investment-id :property-id :back />` (karta formularza, jedna na stronę), `<x-sekcje.kontakt :strona="$page->title" />` (back=true domyślnie — „Wyślij i wróć”), strona `front/contact/index.blade.php` (main class `ma-pasek-boczny` przez `@section('main_class')`).
- `public/js/formularz.js`: walidacja name/phone/email/message i zgód `[data-wymagana]`, prawdziwy POST, token reCAPTCHA v3 przed wysyłką (`data-recaptcha`), blokada podwójnej wysyłki, przewinięcie do komunikatu po powrocie.
- Trasy POST /kontakt i /kontakt/{property}: `throttle:10,1`.
- UWAGA: w ustawieniach panelu brak `page_email` — formularz bez inwestycji zapisze klienta, ale mail nie wyjdzie (błąd w logu `email`). Ustawić w Ustawienia → SEO.
- Polityka prywatności: NASZA strona `/polityka-prywatnosci` (pages id 6, widok `polityka-prywatnosci` dziedziczy po `strona-tekstowa`, treść z panelu Strony — na razie pusta). Link w klauzuli RODO id 1 → `/polityka-prywatnosci` (nowa karta). Treść = skrypt Cookiebot (deklaracja cookies) w widoku `front/menupage/polityka-prywatnosci` — dokładnie jak na obecnej stronie klienta, gdzie CAŁA polityka to ten skrypt (decyzja 2026-10-02). Na `dynamic-cms.test` Cookiebot pokazuje błąd „domain is not authorized”, dopóki domena nie zostanie dopisana w Cookiebot Manager (konto klienta) — nie obchodzić. Właściwy tekst polityki (administrator, cele, prawa RODO) — od klienta, wkleić w panelu nad deklaracją.
- Do zrobienia: obowiązek informacyjny w `rodo_settings` to „Lorem ipsum”.

## Aktualności (2026-10-01)
- Panel (`admin/article`): pole Kategoria (`articles.category`, lista `Article::KATEGORIE`: NOWA INWESTYCJA, DZIENNIK INWESTYCJI, PORADNIK). Zdjęcie przycinane do 2 rozmiarów, każdy JPG (q85) + WebP (q80), z `orientate()` (EXIF z telefonu):
  - big 1170×602 → `uploads/articles/` + `uploads/articles/webp/` (strona wpisu),
  - thumb 896×504 → `uploads/articles/thumbs/` + `thumbs/webp/` (karuzela na stronie głównej: kadr 896×504; lista: kadr 350×320 / panorama 683×360 na telefonie, object-fit: cover).
  Rozmiary: `config/images.php` → `article`. Kod: `ArticleService::upload`.
- Front: `/aktualnosci` (lista, 6 na stronę, paginacja serwerowa `?strona=N` — komponent `<x-paginacja>`; `js/aktualnosci.js` z szablonu to atrapa paginacji, NIE dołączamy), `/aktualnosci/{slug}` (wpis; 404 dla ukrytych), karuzela na stronie głównej (9 najnowszych; sekcja znika, gdy brak wpisów). Trasy tylko index/show.
- Model `Article`: `scopeOpublikowane()` (status 1, wg „Data wyświetlenia”, inaczej data dodania), `link()`, `dataPublikacji()`, `zdjecie($rozmiar, $webp)` (bez zdjęcia → obrazek z szablonu).
- Komponenty: `<x-karta-wpisu :wpis>` (lista), `<x-karta-aktualnosci>` (karuzela).
- Strona wpisu (`front/article/show`) NIE ma szablonu HTML (tylko Figma, node 802-175) — złożona z elementów szablonu + `resources/less/front/wpis.less` (typografia treści). Do porównania z Figmą.
- LESS → CSS: `C:/laragon/www/dynamic-front/node_modules/.bin/lessc resources/less/front/style.less public/css/style.css` oraz `--clean-css ... public/css/style.min.css` (uruchamiać z katalogu dynamic-front). Kompilacja odtwarza style.css 1:1 (różnią się tylko końce linii).
- Wpisy testowe `[TEST] ...` (id 1–3) dodane przez panel do sprawdzenia frontu — usunięcie: `php <scratchpad>/test_aktualnosci.php usun` albo z panelu.

## Dziennik aktywności (LogsActivity, wzorzec poligonowa, 2026-10-01)
- `AppServiceProvider`: `Activity::saving` robi `merge` danych żądania (wcześniej `collect` NADPISYWAŁ properties → ginęła lista zmian).
- Modele z LogsActivity (logFillable + logOnlyDirty + dontSubmitEmptyLogs): Budynki, Piętra, Aktualności inwestycji, Firmy inwestycji, Podstrony inwestycji, Płatności inwestycji, Biura sprzedaży, Plany inwestycji, Składniki ceny, Kalendarz, Inwestycje (było „Investycje”), Powierzchnia, Klienci (bez password/remember_token), Użytkownicy (bez password/remember_token), Zgody RODO (tylko status/duration/months/canceled_at), Galerie, Strony, Slider, + spoza poligonowa: Aktualności, Miasta, Klauzule RODO.
  Inwestycje/Powierzchnia/Klienci: opis zmian po polsku z `App\Services\Activity\ActivityChangeDescriber` (skopiowany z poligonowa, bez Offer/Issue). Galerie/Strony/Slider/Aktualności: polskie opisy + `subject_title` w properties.
- Ekran `admin/logs`: `LogRepository` i widok z poligonowa — kolumny Nazwa, Akcja (DODANO/ZAKTUALIZOWANO/USUNIĘTO), Co się zmieniło; bez przycisków Excel/CSV (jak w poligonowa). Etykiety `badge-method-created/updated/deleted` w `admin.less` (+ dopisane na końcu `admin.min.css` — ten plik był minifikowany innym narzędziem, nie przebudowywać go lessc).
- `InvestmentRepository::getDataTable` (log inwestycji): `data_get`, „System” bez sprawcy. `Crm/Client/RodoController`: historia zgód bez błędnego filtra `causer_id = client_id`.

## Przeglądarka do testów
- Do testów używać Chrome na **Windows** (ten sam komputer co Laragon). Podłączone są dwie przeglądarki: Windows i macOS — domyślnie sesja bywa podpięta pod macOS, który NIE widzi `*.test` (strona błędu).
- Przed testem: `list_connected_browsers` → `select_browser` z przeglądarką `osPlatform: "Windows"` (2026-10-01: deviceId `930cfff7-d5f6-4563-bea9-c1d60da2f426`, „Browser 1”).
- ZAWSZE tylko Chrome na Windows — także do stron zewnętrznych (np. obecna strona klienta). NIGDY nie używać Chrome na macOS. Gdy Windows nie jest podłączony — zatrzymać się i poprosić użytkownika o podłączenie, nie przełączać się na macOS.

## Stos
- Laravel (PHP), widoki Blade w `resources/views`. Laravel Mix buduje tylko `resources/js/app.js` → `public/js/app.js` (czat, Echo/Pusher).
- Pliki `.less` w `public/css` kompilowane są poza Mixem (watcher w IDE) do par `.css` / `.min.css` (+ `.map`). Skrypty CMS też mają pary `x.js` / `x.min.js`.
- Panel: `resources/views/admin/layout.blade.php` (Bootstrap 5.3.8 lokalnie, jQuery, jQuery UI, `cms.min.js`, `admin.min.css`).
- Panel klienta: `resources/views/front/auth/client/layouts/layout.blade.php` (te same zasoby co panel + `client.min.css`).
- Logowanie: `resources/views/layouts/auth/layout.blade.php` (`auth.css`, `cms/logo-biale.png`, `cms/login-bg.png`).
- Stary front: `layouts/page.blade.php`, `layouts/homepage.blade.php`, `layouts/partials/*` (header, footer, cta, clipboard), `resources/views/front/*`, `resources/views/components/property-*`.

## Nowy szablon frontu: `C:\laragon\www\dynamic-front`
- Statyczny HTML (10 podstron) z Figmy. Opis i zasady: `dynamic-front/README.md`.
- Bootstrap 5.3.3 + jQuery 3.7.1 z CDN (CMS ma lokalnie Bootstrap 5.3.8 w `public/css/bootstrap.min.css`).
- Zasoby szablonu (nazwy nie kolidują z plikami CMS):
  - `css/style.css`, `css/style.min.css` (kompilowane z `less/style.less`, 31 plików LESS)
  - `js/`: glowny, animacje, formularz, kalkulator, karuzele, mapa, slider, aktualnosci, aktualnosci-domowa
  - `img/`: ~222 pliki (WebP + JPG/PNG fallback, SVG, favicony)
  - `fonty/`: Inter (woff2) — uwaga: katalog `fonty`, a nie `fonts` jak w CMS
  - `czesci/`: glowa, naglowek, stopka, kontakt → do zamiany na partiale Blade
- Strona główna wymaga klasy `strona-glowna` na `body`. Linki wewnętrzne (`*.html`) trzeba podmienić na trasy.

## Porządki przed instalacją szablonu (zadanie 1)
- `public/img/` — wyczyszczone w całości (stary front). Panel CMS nie korzysta z `public/img`.
- Do usunięcia (stary front albo pliki bez żadnych odwołań w kodzie) — 42 pliki PRZENIESIONE do `public/remove/` (z zachowaniem struktury katalogów), do ręcznego usunięcia:
  - css: `aos.*`, `glightbox.min.css`, `history.min.min.css` (duplikat), `slick.*`, `styles.*`
  - css/less-partials: `developro.less`, `footer.less`, `header.*`, `popup.*`, `slick.less`, `slider.*`
  - fonts: `fontawesome-webfont.woff2` (brak odwołań)
  - js: `aos.*`, `main.*`, `slick.*`, `glightbox.min.js`, `circle.js`, `custom.*`, `echo.*`, `notifications.*`, `sortable.*`, `jsonUsers.json` (używany tylko w nieładowanym `routes/admin_old.php`)
- Zostają (używa ich CMS):
  - css: `admin.*`, `auth.*`, `bootstrap.min.css(.map)`, `client.*`, `datatables.*`, `history.*` (historia ceny — WAŻNE, zostaje), `jquery-ui.min.css`, `leaflet.*`, `images/` (lightbox w admin.css + markery leaflet), `less-partials/inline.*` (edycja inline na froncie), `less-partials/modal-table.*`
  - js: `app.*`, `board.*`, `bootstrap.bundle.min.js(.map)`, `calendar.*`, `client-calendar.*`, `cms.*`, `datatables.*`, `fineuploader.*`, `funnel-graph.*`, `inputmask.min.js`, `jquery.min.js`, `jquery-ui.min.js`, `leaflet.*`, `moment.*`, `pl.js`, `polish.json`, `template-generator.*`, `typeahead.*`, `validation.*`, katalogi `editor/` (TinyMCE), `fullcalendar/`, `datepicker/`, `bootstrap-select/`, `ui/`, `plan/` (imagemapster — plany w panelu i na froncie)
  - fonts: feather, line-awesome (`la-*`), fontawesome (eot/svg/ttf/woff — dla inline.css)
  - `public/cms/` w całości

## Decyzje (2026-10-01)
- `admin/web-generator` i `layouts/iframe` (ładują stary `styles.min.css`) — nieważne, nie poprawiamy.
- `css/history.*` zostaje — używa go `front/developro/investment_property` (historia ceny).
- Starego frontu (`resources/views/front`, `layouts/page|homepage`, `layouts/partials`) na razie nie ruszamy.
- Naprawione: `layouts/app.blade.php` wskazywał nieistniejące `/css/bootstrap.css` i `/js/jquery.js` → teraz `asset()` do `bootstrap.min.css`, `admin.min.css`, `jquery.min.js`.
- Usunięte: `public/laragon.pem`, `public/laragon-łancuch.pem` (certyfikaty w katalogu publicznym, nigdzie nieużywane).
- Style popupu i slidera były tylko w starym `styles.less` — przy nowym froncie trzeba je odtworzyć, jeśli funkcje mają zostać.

## Wersje bibliotek w public (stan 2026-10-01, najnowsza wg npm)
Zasada: aktualizujemy tylko Bootstrap, jQuery, Inputmask, Moment, datepicker. Reszty (jQuery UI, DataTables, FullCalendar, TinyMCE, Underscore, typeahead itd.) NIE ruszamy bez decyzji.

| Biblioteka | Plik | Jest | Najnowsza | Uwagi |
|---|---|---|---|---|
| Bootstrap | css/bootstrap.min.css, js/bootstrap.bundle.min.js (+ .map) | **5.3.8** | 5.3.8 | zaktualizowane 2026-10-01; szablon frontu ma w CDN 5.3.3 |
| jQuery | js/jquery.min.js | 3.7.1 | 4.0.0 | ZOSTAJE 3.7.1 (najnowsza 3.x). jQuery 4 usuwa $.trim/$.isFunction/$.isArray/$.parseJSON — używają ich validation.js, typeahead, imagemapster, jQuery UI 1.12. Przejście na 4.x dopiero po aktualizacji tych wtyczek |
| jQuery UI | js/jquery-ui.min.js, css/jquery-ui.min.css | 1.12.1 | 1.14.2 | stara; w js/ui/ jest druga kopia 1.13.2 |
| Leaflet | js/leaflet.*, css/leaflet.* | 1.9.4 | 1.9.4 | aktualna |
| Moment | js/moment.js, js/moment.min.js | **2.31.0** | 2.31.0 | zaktualizowane; oficjalne pliki bez lokalizacji (jak wcześniej) |
| DataTables | js/datatables.* (bundle) | 1.12.1 | 3.x | bundle z Buttons 2.2.3, pdfmake 0.1.36, JSZip 2.5.0 |
| Inputmask | js/inputmask.min.js | **5.0.10** | 5.0.10 | zaktualizowane (dist/inputmask.min.js, wersja bez jQuery, `Inputmask(...)`) |
| typeahead.js | js/typeahead.* | 0.11.1 | 0.11.1 | projekt martwy od 2015 |
| TinyMCE | js/editor/ | 5.6.2 | 8.x | duży skok, EOL 5.x; własne pluginy filemanager |
| FullCalendar | js/fullcalendar/ | 5.11.2 | 7.x | |
| bootstrap-select | js/bootstrap-select/ | 1.14.0 | 1.13.18 (npm stable) | 1.14 to beta, zgodna z BS5 |
| bootstrap-datepicker | js/datepicker/ | **1.10.1** | 1.10.1 | zaktualizowane js, locale pl, css; pliki `*.min.min.*` to stare artefakty watchera 1.9.0, nieużywane |
| Underscore | js/plan/underscore.js | 1.5.1 | 1.13.8 | bardzo stara |
| Fine Uploader, imagemapster, funnel-graph, validationEngine | — | brak wersji w pliku | — | |
| Slick, AOS, GLightbox, Sortable | — | — | — | do usunięcia (stary front / nieużywane) |

## Sekcje stron - edycja stałych sekcji frontu (2026-10-02)
- Silnik: Blade + mały JS (bez Livewire/Vue). Schemat pól w `config/sekcje.php` (klucz np. `strona-glowna.o-nas`, `nazwa`, `strona`, `pola`). Wartości w tabeli `sekcje` (`klucz` unique, `dane` - JSON jako TEXT, bo baza nie ma typu JSON; SQL `2026_10_02_04_sekcje.sql`). Czego nie zapisano (puste pole) -> `domyslnie` z configu = treść szablonu.
- Typy pól: `tekst` (max), `html` (TinyMCE: bold/italic/listy/link), `link` (tekst + adres; adres `/...` -> url(), dozwolone też https://, #, tel:, mailto:), `obrazek` (`kadr` = przycięcie JPG q85 + WebP q80 do `uploads/sekcje/` + `webp/`, `rozmiar` = width/height na stronie, ALT, „usuń” = powrót do zdjęcia z szablonu). `ikona` (wybór z ikon szablonu, `opcje` => [plik => [nazwa, szer, wys]] - bez wgrywania SVG, bo SVG może mieć skrypt), `lista` (STAŁA liczba elementów = tyle, ile `domyslnie`; puste pole elementu -> domyślne elementu o tym samym numerze; nazwy `pola[lista][i][pole]`, `zdjecie[lista][i][pole]`). DO ZROBIENIA: lista o zmiennej liczbie elementów (dodaj/usuń/przesuń) - np. historia firmy.
- Zasada: puste pole = treść z szablonu (nie da się „wyczyścić” np. drugiej linii nagłówka - trzeba by dodać osobną opcję).
- `html` z `'edytor' => 'linie'` - TinyMCE bez akapitów (Enter = `<br>`). TinyMCE usuwa spację PO `<br>` - przy `<br class="lamanie-desktop">` (ukryty na telefonie) spacja musi stać PRZED nim.
- Kod wartości: `App\Support\PolaSekcji` (sekcja i element listy), formularz: `admin/sekcja/pole.blade.php` (rekurencyjnie dla list).
- Widok: `@php $s = sekcja('klucz'); @endphp`, `<section ...{!! $s->edycja() !!}>`, `$s->tekst()`, `{!! $s->html() !!}`, `$s->link()->tekst/adres`, `$s->obrazek()` (jpg, webp, alt, szerokosc, wysokosc, wlasny). Config czytać `config('sekcje')[$klucz]` - klucze mają kropki.
- Edycja na froncie: `$s->edycja()` wypisuje `data-sekcja` tylko zalogowanym (guard web) z uprawnieniem `sekcja-edit`; layout `front` dołącza wtedy `layouts/partials/sekcje-edycja` (modal, `css/sekcje-edycja.css`, TinyMCE, `js/sekcje-edycja.js`). Przyciski „Edytuj sekcję” w warstwie na body (nie zmieniają styli sekcji). Po zapisie JS pobiera stronę ponownie i podmienia samą sekcję (dodaje `widoczny` dla animacji). Modal Bootstrap z `focus: false` (inaczej TinyMCE nie da się kliknąć w okienkach).
- Panel: `admin/sekcje` (lista z configu, menu CMS „Sekcje stron”), `admin/sekcje/{klucz}/edytuj`, `/formularz` (sam formularz do modala), PUT `admin/sekcje/{klucz}` (JSON przy AJAX, 422 `{bledy:[...]}`). Uprawnienia `sekcja-list`, `sekcja-edit` (Administrator). Kod: `App\Models\Sekcja`, `App\Services\SekcjaService`, `Admin\Sekcja\IndexController`, widoki `admin/sekcja/*` (`pola.blade.php` - wspólny formularz).
- Dziennik: LogsActivity, log „Sekcje stron”, w „Co się zmieniło” etykiety pól (tapActivity rozpisuje JSON; Spatie woła tapActivity dwa razy - drugi raz pomijamy).
- Podpięte (2026-10-02): Strona główna - O nas, Liczby (tło + 3 liczby), Mapa inwestycji (nagłówek), Dlaczego warto (zdjęcie, nagłówek, 3 zalety z ikoną), Aktualności (nagłówek + przycisk; sekcja widoczna tylko, gdy są wpisy), `kafle` (komponent `<x-sekcje.kafle>` - jedna treść dla strony głównej i inwestycji), `stopka.kontakt` (nagłówek + dane, każda strona).
- Stopka jest `position: fixed` pod treścią (body.stopka-odslaniana, ustawia glowny.js) - przycisk edycji wkładany do najbliższego przodka `fixed` (wyznaczane przy każdym przeliczeniu pozycji), inaczej wisiałby nad treścią strony.
- Zasoby edytora z `?v=filemtime` - bez tego przeglądarka trzymała starą wersję JS. Wgrane zdjęcia mają klasę `wypelnia` (object-fit: cover w `o-nas.less`), zdjęcia z szablonu - kadr z przesunięciem jak w makiecie. HTML sekcji dla gościa = szablon (0 różnic).
- Stary edytor inline (`Inline`, `Front/InlineController`, `layouts/partials/inline`, tabela `inlines` pusta) - już niedołączany w layoucie frontu; do usunięcia po przeniesieniu wszystkich sekcji.
- Test 2026-10-02 (Chrome Windows, zalogowany): przycisk w rogu sekcji, modal z polami ze schematu + TinyMCE, zapis → podmiana sekcji bez przeładowania (animacje widoczne), błąd walidacji w modalu, okienko linku TinyMCE trzyma fokus, panel admin/sekcje/.../edytuj, konsola czysta, wpis w dzienniku z etykietami pól.

## Instalacja na serwerze (2026-10-02)
- Serwer pusty - instrukcja: `INSTALACJA.md` (kod, import bazy, .env, .htaccess, uprawnienia, ustawienia w panelu).
- Baza do instalacji: `database/instalacja/lar_dynamic_instalacja.sql` (w .gitignore - zawiera konto administratora). Zrobiony z kopii lar_dynamic: tylko użytkownik id 1 (decyzja użytkownika), pusty activity_log, reszta 1:1 (artykuły [TEST], zapis sekcji O nas zostają), `sql_wykonane` z 11 plikami. 61 tabel, sprawdzony import do pustej bazy + strony frontu i panelu 200.
- Odtworzenie: kopia lar_dynamic do bazy tymczasowej → DELETE users/model_has_roles/model_has_permissions poza id 1, TRUNCATE activity_log → `mysqldump --no-tablespaces --skip-dump-date`.

## Serwer produkcyjny (2026-10-02)
- **https://dynamic.developro.pl** (Plesk, nginx, PHP 8.2), katalog `/var/www/vhosts/developro.pl/dynamic.developro.pl`. Baza = kopia lokalnej lar_dynamic.
- Plesk: katalog główny dokumentów = `dynamic.developro.pl/public` (wcześniej był katalog projektu - pliki PHP z routes/, config/, vendor/ dało się wywołać z sieci). `open_basedir` musi obejmować katalog projektu (`{WEBSPACEROOT}{/}{:}{TMP}{/}`), inaczej public/index.php nie widzi vendor/. `display_errors` = off (ustawione). Sprawdzone przez użytkownika: /vendor/autoload.php i /config/app.php → 404.
- NIE testować produkcji seriami zapytań (zwłaszcza o /.env, /vendor itp.) - Fail2Ban zablokował IP użytkownika. Testy lokalnie.
- Konsola SSH (użytkownik hocancrm) bierze ustawienia PHP głównej domeny developro.pl (`open_basedir` = httpdocs/developro2018) - artisan uruchamiać: `php -d open_basedir= -d memory_limit=512M artisan ...`. Nie poszerzać open_basedir domeny developro.pl w Plesku.
- 2026-10-14: na serwerze wykonane `demo:hygge` (4 inwestycje, 23 lokale).
- 2026-10-27: na serwerze wykonane `demo:lake-village` (8 segmentów).
- Dyski `investment_uploads` i `dataset_uploads` mają `visibility: public` (2026-11-17) - bez tego `storeAs` na serwerze zakładał nowe katalogi 0700 / pliki 0600 → 403 (plan Lake Village w `public/investment/plan`). Lokalnie (Windows) niewidoczne.
- Serwer trzyma config w cache: po zmianie plików w `config/` (np. nowa sekcja w `config/sekcje.php`) uruchomić `php -d open_basedir= artisan config:clear` (bez tego 500 na Finansowaniu 2026-10-27). NIE `config:cache`/`optimize`.

## Inwestycje na nowym froncie - wersja demo (2026-10-14)
- Ustalenia z klientem (poczta, folder Klienci/Dynamic Investment, 16.06-21.08.2026): strona = „strona matka” całego portfolio; inwestycje jako karty; obsługa mieszkań, domów, segmentów i lokali usługowych (właściwe nazwy, „Piętro” tylko tam, gdzie dotyczy); centralny listing „Wybierz nieruchomość” w menu (na desktopie może być pod „Inwestycje”) z filtrami inwestycja/lokalizacja/rodzaj; przyciski zależne od statusu KONKRETNEGO lokalu (sprzedany: „Zapytaj o podobne”, nie „Oblicz ratę”); schowek bez koszyka („Schowek”, licznik); Zespół Willowy Falenty - przygotować w CMS ze statusem „ukryta” (4). Zielona Polana i Lake Village w portfolio. Konstancin Riverside House - tylko w makiecie, w mailach klienta nie występuje.
- Demo (decyzje użytkownika): pełna inwestycja Dom Hygge Twin z danymi z https://hyggemokotow.pl/apartamenty/ i /lokale/ (22 apartamenty + lokal usługowy U.1 bez ceny, statusy, metraże, balkony, ceny, historia cen, rzuty, karty PDF, spacery 3D 3destate); Konstancin / Zielona Polana / Lake Village tylko jako karty (Zielona Polana i Lake Village -> ich strony, Konstancin „WKRÓTCE”). Treści podstrony (opis, Mokotów, mapa okolicy z punktami, atuty, galeria) statycznie z makiety - formularze w panelu PO demo.
- Import: `php artisan demo:hygge` (App\Console\Commands\DemoHygge) - dane `database/demo/hygge/lokale.json` + `rzuty/` + `pdf/` (39 MB, w repo, żeby poszło na serwer). Można puszczać wielokrotnie (szuka po slugu/numerze). Bez zdarzeń modeli (observer lokalu dopisywałby historię cen, dziennik - setki wpisów). Rzuty/PDF przez PropertyService (te same rozmiary co z panelu). Historia cen -> property_prices (pary stara/nowa z historii na hyggemokotow.pl). Składniki ceny z makiety (4: notariusz, utrzymanie, wspólnota - obowiązkowe; wykończenie - opcjonalne) -> property_price_components. Pinezki mapy: lat/lng wyliczone odwrotnie z pozycji w makiecie (MapaStatyczna::wspolrzedne).
- Ograniczenie danych: C.1 ma 3 balkony, panel ma 2 pola balkonu - trzeci zapisany jako „Taras”.
- SQL `2026_10_14_01_inwestycje_front.sql`: investments.location_label (np. „WARSZAWA, MOKOTÓW”), external_url (karta prowadzi na zewnątrz, brak podstrony), lat, lng; pages id 7 (inwestycje) i 8 (wybierz-nieruchomosc) - meta SEO. Termin oddania = istniejące `date_end` (tekst), podtytuł = `entry_content`.
- Trasy (routes/web.php, przed trasami z parametrem): `/inwestycje` (inwestycje.index, status 1), `/inwestycje/{slug}` (inwestycje.show; 404 gdy ukryta/bez lokali/z external_url), `/inwestycje/{slug}/{id}-{nazwa}` (inwestycje.lokal; zły/obcięty adres -> 301), `/wybierz-nieruchomosc` (wyszukiwarka; `?ulubione=1` = schowek). Stare trasy Kaltera /i/{slug}... zostają nieużywane.
- Kod: `App\Models\Concerns\InwestycjaNaFroncie` (Investment: frontu() - raz na żądanie, link()/linkMenu(), maPodstrone(), cenaOd(), zakresMetrazu(), produkt(), zdjecieKarty/Naglowka, pozycjaNaMapie), `LokalNaFroncie` (Property: TYP_* 1 mieszkanie, 5 lokal usługowy, 7 dom, 8 segment - dopisane też do PropertyAreaTypes; nazwaPelna(), link(), akcja() - przycisk wg statusu, cechy(), daneFiltra(), rzut()), `App\Support\FiltryOferty` (zestawy filtrów), `App\Support\Format` (ceny „1.400.573,30 zł”), `App\Support\MapaStatyczna` (lat/lng <-> % obrazka mapy - biura i inwestycje), kontrolery `Front\InwestycjeController`, `Front\WyszukiwarkaController`, widoki `front/inwestycje/{index,show,lokal,wyszukiwarka}`, `front/inwestycje/tresci/{slug}.blade.php` (+ `{slug}-wstep`), komponenty `x-inwestycje.{karta,karta-lokalu,wiersz-lokalu,filtry}`.
- Panel: w formularzu inwestycji pola „Miejsce na karcie”, „Strona inwestycji poza serwisem”, lat/lng. Miniatura inwestycji = karta 843x464 (zapis 1686x928, JPG+WebP), nagłówek = 1019x650 (zapis 2038x1300, JPG+WebP) - config/images.php `investment`. PropertyService zakłada brakujące katalogi (na czystym serwerze wywalało się wgrywanie rzutu).
- JS (public/js/glowny.js, zmienione względem szablonu): dane lokali z atrybutów `data-*` (powierzchnia, pokoje, pietro, cena, status, rodzaj, inwestycja, lokalizacja; puste = nie dotyczy), filtrowanie też na podstronie inwestycji (`.element-oferty`, kafelki + lista), pola filtrów z `data-pole` z Blade, „Dowolna” nie trafia do adresu, schowek: stałe id `lokal-{id}` (szablon liczył je z tekstu i numeru wiersza - inne na liście i na karcie lokalu), menu inwestycji z `window.inwestycjeMenu` (header.blade.php), linki menu mobilnego z `window.adresyMenu` (szablon miał na sztywno index.html/aktualnosci.html - 404 w CMS). karuzele.js: galeria na stronie głównej podmienia termin/metraż/cenę z data-* i ukrywa puste.
- CSS: `.filtry-wynikow.filtry-szerokie` (ponad 6 pól - na desktopie rząd się zawija; wyniki.less).
- Test 2026-10-14: wszystkie strony 200, 404/301 jak w planie, struktura = szablon (różnice tylko w elementach zależnych od danych: promocja, prospekt, „sprzedane”); Chrome Windows: filtry (pokoje, piętro, rodzaj, status, cena, kombinacje, „brak lokali”), parametry z adresu i ze strony głównej, widok listy, sortowanie, historia ceny, schowek (licznik, ?ulubione=1), galeria i mapa na stronie głównej (pinezki = pozycje z makiety). Panel inwestycji/lokali 200. NIE testowane: widoki mobilne, wysyłka formularza z karty lokalu w przeglądarce.
- Zrzuty ekranu w Chrome (Windows) wieszają się, gdy okno nie jest na wierzchu (requestAnimationFrame stoi) - zrzut od razu po nawigacji albo DOM/JS.
- Na serwer: wgrać kod, w /admin/sql wykonać `2026_10_14_01_inwestycje_front.sql`, potem `php artisan demo:hygge` (zapis do public/investment - prawa zapisu).

## Uwagi klienta z 27.10.2026 (runda testów demo) - zmiany
- Karta lokalu: brakowało klasy body `strona-lokalu` (zmienna `--karta`) → `@section('body_class')` w `lokal.blade.php` (i `strona-wynikow` w wyszukiwarce). Szablon ustawiał elementy karty absolutnie - na końcu `lokal.less` blok „karta lokalu w przepływie” (desktop od 1025px). To samo dla kafla kalkulatora (3 suwaki + założenia) - `.strona-lokalu .kafle` ma `height: auto`.
- Filtry na podstronie inwestycji: `filtry-szerokie` od 6 pól (wyniki od 7) - zawijanie (`inwestycja.less`).
- Slider: pusty link slajdu → `Slider::linkInwestycji()` (inwestycja o nazwie = tytuł slajdu, inaczej lista); adresy spoza serwisu `_blank`.
- Nazewnictwo (ustalenie): wyszukiwarka H1 „Znajdź swój nowy dom”, przycisk „POKAŻ OFERTY”, menu/okruszki zostają „Wybierz nieruchomość”.
- `zasob($sciezka)` (app/Helpers/Zasob.php) = asset() + `?v=filemtime` - css/js frontu, żeby przeglądarka nie trzymała starych plików.
- Filtry warunkowe (glowny.js `ustawPolaWarunkowe`): pola pokoje/piętro/działka chowane, gdy żaden lokal w wybranym zakresie (inwestycja/lokalizacja/rodzaj) ich nie ma. Działka (`plot_area`) = parametr domów i segmentów (`pokazujDzialke()`), filtr „Działka” w `FiltryOferty`, ikona `img/lokal-ikona-dzialka.svg`.
- Lake Village = przykład segmentów: podstrona u nas (external_url null - też w demo:hygge), 8 segmentów z danymi roboczymi i roboczymi rzutami: `php artisan demo:lake-village` (po demo:hygge), dane `database/demo/lake-village/`. Rzuty rysowane skryptem PIL (scratchpad `rzuty_lake.py`) z napisem „RZUT ROBOCZY”.
- Kalkulator raty: założenia w Sekcjach stron `kalkulator-raty` (oprocentowanie - liczy ratę, RRSO - tylko napis, puste = niewidoczne; wkład własny startowy %, okres, „stan na”, zastrzeżenie), wspólne dla Finansowania i kart lokali. Karta lokalu: suwak wkładu własnego, kredyt = cena - wkład (wcześniej rata od pełnej ceny, a w JS 6,7% przy napisie „RRSO 6,09%”). Pole `tekst` z `'liczba' => [min, max]` (walidacja, `$s->liczba()`), `'pomoc'` = podpowiedź pod polem. `Format::procent()`.
- Raport cen dane.gov.pl (audyt 27.10): `Api\History\IndexController` to STARA wersja (Nr faxu, data 09.09.2025 na sztywno, rodzaj „Mieszkanie / Apartament”), trasy `/api/xml/*`, brak `public/datasets`. W bazie 0 firm, 0 punktów sprzedaży, inwestycje bez `inv_*`, prospektów i company/sale_point. Do przeniesienia: kontroler z newkalter/lowicka100 (skill raport-cen-dane-gov) + domy/segmenty jako „dom jednorodzinny”.
- Testy: Chrome „Browser 1” (Windows) jest na INNYM komputerze - nie widzi dynamic-cms.test. Lokalnie headless Chrome przez CDP (scratchpad `cdp.mjs <url> <szer> [wys] [png] [js]`).
- 2026-11-17: Chrome Windows „Browser 2” (deviceId `930cfff7-...`, isLocal) widzi dynamic-cms.test - testy w nim działają. Headless nie doładowuje zdjęć `loading="lazy"` poniżej ekranu - kontrast tekstu na zdjęciach sprawdzać w prawdziwym Chrome.

## Uwagi klienta z 30.10.2026
- Stopka: w pasku praw link „Dynamic Investment - generalny wykonawca” → https://dynamicinvestment.pl/ (nowa karta; na telefonie w osobnej linii, `.separator-praw`).
- Poznaj nas, sekcja „O nas”: dopisane zdanie „Generalnym wykonawcą naszych inwestycji jest Dynamic Investment” z linkiem (`.link-wykonawcy`). Przycisk-pigułka odrzucony - dosuwał się do sekcji Historia firmy.
- Klient: kolejna wersja 2.11, gdzie trzeba - dane robocze. Dane firmy do raportu cen są już w stopce (z obecnej strony: Plonowa 24 Nowa Wola, KRS/NIP/REGON), biura w `cities`, adres Hygge w `investments.address`.

## Schowek: porównanie i zbiorcze zapytanie (2026-11-02, wzorzec: schowek Kaltera)
- `/schowek` (`schowek`, `Front\SchowekController`): lista lokali w adresie `?lokale=6,19,28` (max 10, tylko lokale widoczne na froncie, w kolejności z listy) - link da się przesłać. Schowek nadal w localStorage (glowny.js); `/schowek` bez `lokale` → `location.replace` na adres z listą. Serce w pasku bocznym i licznik → `/schowek?lokale=...`. Tryb `?ulubione=1` w wyszukiwarce zostaje, ale nic do niego nie linkuje.
- Widok `front/schowek/index`: tabela porównania (rzut, nazwa, cena, status; wiersze Inwestycja…Termin oddania, puste wiersze pomijane, wiersze z różnymi wartościami wyróżnione - `rozne`), SPRAWDŹ / USUŃ (`.usun-ze-schowka`). LESS `schowek.less`. Na dotyku sekcja tabeli przypinana i przykrywana kartą Kontakt (animacje.js, jak w szablonie) - zamierzone.
- Zbiorcze zapytanie: `<x-sekcje.kontakt :lokale tytul>` → ukryte pole `lokale` (id po przecinku). `ContactController::zapytanieZeSchowka()`: do wiadomości lista lokali z linkami; 1 lokal = zwykłe zapytanie o lokal; jedna inwestycja → `investment_id` (adresaci = biuro inwestycji); różne → adres główny. `client_msg.arguments.property_ids`. Mail: `nl2br(e())`.
- Usunięte stare pliki schowka Kaltera (`Front/Clipboard`, `ClipboardFormRequest`, `ClipboardSend`, widoki `front/clipboard`, `front/contact/clipboard-form`, `front/mail/clipboard`, composer `clipboardCount`, trasy `clipboard.*`).
- Test 2026-11-02 (headless): porównanie 1920/390/motyw jasny, przekierowanie, USUŃ, wysyłka (property_ids, investment_id) - OK; testowy klient usunięty.

## Moduły CRM w panelu - NIE ruszać (decyzja 2026-11-02)
- Klient nie wykupił CRM; porządek w CRM będzie osobno później. Nie zmieniać ekranów `admin/crm/*` (cofnięta poprawka XSS w czacie klienta - znany problem: `admin/crm/client/chat/index` wstawia treść wiadomości do innerHTML bez escapowania; do naprawy przy porządkach w CRM).
- Wyjątek: kod, przez który przechodzi formularz frontu - `ClientRepository::createClient` i `admin/crm/client/chat/mail-template` (szablon maila `ChatSend` do biura).

## Przegląd szerokości 1366/1024/720/560/320 (2026-11-02)
- 16 podstron (headless): brak poziomego przewijania i elementów poza ekranem. Poprawione 2 błędy (oba też w szablonie):
  - hero podstron (`.fin-hero`: Finansowanie, Wykończenie, Poznaj nas; `.inwestycja-hero`) do 1024px: okruszki były absolutne z ujemnym marginesem od szerokości zdjęcia - przy dwóch liniach wchodziły pod nagłówek. Teraz kopia `<x-okruszki class="okruszki-nad-zdjeciem">` jako pierwsze dziecko sekcji (widoczna tylko do 1024px), kopia w `.fin-hero-tresc` wtedy `display: none`. Desktop bez zmian.
  - karta lokalu < 768px: „Wszystkie lokale” + „Następne” mieszczą się w jednej linii od 320px (odstępy 8px).
- Skrypt kontroli: scratchpad `uklad2.js` (do `cdp.mjs`) - stopkę pomija (jest `position: fixed` pod treścią, fałszywe nakładania).
- Kalkulator raty (2026-11-02): mechanizm gotowy, czekamy na dane od klienta (oprocentowanie - teraz robocze 6,7%, RRSO, „stan na”) - klient obiecał materiały. Wpisać w panelu: Sekcje stron → Kalkulator raty.

## Uwagi klienta z 10-11.11.2026 (zaakceptowane przez klienta 13.11)
- SQL `2026_11_16_01_uwagi_klienta_10_11.sql`: biuro Nowa Wola tel. `+48 534 379 056<br>+48 512 379 056`; Lake Village lat/lng = Zalesie Górne (52.0296, 21.0409) - poza obrazkiem mapy, więc pinezka LV znika z mapy na stronie głównej (wcześniej stała w miejscu biura w Nowej Woli); usunięty składnik ceny „Wykończenie pod klucz” (nie komunikujemy wykończenia przed odbiorem). Demo-komendy poprawione tak samo.
- Slider (slajdy z makiety): Konstancin / LV / ZP mają wizualizacje z kart (`img/lista-*`, ~835 px) zamiast przypadkowych zdjęć (kuchnia, Łazienki, lobby). Docelowo większe wizualizacje w panelu Slider.
- Karta inwestycji (`x-inwestycje.karta`): całe zdjęcie jest linkiem (`.link-zdjecia`); karta bez linku („WKRÓTCE”) bez przybliżania zdjęcia (`.bez-linku`).
- Wybierz nieruchomość: pod wynikami „Pozostałe inwestycje” (bez lokali w serwisie: Konstancin „WKRÓTCE”, ZP → strona zewnętrzna), poza `.grupa-wynikow`, więc filtry ich nie ukrywają. Banery mają przyciemnienie (`picture::after`) - jasne wizualizacje. Usunięta stała wysokość grup z makiety (864px / 45vw + overflow hidden od 1848px) - ucinała lokale.
- Finansowanie: sekcja doradcy zaraz pod hero (przed kalkulatorem). Wykończenie: partner Complex zaraz pod hero + link https://www.wykonczenia.warszawa.pl (ikona `img/wyk-ikona-www.svg`); teksty bez „na mieszkanie” i bez wykończenia przed odbiorem (wykonuje partner po odbiorze kluczy). Kafel w `config/sekcje.php` (`kafle`): „Wykończ wnętrze / po odbiorze kluczy”.
- `<x-sekcje.kontakt>`: telefony WSZYSTKICH biur w kolumnach (`li.telefony-biur`, także na telefonie - bez ramki ikony), zakładka zmienia tylko adres i godziny.
- Strona Kontakt: kolejność wstęp (H1) → karty biur → „Napisz lub zadzwoń” (telefon główny 576 786 666 + zapasowy 512 379 056, e-mail, godziny) + formularz → mapa. Telefony w kartach biur jako linki `tel:`.
- Formularz: wymagany telefon LUB e-mail (`phone` = required_without:email + min. 9 cyfr; JS tak samo), placeholdery „Telefon**”/„E-mail**” + podpowiedź `.podpowiedz-formularza`.
- Plan osiedla (domy/segmenty): `<x-inwestycje.plan-osiedla :inwestycja :wybrany>` na karcie lokalu i na podstronie inwestycji (zakładka „Plan osiedla”), LESS `plan-osiedla.less`. Dwa tryby:
  - zdjęcie planu = „Plan inwestycji” z panelu (`investments_plans`, `public/investment/plan/`) + obrysy domów z pola HTML domu (`<area coords="x,y,...">` - edytor planu w formularzu domu zapisuje `cords` (JSON dla edytora) i `html`; front czyta `html`). SVG z `<image>` i `<polygon>` w kolorach statusu, kadr przycięty do obrysów (+20 px), poniżej 768px plan 680px szerokości z przewijaniem w poziomie (`.plan-przewijany`);
  - bez planu/obrysów - schemat SVG z numerów lokali (rząd = budynek z pierwszej cyfry numeru).
- Lake Village (2026-11-17, plan od użytkownika: https://lakevillage.pl/etap-5, obrysy z `.etap-five`): `demo:lake-village` = 16 domów etapu V (18/1-32/2) z prawdziwymi powierzchniami (112,15 m²; „+ 7,24 m²” ze strony pominięte), działkami, statusami i cenami (wolne 1.159.000 zł, sprzedane bez ceny); pokoje (4) i rzut nadal robocze. Plan `database/demo/lake-village/plan-etap-5.jpg` (1049x373), obrysy w `lokale.json` (`obrys`), komenda wgrywa plan przez `InvestmentService::uploadPlan` i zapisuje cords/html. Robocze segmenty 1A-2D z 27.10 komenda USUWA (z rzutami, historią cen, składnikami). Przeliczenie ścieżek SVG ze strony: scratchpad `lv_obrysy.py`.
- Na serwer: kod, /admin/sql → `2026_11_16_01_uwagi_klienta_10_11.sql`, `php -d open_basedir= artisan config:clear` (zmiana `config/sekcje.php`), `php -d open_basedir= artisan demo:lake-village` (16 domów + plan; zapis do public/investment/plan i /property).
- Galeria realizacji na Wykończeniu (2026-11-17): 9 zdjęć od klienta (`E:/4Dl/Dynamic/16.11.2026/wizualizacje`, 22 pliki - wybrane poziome, bez powtórzeń ujęć) → `public/img/wyk-realizacja-{1..9}[-800].{jpg,webp}` (kadr 905:552, 1600 i 800 px, srcset). Lista w widoku `wykonczenie-pod-klucz`. Taśma wyróżnia środkowe zdjęcie przez `nth-child(3n + 2)` - liczba zdjęć musi dawać środek 3n+2 (3, 9, 15...), inaczej powiększone zdjęcie nie jest na środku. Zakładka „Wnętrza” w galerii Hygge nadal ma zdjęcia z makiety (to nie wnętrza Hygge).
- Stan 17.11 na serwerze (sprawdzone w Chrome Windows i headless 390 px): wszystko z rundy 10-13.11 + plan LV (po `chmod 755/644` w `public/investment/plan` - katalog założony przed poprawką widoczności dysku), przewinięcie planu do wybranego domu na telefonie (d87ab6d), galeria realizacji (a1f16cf). Mail do klienta przygotowany (scratchpad `mail-do-klienta.txt`, akapity w jednej linii - bez łamania przy wklejaniu).
- Galeria na telefonie: sekcja jest `sticky` i przykrywa ją karta Kontakt (jak w szablonie) - zrzut robić z galerią przy dolnej krawędzi ekranu, nie `scrollIntoView`.
- Brakuje od klienta (załączniki nie dotarły): zdjęcie Prezesa, plan osiedla ZP (LV - plan etapu V z lakevillage.pl), duże wizualizacje do slidera.

## Materiały klienta z 29.11-2.12.2026 (pCloud: `E:/4Dl/Dynamic/1.12.2026/public-archivedwl-30`, podfoldery KRH oraz „LV i ZP”)
- Menu: „Dostępne oferty” jako osobna pozycja (adres `/dostepne-oferty`, trasa nadal `wyszukiwarka`; stary `/wybierz-nieruchomosc` → 301 z parametrami). Podmenu „Inwestycje” = „Wszystkie inwestycje” + inwestycje; napis i strzałka tylko rozwijają (glowny.js). Odstępy menu ciaśniejsze w zakresach 1025-1279 i 1400-1749 px (`naglowek.less`), bo przy 6 pozycjach nachodziło na logo i telefon. SQL `2026_12_02_01_dostepne_oferty.sql` (pages id 8).
- Status inwestycji 3 = „W PRZYGOTOWANIU” (bez sprzedaży): sekcja pod listą na `/inwestycje` (`#w-przygotowaniu`), „Pozostałe inwestycje” w Dostępnych ofertach. Falenty (FAL_06 z pCloud 24.06) i Mysiadło (brak materiałów - neutralna grafika) zakłada `php artisan demo:portfolio`.
- `demo:portfolio` (po demo:hygge): Konstancin Riverside House z podstroną - 4 wille 1/1-2/2 (173,2 m², 5 pokoi, balkon 6 m², działki, ceny i historia z konstancinriversidehouse.pl, 1/1 rezerwacja), rzuty = strona 2 kart PDF, plan osiedla (`database/demo/konstancin/plan.jpg` 2000x1500 + `obrysy.json`, przeliczone z image-map-pro 848x480), zdjęcia karty i nagłówka; Falenty, Mysiadło; nowa karta Zielonej Polany. Zdjęcia kart/nagłówków: `database/demo/portfolio/` (trait `Concerns\ZdjeciaPortfolio`). Generator zasobów: scratchpad `dd/zasoby.py`.
- Lake Village: ul. Malwy, NOWA WOLA, gm. Lesznowola (52.100826, 20.9621748) - NIE Zalesie Górne; „Gotowe do odbioru”, taras 7,24 m², rzut i karta PDF każdego domu z lakevillage.pl (`database/demo/lake-village/rzuty|pdf/{18-1..32-2}`).
- Slider (slajdy domyślne): wizualizacje od klienta `img/slider-{slug}-{768,1280,1920}.{jpg,webp}` (5:3).
- Formularz: `ChatSend` ma Reply-To = e-mail klienta (gdy prawdziwy). Lokalnie `page_email` = biuro@dynamicdevelopment.pl i `MAIL_FROM_ADDRESS` w .env (bez niego „An email must have a From header” - na serwerze sprawdzić .env). Test 02.12 lokalnie: schowek (3 lokale) i Kontakt bez e-maila → To: biuro@dynamicdevelopment.pl; testowi klienci usunięci.
- Polityka prywatności: na dynamicdevelopment.pl jest tylko Cookiebot; na hyggemokotow.pl PDF `Polityka_prywatnosci_DynamicDevelopment2.pdf` (Dynamic Development 2 sp. z o.o., ustawa z 1997) - nieaktualny, nie wklejony; czekamy na tekst od klienta.
- Na serwer: kod, /admin/sql → `2026_12_02_01_dostepne_oferty.sql`, `php -d open_basedir= artisan demo:lake-village`, `php -d open_basedir= artisan demo:portfolio`, w panelu Ustawienia → `page_email`, sprawdzić `MAIL_FROM_ADDRESS` w .env (po zmianie .env `config:clear`).

## Wersja testowa dev.dynamicdevelopment.pl (Smarthost, 2026-12-09)
- `ssh hygge-cpanel` (port 5739), kod `~/dynamic-cms` (git clone origin/main), docroot subdomeny = symlink na `~/dynamic-cms/public`.
- PHP strony 8.2; w konsoli domyślnie 8.3 → artisan i composer zawsze przez `/opt/cpanel/ea-php82/root/usr/bin/php`.
- Aktualizacja: `cd ~/dynamic-cms && git pull && /opt/cpanel/ea-php82/root/usr/bin/php /usr/local/bin/composer install --no-dev --optimize-autoloader`, nowe pliki SQL → `/admin/sql`, po zmianie `config/` → `artisan config:clear`. `public/investment` i `public/uploads` poza repo.
- Dostęp na hasło HTTP (`public/.htaccess` na serwerze, nie w repo; dane w `database/instalacja/dev-dostep.txt`), `/.well-known/` bez hasła (AutoSSL), nagłówek `X-Robots-Tag: noindex, nofollow`. Baza `seohygge_devDD`, użytkownik `seohygge_dyncms`. Poczta: `MAIL_MAILER=log` (do ustalenia SMTP).
- Obecna strona WordPress (`public_html/dynamicdevelopment.pl`) ma działać bez przerwy - nie ruszać; cron konta nie ruszać.
