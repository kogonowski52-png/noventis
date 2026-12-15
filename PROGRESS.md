# NOVENTIS24 2.0.0

## Zakres i baza

Publiczna strona NOVENTIS24, katalog usług, pozyskiwanie zapytań, CMS, poczta
i wdrożenie przez FTP. Punktem wyjścia jest `main` z commitu `21fe79c`.
Kontynuuj na gałęzi `codex/noventis24-v2`. Pełny CRM, przetargi, kalkulatory
i generator indywidualnych ofert należą do kolejnego etapu.

## Zrobione

- 95 publicznych tras na czystej instalacji. W tym 12 stron usługowych
  (11 głównych kategorii i zachowana strona zbiorcza), 38 stron grup klientów,
  17 lokalnych, 16 poradników oraz 12 stron stałych. Istniejące adresy zachowano.
- Centrum zapytań dla instytucji, osobne pola postępowań, prywatne dokumenty,
  rejestr zgłoszeń, CSV oraz powiadomienia i potwierdzenia SMTP.
- CMS z edycją menu i tekstów formularzy, danych firmy, metadanych i stanów
  publikacji. Realizacje obsługują datę, miejscowość, zdjęcia przed i po oraz
  galerię. Na czystej bazie brak przykładowych realizacji do publikacji.
- Katalog PDF, instrukcje hostingu i Google, instalator graficzny dla
  pustej bazy oraz uruchamianie migracji z panelu po wykonaniu kopii.
- Codex Cloud ma PHP 8.4, MariaDB 11.8, zależności Composer, Chromium,
  odizolowane bazy podglądu i testów oraz zapisane instrukcje uruchomienia.

## Sprawdzone

- `tests/browser.cjs`: pięć rozdzielczości, dostępność axe, formularze,
  panel, prywatne pliki, CSV i realizacje z galerią.
- `tests/cms-seo.cjs`: 95 tras SSR bez JavaScript, 118 adresów linków
  i obrazów, metadane, sitemap, 301/404/410, publikacja oraz symulowane GA4/GSC.
- `tests/institution.cjs`: weryfikacja obiegu zapytania na Apache/PHP-FPM
  przez HTTPS, rejestr danych postępowania, pobranie PDF po zalogowaniu i CSV.
- `tests/release.cjs`: izolacja plików, kontrola dostępu, nagłówki, CSRF,
  limity, rotacja i wygaśnięcie sesji. Raport SEO na czystej instalacji bez
  zarejestrowanych problemów.
- Świeża baza i aktualizacja kopii. Zachowano konto, ustawienia, treści,
  zapytanie i kolejkę. Powtórzenie migracji nie zmienia bazy.
- Lokalny SMTP STARTTLS z weryfikacją certyfikatu: dwa typy wiadomości HTML
  z logo, obsługa błędu i ponowienie.
- Lighthouse 13.8.0 dla strony głównej. Mobilnie 99/100/100/100,
  desktop 100/100/100/100 (wydajność/dostępność/dobre praktyki/SEO).

## Wdrożenie i następny krok

- Na docelowym hostingu potwierdź wersję i rozszerzenia w instalatorze,
  przypisz `public/` jako katalog WWW, włącz SSL i wykonaj kopie.
  Test hostingowy używał PHP 8.4 i MariaDB 11.8. PHP 8.3 i MySQL 8.0
  nie były osobno uruchamiane.
- Uzupełnij potwierdzone dane spółki, ważne ustawienia prywatności, hasło SMTP,
  CRON i rekordy SPF, DKIM oraz DMARC. Skonfiguruj GA4, GSC i Profil Firmy.
  Indeksowanie włącz po checklistcie z [instrukcji](docs/WDROZENIE.md).
- W Cloud aktywuj narzędzia przez `source /workspace/.noventis-cloud/activate`.
  Do testów używaj świeżej bazy. Test CMS zapisuje syntetyczny identyfikator
  GA4, dlatego przebieg wizualny uruchom przed nim.
