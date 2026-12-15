<?php

$audiences = [
    'spoldzielnie-mieszkaniowe' => [
        'seo_title' => 'Obsługa spółdzielni mieszkaniowych | NOVENTIS PSA',
        'seo_description' => 'Obsługa zasobów rozproszonych. Harmonogram sprzątania, zieleni i prac technicznych oraz potwierdzanie wykonania dla każdego adresu.',
        'detail' => <<<'TEXT'
### Rozpisz zakres według budynków

W dużym zasobie jeden harmonogram może zawierać różne cykle dla klatek, piwnic, wiatrołapów i dziedzińców. Zacznij od wykazu budynków, liczby klatek i wind oraz stref, które mają odrębne wymagania. W protokole odbioru warto wskazać budynek, zadanie i datę, aby administracja mogła zweryfikować zgłoszenie mieszkańca.

### Oddziel koszty cykliczne od interwencji

Plan miesięczny może obejmować [czystość części wspólnych](/lokalnie/sprzatanie-spoldzielni-mieszkaniowych) i utrzymanie zieleni. Prace po remontach, awarie bram i działania zimowe rozpisz jako osobne pozycje z jasnymi warunkami uruchomienia. Do wyceny dołącz aktualny wykaz powierzchni oraz oczekiwany poziom raportowania.
TEXT,
        'related' => ['/uslugi/utrzymanie-czystosci', '/uslugi/utrzymanie-terenow-zielonych', '/lokalnie/sprzatanie-spoldzielni-mieszkaniowych'],
    ],
    'wspolnoty-mieszkaniowe' => [
        'seo_title' => 'Obsługa wspólnot mieszkaniowych | NOVENTIS PSA',
        'seo_description' => 'Sprzątanie, zieleń i utrzymanie techniczne wspólnot. Rozpisz harmonogram, prace dodatkowe i odpowiedzialność za zgłoszenia.',
        'detail' => <<<'TEXT'
### Oferta, którą zarząd może porównać

W porównaniu ofert oddziel czyszczenie stref intensywnego ruchu od mycia całych klatek, wind, przeszkleń i garaży. Ustal, kto zapewnia materiały, gdzie można zostawić wyposażenie i jak mieszkańcy zgłaszają uwagi. Konkurs ofert jest bardziej miarodajny, gdy wszyscy wyceniają ten sam zakres i liczbę wizyt.

### Zgłoszenie przed zebraniem wspólnoty

Przygotuj wykaz klatek i powierzchni, obecny harmonogram i pozycje wymagające osobnej decyzji zarządu, np. mycie garażu lub serwis bramy. [Poradnik kosztowy](/aktualnosci/koszty-sprzatania-wspolnoty) zawiera listę elementów do porównania.
TEXT,
        'related' => ['/uslugi/utrzymanie-czystosci', '/lokalnie/sprzatanie-wspolnot-mieszkaniowych', '/aktualnosci/koszty-sprzatania-wspolnoty'],
    ],
    'zarzadcy-nieruchomosci' => [
        'seo_title' => 'Obsługa dla zarządców nieruchomości | NOVENTIS PSA',
        'seo_description' => 'Uzgodnij zakres dla wielu adresów, obsługę zgłoszeń, zasady akceptacji kosztów i odbiór prac przy jednej umowie.',
        'detail' => <<<'TEXT'
### Jeden wykaz prac, wymagania dla poszczególnych adresów

Lista obiektów powinna wskazywać przeznaczenie, godziny dostępu, osobę kontaktową i zakres usług dla każdego adresu. W takim układzie można łatwiej oddzielić zadania wspólne dla całego portfela od prac wymaganych tylko przy określonym budynku.

### Przyjęcie zgłoszenia i odbiór

Określ sposób potwierdzenia pilności, osobę zatwierdzającą koszt dodatkowy i oczekiwany dokument odbioru. Ofertę łatwiej dopasować, gdy otrzymamy wykaz adresów i przykładowy [harmonogram pracy](/aktualnosci/harmonogram-calosciowej-obslugi).
TEXT,
        'related' => ['/uslugi/prace-techniczne-i-remontowe', '/lokalnie/obsluga-nieruchomosci-lomza', '/aktualnosci/harmonogram-calosciowej-obslugi'],
    ],
    'przedsiebiorstwa-i-zaklady' => [
        'seo_title' => 'Utrzymanie obiektów i zakładów | NOVENTIS PSA',
        'seo_description' => 'Obsługa biur, zakładów oraz stref z ruchem dostaw. Uzgodnij okna pracy, wymagania BHP i oddzielny zakres dla każdej strefy.',
        'detail' => <<<'TEXT'
### Prace dopasowane do pracy zakładu

Rozdziel biura, zaplecze socjalne, hale i drogi wewnętrzne. Do wyceny potrzebujemy informacji o zmianach, ruchu pojazdów i strefach, w których obowiązuje odrębne dopuszczenie do prac. Z góry ustalamy osobę wyznaczoną do udostępnienia miejsca i sposób odbioru.

### Utrzymuj dostęp i ciągłość ruchu

Serwis bramy lub prace terenowe warto uwzględnić w harmonogramie wtedy, gdy kolizja z dostawami będzie najmniejsza. Dla zaplecza logistycznego zobacz [zakres obsługi magazynu](/dla-kogo/magazyny-i-logistyka), a przy problemach z wjazdem [prace dotyczące bram](/uslugi/ogrodzenia-i-bramy).
TEXT,
        'related' => ['/uslugi/prace-techniczne-i-remontowe', '/uslugi/ogrodzenia-i-bramy', '/dla-kogo/magazyny-i-logistyka'],
    ],
    'magazyny-i-logistyka' => [
        'title' => 'Magazyny i obiekty logistyczne',
        'image' => 'industry',
        'icon' => 'factory',
        'intro' => 'Utrzymanie magazynu, zaplecza socjalnego i otoczenia z uwzględnieniem ramp, dostaw oraz ruchu wózków.',
        'seo_title' => 'Obsługa magazynów i logistyki | NOVENTIS PSA',
        'seo_description' => 'Sprzątanie posadzek magazynów, obsługa wjazdu i prace techniczne z harmonogramem dostosowanym do dostaw.',
        'scope' => ['Doczyszczanie dostępnych ciągów pieszych, pasów przejazdu i uzgodnionych stref posadzki', 'Utrzymanie pomieszczeń socjalnych oraz dojść do ramp', 'Serwis bram i drobne prace techniczne w uzgodnionych oknach'],
        'detail' => <<<'TEXT'
### Uwzględnij okna załadunku

Podziel obiekt na strefy z ruchem wózków i strefy możliwe do czasowego zamknięcia. Wykaz powinien podawać rodzaj posadzki, ograniczenia dotyczące wody, liczbę ramp i godziny dostępności. Pozwoli to oddzielnie wycenić [sprzątanie hali](/uslugi/utrzymanie-czystosci), zaplecza i interwencje przy wjeździe.

### Parametry do zgłoszenia

Wskaż, czy prace obejmują działający obiekt, czy przygotowanie powierzchni do przekazania. Ustal z zespołem operacyjnym sposób dopuszczenia ekip oraz zasady dotyczące ruchu ciężarowego.
TEXT,
        'related' => ['/uslugi/utrzymanie-czystosci', '/uslugi/prace-techniczne-i-remontowe', '/lokalnie/sprzatanie-ostroleka'],
    ],
    'instytucje-publiczne' => [
        'seo_title' => 'Obsługa instytucji publicznych | NOVENTIS PSA',
        'seo_description' => 'Obsługa budynków instytucji publicznych według wykazu powierzchni, częstotliwości prac i wymagań odbioru.',
        'detail' => <<<'TEXT'
### Dane przydatne do porównywalnego postępowania

Dołącz opis przedmiotu zamówienia z wykazem powierzchni, częstotliwością, terminami i informacją o materiałach. Rozdziel godziny obsługi interesantów od dostępności zaplecza oraz wskaż, które części nieruchomości wymagają uzgodnienia z administracją budynku.

### Potwierdzenie prac i zgłaszanie potrzeb

Ustal z góry sposób zgłoszenia prac dodatkowych, zakres odbioru i wymagane dokumenty. Formularz pozwala przekazać specyfikację lub szkic bez deklarowania jednolitego zakresu dla wszystkich budynków.
TEXT,
        'related' => ['/uslugi/utrzymanie-czystosci', '/uslugi/utrzymanie-terenow-zielonych', '/aktualnosci/co-uwzglednic-w-zapytaniu'],
    ],
    'szkoly-i-przedszkola' => [
        'seo_title' => 'Obsługa szkół i przedszkoli | NOVENTIS PSA',
        'seo_description' => 'Utrzymanie placówek oświatowych. Uzgodnij strefy, okna prac poza zajęciami i zadania okresowe w przerwach od nauki.',
        'detail' => <<<'TEXT'
### Rozkład zajęć a dostęp do stref

Określ, kiedy sale, szatnie i sanitariaty są dostępne, oraz uwzględnij zajęcia popołudniowe. Strefy kuchenne i inne pomieszczenia z odrębnymi wymaganiami wpisz osobno. Przy pracach technicznych uzgodnij sposób czasowego wydzielenia miejsca.

### Przerwy w roku szkolnym

Większe prace, np. mycie okien lub montaż w strefach uczniów, można zaplanować w uzgodnionych okresach bez zajęć. Do zapytania dołącz harmonogram roku, zakres i wykaz powierzchni oraz zasady wejścia na teren placówki.
TEXT,
        'related' => ['/uslugi/utrzymanie-czystosci', '/uslugi/prace-techniczne-i-remontowe', '/dla-kogo/instytucje-publiczne'],
    ],
    'obiekty-handlowe' => [
        'detail' => <<<'TEXT'
### Różne potrzeby klientów i zaplecza

Zaplanuj osobno prace przy wejściach, sanitariatach, witrynach i strefach dostaw. Do oferty podaj godziny największego ruchu, dostęp przed otwarciem i możliwości bezpiecznego wyłączenia odcinka podłogi lub parkingu.

Przekaż wykaz zadań powtarzalnych i prac zlecanych interwencyjnie. Tam, gdzie kilka firm korzysta z tych samych stref, zaznacz, kto potwierdza zakres i odbiera prace.
TEXT,
    ],
    'klienci-indywidualni' => [
        'detail' => <<<'TEXT'
### Zgłoszenie dotyczące domu lub posesji

Do wyceny dołącz zdjęcia, przybliżony wymiar i informacje o dostępie. Przy bramie podaj sposób otwierania i dostęp do zasilania. Przy zieleni oznacz nachylenie, przeszkody i miejsca wymagające pracy ręcznej. Można pytać zarówno o jedno zlecenie, jak i cykliczne prace.
TEXT,
    ],
];

$institutionGroups = [
    'urzedy-miast' => ['Urzędy miast', 'Utrzymanie budynków urzędowych i przestrzeni wokół nich podczas obsługi mieszkańców.',
        ['Czystość sal obsługi, poczekalni i sanitariatów', 'Zimowe utrzymanie wejść i chodników', 'Drobne naprawy poza godzinami największego ruchu'],
        'W zapytaniu wyodrębnij ogólnodostępne strefy i pomieszczenia służbowe. Dla każdej lokalizacji podaj godziny pracy urzędu, dni przyjęć i zakres prowadzenia protokołów odbioru.',
        ['utrzymanie-czystosci', 'odsniezanie', 'prace-techniczne-i-remontowe']],
    'urzedy-gmin' => ['Urzędy gmin', 'Obsługa budynków i terenów gminnych rozmieszczonych także poza siedzibą urzędu.',
        ['Koszenie zieleni na wielu adresach', 'Utrzymanie budynków i dojść', 'Drobne naprawy w uzgodnionych terminach'],
        'Przygotuj wykaz działek i adresów z orientacyjną powierzchnią. Osobno zaznacz pobocza, rowy, miejsca z utrudnionym dojazdem i obiekty wymagające pracy po uzgodnieniu z gospodarzem.',
        ['utrzymanie-terenow-zielonych', 'utrzymanie-czystosci', 'prace-techniczne-i-remontowe']],
    'starostwa-powiatowe' => ['Starostwa powiatowe', 'Prace w obiektach administracji powiatowej udostępnianych mieszkańcom i pracownikom.',
        ['Sprzątanie stref obsługi interesantów', 'Konserwacja części wspólnych', 'Naprawy dojść i nawierzchni w obrębie nieruchomości'],
        'Wskaż wydziały działające pod odrębnymi adresami oraz pomieszczenia, np. archiwa, do których dostęp wymaga obecności pracownika. Zaplanuj odbiór prac dla każdego budynku.',
        ['utrzymanie-czystosci', 'prace-techniczne-i-remontowe', 'uslugi-brukarskie']],
    'jednostki-samorzadowe' => ['Jednostki samorządowe', 'Obsługa kilku obiektów i harmonogramów w ramach jednego zapytania.',
        ['Sprzątanie według wykazu pomieszczeń', 'Utrzymanie terenów zewnętrznych', 'Bieżące zgłoszenia techniczne'],
        'Dla każdej jednostki wskaż przeznaczenie budynku, osobę odbierającą prace oraz wymagany standard dokumentacji. Wspólny wykaz powierzchni ułatwi porównanie zakresów w poszczególnych lokalizacjach.',
        ['utrzymanie-czystosci', 'utrzymanie-terenow-zielonych', 'prace-techniczne-i-remontowe']],
    'szkoly-podstawowe-i-srednie' => ['Szkoły podstawowe i średnie', 'Sprzątanie szkół oraz utrzymanie wejść, boisk i zieleni z uwzględnieniem kalendarza zajęć.',
        ['Utrzymanie sal, korytarzy, szatni i sanitariatów', 'Prace okresowe w czasie ferii i wakacji', 'Pielęgnacja otoczenia oraz naprawy ogrodzeń'],
        'W wycenie oddziel zwykłe dni zajęć od egzaminów, przerw i wydarzeń sportowych. Określ, które sale są udostępniane po lekcjach oraz kto odpowiada za otwieranie i odbiór pomieszczeń.',
        ['utrzymanie-czystosci', 'utrzymanie-terenow-zielonych', 'ogrodzenia']],
    'przedszkola-i-zlobki' => ['Przedszkola i żłobki', 'Prace porządkowe wokół rytmu dnia placówki i godzin dostępności sal.',
        ['Utrzymanie szatni, sal zajęć i sanitariatów', 'Mycie przeszkleń w uzgodnionych terminach', 'Porządkowanie zieleni i naprawy ogrodzenia'],
        'Podaj godziny, w których nie można wejść do sal, zasady wyboru środków czystości i sposób bezpiecznego przechowywania wyposażenia. Strefy żywienia i pielęgnacji opisz oddzielnie.',
        ['utrzymanie-czystosci', 'utrzymanie-terenow-zielonych', 'ogrodzenia']],
    'ochotnicze-straze-pozarne' => ['Ochotnicze Straże Pożarne', 'Utrzymanie remiz, wjazdów i placów z uwzględnieniem gotowości do wyjazdu.',
        ['Serwis bram garażowych i napędów', 'Porządkowanie otoczenia oraz placów', 'Drobne naprawy części użytkowych remizy'],
        'Określ wjazd, którego nie wolno zamknąć, oraz okna przewidziane na serwis. Jeżeli w remizie działa też sala spotkań, zapisz oddzielny zakres dla garaży i pomieszczeń dostępnych publicznie.',
        ['bramy-i-furtki', 'automatyka-bramowa', 'prace-techniczne-i-remontowe']],
    'panstwowa-straz-pozarna' => ['Państwowa Straż Pożarna', 'Obsługa otoczenia i technicznego zaplecza obiektów przy zachowaniu dróg wyjazdu.',
        ['Konserwacja bram i automatyki', 'Utrzymanie przejezdności placów zimą', 'Prace porządkowe w uzgodnionych strefach'],
        'W opisie zlecenia wskaż strefy alarmowych wyjazdów, zasady działania w razie wezwania i sposób koordynacji z dyżurnym. Przy pracach na kilku stanowiskach uzgodnij etapowanie.',
        ['automatyka-bramowa', 'odsniezanie', 'utrzymanie-czystosci']],
    'policja' => ['Policja', 'Obsługa uzgodnionych części budynków i otoczenia z poszanowaniem zasad dostępu.',
        ['Sprzątanie stref ogólnodostępnych', 'Utrzymanie dojść i parkingów', 'Serwis mechaniczny ogrodzeń oraz bram'],
        'Oddziel strefę dla interesantów od części służbowej. Przekaż zasady wstępu ekip, zakres prac możliwych bez nadzoru oraz wymagania dotyczące wnoszenia wyposażenia i dokumentowania odbioru.',
        ['utrzymanie-czystosci', 'odsniezanie', 'bramy-i-furtki']],
    'straz-miejska' => ['Straż miejska', 'Obsługa pomieszczeń służbowych, punktów kontaktu i placów postojowych.',
        ['Sprzątanie biur i pomieszczeń socjalnych', 'Odśnieżanie dojść i miejsc postoju', 'Drobne prace konserwacyjne'],
        'Podaj, które strefy pracują zmianowo, kiedy można wejść na zaplecze i które miejsca postojowe muszą pozostać dostępne. W harmonogramie rozdziel obsługę dzienną od okresowej.',
        ['utrzymanie-czystosci', 'odsniezanie', 'prace-techniczne-i-remontowe']],
    'mops-i-gops' => ['MOPS i GOPS', 'Utrzymanie punktów obsługi mieszkańców, gabinetów i zaplecza administracyjnego.',
        ['Czystość wejść, poczekalni i pomieszczeń wspólnych', 'Utrzymanie bezpiecznych dojść zimą', 'Naprawy poza godzinami spotkań'],
        'Uzgodnij okna prac z harmonogramem wizyt. Przy gabinetach i pomieszczeniach, w których przechowuje się dokumenty, wskaż sposób udostępnienia oraz zasady potwierdzania prac.',
        ['utrzymanie-czystosci', 'odsniezanie', 'prace-techniczne-i-remontowe']],
    'domy-pomocy-spolecznej' => ['Domy pomocy społecznej', 'Prace przy części wspólnej i otoczeniu z uwzględnieniem codziennego funkcjonowania mieszkańców.',
        ['Utrzymanie ogólnodostępnych ciągów komunikacyjnych', 'Pielęgnacja ogrodów i dojść', 'Drobne naprawy realizowane etapami'],
        'W planie prac zaznacz pory odpoczynku, zajęć i posiłków. Wymagania dotyczące środków czystości, zabezpieczenia miejsca prac i dostępności przejść uzgodnij z administracją placówki.',
        ['utrzymanie-czystosci', 'utrzymanie-terenow-zielonych', 'prace-techniczne-i-remontowe']],
    'zaklady-komunalne' => ['Zakłady komunalne', 'Utrzymanie placów, warsztatów i zaplecza z uwzględnieniem pracy pojazdów.',
        ['Naprawy nawierzchni na placach i przy warsztatach', 'Koszenie i zimowe utrzymanie dojazdów', 'Serwis wjazdów i furtek'],
        'Podaj obciążenie nawierzchni przez pojazdy, trasy przejazdu i okna zamknięcia odcinków. Przy kompleksowej obsłudze osobno opisz place manewrowe, strefy składowania i pomieszczenia pracowników.',
        ['uslugi-brukarskie', 'odsniezanie', 'bramy-i-furtki']],
    'spolki-miejskie' => ['Spółki miejskie', 'Obsługa nieruchomości i terenów eksploatowanych przez spółki komunalne.',
        ['Porządkowanie terenów zewnętrznych', 'Sprzątanie zaplecza i części usługowych', 'Konserwacja ogrodzeń oraz bram'],
        'Wykaz obiektów warto uzupełnić o funkcję każdego miejsca, godziny operacyjne i oczekiwaną reakcję na zgłoszenia. Przy pracach sezonowych wskaż priorytety dostępu i zasady potwierdzania interwencji.',
        ['utrzymanie-terenow-zielonych', 'utrzymanie-czystosci', 'ogrodzenia']],
    'mosir-i-obiekty-sportowe' => ['MOSiR i obiekty sportowe', 'Utrzymanie hal, szatni i otoczenia obiektów podczas regularnych zajęć i wydarzeń.',
        ['Czyszczenie stref ogólnych i szatni', 'Pielęgnacja zieleni wokół obiektów', 'Utrzymanie dojść i parkingów zimą'],
        'Przygotuj kalendarz wydarzeń, godziny sprzątania przed i po imprezach oraz instrukcje dla nawierzchni specjalistycznych. Wyodrębnij strefy, które wymagają osobnego potwierdzenia metod pracy.',
        ['utrzymanie-czystosci', 'utrzymanie-terenow-zielonych', 'odsniezanie']],
    'biblioteki-i-domy-kultury' => ['Biblioteki i domy kultury', 'Porządkowanie czytelni, sal i przestrzeni dostępnych podczas wydarzeń.',
        ['Sprzątanie sal, ciągów komunikacyjnych i zaplecza', 'Mycie szyb według dostępności obiektu', 'Drobne naprawy poza godzinami wydarzeń'],
        'Wskaż dni i godziny spotkań, strefy wymagające cichej pracy oraz obszary, z których wyposażenia ekipa nie może przestawiać. Prace okresowe po wydarzeniach można wycenić oddzielnie.',
        ['utrzymanie-czystosci', 'prace-techniczne-i-remontowe', 'odsniezanie']],
    'placowki-medyczne' => ['Placówki medyczne', 'Obsługa administracyjnych i ogólnodostępnych części obiektu oraz jego otoczenia.',
        ['Uzgodnione prace porządkowe w częściach ogólnych', 'Utrzymanie dojść, podjazdów i zieleni', 'Drobne prace techniczne poza strefami zabiegowymi'],
        'Rozdziel części administracyjne od medycznych. W zapytaniu określ ograniczenia poruszania się, wymagania higieniczne i sposób wyłączenia strefy prac. Specjalistyczne wymagania potwierdzamy przed przyjęciem zakresu.',
        ['utrzymanie-czystosci', 'odsniezanie', 'prace-techniczne-i-remontowe']],
];

$institutionGroups += [
    'szkoly-podstawowe' => ['Szkoły podstawowe', 'Sprzątanie szkoły i obsługa ogrodzeń, boisk oraz dojść uczniów.',
        ['Utrzymanie sal, korytarzy, szatni i sanitariatów', 'Koszenie, prace przy ogrodzeniach i bramach oraz odśnieżanie', 'Drobne remonty, przegląd potrzeb monitoringu i prace okresowe'],
        'Wskaż godziny zajęć, pracy świetlicy i korzystania z boiska. Prace na dojściu do szkoły uzgadniaj z dyrekcją osobno dla rozpoczęcia zajęć, odbioru dzieci i wydarzeń szkolnych.',
        ['utrzymanie-czystosci', 'utrzymanie-terenow-zielonych', 'ogrodzenia', 'bramy-i-furtki', 'monitoring-i-bezpieczenstwo', 'prace-techniczne-i-remontowe', 'odsniezanie']],
    'szkoly-srednie' => ['Szkoły średnie', 'Sprzątanie, zieleń i utrzymanie infrastruktury szkół średnich, także w obiektach z pracowniami.',
        ['Utrzymanie sal, pracowni i części wspólnych według ustalonego podziału', 'Koszenie, zimowe utrzymanie wejść i prace techniczne', 'Obsługa ogrodzeń, wjazdu i punktów monitoringu w ustalonym zakresie'],
        'Przygotuj wykaz pracowni ze wskazaniem, gdzie wyposażenie i odpady obsługuje personel szkoły. W harmonogramie uwzględnij egzaminy, praktyki oraz dostęp do obiektu poza lekcjami.',
        ['utrzymanie-czystosci', 'utrzymanie-terenow-zielonych', 'ogrodzenia', 'bramy-i-furtki', 'monitoring-i-bezpieczenstwo', 'prace-techniczne-i-remontowe', 'odsniezanie']],
    'przedszkola' => ['Przedszkola', 'Utrzymanie sal przedszkolnych, wejść, terenu zielonego i ogrodzenia.',
        ['Sprzątanie sal i pomieszczeń wspólnych', 'Koszenie, pielęgnacja zieleni i porządkowanie dojść', 'Prace techniczne w godzinach bez zajęć'],
        'Podaj harmonogram zajęć, odpoczynku i wyjść grup. Przy pielęgnacji terenu zaznacz strefy zabaw i ustal zasady wyłączania odcinków ogrodu z użytkowania podczas prac.',
        ['utrzymanie-czystosci', 'utrzymanie-terenow-zielonych', 'prace-techniczne-i-remontowe']],
    'zlobki' => ['Żłobki', 'Obsługa części wspólnych i otoczenia placówek opieki nad najmłodszymi dziećmi.',
        ['Prace porządkowe w uzgodnionych strefach', 'Mycie przeszkleń w czasie dostępności sal', 'Zimowe utrzymanie wejść i dojść'],
        'W opisie zlecenia rozdziel strefy opieki, zaplecza i przyjmowania rodziców. Uzgodnij środki, sposób przechowywania wyposażenia i godziny, gdy prace nie kolidują z opieką.',
        ['utrzymanie-czystosci', 'odsniezanie', 'prace-techniczne-i-remontowe']],
    'biblioteki' => ['Biblioteki', 'Utrzymanie wejść, czytelni i części wspólnych bibliotek.',
        ['Sprzątanie czytelni, sanitariatów i wejść', 'Mycie przeszkleń oraz drobna konserwacja', 'Utrzymanie dojść wokół budynku'],
        'Wskaż godziny ciszy, zajęć i obsługi czytelników. W magazynach zbiorów oraz strefach ze sprzętem ustal sposób dostępu i zasady czyszczenia bez przesuwania wyposażenia.',
        ['utrzymanie-czystosci', 'prace-techniczne-i-remontowe', 'odsniezanie']],
    'domy-kultury' => ['Domy kultury', 'Obsługa sal i otoczenia między zajęciami, próbami oraz wydarzeniami.',
        ['Sprzątanie przed wydarzeniami i po ich zakończeniu', 'Obsługa ciągów pieszych, zieleni i wejść', 'Drobne prace w pomieszczeniach udostępnianych grupom'],
        'Podaj plan wydarzeń i przewidywane godziny demontażu wyposażenia. Osobno opisz strefy sceny i zaplecza, które wymagają zgody obsługi technicznej przed rozpoczęciem prac.',
        ['utrzymanie-czystosci', 'utrzymanie-terenow-zielonych', 'prace-techniczne-i-remontowe']],
];
foreach (['ochotnicze-straze-pozarne', 'panstwowa-straz-pozarna'] as $fireService) {
    $institutionGroups[$fireService][4] = array_values(array_unique([
        ...$institutionGroups[$fireService][4], 'uslugi-brukarskie', 'ogrodzenia',
        'monitoring-i-bezpieczenstwo', 'systemy-alarmowe', 'prace-techniczne-i-remontowe',
    ]));
}

foreach ($institutionGroups as $slug => [$title, $intro, $scope, $detail, $servicesForGroup]) {
    $audiences[$slug] = compact('title', 'intro', 'scope', 'detail') + [
        'image' => 'public',
        'icon' => 'landmark',
        'institution' => true,
        'seo_title' => 'Obsługa nieruchomości: ' . $title . ' | NOVENTIS24',
        'seo_description' => $intro,
        'related' => array_map(static fn(string $service): string => '/uslugi/' . $service, $servicesForGroup),
    ];
}
$audiences['szkoly-i-przedszkola']['institution'] = true;

$businessGroups = [
    'obiekty-uslugowe' => ['Obiekty usługowe', 'Obsługa lokali usługowych oraz wejść i przestrzeni wokół nich.',
        'Przed wyceną określ zmiany pracowników, godziny wizyt klientów i wspólne powierzchnie w budynku. Ustal, które prace można wykonać w czasie przerwy między wizytami, a które po zamknięciu lokalu.',
        ['utrzymanie-czystosci', 'prace-techniczne-i-remontowe', 'domofony-i-wideodomofony']],
    'przedsiebiorstwa' => ['Przedsiębiorstwa', 'Stała obsługa biur, zaplecza, wejść i terenu należącego do firmy.',
        'Podaj godziny działania firmy, metraż części biurowej i zaplecza oraz zakres obsługi gości. Jeśli zlecasz kilka usług, wskaż, które mają wspólny harmonogram, a które rozliczasz interwencyjnie.',
        ['utrzymanie-czystosci', 'monitoring-i-bezpieczenstwo', 'prace-techniczne-i-remontowe']],
    'zaklady-produkcyjne' => ['Zakłady produkcyjne', 'Obsługa zaplecza produkcji z uwzględnieniem zmian roboczych i tras transportowych.',
        'Wyznacz strefy pracy dostępne podczas produkcji i odcinki, które można zamknąć po zmianie. Opisz dopuszczalne maszyny, dostęp do mediów i wymagania BHP przed wejściem zespołu.',
        ['utrzymanie-czystosci', 'bramy-i-furtki', 'prace-techniczne-i-remontowe']],
    'deweloperzy' => ['Deweloperzy', 'Prace przed przekazaniem budynku i uzgodniona obsługa po jego zasiedleniu.',
        'Do wyceny przygotuj etapy odbioru, stan zakończenia robót i listę obszarów przekazywanych zarządcy. Oddziel sprzątanie poremontowe od późniejszej obsługi klatek, zieleni i wjazdu.',
        ['utrzymanie-czystosci', 'uslugi-brukarskie', 'ogrodzenia']],
    'sklepy' => ['Sklepy', 'Sprzątanie powierzchni sprzedaży i zaplecza oraz sezonowa obsługa wejść i placów.',
        'Wskaż godziny otwarcia, ruch dostaw oraz czynności wykonywane przed przyjęciem klientów. W zimowym harmonogramie oddziel priorytetowe dojścia od miejsc postojowych i stref załadunku.',
        ['utrzymanie-czystosci', 'odsniezanie', 'monitoring-i-bezpieczenstwo']],
    'parafie' => ['Parafie', 'Obsługa przestrzeni wspólnych i otoczenia budynków związanych z działalnością parafii.',
        'Przekaż godziny nabożeństw i spotkań oraz wskaż odcinki, które muszą pozostać dostępne dla wiernych. Przed pracami przy historycznych elementach potwierdzamy zakres i wymagane uzgodnienia.',
        ['utrzymanie-terenow-zielonych', 'odsniezanie', 'prace-techniczne-i-remontowe']],
];
foreach ($businessGroups as $slug => [$title, $intro, $detail, $servicesForGroup]) {
    $audiences[$slug] = compact('title', 'intro', 'detail') + [
        'image' => $slug === 'parafie' ? 'public' : 'industry',
        'icon' => 'building',
        'seo_title' => 'Obsługa nieruchomości: ' . $title . ' | NOVENTIS24',
        'seo_description' => $intro,
        'related' => array_map(static fn(string $service): string => '/uslugi/' . $service, $servicesForGroup),
    ];
}

$audiences['przedsiebiorstwa-i-zaklady']['related'] = [
    ...$audiences['przedsiebiorstwa-i-zaklady']['related'],
    '/dla-kogo/przedsiebiorstwa', '/dla-kogo/zaklady-produkcyjne', '/dla-kogo/deweloperzy',
    '/dla-kogo/sklepy', '/dla-kogo/parafie', '/dla-kogo/obiekty-uslugowe',
    '/dla-kogo/wspolnoty-mieszkaniowe', '/dla-kogo/spoldzielnie-mieszkaniowe', '/dla-kogo/zarzadcy-nieruchomosci',
];
$audiences['klienci-indywidualni'] = [
    'intro' => 'Brukarstwo, ogrodzenia, instalacje i prace wokół domu, działki lub posesji w Łomży i okolicach.',
    'scope' => [
        'Kostka brukowa na podjazd, taras lub dojście do domu',
        'Ogrodzenia, furtki, bramy i automatyka bramowa',
        'Wideodomofony, kamery i alarmy dopasowane do wejść oraz stref posesji',
        'Koszenie, pielęgnacja zieleni, sprzątanie i drobne remonty',
    ],
    'detail' => 'Wyślij zdjęcia, przybliżone wymiary, miejscowość i opis planowanych prac. Jeśli zakres wymaga oględzin, uzgodnimy ich termin przed wyceną. Możesz zgłosić jedną pracę lub połączyć kilka usług, na przykład przygotowanie podjazdu i montaż bramy.',
    'seo_title' => 'Usługi dla domu i posesji w Łomży | NOVENTIS24',
    'seo_description' => 'Brukarstwo, ogrodzenia, automatyka bramowa, monitoring, koszenie i naprawy dla klientów indywidualnych. Prześlij zdjęcia i zapytaj o wycenę.',
    'related' => array_map(static fn(string $service): string => '/uslugi/' . $service, [
        'uslugi-brukarskie', 'ogrodzenia', 'bramy-i-furtki', 'automatyka-bramowa',
        'domofony-i-wideodomofony', 'monitoring-i-bezpieczenstwo', 'systemy-alarmowe',
        'utrzymanie-terenow-zielonych', 'prace-techniczne-i-remontowe', 'utrzymanie-czystosci',
    ]),
];
