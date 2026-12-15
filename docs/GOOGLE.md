# Widoczność NOVENTIS24 w Google

## Profil Firmy

**Opis do publikacji**

NOVENTIS PSA świadczy usługi utrzymania nieruchomości, terenów zewnętrznych
i infrastruktury technicznej w Łomży i okolicach. Obsługujemy instytucje
publiczne, wspólnoty, przedsiębiorstwa i klientów indywidualnych. Możesz
zapytać o sprzątanie, brukarstwo, ogrodzenia, bramy i automatykę, domofony,
monitoring, alarmy, pielęgnację zieleni, odśnieżanie i drobne prace techniczne.
Przygotowujemy wyceny prac jednorazowych i cyklicznych z uwzględnieniem
warunków obiektu. Zapytania przyjmujemy przez noventis24.pl i pocztę
biuro@noventis24.pl.

**Konfiguracja profilu**

- Wybierz dostępną kategorię główną odzwierciedlającą przeważającą działalność.
  Sprawdź w panelu Google odpowiedniki usług utrzymania nieruchomości, firmy
  sprzątającej, brukarza, montażu ogrodzeń i instalacji monitoringu. Nazwy
  kategorii zależą od katalogu Google.
- Wpisz 11 kategorii z katalogu strony jako usługi. Dodaj tylko usługi
  rzeczywiście świadczone. Użyj zdjęć, do których firma posiada prawa.
- Ustaw obsługę z dojazdem w Łomży i obsługiwanych miejscowościach. Adres
  siedziby pokazuj jako punkt wizyt wyłącznie po potwierdzeniu, że spełnia
  warunki przyjmowania klientów. Uzupełnij rzeczywisty telefon i godziny,
  gdy firma je zatwierdzi.
- Do pierwszych wpisów użyj poradnika o przygotowaniu zapytania dla szkoły,
  checklisty ustalania zakresu odśnieżania i wskazówek do wyceny podjazdu.
  Każdy wpis może linkować do odpowiedniej usługi lub formularza.

## Search Console

Dodaj usługę domenową `noventis24.pl` i zweryfikuj ją rekordem DNS TXT podanym
przez Google. Dla usługi z prefiksem `https://noventis24.pl` możesz użyć metatagu
w ustawieniach CMS. Po uruchomieniu indeksowania wyślij
`https://noventis24.pl/sitemap.xml` i sprawdź na żywo stronę główną, przykładową
usługę, centrum zapytań i stronę lokalną. Raport indeksowania sprawdzaj po
publikacji. Szczegóły blokady i włączenia indeksu są w [instrukcji wdrożenia](WDROZENIE.md).

## GA4

Utwórz strumień WWW z adresem produkcji i wpisz identyfikator `G-…` w panelu lub
konfiguracji serwera. Przetestuj odmowę, wyrażenie i późniejsze wycofanie
zgody. W DebugView sprawdź `generate_lead` po zapisie formularza,
`quote_request` po zapisie wyceny oraz `contact_click` z parametrem
`method=email` po kliknięciu adresu poczty. Oznacz właściwe zdarzenia jako
kluczowe w GA4. Żadne z tych zdarzeń nie wymaga przesyłania opisu zapytania,
numeru sprawy ani danych klienta.
