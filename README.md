# NOVENTIS PSA

Polskojęzyczny serwis usługowy, formularz wyceny i panel administracyjny. Strona działa w PHP i renderuje HTML na serwerze. JavaScript obsługuje nawigację, ustawienia analityki i pomiar zdarzeń. Node.js jest potrzebny wyłącznie do uruchomienia dołączonych testów przeglądarkowych.

## Wdrożenie na hostingu

1. Wybierz PHP 8.3 lub nowsze oraz MySQL 8 lub MariaDB 10.11 lub nowszą. Potrzebne rozszerzenia PHP to `pdo_mysql`, `fileinfo`, `mbstring`, `openssl` i `gd` z obsługą JPG, PNG i WebP. Włącz HTTPS dla domeny.
2. Ustaw katalog `public/` jako jedyny katalog publiczny domeny. Na Apache włącz `mod_rewrite` i obsługę reguł z `public/.htaccess`. Jeśli hosting wymusza nazwę `public_html`, poproś operatora o przypisanie domeny do `public/` lub odtwórz strukturę tak, by wyłącznie jej zawartość znajdowała się w katalogu domeny. Sprawdź reguły przekierowań u operatora, jeśli serwer ignoruje `.htaccess`.
3. Uruchom w katalogu projektu `composer install --no-dev --optimize-autoloader`. Na hostingu bez dostępu do Composer zbuduj katalog `vendor/` na maszynie z odpowiednią wersją PHP i dołącz go do przesyłanych plików.
4. Utwórz bazę z kodowaniem `utf8mb4` i użytkownika ograniczonego do tej bazy. Skopiuj `.env.example` do `.env` poza katalogiem publicznym. Ustaw `APP_URL` na docelowy adres HTTPS, `APP_ENV=production`, dane bazy oraz losowy sekret `APP_KEY` o długości co najmniej 32 znaków, np. z `openssl rand -hex 32`. PHP przyjmuje również zmienne przekazane przez hosting, które mają pierwszeństwo przed plikiem. Ogranicz dostęp do `.env` i nadaj użytkownikowi PHP prawo zapisu w `storage/`.
5. Ustaw limity PHP co najmniej `upload_max_filesize=8M`, `post_max_size=35M`, `max_file_uploads=12` oraz zalecane `memory_limit=192M`. Dopasuj limit żądania w serwerze HTTP. Jeśli hosting używa PHP-FPM i zezwala na `.user.ini`, limity przesyłania są już zapisane w `public/.user.ini`.
6. Wykonaj `php bin/migrate.php`. W panelu bazy można zamiast tego zaimportować `migrations/001_initial.sql`. Utwórz konto administratora poleceniem `php bin/admin-user.php adres@example.pl`, podając hasło na standardowe wejście. To samo polecenie zmienia hasło istniejącego konta.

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

Po skonfigurowaniu odrębnej bazy testowej i `.env` z `APP_ENV=local` uruchom serwer PHP.

```bash
php bin/migrate.php
php -d upload_max_filesize=8M -d post_max_size=35M -S 127.0.0.1:3000 -t public public/router.php
```

Dołączony skrypt sprawdza widoki o pięciu rozdzielczościach, trasy i sitemapę, nawigację mobilną, dostępność przy użyciu axe, formularze i załączniki, kontrolę dostępu, edycję zapytań oraz publikację przez panel. Uruchamiaj go wyłącznie na bazie testowej, z kontem testowym. Wykonuje zapisy i testuje dodawanie oraz usuwanie treści. `TEST_ADMIN_PASSWORD` i `TEST_ADMIN_EMAIL` przekazuj jako zmienne procesu.

```bash
npm install --prefix /tmp/noventis-test playwright axe-core
/tmp/noventis-test/node_modules/.bin/playwright install chromium
NODE_PATH=/tmp/noventis-test/node_modules node tests/browser.cjs
```

Opcjonalnie podaj `TEST_URL`, `TEST_CHROMIUM` i `TEST_SCREENSHOTS`. Parametr `--visual` uruchamia widoki bez zmian w bazie, a `--functional` sprawdza obieg zgłoszeń i panel. Domyślnie zrzuty trafiają do `/tmp/noventis-qa/`.
