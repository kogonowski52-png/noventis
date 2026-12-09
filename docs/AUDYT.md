# Audyt przedprodukcyjny NOVENTIS PSA

**Stan 9 grudnia 2026 r.** Audyt objął 35 początkowych adresów oraz 11 nowych. Zmiany zachowują poprzedni układ strony głównej, kolorystykę, typografię i zestaw komponentów. Wnioski dotyczą wersji w repozytorium i lokalnych pomiarów. Uruchomienie na docelowej domenie wymaga podstawienia danych i przejścia checklisty.

## Wnioski redakcyjne i SEO

Próba bazowa i końcowa sprawdzała status HTTP, H1, title, description, canonical, robots, Open Graph, JSON-LD, tekst w głównej części dokumentu, linki oraz obecność formularza. Wszystkie 35 początkowych adresów i 46 końcowych adresów zwróciło 200 w konfiguracji indeksowalnej. W obu próbach tytuły i opisy były unikalne, a po zmianach parametrów SEO panel kwalifikował wszystkie publiczne strony w tej konfiguracji do mapy. Raport kompletności rozróżnia wartości wpisane przez redaktora i generowane z treści.

Największa luka wyjściowa dotyczyła decyzji zakupowej. Oferta opisywała rodzaje usług, ale wymagała doprecyzowania sposobu współpracy i parametrów kosztowych. Treści lokalne często stanowiły pojedynczy akapit, a dwa poradniki obejmowały tylko ogólny etap przygotowania zapytania. Po zmianach formularz występuje na 30 adresach. Poradniki kierują do odpowiedniej usługi, formularza lub grupy klientów.

### 35 adresów bazowych

| Adres | Wniosek i wykonana zmiana |
|---|---|
| `/` | Kompletna nawigacja i wyróżniona wycena. Doprecyzowano tytuł SEO i zachowano zaakceptowany układ. |
| `/uslugi` | Katalog prowadzi do wszystkich pięciu usług. Zakresy kart odzwierciedlają nowe, konkretne listy prac. |
| `/uslugi/utrzymanie-czystosci` | Dodano podział na klatki, biura, hale i zadania okresowe, cenę zależną od zakresu oraz linki do wspólnot i magazynów. |
| `/uslugi/ogrodzenia-i-bramy` | Dodano zakres montażu i serwisu, opis czynników kosztowych oraz odnośniki do doboru napędu i konserwacji. |
| `/uslugi/monitoring-i-bezpieczenstwo` | Rozdzielono rozpoznanie stref, instalację i opiekę. Dodano parametry wyceny oraz poradnik o uprawnieniach do nagrań. |
| `/uslugi/utrzymanie-terenow-zielonych` | Rozpisano prace całoroczne i sezonowe oraz koszty zależne od powierzchni, dostępu i wywozu. |
| `/uslugi/prace-techniczne-i-remontowe` | Oddzielono interwencje od obsługi stałej. Dodano czynniki ceny, akceptację prac dodatkowych i wcześniejszy dostęp do wyceny. |
| `/dla-kogo` | Katalog prowadzi od potrzeby klienta do dedykowanej oferty. Dodano magazyny i logistykę jako osobną grupę. |
| `/dla-kogo/spoldzielnie-mieszkaniowe` | Dodano wykaz rozproszonego zasobu, odbiór według adresów oraz rozliczenie interwencji. |
| `/dla-kogo/wspolnoty-mieszkaniowe` | Dodano przykład porównania częstotliwości, procedurę przed zebraniem zarządu i poradnik cenowy. |
| `/dla-kogo/zarzadcy-nieruchomosci` | Rozwinięto obsługę wielu adresów, dopuszczanie do stref, akceptację kosztów i odbiór. |
| `/dla-kogo/przedsiebiorstwa-i-zaklady` | Dodano opis okien pracy, stref i ruchu dostaw oraz odsyłacz do obsługi magazynów. |
| `/dla-kogo/instytucje-publiczne` | Podano wymagania do porównania ofert, rozdzielenie stref dostępnych i dokumentację odbioru. |
| `/dla-kogo/szkoly-i-przedszkola` | Dodano podział pracy według dostępności pomieszczeń, zajęć i przerw szkolnych. |
| `/dla-kogo/obiekty-handlowe` | Rozwinięto odrębne wymagania wejść, sanitariatów, parkingów i zaplecza dostaw. |
| `/dla-kogo/klienci-indywidualni` | Podano dane i dokumentację przydatną przy wycenie posesji, zieleni i bramy. |
| `/lokalnie` | Dodano objaśnienie obszaru i sposobu ustalania dojazdu. Katalog obejmuje osiem wskazanych miast. |
| `/lokalnie/sprzatanie-lomza` | Dodano wykaz klatek i odrębne porównanie cyklu prac oraz zadań po zimie lub remoncie. |
| `/lokalnie/sprzatanie-bialystok` | Rozwinięto podział biur, stref najemców oraz godzin dostępu przy kilku adresach. |
| `/lokalnie/sprzatanie-ostroleka` | Rozpisano magazyny, pracę w oknach dostaw oraz posadzki sprzątane ręcznie i maszynowo. |
| `/lokalnie/ogrodzenia-lomza` | Dodano etapowanie przy czynnym wjeździe oraz osobne pozycje materiału, demontażu i montażu. |
| `/lokalnie/automatyka-bramowa-lomza` | Uzupełniono sposób opisu usterki oraz grup dostępu. Powiązano z poradnikiem doboru napędu. |
| `/lokalnie/monitoring-lomza` | Dodano inwentaryzację kamer, parametrów zapisu i wymagań wspólnoty. |
| `/lokalnie/obsluga-nieruchomosci-lomza` | Uzupełniono konsolidację zakresów, terminy umów i sposób przygotowania harmonogramu dla adresów. |
| `/lokalnie/sprzatanie-wspolnot-mieszkaniowych` | Dodano rozpoznanie prac początkowych i powiązania z poradnikiem kosztowym oraz branżą. |
| `/lokalnie/sprzatanie-spoldzielni-mieszkaniowych` | Dodano wymagania do wykazu wejść, kluczy, piwnic i zewnętrznych dojść. |
| `/realizacje` | Zweryfikowano listę i informację o braku publikacji. Szablon szczegółu sprawdzono na prywatnym szkicu technicznym. |
| `/aktualnosci` | W katalogu jest siedem poradników po dodaniu pięciu tematów odpowiadających na konkretne pytania. |
| `/aktualnosci/co-uwzglednic-w-zapytaniu` | Zadbano o tytuł SEO, opis i odnośniki do usług oraz obsługi instytucji. |
| `/aktualnosci/harmonogram-calosciowej-obslugi` | Doprecyzowano metadane i powiązania z zarządcami, Łomżą oraz usługą techniczną. |
| `/o-nas` | Dodano sposób porównania harmonogramu, zakresu cyklicznego i prac dodatkowych bez deklarowania dorobku. |
| `/kontakt` | Podano, co dołączyć, i przypomniano możliwość zamówienia rozmowy. Telefon i e-mail zależą od danych w panelu. |
| `/wycena` | Dodano objaśnienie danych i dokumentów do formularza. Przetestowano zapis wyceny, rozmowę i prywatne załączniki. |
| `/polityka-prywatnosci` | Sprawdzono publiczny dostęp oraz link z formularza. Przed produkcją zatwierdź treść z rzeczywistymi danymi i procesami firmy. |
| `/cookies` | Sprawdzono panel preferencji, wycofanie zgody i wstrzymanie uruchamiania GA4 do zgody. |

### 11 nowych adresów

| Adres | Zawartość |
|---|---|
| `/dla-kogo/magazyny-i-logistyka` | Podział stref, ramp, okien załadunku, zaplecza i zakresu technicznego. |
| `/lokalnie/obsluga-nieruchomosci-zambrow` | Różnice obsługi wejść mieszkalnych, lokali i wspólnego zaplecza. |
| `/lokalnie/utrzymanie-terenow-kolno` | Wąskie dojścia, priorytety zimowe i prace przy granicy obsługiwanej nieruchomości. |
| `/lokalnie/ogrodzenia-i-bramy-grajewo` | Parametry przejazdu, ruch dostawczy i etapowanie modernizacji wjazdu. |
| `/lokalnie/obsluga-obiektow-wysokie-mazowieckie` | Podział prac według dostępu do stref socjalnych, technicznych i administracyjnych. |
| `/lokalnie/obsluga-magazynow-ostrow-mazowiecka` | Harmonogram przy pracy ramp i utrzymanie posadzek magazynów. |
| `/aktualnosci/koszty-sprzatania-wspolnoty` | Wspólny wykaz, częstotliwości i porównanie kosztów bez niepotwierdzonych stawek. |
| `/aktualnosci/jak-wybrac-automatyke-bramowa` | Mechanika bramy, cykle, zasilanie i organizacja uprawnień. |
| `/aktualnosci/konserwacja-bram` | Inwentaryzacja, przeglądy i odbiór serwisu. |
| `/aktualnosci/monitoring-nieruchomosci` | Cele obserwacji, dostęp do nagrań i zakres instalacji. |
| `/aktualnosci/harmonogram-utrzymania-zieleni` | Strefy, czas prac, odpady i priorytety zimowe. |

Nowe strony lokalne odpowiadają na różne potrzeby obiektów. Zakres i dostępność pozostają ustalane dla podanego adresu. Brak danych o innych miejscowościach rozstrzyga zbiorcza strona obszaru działania i formularz. Linkowanie kieruje od poradnika lub branży do właściwej usługi i prowadzi z usług do powiązanych lokalizacji.

## Lighthouse 13.8.0

Test na Chromium i lokalnej instancji PHP z ustawieniami indeksowania produkcji. Każdy z siedmiu adresów przeszedł osobny audyt mobilny z domyślną symulacją Lighthouse i audyt desktopowy. Wyniki to pomiary laboratoryjne. LCP, CLS i TBT w ruchu produkcyjnym mogą zależeć od hostingu, sieci oraz ładowania GA4 po zgodzie. TBT jest wskaźnikiem laboratoryjnym, dane INP należy odczytać z ruchu po uruchomieniu domeny.

| Widok | Wydajność mobile / desktop | LCP mobile / desktop | TBT mobile / desktop | CLS mobile / desktop |
|---|---:|---|---|---|
| Strona główna | 98 / 100 | 2,0 s / 0,7 s | 140 ms / 0 ms | 0 / 0 |
| Usługa | 100 / 100 | 0,9 s / 0,4 s | 40 ms / 0 ms | 0 / 0 |
| Branża | 100 / 100 | 0,9 s / 0,3 s | 30 ms / 0 ms | 0 / 0 |
| Lokalizacja | 100 / 100 | 0,9 s / 0,3 s | 30 ms / 0 ms | 0 / 0 |
| Poradnik | 100 / 100 | 1,3 s / 0,3 s | 10 ms / 0 ms | 0 / 0 |
| Lista realizacji | 100 / 100 | 1,5 s / 0,4 s | 0 ms / 0 ms | 0 / 0 |
| Wycena | 100 / 100 | 0,9 s / 0,2 s | 40 ms / 20 ms | 0 / 0 |

Dostępność, dobre praktyki i SEO uzyskały po 100/100 we wszystkich 14 przebiegach. Pomiary dostępności obejmują testy automatyczne. Wydajność głównej strony mobilnej jest najniższa w próbie, choć LCP mieści się w 2,5 s w tej konfiguracji. Apache wysyła ustawione nagłówki pamięci podręcznej dla WebP, WOFF2 i SVG.

## Bezpieczeństwo i gotowość

Ocena opiera się na przeglądzie kodu, automatycznych scenariuszach i próbie uruchomienia na Apache z PHP 8.4 i MariaDB 11.8. W testach używano odrębnej bazy i syntetycznych formularzy. Przed publicznym wdrożeniem wymagane są produkcyjna domena z TLS, dane spółki, konfiguracja dostawcy SMTP oraz przegląd procedur ochrony i przechowywania dokumentów.

| Kontrola | Sprawdzany mechanizm |
|---|---|
| Dostęp do panelu i eksportu | Niezalogowany użytkownik jest kierowany do logowania. Panel i prywatne pliki mają politykę bez przechowywania w pamięci podręcznej. |
| Formularze i logowanie | Tokeny CSRF, honeypot, ograniczenia liczby prób, walidacja pól i zapis parametryzowany przez PDO. |
| Sesja | Zmiana identyfikatora po logowaniu, atrybuty Secure, HttpOnly i SameSite=Lax, wygaśnięcie oraz usunięcie sesji i cookie przy wylogowaniu. |
| Załączniki | Sprawdzenie sygnatury i typu, reenkodowanie obrazów, limity, prywatna lokalizacja, autoryzacja pobrania i wymuszone pobranie dokumentów. |
| Pliki aplikacji | Apache z katalogiem `public/` jako document root zwrócił 200 dla strony i obrazów, 403 dla `.env` i `.user.ini`, 404 dla kodu, prywatnego katalogu i instalatora. |
| Nagłówki | CSP, nosniff, HSTS w trybie produkcyjnym oraz X-Robots-Tag w środowisku testowym. |
| Indeksowanie staging | Blokada w robots.txt, noindex w odpowiedzi i pusta mapa witryny. |
| SMTP | Kolejka odrzuciła niezaufany certyfikat, zaplanowała 3 ponowienia i dostarczyła 3 powiadomienia po dodaniu zaufanego testowego CA. |
| Instalacja | Instalator tworzy konfigurację bez nadpisywania, sprawdza środowisko, stosuje migracje i zachowuje hasło istniejącego administratora. |

Pakiet dowodów zawiera 34 pełnostronicowe zrzuty, 14 pomiarów Lighthouse w formatach HTML i JSON oraz dwie listy adresów CSV. Weryfikacja bez JavaScript objęła 46 tras oraz 62 adresy linków i obrazów. Sprawdzono kody 200, 301, 404 i 410, noindex, canonical, aktualizację mapy, podstawę pomiaru GA4 po zgodzie oraz metatag Search Console.

Kontrola PDF i typu pliku nie ustala, czy dowolny dokument jest wolny od złośliwej zawartości. Dostępny jest opcjonalny skaner na hoście oraz wydawanie dokumentów wyłącznie jako prywatne załączniki. Testy localhost nie zastępują konfiguracji TLS i weryfikacji zabezpieczeń na rzeczywistym hostingu.

[Instrukcja wdrożenia i checklista](WDROZENIE.md)
