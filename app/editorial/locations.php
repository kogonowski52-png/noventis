<?php

$locations = [
    'sprzatanie-lomza' => [
        'seo_title' => 'Sprzątanie w Łomży | NOVENTIS PSA',
        'seo_description' => 'Wycena sprzątania biur i klatek w Łomży. Przygotuj adresy wejść, powierzchnie, liczbę wind i zasady dostępu.',
        'detail' => <<<'TEXT'
Podaj adresy wszystkich obsługiwanych wejść, orientacyjny metraż oraz wymagania dostępu. Przy kilku klatkach rozpisz, ile jest kondygnacji, wind i przeszklonych drzwi w każdej. W biurach wskaż, kiedy pomieszczenia są puste i czy odrębnie rozlicza się materiały higieniczne.

### Zadania dodatkowe

Osobno zapisz doczyszczanie garażu po zimie, mycie okien i sprzątanie po remontach. Dzięki temu łatwiej porównać stały koszt obsługi z pracami zlecanymi doraźnie. Zobacz [zakres usługi sprzątania](/uslugi/utrzymanie-czystosci) i [listę do porównania cen](/aktualnosci/koszty-sprzatania-wspolnoty).
TEXT,
    ],
    'sprzatanie-bialystok' => [
        'seo_description' => 'Sprzątanie biur i obiektów w Białymstoku. Rozdziel części wspólne i najemców, określ dostęp i częstotliwość dla każdej strefy.',
        'detail' => <<<'TEXT'
W obiektach z kilkoma najemcami rozpisujemy strefy wspólne i powierzchnie przypisane do firm. Do wyceny przekaż liczbę kondygnacji, godziny ochrony i zasady wjazdu na zaplecze. Jeśli części wspólne rozlicza zarządca, zrób osobną tabelę dla korytarzy, wind i sanitariatów.

Wskaż wejścia sprzątane podczas działania obiektu. Jeżeli potrzebne są prace w kilku lokalizacjach Białegostoku, wspólnemu zapytaniu powinien towarzyszyć wykaz odrębnych godzin dostępu.
TEXT,
        'related' => ['/uslugi/utrzymanie-czystosci', '/dla-kogo/zarzadcy-nieruchomosci', '/dla-kogo/obiekty-handlowe'],
    ],
    'sprzatanie-ostroleka' => [
        'seo_description' => 'Sprzątanie magazynów, biur i zaplecza w Ostrołęce. Sprawdź, jak opisać posadzki, wjazdy i okna pracy dla obsługi cyklicznej.',
        'detail' => <<<'TEXT'
Jeśli obiekt obejmuje magazyn i biuro, podaj oddzielnie metraż oraz rodzaj posadzki. Potwierdzimy możliwość pracy w godzinach zmiany i dostęp do wody. Przy pracy na placu lub zapleczu podaj, czy w tych samych godzinach działają dostawy i które obszary pozostają przejezdne.

W zapytaniu oznacz odcinki sprzątane maszynowo i miejsca, w których przestrzeń lub składowanie wymaga pracy ręcznej. Jeśli zlecasz jednorazowe doczyszczenie, opisz rodzaj zabrudzeń zamiast podawać wyłącznie powierzchnię.
TEXT,
        'related' => ['/uslugi/utrzymanie-czystosci', '/dla-kogo/magazyny-i-logistyka'],
    ],
    'ogrodzenia-lomza' => [
        'detail' => <<<'TEXT'
Do wstępnej wyceny dołącz długość odcinków, różnice wysokości i planowane miejsce wjazdu. Uwzględnimy istniejące słupki, podmurówkę i kolizje w przebiegu ogrodzenia. Jeżeli przebudowa dotyczy działającego obiektu, zaznacz, które wejścia i wjazdy muszą pozostać dostępne.

Rozdziel materiał, demontaż i montaż. Podaj, czy inwestycja wymaga również furtki, sterowania bramą lub wymiany uszkodzonej części istniejącego ogrodzenia.
TEXT,
    ],
    'automatyka-bramowa-lomza' => [
        'detail' => <<<'TEXT'
Podaj typ i wymiary bramy, dzienną liczbę otwarć i informację o zasilaniu. Przy usterce opisz, czy objaw występuje przy ruszaniu, domykaniu lub w konkretnych warunkach pogodowych. Jeśli wjazdu używają najemcy, administracja i dostawcy, podaj również liczbę grup dostępu.

[Poradnik doboru napędu](/aktualnosci/jak-wybrac-automatyke-bramowa) pomoże przygotować parametry. Przy istniejącej bramie dołącz zdjęcie tabliczki napędu, o ile jest dostępna bez demontażu.
TEXT,
    ],
    'monitoring-lomza' => [
        'detail' => <<<'TEXT'
Wskaż punkty wymagające obserwacji, na przykład wjazd, magazyn lub wejście. Szczegóły widoczności po zmroku, zasilania i tras kablowych dobierzemy do warunków obiektu. Przy wymianie sprzętu podaj liczbę kamer, typ rejestratora i dostęp do sieci.

Przy budynku mieszkalnym uzgodnij z administracją, kto potrzebuje dostępu do nagrań oraz które strefy mają pozostać poza kadrem. [Poradnik monitoringu](/aktualnosci/monitoring-nieruchomosci) porządkuje pytania przed oględzinami.
TEXT,
    ],
    'obsluga-nieruchomosci-lomza' => [
        'detail' => <<<'TEXT'
Wspólny harmonogram może objąć czystość, otoczenie i drobne prace techniczne. Przy kilku adresach ustalimy minimalny zakres dla każdego z nich i zasady zgłoszeń pilnych. Jeśli obsługę świadczą obecnie różni wykonawcy, dołącz aktualne wykazy czynności i zaznacz daty końca umów.

Do porównania ofert przyda się oddzielna lista prac powtarzalnych, sezonowych i dodatkowych. [Wzór planowania obsługi](/aktualnosci/harmonogram-calosciowej-obslugi) pokazuje, jakie informacje doprecyzować przed wyceną.
TEXT,
    ],
    'sprzatanie-wspolnot-mieszkaniowych' => [
        'detail' => 'Ustal z zarządem częstotliwość mycia klatek, wind, przeszkleń i pomieszczeń wspólnych. Osobno zbierz informacje o sprzątaniu garażu i usuwaniu zabrudzeń nanoszonych zimą. Przy zmianie wykonawcy warto zapisać stan początkowy obiektu: część posadzek może wymagać jednorazowego doczyszczenia. Sprawdź [poradnik porównania kosztów](/aktualnosci/koszty-sprzatania-wspolnoty).',
        'related' => ['/uslugi/utrzymanie-czystosci', '/dla-kogo/wspolnoty-mieszkaniowe'],
    ],
    'sprzatanie-spoldzielni-mieszkaniowych' => [
        'detail' => 'Do porównania ofert przyda się wykaz budynków, klatek, kondygnacji oraz liczby wind. Uzgodnimy cykle według obciążenia poszczególnych adresów i sposób raportowania czynności. Dołącz wykaz pomieszczeń otwieranych przez administrację oraz częstotliwość prac w piwnicach i na zewnętrznych dojściach. Zobacz [szerszy zakres obsługi spółdzielni](/dla-kogo/spoldzielnie-mieszkaniowe).',
        'related' => ['/uslugi/utrzymanie-czystosci', '/dla-kogo/spoldzielnie-mieszkaniowe'],
    ],
    'obsluga-nieruchomosci-zambrow' => [
        'title' => 'Obsługa nieruchomości w Zambrowie', 'image' => 'community',
        'intro' => 'Jak zebrać w jednym zapytaniu potrzeby nieruchomości z częścią mieszkalną, lokalami lub kilkoma wejściami w Zambrowie.',
        'seo_description' => 'Obsługa obiektów w Zambrowie. Rozdziel wejścia, lokale, zadania sezonowe oraz bieżące prace techniczne do wyceny.',
        'detail' => <<<'TEXT'
Przy nieruchomości z lokalami na parterze i osobnymi wejściami mieszkalnymi zestaw częstotliwość prac dla każdego ciągu. Wskaż, które przedsionki i przejścia wykorzystują klienci lokali, a które pozostają w obsłudze wspólnoty. Jeśli potrzebna jest konserwacja, dołącz wykaz zgłoszeń i elementów, które mają zostać ujęte w obsłudze.

W zapytaniu oddziel części wspólne od powierzchni poszczególnych najemców. Dojazd oraz możliwe terminy obsługi potwierdzimy dla podanego adresu.
TEXT,
        'location_service' => 'prace-techniczne-i-remontowe',
        'related' => ['/uslugi/prace-techniczne-i-remontowe', '/dla-kogo/wspolnoty-mieszkaniowe', '/aktualnosci/harmonogram-calosciowej-obslugi'],
    ],
    'utrzymanie-terenow-kolno' => [
        'title' => 'Utrzymanie terenów w Kolnie', 'image' => 'green',
        'intro' => 'Zakres utrzymania chodników, otoczenia budynków i zieleni dla obiektów w Kolnie.',
        'seo_description' => 'Koszenie, prace sezonowe i odśnieżanie w Kolnie. Wskaż dojścia, priorytety zimowe oraz dostęp dla sprzętu.',
        'detail' => <<<'TEXT'
Zacznij od mapki z zaznaczeniem wąskich dojść, stopni i odcinków wymagających pracy ręcznej. Zimą osobno zapisz dostęp do wejść, dojść od parkingu i miejsc, gdzie śnieg można odkładać bez ograniczania przejścia. Jeżeli teren sąsiaduje z chodnikiem publicznym, określ granicę odcinka do obsługi.

Do wyceny letniej podaj powierzchnię trawników i częstotliwość koszenia, a przy wywozie odpadów wskaż miejsce ich odbioru. Uzgodnimy możliwy harmonogram dla adresu w Kolnie.
TEXT,
        'location_service' => 'utrzymanie-terenow-zielonych',
        'related' => ['/uslugi/utrzymanie-terenow-zielonych', '/aktualnosci/harmonogram-utrzymania-zieleni'],
    ],
    'ogrodzenia-i-bramy-grajewo' => [
        'title' => 'Ogrodzenia i bramy w Grajewie', 'image' => 'fence',
        'intro' => 'Wycena remontu ogrodzenia, nowego wjazdu i serwisu bramy przy nieruchomościach w Grajewie.',
        'seo_description' => 'Montaż i serwis bram w Grajewie. Podaj światło wjazdu, ruch pojazdów, rodzaj zasilania i ewentualny dostęp zastępczy.',
        'detail' => <<<'TEXT'
W zapytaniu o modernizację wjazdu zaznacz, czy korzystają z niego także pojazdy dostawcze i kiedy można ograniczyć dostęp. Podaj rzeczywiste światło przejazdu, dostępną przestrzeń obok bramy oraz przebieg zasilania. Przy naprawie wskaż, czy problem dotyczy ruchu skrzydła, zamknięcia furtki czy sterowania.

Jeśli ogrodzenie trzeba wymieniać etapami, oznacz fragmenty, które mogą być czasowo otwarte, oraz wymaganą kolejność. Termin prac w Grajewie ustalimy dla konkretnego miejsca.
TEXT,
        'location_service' => 'ogrodzenia-i-bramy',
        'related' => ['/uslugi/ogrodzenia-i-bramy', '/aktualnosci/konserwacja-bram'],
    ],
    'obsluga-obiektow-wysokie-mazowieckie' => [
        'title' => 'Obsługa obiektów w Wysokiem Mazowieckiem', 'image' => 'industry',
        'intro' => 'Przygotowanie zapytania o obsługę pomieszczeń socjalnych, zaplecza i stref technicznych w Wysokiem Mazowieckiem.',
        'seo_title' => 'Obsługa obiektów w Wysokiem Mazowieckiem | NOVENTIS',
        'seo_description' => 'Wycena obsługi obiektów w Wysokiem Mazowieckiem. Rozdziel strefy socjalne i techniczne, wymagania dostępu oraz okna prac.',
        'detail' => <<<'TEXT'
Przyjmij osobny zakres dla części socjalnej, technicznej i administracyjnej. Zaznacz, które pomieszczenia mają własne procedury wejścia, wymagania dotyczące środków lub odrębne godziny pracy. Termin serwisu ustal tak, aby osoby odpowiedzialne mogły udostępnić strefę i potwierdzić jej odbiór.

Jeśli obsługa ma dotyczyć kilku budynków, do zapytania dodaj tabelę powierzchni i oczekiwaną częstotliwość dla każdego. Zakres i dostępność potwierdzimy po otrzymaniu dokładnego adresu.
TEXT,
        'location_service' => 'prace-techniczne-i-remontowe',
        'related' => ['/uslugi/prace-techniczne-i-remontowe', '/dla-kogo/przedsiebiorstwa-i-zaklady'],
    ],
    'obsluga-magazynow-ostrow-mazowiecka' => [
        'title' => 'Obsługa magazynów w Ostrowi Mazowieckiej', 'image' => 'industry',
        'intro' => 'Wycena prac porządkowych i utrzymania zaplecza magazynowego w Ostrowi Mazowieckiej.',
        'seo_description' => 'Obsługa magazynów w Ostrowi Mazowieckiej. Przygotuj zakres posadzek, dojść do ramp i okna pracy niezależne od dostaw.',
        'detail' => <<<'TEXT'
Wskaż, na których rampach odbywa się rozładunek, a w których strefach można wydzielić miejsce pracy. Rozdziel zabrudzenia nanoszone od placu i środki potrzebne przy doczyszczaniu posadzki. Jeżeli oczekujesz interwencji przy bramie lub na dojściu do magazynu, opisz je osobno od prac porządkowych.

Przed wyceną podaj godziny dostaw i osobę kontaktową dla prac przy czynnej bramie. Obsługę dla adresu w Ostrowi Mazowieckiej potwierdzimy na podstawie zakresu i możliwych okien pracy.
TEXT,
        'location_service' => 'utrzymanie-czystosci',
        'related' => ['/uslugi/utrzymanie-czystosci', '/dla-kogo/magazyny-i-logistyka', '/uslugi/ogrodzenia-i-bramy'],
    ],
];

$locations += [
    'brukarstwo-lomza' => [
        'title' => 'Usługi brukarskie w Łomży', 'image' => 'paving',
        'intro' => 'Układanie kostki brukowej w Łomży na podjazdach, chodnikach i placach przy obiektach.',
        'detail' => "## Podjazd i dojścia przy użytkowanym budynku\n\nJeśli nieruchomość ma tylko jeden wjazd, wskaż, w jakich godzinach musi pozostać przejezdny. Przy przebudowie dojść podaj wysokość progów, położenie studzienek oraz odcinki, na których woda zalega po deszczu. Do wyceny oddziel miejsca dla samochodów od powierzchni pieszych i tarasów.\n\nW centrum miasta uwzględnij miejsce na rozładunek i składowanie materiałów. Przy rozbiórce nawierzchni oszacujemy, czy kostkę można wykorzystać ponownie oraz które fragmenty podbudowy wymagają naprawy.",
        'seo_title' => 'Układanie kostki brukowej Łomża | NOVENTIS24',
        'seo_description' => 'Brukarstwo w Łomży. Wyceń podjazd, chodnik lub plac z uwzględnieniem progów, odwodnienia i dostępu do nieruchomości.',
        'location_service' => 'uslugi-brukarskie',
    ],
    'brukarstwo-ostroleka' => [
        'title' => 'Brukarstwo w Ostrołęce', 'image' => 'paving',
        'intro' => 'Naprawa i układanie nawierzchni brukowych przy domach, firmach i obiektach w Ostrołęce.',
        'detail' => "## Naprawa parkingu albo nawierzchni przy dostawach\n\nWskaż miejsca zapadnięcia, przewidywane obciążenia i przebieg tras dostaw. Jeśli uszkodzenia wracają przy tej samej krawędzi lub studzience, potrzebna jest ocena przyczyny przed przełożeniem kostki. Zaplanuj odcinki, które można wyłączyć z ruchu bez zamknięcia całego placu.\n\nDo zapytania dołącz obrys odcinków, zdjęcia obrzeży oraz informację, czy wymiana dotyczy także podbudowy. Wspólnie ustalimy kolejność robót i sposób udostępnienia miejsc parkingowych.",
        'seo_title' => 'Brukarstwo i naprawa kostki Ostrołęka | NOVENTIS24',
        'seo_description' => 'Układanie i naprawa kostki w Ostrołęce. Zaplanuj podbudowę, obciążenie oraz dostęp do parkingu i miejsc dostaw.',
        'location_service' => 'uslugi-brukarskie',
    ],
    'sprzatanie-zambrow' => [
        'title' => 'Sprzątanie w Zambrowie', 'image' => 'clean',
        'intro' => 'Sprzątanie biur, placówek oświatowych, budynków mieszkalnych i zaplecza firm w Zambrowie.',
        'detail' => "## Stałe sprzątanie na jednym lub kilku adresach\n\nPrzy kilku punktach w Zambrowie zbierz osobno metraże, dni dostępu i listy czynności. W placówkach z zajęciami popołudniowymi wskaż dostępność sal i sposób wydawania kluczy. Dla zaplecza działalności rozdziel strefy, w których obowiązują odrębne wymagania dotyczące posadzki lub środków czystości.\n\nStałe wizyty wycenimy według harmonogramu. Mycie okien, porządki po remoncie i pracę w dniach bez zajęć można ująć w osobnych pozycjach.",
        'seo_title' => 'Firma sprzątająca Zambrów | NOVENTIS24',
        'seo_description' => 'Sprzątanie biur, szkół, budynków mieszkalnych i zaplecza firm w Zambrowie. Porównaj ofertę cykliczną i prace okresowe.',
        'location_service' => 'utrzymanie-czystosci',
    ],
];
