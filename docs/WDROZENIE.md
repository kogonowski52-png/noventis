# Wdrożenie NOVENTIS na hostingu PHP

## Instalacja albo aktualizacja

1. Wybierz PHP 8.3 lub nowsze z `pdo_mysql`, `fileinfo`, `mbstring`, `openssl` i GD z WebP. Utwórz bazę MySQL 8 lub MariaDB 10.11+ z kodowaniem `utf8mb4` i przypisz do niej osobnego użytkownika. Przy aktualizacji zachowaj kopię bazy i `storage/private/`.
2. Rozpakuj paczkę do katalogu projektu. Wskaż **`public/` jako document root** domeny. Na Apache potrzebna jest obsługa `.htaccess`, w tym `mod_rewrite` i możliwość nadpisania reguł dostępu. Wszystkie pliki konfiguracyjne, migracje, skrypty i prywatne załączniki pozostają nad katalogiem publicznym. Jeśli panel hostingu wymusza własny katalog WWW, poproś operatora o przypisanie domeny do `public/`. Włącz certyfikat TLS i przekierowanie HTTP na HTTPS w panelu hostingu.
3. Uruchom `php bin/install.php --init` z katalogu projektu. Instalator utworzy `.env` z losowym `APP_KEY`. Gdy taki plik już istnieje, polecenie odmówi nadpisania. Ustaw `APP_URL` na pełny docelowy adres HTTPS, `DB_DSN`, `DB_USER` i `DB_PASSWORD`. Zmienne środowiskowe ustawione na serwerze mają pierwszeństwo. Na początku pozostaw `APP_INDEXING=disabled`. Ustaw `APP_ENV=staging` na środowisku testowym i `APP_ENV=production` na domenie docelowej.
4. Nadaj procesowi PHP prawo zapisu w `storage/`. Dla PHP-FPM dostępne są limity w `public/.user.ini`. Gdy hosting stosuje inny tryb, ustaw `upload_max_filesize=8M`, `post_max_size=35M`, `max_file_uploads=12` i co najmniej 192 MB pamięci. Rozsądny limit czasu wykonywania dla żądania z kilkoma plikami zależy od konfiguracji opcjonalnego skanera.
5. Uruchom `php bin/install.php --check`. Następnie utwórz konto administratora i wykonaj migracje jednym poleceniem. Paczka zawiera produkcyjny katalog `vendor/`. Jeśli wdrażasz bez paczki, uruchom wcześniej `composer install --no-dev --optimize-autoloader`.

```bash
read -rsp 'Hasło administratora: ' noventis_install_password
printf '\n'
printf '%s\n' "$noventis_install_password" | php bin/install.php --install administrator@example.pl
unset noventis_install_password
```

Instalator zapisuje wykonane migracje, daje się uruchomić ponownie i zachowuje hasło istniejącego konta. Hasło można później zmienić przez `php bin/admin-user.php adres-email`, także przekazując je przez standardowe wejście. Jeśli hosting nie udostępnia powłoki ani zadania PHP, zleć operatorowi wykonanie polecenia. Na świeżej bazie można zaimportować pliki SQL z `migrations/` w kolejności numerów, a skrypt do tworzenia konta uruchomić przez obsługiwane przez hosting zadanie PHP.

6. Zaloguj się do `/admin`. Wpisz zatwierdzone dane kontaktowe i rejestrowe. Zweryfikuj treść polityki prywatności, terminy przechowywania zgłoszeń i rzeczywistych dostawców. Na kopii środowiska sprawdź odtwarzanie bazy wraz z katalogiem prywatnych plików.
7. Jeśli hosting udostępnia aktualizowany skaner ClamAV, ustaw `UPLOAD_SCANNER=/pełna/ścieżka/do/clamscan`. Włącz go po sprawdzeniu działania pod użytkownikiem PHP. Tylko kod 0 skanera akceptuje plik. Kod 1 odrzuca plik, pozostałe kody lub niedostępność blokują dodawanie załączników i nadal pozwalają wysłać zapytanie tekstowe. Aplikacja sprawdza typ i rozmiar, rekonstruuje zdjęcia jako WebP, ogranicza aktywne elementy PDF oraz wymusza pobranie dokumentów z uwierzytelnionego panelu. Procedury ochrony przed złośliwymi dokumentami ustal także dla stanowisk, na których dokumenty będą otwierane.

## Poczta SMTP

Ustaw pola w panelu lub w `.env`. Hasło pozostaje w konfiguracji serwera. Przykład kluczy:

```dotenv
SMTP_HOST=smtp.twoj-dostawca.example
SMTP_PORT=587
SMTP_MODE=tls
SMTP_USER=powiadomienia@twoja-domena.example
SMTP_PASSWORD=
SMTP_FROM=powiadomienia@twoja-domena.example
SMTP_TO=kontakt@twoja-domena.example
```

Wybierz STARTTLS (`tls`, zwykle 587) lub SMTPS (`smtps`, zwykle 465) zgodnie z dostawcą. W DNS skonfiguruj rekordy SPF, DKIM i DMARC zgodnie z jego zaleceniami. Ustaw cron, np. co minutę, z pełnymi ścieżkami do właściwego PHP i `bin/mail-queue.php`. Złóż kontrolne zapytanie i sprawdź w panelu jego zapis, a w skrzynce dostarczenie powiadomienia. Kolejka ponawia nieudane próby. Szyfrowanie i weryfikacja certyfikatu pozostają aktywne.

## Checklista włączenia indeksowania

- [ ] Staging ma ograniczony dostęp, `APP_ENV=staging` i `APP_INDEXING=disabled`. Strona zwraca `X-Robots-Tag: noindex, nofollow`, `robots.txt` zawiera `Disallow: /`, a sitemap nie zawiera adresów.
- [ ] Produkcyjny `APP_URL=https://noventis24.pl`. Przekierowania hostingu z HTTP i wariantu `www` oraz przekierowania znanych ścieżek prowadzą bezpośrednio do poprawnych adresów 200.
- [ ] Formularz, sesja administratora, załączniki, kolejka SMTP, kopie zapasowe i polityka prywatności są sprawdzone na docelowym hostingu.
- [ ] Treści lokalne, dane kontaktowe i rejestrowe oraz zakres usług zostały zatwierdzone do publikacji. Katalog realizacji zawiera tylko materiały zaakceptowane do publicznego pokazania.
- [ ] Panel **Raport SEO** pokazuje kompletność treści, oczekiwane noindex oraz właściwe cele canonical. Przejrzyj błędy i ostrzeżenia, w tym zerwane odnośniki.
- [ ] Jeśli będzie używane GA4, ustaw identyfikator strumienia, potwierdź zgodę i wycofanie zgody oraz zdarzenia formularza, telefonu i poczty w DebugView.
- [ ] Ustaw `APP_ENV=production`. W panelu **Raport SEO → Indeksowanie witryny** wybierz **Włączone** i zapisz. Sprawdź nagłówki strony głównej i podstrony noindex, zawartość `robots.txt` oraz liczbę adresów w mapie. Canonical i mapa mają wskazywać produkcyjny host HTTPS. Jeśli hosting udostępnia statyczne `robots.txt` lub `sitemap.xml` z pominięciem PHP, skonfiguruj przekazywanie tych żądań do aplikacji i odśwież pamięć podręczną hostingu.
- [ ] Zweryfikuj domenę w Google Search Console przez DNS lub prefiks URL przez metatag. Wyślij `sitemap.xml`, sprawdź na żywo najważniejsze adresy i opcjonalnie poproś o ich zindeksowanie. Monitoruj raport indeksowania. Mapę i zwykłe strony usługowe obsługuje Search Console bez Google Indexing API.

Zapisany stan globalnego indeksowania jest przechowywany w tabeli `settings`. Produkcja używa `APP_INDEXING` jako wartości początkowej do pierwszego zapisu w panelu. Aby wstrzymać indeksowanie, wybierz **Wyłączone**. Środowiska inne niż produkcja zawsze blokują indeksowanie. Aby usunąć pojedynczy adres z wyników, udostępnij robotom jego dyrektywę noindex lub odpowiedź 410, ewentualnie użyj narzędzia usuwania w Search Console. Sama blokada w `robots.txt` nie usuwa już zindeksowanego adresu.
