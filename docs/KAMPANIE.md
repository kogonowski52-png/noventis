# Kampanie e-mailowe NOVENTIS24 2.2.0

## Aktualizacja przez FTP

1. Wykonaj kopię plików i bazy. Wgraj zawartość paczki aktualizacyjnej,
   zachowując istniejący plik `.env` i katalog `storage/`. Paczka zawiera
   zależności Composer. Edytor HTML wymaga rozszerzenia DOM w PHP.
2. Otwórz **Ustawienia → Aktualizacja bazy danych** i zastosuj migrację
   `006_campaigns.sql`. Dodaje tabele kampanii, ich historii, importu zgód i
   harmonogramu. Dane odbiorców, treści i istniejące kolejki zostają w swoich tabelach.
3. Sprawdź skonfigurowane konto SMTP i jego prawo do użycia adresu
   `biuro@noventis24.pl`. Nadawca kampanii jest wyświetlany jako **NOVENTIS PSA – Biuro**.
   Limity hostingu i globalny stan wysyłki handlowej są w sekcji **Korespondencja**.
   Powiadomienia z formularzy, korespondencja i kampanie korzystają ze wspólnych limitów.

## Kampania od szkicu do wysyłki

- Zapisz wspólny temat i treść. Edytor HTML obsługuje akapity, nagłówki, listy,
  formatowanie tekstu, odnośniki i zdjęcia z adresów HTTPS. Można włączyć
  osadzone logo NOVENTIS. Stopka firmowa zawiera kontakt i sposób wycofania zgody.
- Ustaw kategorie, miejscowość i maksymalną odległość od Łomży. Jeśli podasz
  odległość, pasują rekordy z wpisaną wartością w tym zakresie oraz Łomża bez
  wpisanej odległości. Puste pola obejmują całą bazę. Przed zatwierdzeniem
  podgląd pokazuje liczby pasujących i uprawnionych adresów.
- Zatwierdź zapisany podgląd całej kampanii. System zapisze po jednym odbiorcy
  na znormalizowany adres z aktywną zgodą poza listą wykluczeń. Nowe zgody
  zarejestrowane później mogą posłużyć do kolejnej kampanii. Zmiana zgody lub
  wykluczenie po zatwierdzeniu blokuje adres podczas ponownej kontroli przed SMTP.
- Uruchom kampanię. Czas rozpoczęcia i okno godzinowe są w strefie Europe/Warsaw.
  Okno może przechodzić przez północ. Równe godziny oznaczają całą dobę.
  Odstęp 5, 10, 15, 30 albo 60 minut liczy się od rzeczywistej próby danej kampanii.
  Każdy krok przekazuje do SMTP co najwyżej jedną wiadomość w trybie WWW.
- Kampanię można wstrzymać, wznowić lub anulować. Stan **Przyjęta przez SMTP**
  opisuje przyjęcie przez serwer wysyłający. Błąd albo nieznany wynik próby
  zatrzymuje kampanię. Wznowienie kontynuuje oczekujące pozycje.
  Nieznana albo odrzucona próba pozostaje w historii do sprawdzenia.
- Przycisk testu używa zapisanej treści i wysyła jeden egzemplarz z prefiksem
  `[TEST]` na `kogonowski52@gmail.com`. Test pojawia się w osobnym rejestrze i
  wykorzystuje wspólny limit SMTP.
- Odpowiedzi na zapytania zakupowe i zaproszenia pozostają w **Korespondencji**,
  w obiegu indywidualnych odpowiedzi powiązanych z otrzymanym zapytaniem.

## Import udokumentowanych zgód

W **Kampanie → Import zgód** prześlij plik CSV UTF-8. Wymagany jest już
istniejący rekord odbiorcy. Format daty to RRRR-MM-DD. Trzecie pole zawiera
odwołanie do rzeczywistego dowodu udzielenia zgody oraz jej zakres. Import
przyjmuje do 500 rekordów i 1 MB.

```csv
email;data_zgody;dowod_zgody
test@example.test;2025-02-01;Fikcyjny przykład formatu — identyfikator oświadczenia i zakres
```

Powtórne wgranie tego samego dowodu nie tworzy nowej zgody. Wpisy starsze
od zapisanej decyzji i wpisy z dnia wycofania zgody są pomijane. Gdy plik
zawiera błędny rekord lub obcy adres, import wycofuje wszystkie zmiany
z tego pliku. Zgody i wykluczenia nadal można obsługiwać na karcie odbiorcy.

## Przetwarzanie bez CRON-u ani SSH

W **Kampanie → Przetwarzanie kolejki** można wykonać krok ręcznie albo włączyć
automatyczne wykonywanie kroku co minutę. Automatyczny tryb panelu pracuje
w otwartej karcie i wymaga ważnej sesji administratora. Zamknięcie karty lub
uśpienie przeglądarki może zatrzymać lub opóźnić przetwarzanie.

Aby przetwarzać pocztę przy zamkniętym panelu, użyj zewnętrznego harmonogramu
obsługującego cykliczne żądania HTTPS z nagłówkami. Utwórz klucz w panelu,
zapisz go w harmonogramie i ustaw krok co minutę.

```text
POST https://noventis24.pl/api/kolejka-pocztowa
Authorization: Bearer KLUCZ_Z_PANELU
```

Endpoint przyjmuje wyłącznie POST przez HTTPS. Klucz przekazuje się w
nagłówku. Wymiana lub wyłączenie klucza unieważnia stary klucz. Odpowiedź JSON
zwraca liczbę prób i informację o błędzie. Równoległe wywołania panelu i
harmonogramu korzystają z tej samej blokady bazy. Dostępny pozostaje również
`php bin/mail-queue.php` dla środowisk z CRON-em.
