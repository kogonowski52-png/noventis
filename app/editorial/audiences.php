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
