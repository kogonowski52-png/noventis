# Wdrożenie NOVENTIS na hostingu PHP

## Instalacja przez FTP i panel hostingu

1. Wybierz PHP 8.3 lub 8.4 z rozszerzeniami `pdo_mysql`, `fileinfo`, `mbstring`,
   `openssl` i GD z WebP. W panelu hostingu utwórz nową bazę MySQL 8.0+ lub MariaDB
   10.11+ z InnoDB i `utf8mb4`. Przypisz do niej osobnego użytkownika i zapisz
   dane połączenia w menedżerze haseł.
2. Rozpakuj paczkę produkcyjną lokalnie i prześlij pliki przez SFTP lub FTPS,
   w tym ukryte `.htaccess`, `.user.ini` i dołączony katalog `vendor/`. Wskaż
   **`public/` jako jedyny katalog WWW** dla domeny `noventis24.pl`. Reszta
   projektu, w tym `storage/`, ma pozostawać ponad katalogiem WWW. Na Apache
   włącz obsługę reguł `.htaccess` i moduł `mod_rewrite`. Jeśli katalog WWW jest
   sztywny, poproś operatora o przypisanie domeny do katalogu `public/`.
3. Włącz certyfikat SSL i przekierowanie HTTP na HTTPS w panelu. Proces PHP
   potrzebuje zapisu w `storage/`. Limity PHP to co najmniej
   `upload_max_filesize=8M`, `post_max_size=35M`, `max_file_uploads=4`;
   zalecane 192 MB pamięci. Paczka zawiera limity przesyłania dla PHP-FPM
   w `public/.user.ini`. Dopasuj limit żądania również w panelu hostingu.
4. Wygeneruj w menedżerze haseł losowy klucz o długości od 32 do 128 znaków.
   Zapisz klucz bez komentarzy w pliku `storage/install.key` poza katalogiem
   WWW. Wejdź na `https://noventis24.pl/instalacja`. Wpisz klucz i dane połączenia,
   kliknij **Sprawdź hosting**, a potem ponownie wpisz dane poufne i dodaj
   e-mail oraz hasło pierwszego administratora. Kliknij **Zainstaluj**.
5. Otwórz `/admin`. Instalator zapisuje ustawienia w prywatnym
   `storage/install-config.json`, usuwa klucz i przestaje odpowiadać. Jeżeli
   operator zablokował usuwanie pliku, usuń `storage/install.key` w panelu.
   Zachowaj plik konfiguracji podczas wymiany plików. Ustawienia zapisane
   przez serwer w zmiennych środowiskowych mają pierwszeństwo.
6. Sprawdź formularze, prywatne załączniki oraz pocztę przed włączeniem
   indeksowania. W panelu można uzupełnić potwierdzone dane kontaktowe i
   rejestrowe. Zweryfikuj tekst polityki prywatności i podaj rzeczywistych
   dostawców oraz stosowane okresy przechowywania.

PHP, MySQL i zwykły CRON wystarczają do działania aplikacji. Paczka zawiera
zależności wymagane na produkcji. Testy przeglądarkowe uruchamia się odrębnie
na maszynie deweloperskiej.

## Aktualizacja bez utraty danych

Instrukcja [korespondencji handlowej i migracji 2.1.0](KORESPONDENCJA.md) opisuje limity SMTP, obsługę zgód i uruchamianie kolejki.

1. W panelu hostingu wyeksportuj bazę do pliku SQL. Pobierz całą prywatną
   konfigurację i `storage/`, włącznie z załącznikami. Przechowuj kopie poza
   katalogiem WWW i ogranicz dostęp.
2. Na odizolowanej kopii przetestuj import bazy i odtworzenie katalogu
   `storage/`. Sprawdź logowanie i pobranie załącznika z istniejącego zapytania.
3. Prześlij zawartość paczki aktualizacyjnej, zachowując istniejące `.env`,
   `storage/install-config.json` i wszystkie prywatne pliki. W panelu wybierz
   **Ustawienia → Aktualizacja bazy danych**, potwierdź kopię i uruchom migracje.
   Jeżeli masz dostęp do CLI przez panel, możesz wykonać `php bin/migrate.php`.
   Migracje zachowują opublikowane wpisy CMS, kontakty i konta.
4. Sprawdź kluczowe strony, logowanie i wysłanie kontrolnego zgłoszenia. Przy
   odtwarzaniu przywróć razem pliki aplikacji z odpowiedniej wersji, kopię SQL
   i odpowiadający jej katalog danych.

Instalacja z CLI pozostaje dostępna przez `php bin/install.php --init`,
`php bin/install.php --check` i `php bin/install.php --install adres-email`.
Hasło administratora przekaż wyłącznie na standardowym wejściu. Przy
konfiguracji używającej `.env` zachowaj istniejący klucz `APP_KEY`.

## Poczta SMTP

Ustaw pola w panelu lub w `.env`. Hasło ustaw jako prywatną zmienną środowiskową `SMTP_PASSWORD` w panelu hostingu
lub dodaj klucz `"SMTP_PASSWORD"` do prywatnego `storage/install-config.json`.
Instalacje używające `.env` mogą zapisać tam ten sam klucz. Przykład:

```dotenv
SMTP_HOST=smtp.twoj-dostawca.example
SMTP_PORT=587
SMTP_MODE=tls
SMTP_USER=powiadomienia@twoja-domena.example
SMTP_PASSWORD=
SMTP_FROM=powiadomienia@twoja-domena.example
SMTP_TO=biuro@noventis24.pl
```

Wybierz STARTTLS (`tls`, zwykle 587) lub SMTPS (`smtps`, zwykle 465) zgodnie z dostawcą. Przed włączeniem poczty sprawdź zapisane ustawienia przyciskiem w panelu.
W DNS wpisz SPF podany przez dostawcę i opublikuj klucz publiczny DKIM pod jego
selektorem. Dla tej domeny utrzymuj jeden rekord SPF. Opublikuj DMARC pod
`_dmarc.noventis24.pl` zgodnie z uzgodnioną polityką, zacznij od monitoringu
raportów przy zmianie dostawcy i zaostrz politykę po potwierdzeniu zgodności SPF
lub DKIM z domeną nadawcy. Ustaw cron, np. co minutę, z pełnymi ścieżkami do właściwego PHP i `bin/mail-queue.php`. Złóż kontrolne zapytanie i sprawdź w panelu jego zapis, a w obu skrzynkach dostarczenie powiadomienia i potwierdzenia. Ostatnie błędy są widoczne w ustawieniach panelu. Kolejka ponawia nieudane próby. Szyfrowanie i weryfikacja certyfikatu pozostają aktywne.

## Checklista włączenia indeksowania

- [ ] Staging ma ograniczony dostęp, `APP_ENV=staging` i `APP_INDEXING=disabled`. Strona zwraca `X-Robots-Tag: noindex, nofollow`, `robots.txt` zawiera `Disallow: /`, a sitemap nie zawiera adresów.
- [ ] Produkcyjny `APP_URL` jest docelowym adresem HTTPS. Przekierowania starej domeny i znanych ścieżek prowadzą bezpośrednio do poprawnych adresów 200.
- [ ] Formularz, sesja administratora, załączniki, kolejka SMTP, kopie zapasowe i polityka prywatności są sprawdzone na docelowym hostingu.
- [ ] Treści lokalne, dane kontaktowe i rejestrowe oraz zakres usług zostały zatwierdzone do publikacji. Katalog realizacji zawiera tylko materiały zaakceptowane do publicznego pokazania.
- [ ] Panel **Raport SEO** pokazuje kompletność treści, oczekiwane noindex oraz właściwe cele canonical. Przejrzyj błędy i ostrzeżenia, w tym zerwane odnośniki.
- [ ] Jeśli będzie używane GA4, ustaw identyfikator strumienia, potwierdź zgodę i wycofanie zgody oraz zdarzenia formularza, telefonu i poczty w DebugView.
- [ ] Ustaw `APP_ENV=production` i `APP_INDEXING=enabled`. Sprawdź nagłówki strony głównej i podstrony noindex, zawartość `robots.txt` oraz mapę witryny. Canonical i mapa mają wskazywać produkcyjny host HTTPS.
- [ ] Zweryfikuj domenę w Google Search Console przez DNS lub prefiks URL przez metatag. Wyślij `sitemap.xml`, sprawdź na żywo najważniejsze adresy i opcjonalnie poproś o ich zindeksowanie. Monitoruj raport indeksowania. Mapę i zwykłe strony usługowe obsługuje Search Console bez Google Indexing API.

W konfiguracji JSON zmień wartość klucza `APP_INDEXING` na `"enabled"` dopiero po przejściu checklisty. Aby wstrzymać indeksowanie przed publikacją, ustaw `APP_INDEXING=disabled`. Jeśli publiczne adresy zostały już wcześniej zindeksowane, usuń je z wyników przez odpowiednio dostępny noindex, 410 lub narzędzie usuwania w Search Console. Sama blokada w `robots.txt` nie usuwa już zindeksowanego adresu.
