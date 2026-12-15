# NOVENTIS24 — NOVENTIS PSA

Polskojęzyczny serwis usługowy, formularz wyceny i panel administracyjny. Strona działa w PHP i renderuje HTML na serwerze. JavaScript obsługuje nawigację, ustawienia analityki i pomiar zdarzeń. Node.js jest potrzebny wyłącznie do uruchomienia dołączonych testów przeglądarkowych.

## Wdrożenie na hostingu

Paczka produkcyjna zawiera `vendor/` i instalator graficzny pod `/instalacja`. Instrukcja [wdrożenia przez FTP i panel hostingu](docs/WDROZENIE.md) obejmuje także aktualizację, kopie zapasowe i checklistę indeksowania. [Materiały do Google](docs/GOOGLE.md) opisują Profil Firmy, Search Console i GA4. Domyślne `APP_INDEXING=disabled` blokuje indeksowanie do czasu zakończenia checklisty.

1. Wybierz PHP 8.3 lub nowsze oraz MySQL 8 lub MariaDB 10.11 lub nowszą. Potrzebne rozszerzenia PHP to `pdo_mysql`, `fileinfo`, `mbstring`, `openssl` i `gd` z obsługą JPG, PNG i WebP. Włącz HTTPS dla domeny.
2. Ustaw katalog `public/` jako jedyny katalog publiczny domeny. Na Apache włącz `mod_rewrite` i obsługę reguł z `public/.htaccess`. Jeśli hosting wymusza nazwę `public_html`, poproś operatora o przypisanie domeny do `public/` lub odtwórz strukturę tak, by wyłącznie jej zawartość znajdowała się w katalogu domeny. Sprawdź reguły przekierowań u operatora, jeśli serwer ignoruje `.htaccess`.
3. Uruchom w katalogu projektu `composer install --no-dev --optimize-autoloader`. Na hostingu bez dostępu do Composer zbuduj katalog `vendor/` na maszynie z odpowiednią wersją PHP i dołącz go do przesyłanych plików.
4. Utwórz bazę z kodowaniem `utf8mb4` i użytkownika ograniczonego do tej bazy. Skopiuj `.env.example` do `.env` poza katalogiem publicznym. Ustaw `APP_URL` na docelowy adres HTTPS, `APP_ENV=production`, dane bazy oraz losowy sekret `APP_KEY` o długości co najmniej 32 znaków, np. z `openssl rand -hex 32`. PHP przyjmuje również zmienne przekazane przez hosting, które mają pierwszeństwo przed plikiem. Ogranicz dostęp do `.env` i nadaj użytkownikowi PHP prawo zapisu w `storage/`.
5. Ustaw limity PHP co najmniej `upload_max_filesize=8M`, `post_max_size=35M`, `max_file_uploads=12` oraz zalecane `memory_limit=192M`. Dopasuj limit żądania w serwerze HTTP. Jeśli hosting używa PHP-FPM i zezwala na `.user.ini`, limity przesyłania są już zapisane w `public/.user.ini`.
6. Wykonaj `php bin/migrate.php`. Na świeżej bazie można zamiast tego zaimportować pliki z `migrations/` w kolejności numerów. Utwórz konto administratora poleceniem `php bin/admin-user.php adres@example.pl`, podając hasło na standardowe wejście. To samo polecenie zmienia hasło istniejącego konta.

W Bash możesz utworzyć konto bez wpisywania hasła do historii poleceń.

```bash
read -rsp 'Hasło administratora: ' noventis_admin_password
printf '\n'
printf '%s\n' "$noventis_admin_password" | php bin/admin-user.php administrator@example.pl
unset noventis_admin_password
```

Po zalogowaniu do `/admin` uzupełnij prawdziwy adres, telefon, e-mail i dane rejestrowe. Zweryfikuj politykę prywatności z faktycznymi praktykami firmy, w tym okresem przechowywania zgłoszeń i listą dostawców. Bieżące ustawienia panelu i treści są zapisywane w bazie. Kopie zapasowe powinny obejmować bazę oraz `storage/private/`. Dokumenty ofertowe są danymi prywatnymi, więc dostęp do kopii ogranicz do upoważnionych osób.

## Powiadomienia i analityka

Ustaw SMTP w panelu lub w `.env`. Hasło pozostaje w konfiguracji serwera jako `SMTP_PASSWORD`. Zaufaj certyfikatowi dostawcy SMTP przez systemową konfigurację CA. PHPMailer korzysta z STARTTLS lub SMTPS z weryfikacją certyfikatu. Ustaw zadanie cron uruchamiające `php /ścieżka/do/noventis/bin/mail-queue.php` np. co minutę. Kolejka rejestruje powodzenia, a po błędzie zaplanuje ponowną próbę. Powiadomienie zawiera link do chronionego panelu. Brak SMTP pozostawia zgłoszenia i powiadomienia w bazie.

Ustaw `GA4_ID` identyfikatorem strumienia pomiarowego. Skrypt jest ładowany po zgodzie na analitykę. Zdarzenie `generate_lead` sygnalizuje zapis zgłoszenia, a `contact_click` ma parametr `method` równy `phone` lub `email`. Skonfiguruj te zdarzenia w docelowej usłudze GA4. Search Console obsługuje weryfikację domeny przez DNS lub wartość metatagu `GOOGLE_SITE_VERIFICATION`. Po weryfikacji zgłoś `/sitemap.xml`. W razie ograniczeń sieciowych strony ze skonfigurowaną analityką wymagają dostępu przeglądarki do hostów Google Analytics i Google Tag Manager.

## Treści i zdjęcia

Panel udostępnia edycję katalogu usług, stron grup klientów i stron lokalnych, publikację aktualności i realizacji, bibliotekę zdjęć oraz metadane. Zdjęcia poglądowe do projektu zostały wygenerowane. Sekcja realizacji jest przeznaczona na rzeczywiste prace spółki. Manrope jest dostarczany lokalnie wraz z licencją OFL w katalogu `public/assets`.

Publiczne kontrolery i szablony są oddzielone od katalogu treści. Przy dodawaniu języka przygotuj oddzielne zestawy treści i slugów, przypisz język do ścieżki, ustaw właściwy atrybut `lang`, metadane Open Graph, adres canonical i pary `hreflang`. Obecny serwis obsługuje polski.

## Formularz, sesje i prywatne pliki

Formularze i akcje administracyjne korzystają z tokenów CSRF, a formularz ofertowy i logowanie mają limity prób. Parametry zapytań SQL są przekazywane przez PDO, treści są escapowane przed renderowaniem, a logowanie odnawia identyfikator sesji. Sesja administratora wygasa po 30 minutach bezczynności. Eksport CSV neutralizuje komórki interpretowane jako formuły.

Pliki przechodzą kontrolę rozmiaru, typu i formatu. Obrazy są ponownie kodowane do WebP, a podstawowa kontrola PDF odrzuca m.in. jawne aktywne elementy. Prywatne dokumenty mają losowe nazwy, pozostają poza katalogiem publicznym i są wydawane wyłącznie zalogowanemu administratorowi jako pliki do pobrania. Jeśli organizacja wymaga skanowania antywirusowego PDF, użyj zatwierdzonego rozwiązania na hoście oraz zasad bezpiecznego otwierania plików zewnętrznych. Przy zewnętrznym proxy skonfiguruj na serwerze WWW prawdziwy adres klienta tylko z zaufanego proxy. Aplikacja do limitowania używa `REMOTE_ADDR`.

## Praca lokalna i testy

Skonfiguruj odrębną bazę testową oraz konto administratora. Do testów sitemap i metadanych uruchom wariant produkcyjny wyłącznie na lokalnym adresie pętli zwrotnej. Zwykła praca z `APP_ENV=local` zachowuje blokadę indeksowania.

```bash
php bin/migrate.php
APP_ENV=production APP_INDEXING=enabled APP_URL=http://127.0.0.1:3000 \
  php -d upload_max_filesize=8M -d post_max_size=35M \
  -S 127.0.0.1:3000 -t public public/router.php
```

Dołączony skrypt sprawdza widoki o pięciu rozdzielczościach, trasy i sitemapę, nawigację mobilną, dostępność przy użyciu axe, formularze i załączniki, kontrolę dostępu, edycję zapytań oraz publikację przez panel. Uruchamiaj go wyłącznie na bazie testowej, z kontem testowym. Wykonuje zapisy i testuje dodawanie oraz usuwanie treści. `TEST_ADMIN_PASSWORD` i `TEST_ADMIN_EMAIL` przekazuj jako zmienne procesu.

```bash
npm install --prefix /tmp/noventis-test playwright axe-core
/tmp/noventis-test/node_modules/.bin/playwright install chromium
NODE_PATH=/tmp/noventis-test/node_modules node tests/browser.cjs
```

Opcjonalnie podaj `TEST_URL`, `TEST_CHROMIUM` i `TEST_SCREENSHOTS`. Parametr `--visual` uruchamia widoki bez zmian w bazie, a `--functional` sprawdza obieg zgłoszeń i panel. Domyślnie zrzuty trafiają do `/tmp/noventis-qa/`.


## CMS i moduł SEO

Przy aktualizacji istniejącej instalacji wykonaj kopię bazy i uruchom `php bin/migrate.php`. Migracja `002_cms.sql` zachowuje dotychczasowe adresy i treści opublikowane przed aktualizacją. Serwis renderuje strony w PHP i wystawia ich pełną treść oraz metadane także przy wyłączonym JavaScript.

W panelu **Treści i SEO** wybierz dział i wpis. Wpisz tytuł, wprowadzenie i treść. Edytor obsługuje akapity, nagłówki rozpoczynające się od `##` lub `###`, listy z wierszami zaczynającymi się od `- ` oraz linki w postaci `[etykieta](/adres)`. Dane SEO zapisują się razem z wersją treści. Pozostaw puste pola tytułu SEO, opisu i canonical, aby CMS uzupełnił je na podstawie wpisu oraz adresu strony. Osobne pola udostępniania zasilają Open Graph i karty X. Podgląd w panelu pokazuje przybliżony wygląd wyniku wyszukiwania. Google może wyświetlić własny tytuł lub fragment.

- **Zapisz szkic** pozwala pracować nad nową stroną albo kolejną wersją istniejącej. W panelu można wyświetlić zapisany szkic. Wersja publiczna pozostaje dostępna do kolejnej publikacji.
- **Zapisz i opublikuj** udostępnia bieżącą wersję pod adresem wpisu. `/sitemap.xml` od razu uwzględnia zmianę i datę modyfikacji.
- **Noindex** zachowuje dostęp do strony z kodem 200, dodaje dyrektywę noindex i wyklucza adres z mapy. Adres z canonical wskazującym inną stronę także wypada z mapy. Żeby robot mógł odczytać noindex, pozostaw stronę osiągalną w `robots.txt`.
- **Ukryj** zwraca 404, a **Wycofaj** zwraca 410. Obie operacje usuwają adres z list publicznych i mapy. Dane wpisu pozostają do wglądu w panelu. Strony systemowe, w tym kontakt i polityka prywatności, pozostają osiągalne i mogą mieć ustawiony noindex.
- W dziale **Raport SEO** dodasz przekierowanie 301 ze starej ścieżki na opublikowaną podstronę. Podczas zmiany adresu opublikuj nową treść, wycofaj stary wpis i dodaj przekierowanie ze starego adresu. CMS aktualizuje istniejące reguły prowadzące do nowego źródła, aby ominąć łańcuch 301. Raport wykrywa cele nieosiągalne, powielone metadane, błędne canonical oraz linki wewnętrzne do niedostępnych stron i do adresów przekierowanych. Licznik zewnętrznych linków wskazuje adresy do osobnego sprawdzenia.
- Na stronie lokalnej możesz wybrać usługę, aby CMS dodał powiązanie w obu kierunkach. Uzupełniaj ofertę lokalną o faktyczny zakres prac i informacje przydatne dla danego obiektu lub obszaru.

### Uruchomienie indeksowania w Google Search Console

1. Wdróż serwis na docelowej domenie HTTPS. W `.env` ustaw `APP_URL` z docelowym protokołem i nazwą hosta, np. `https://www.twoja-domena.pl`. Sprawdź z publicznego połączenia, czy strona główna oraz najważniejsze usługi zwracają 200 i wskazują właściwe adresy canonical.
2. Dodaj usługę domenową w Search Console i zweryfikuj ją rekordem DNS TXT podanym przez Google. Jeśli używasz usługi **Prefiks adresu URL**, wpisz dokładny adres z `APP_URL`. Token z metatagu HTML możesz zapisać w panelu **Ustawienia** albo w `GOOGLE_SITE_VERIFICATION`. Zmienna środowiskowa ma pierwszeństwo.
3. Po przejściu [checklisty wdrożenia](docs/WDROZENIE.md) ustaw `APP_INDEXING=enabled`. Otwórz publiczne `/robots.txt` i `/sitemap.xml`. W mapie powinny znajdować się docelowe adresy HTTPS stron 200, które dopuszczają indeksowanie i wskazują siebie jako canonical. W Search Console przejdź do **Mapy witryn** i prześlij `sitemap.xml`.
4. W **Sprawdzaniu adresu URL** skontroluj stronę główną i najważniejsze usługi. Jeśli test adresu na żywo przejdzie pomyślnie, zażądaj zindeksowania wybranych adresów. Pozostałe strony Google może odkryć z mapy i linków wewnętrznych.
5. Monitoruj raport **Indeksowanie stron** i sprawdzaj przyczyny wykluczeń. Po zmianie adresu skontroluj w panelu przekierowanie 301 i usuń odnośniki do starego adresu z publikowanych treści. Zwykłe strony usługowe korzystają z mapy i Search Console. Google Indexing API jest przeznaczone dla innych typów treści.

### Pomiar w GA4

Identyfikator strumienia GA4 można także wpisać w panelu **Ustawienia**. Strona uruchamia skrypt analityczny po zgodzie. W GA4 oznacz `generate_lead` jako kluczowe zdarzenie. Dla telefonu i poczty możesz utworzyć osobne kluczowe zdarzenia na podstawie `contact_click` z parametrem `method=phone` lub `method=email`. Sprawdź ich odbiór w DebugView po wdrożeniu. Formularz wysyła zdarzenie po poprawnym zapisie, bez przekazywania treści zgłoszenia.

### Test CMS

Po przygotowaniu odrębnej bazy i konta uruchom `NODE_PATH=/tmp/noventis-test/node_modules node tests/cms-seo.cjs`. Flaga `--crawl` ogranicza test do odczytu tras i metadanych z wyłączonym JavaScript. Pełny test wykonuje publikacje oraz zapisy w panelu i bazie. Ustaw `APP_URL` i `TEST_URL` na ten sam adres testowy.


### Test zapytania instytucji

Na odrębnej bazie, po ustawieniu `TEST_URL` i danych konta testowego, uruchom
`NODE_PATH=/tmp/noventis-test/node_modules node tests/institution.cjs`. Test
sprawdza walidację, zapis numeru i terminu postępowania, prywatne pobranie
dokumentu z panelu oraz eksport CSV. Potwierdzenia pozostają w lokalnej
kolejce, jeśli nie skonfigurujesz SMTP.

### Audyt wydania

Zobacz [raport audytu](docs/AUDYT.md) z listą przejrzanych adresów, wynikami Lighthouse i zakresem kontroli bezpieczeństwa. `tests/release.cjs --screenshots` wykonuje zrzuty na 390 i 1536 px. Bez flagi skrypt sprawdza izolację plików, sesje oraz limity żądań. Uruchom go na osobnej bazie, ponieważ celowo wyczerpuje limity. Opcjonalny `TEST_STAGING_URL` wskazuje serwer z blokadą indeksowania, a `TEST_PHP` ścieżkę do CLI PHP z tym samym katalogiem sesji co lokalny serwer. Te ustawienia umożliwiają sprawdzenie nagłówków stagingu i wymuszonego wygaśnięcia sesji.
