# Rejestr rozmów NOVENTIS24 2.3.0

W wersji 2.4.0 rejestr obsługuje wspólny wybór, zbiorczą weryfikację i kampanie jednorazowych ofert. [Instrukcja kampanii jednorazowych](KAMPANIE-JEDNORAZOWE.md)

## Aktualizacja przez FTP na home.pl

1. Wykonaj kopię plików i eksport całej bazy w panelu hostingu lub w phpMyAdmin. Zapisz kopie poza katalogiem publicznym.
2. Rozpakuj ZIP i wgraj zawartość przez FTP do istniejącej instalacji. Zachowaj plik `.env`, katalog `storage/` i dotychczasowe ustawienia hostingu. Katalogiem publicznym pozostaje `public/`. Paczka zawiera `vendor/` i nie wymaga uruchamiania Composera na hostingu.
3. W NOVENTIS24 otwórz **Ustawienia → Aktualizacja bazy danych**, potwierdź wykonanie kopii i zastosuj migrację `007_conversation_register.sql`. Migracja tworzy dodatkowe tabele. Jeżeli połączenie zostanie przerwane, po jego przywróceniu można ponownie uruchomić aktualizację.
4. Wejdź w **Korespondencja → Rejestr rozmów**. Sprawdź wczytanie dotychczasowych odbiorców i stan kolejki. SMTP, opcjonalny CRON i harmonogram HTTPS pozostają w obecnej konfiguracji. W PHP ustaw limit przesyłania plików na co najmniej 2 MB, a limit rozmiaru żądania powyżej 2 MB, jeśli chcesz wykorzystać pełny limit importu.

Jeśli musisz wrócić do kodu v2.2, wgraj jego pliki z kopii. Dodatkowe tabele rejestru można zostawić w bazie. Przed cofnięciem wersji zakończ albo anuluj oczekujące oferty jednorazowe i wstrzymaj wysyłkę handlową. Przy odtwarzaniu bazy z kopii uwzględnij zapisy i wysyłki wykonane po jej utworzeniu.

## Import, filtry i eksport

W **Korespondencja → Rejestr rozmów → Importuj rozmowy z CSV** wybierz plik UTF-8 z separatorem średnikowym. Akceptowany jest opcjonalny BOM. Limit wynosi 2000 rekordów i 2 MB na plik.

```csv
email;data_deklarowanej_rozmowy;status_deklaracji;osoba_lub_funkcja;zakres_deklarowany;notatka_z_rozmowy
kontakt@example.test;2025-01-15;do sprawdzenia;sekretariat;"utrzymanie zieleni; koszenie";"Przykład formatu – wymaga odrębnej dokumentacji."
```

Adres jest normalizowany i musi już istnieć w bazie odbiorców. Data w formacie RRRR-MM-DD może być dzisiejsza lub wcześniejsza. Tekst statusu jest obowiązkowy. Osoba, deklarowany zakres i notatka mogą pozostać puste. Średniki i nowe wiersze wewnątrz pól tekstowych umieszczaj w cudzysłowie. Cudzysłów w treści pola zapisuj podwójnie.

Podsumowanie podaje liczbę dodanych rekordów, duplikatów, błędnych rekordów i adresów spoza bazy, wraz z pierwszymi 40 szczegółami. Numery dotyczą rekordów CSV, począwszy od nagłówka jako rekordu 1. Poprawne wpisy są zapisywane, a błędne pomijane. Błąd bazy wycofuje zapis całego importu. Ponowne przesłanie tej samej deklaracji nie odtwarza duplikatu, również po korekcie wpisu.

Filtry obejmują adres lub nazwę odbiorcy, status deklaracji, wynik weryfikacji i zakres dat. Eksport pobiera sześć kolumn według bieżących filtrów. Ponowny import CSV służy wyłącznie do rejestracji deklaracji. Do odtworzenia zatwierdzeń, dokumentacji i historii użyj kopii bazy. Import trzech kolumn `email;data_zgody;dowod_zgody` nadal znajduje się w module **Kampanie → Import zgód**.

## Weryfikacja uprawnień

- Po imporcie każdy wpis wymaga weryfikacji. Otwórz wpis, uzupełnij potwierdzony zakres oraz odnośnik lub opis dokumentacji. Sprawdź rodzaj kontaktu i to, czy dokumentacja rzeczywiście obejmuje ten adres e-mail.
- **Jednorazowa oferta** pozwala przygotować indywidualny szkic z karty rozmowy. Zatwierdzając wiadomość, sprawdź jej treść względem potwierdzonego zakresu. Uprawnienie zużywa się przy rozpoczęciu jednej próby SMTP dla wpisu oraz adresu i daty rozmowy, również gdy serwer odrzuci próbę albo jej wynik jest nieznany. Jednorazowe wpisy nie dodają adresów do kampanii.
- **Przyszłe kampanie marketingowe** wybierz po potwierdzeniu dokumentacji obejmującej przyszłe kampanie e-mail NOVENTIS w pełnym zakresie ofert. Taka weryfikacja zapisuje zgodę w istniejącym rejestrze z odnośnikiem do rozmowy. Ograniczony zakres wolno wykorzystać jako podstawę jednej oferty wyłącznie wtedy, gdy treść dokumentacji na to pozwala.
- **Bez uprawnienia** zapisuje wynik sprawdzenia deklaracji. Informację o rzeczywistym wycofaniu zgody zapisz na karcie odbiorcy. System uwzględnia listę wykluczeń. Zmiana jednego z sześciu pól lub cofnięcie weryfikacji zachowuje poprzednią treść w historii i unieważnia uprawnienie z tego wpisu. Zgody z niezależnych, późniejszych decyzji pozostają w rejestrze.
