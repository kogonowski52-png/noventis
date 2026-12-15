# Korespondencja handlowa NOVENTIS24 2.1.0

Na hostingu bez CRON-u skorzystaj z panelu lub zewnętrznego harmonogramu HTTPS. [Instrukcja kampanii i kolejki](KAMPANIE.md)

Import sześciokolumnowy i weryfikacja uprawnień po rozmowie są dostępne w rejestrze rozmów. [Instrukcja rejestru i aktualizacji przez FTP](REJESTR-ROZMOW.md)

## Aktualizacja przez FTP

1. Wykonaj kopię plików i bazy. Rozpakuj paczkę aktualizacyjną i nadpisz pliki
   aplikacji zgodnie z jej strukturą katalogów. Paczka zawiera katalog
   `vendor/`. Zachowaj `.env`, `storage/` i prywatną konfigurację.
2. Zaloguj się do `/admin`. Otwórz **Ustawienia → Aktualizacja bazy danych**
   i uruchom migrację `005_correspondence.sql`. Dodaje tabele. Dotychczasowe
   zapytania, ustawienia, treści i konta pozostają w obecnych tabelach.
3. W **Ustawieniach** sprawdź konfigurację SMTP. Konto nadawcze u dostawcy
   musi mieć prawo do używania adresu `biuro@noventis24.pl`. Korespondencja
   używa nazwy **NOVENTIS PSA – Biuro**. Ustaw istniejący CRON do
   `php bin/mail-queue.php`, jeśli jeszcze go nie ma.
4. W **Korespondencji** wpisz limity przydzielone aplikacji przez hosting.
   Domyślnie obowiązuje 30 prób w godzinę i 150 w 24 godziny. Limity są
   kroczące i obejmują powiadomienia z formularza oraz korespondencję,
   również próby odrzucone. Powiadomienia mają pierwszeństwo.
5. Kolejka korespondencji startuje wstrzymana. Uruchom ją w panelu po
   sprawdzeniu limitów, podstaw wysyłki i zapisanych wiadomości. Wstrzymanie
   kolejki korespondencji nie zatrzymuje powiadomień z formularzy.

## Import i zgody

W **Odbiorcach** można stworzyć kartę ręcznie albo zaimportować CSV UTF-8.
Limit to 1 MB i 500 rekordów na plik. Użyj przecinka lub średnika. Przykład
nagłówka i przykładowego, fikcyjnego rekordu:

```csv
nazwa;kategoria;miejscowosc;odleglosc_km;email;zrodlo_email
Instytucja przykładowa;szkola;Łomża;0;sekretariat@example.test;BIP instytucji
```

Dostępne kody to `gmina`, `miasto`, `starostwo`, `szkola`, `przedszkole`,
`osp`, `psp`, `mops`, `gops`, `spoldzielnia`, `wspolnota`, `komunalny` i
`firma`. Odległość można zostawić pustą lub podać w całych kilometrach.
Filtr 100 km korzysta z wpisanej odległości, a rekordy z Łomży obejmuje
również bez niej. Wyszukiwanie przeszukuje nazwę, miejscowość i adres e-mail.

Adres e-mail identyfikuje kartę. Import pomija istniejące lub powtarzające
się adresy i podaje ich liczbę. Rekordy z błędami zatrzymują cały import przed
zapisem. Nowy adres tej samej instytucji dodaj jako osobną kartę, aby zachować
powiązaną historię starego adresu. Eksport obejmuje wyniki z bieżącymi filtrami.

Na karcie **Zgody handlowe** zapisz datę, źródło i zakres udokumentowanej
decyzji. Pole źródła adresu przy imporcie jest oddzielne od dowodu zgody.
Cofnięcie zgody blokuje oczekujące informacje handlowe. Wykluczenie adresu
blokuje całą korespondencję z tego modułu. Dyspozycję wycofania zgody otrzymaną
pocztą zapisz na karcie odbiorcy.

## Szkice, odpowiedzi i historia

- Zaznacz odbiorców w bazie i wczytaj szablon. Znaczniki `{{instytucja}}` i
  `{{uslugi}}` są podstawiane osobno dla każdego odbiorcy. Można zapisać własny
  szablon. Każdy szkic ma indywidualny temat, treść, podgląd i termin w czasie
  polskim. Zapis zmian w zatwierdzonej wiadomości przywraca szkic.
- Każdą wiadomość zatwierdź po sprawdzeniu treści i podstawy wysyłki. System
  ocenia podstawę podczas zatwierdzania i bezpośrednio przed próbą SMTP.
  Wstrzymaną wiadomość można ponownie zatwierdzić. Anulowanie kolejki obejmuje
  oczekujące i ręcznie wstrzymane wiadomości.
- Odpowiedź na konkretne zapytanie przygotujesz z rekordu w **Zapytaniach**
  lub po zarejestrowaniu otrzymanego zaproszenia na karcie odbiorcy. Wskaż
  jego źródło, datę i zakres. Powiązanie ze zgłoszeniem wymaga zgodności
  adresu e-mail. Zamknięcie kontekstu blokuje oczekujące odpowiedzi.
- Stan **Przyjęta przez SMTP** opisuje przyjęcie przez serwer wysyłający.
  Ręczne potwierdzenie dostarczenia wymaga wpisania dowodu. Można również
  zapisać informację o niedostarczeniu, odpowiedź odbiorcy i notatki.
- Błąd SMTP lub nieznany wynik próby zatrzymuje kolejkę korespondencji.
  Panel pokazuje status i kod SMTP, jeśli serwer go zwrócił. Przy nieznanym
  wyniku sprawdź dziennik dostawcy przed podjęciem dalszej decyzji.
  Ponowną próbę po jednoznacznym błędzie przygotuj jako szkic i zatwierdź
  ręcznie po usunięciu przyczyny. SMTP może przyjąć wiadomość przed utratą
  połączenia, dlatego nieznane wyniki nie są automatycznie ponawiane.
