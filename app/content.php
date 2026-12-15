<?php

declare(strict_types=1);

require_once __DIR__ . '/editorial.php';

const COMPANY_BRAND = 'NOVENTIS24';
const COMPANY_NAME = 'NOVENTIS PSA';
const COMPANY_LEGAL_NAME = 'NOVENTIS Prosta Spółka Akcyjna';
const COMPANY_ADDRESS = 'ul. Wojska Polskiego 118, Łomża';
const COMPANY_EMAIL = 'biuro@noventis24.pl';
const COMPANY_AREA = 'Łomża i okolice w promieniu około 100 km';
const SERVICE_PHOTOS = [
    'clean' => 'Sprzątanie wnętrza',
    'fence' => 'Ogrodzenie posesji',
    'camera' => 'Kamera do monitoringu zewnętrznego',
    'green' => 'Pielęgnowana zieleń',
    'tech' => 'Prace techniczne',
    'paving' => 'Podjazd z kostki brukowej',
    'gate' => 'Brama przesuwna przy wjeździe',
    'automation' => 'Napęd bramy przesuwnej',
    'intercom' => 'Wideodomofon na słupku przy wejściu',
    'alarm' => 'Czujnik ruchu i klawiatura alarmu',
    'snow' => 'Odśnieżanie parkingu',
];
const COMPANY_TAGLINE = 'Kompleksowa obsługa nieruchomości, terenów zewnętrznych i infrastruktury technicznej.';

function service(string $title, string $image, string $icon, string $intro, array $scope, string $detail, array $faq): array
{
    return compact('title', 'image', 'icon', 'intro', 'scope', 'detail', 'faq');
}

function defaults(): array
{
    static $catalogue;
    return $catalogue ??= editorialDefaults([
        'uslugi' => [
            'utrzymanie-czystosci' => service('Utrzymanie czystości', 'clean', 'sparkle',
                'Regularne sprzątanie biur, części wspólnych i obiektów przemysłowych. Dobieramy częstotliwość prac do ruchu w budynku i godzin jego użytkowania.',
                ['Sprzątanie biur i obiektów komercyjnych', 'Sprzątanie klatek schodowych', 'Sprzątanie hal i magazynów', 'Mycie okien', 'Sprzątanie po remontach'],
                'Wycena uwzględnia powierzchnię, rodzaj posadzek, wyposażenie sanitariatów i dostęp do pomieszczeń. W stałej obsłudze ustalamy harmonogram prac dziennych, okresowych i interwencyjnych oraz sposób zgłaszania uwag.',
                ['Czy można sprzątać poza godzinami pracy?' => 'Tak. Przed rozpoczęciem ustalamy godziny dostępu, zasady alarmu i zakres prac możliwych bez obecności użytkowników.',
                 'Co podać do wyceny?' => 'Podaj metraż, typ obiektu, liczbę sanitariatów, oczekiwaną częstotliwość i informację o pracach okresowych.']),
            'ogrodzenia-i-bramy' => service('Ogrodzenia i bramy', 'fence', 'fence',
                'Montaż i serwis ogrodzeń, bram oraz automatyki dla wspólnot, zakładów, instytucji i posesji prywatnych.',
                ['Ogrodzenia panelowe i przemysłowe', 'Montaż i naprawa bram', 'Automatyka bramowa'],
                'Sprawdzamy przebieg ogrodzenia, różnice wysokości terenu, dostępną przestrzeń manewrową i istniejące zasilanie. Przy modernizacji oceniamy też stan konstrukcji oraz możliwość zachowania dotychczasowych elementów.',
                ['Czy podejmujecie się napraw istniejących bram?' => 'Tak. Do zgłoszenia dołącz zdjęcia skrzydła, zawiasów i tabliczki napędu oraz opisz objawy.',
                 'Jak wybrać bramę przesuwną lub skrzydłową?' => 'Znaczenie mają szerokość wjazdu, miejsce po bokach, spadek terenu i intensywność ruchu. Dobór potwierdzamy po ocenie warunków.']),
            'monitoring-i-bezpieczenstwo' => service('Monitoring i bezpieczeństwo', 'camera', 'camera',
                'Instalacje CCTV, wideodomofony i kontrola dostępu dopasowane do stref, ruchu i infrastruktury Twojego obiektu.',
                ['Monitoring CCTV', 'Wideodomofony', 'Kontrola dostępu'],
                'Ustalamy cele obserwacji, dostępność zasilania i sieci oraz miejsca montażu. Przed wdrożeniem omówimy z administratorem zasady dostępu do nagrań, okres ich przechowywania i oznakowanie monitorowanych stref.',
                ['Czy można rozbudować istniejący system?' => 'Zależy to od dostępnej infrastruktury i zgodności urządzeń. Podaj modele rejestratora i kamer lub dołącz zdjęcia tabliczek.',
                 'Czy montujecie wideodomofony w budynkach wielorodzinnych?' => 'Tak. Przy wycenie uwzględniamy liczbę wejść i lokali, sposób otwierania oraz istniejące okablowanie.']),
            'utrzymanie-terenow-zielonych' => service('Utrzymanie terenów zielonych', 'green', 'leaf',
                'Sezonowa i całoroczna obsługa zieleni, ciągów pieszych oraz terenów przylegających do nieruchomości.',
                ['Koszenie trawy', 'Pielęgnacja zieleni', 'Odśnieżanie'],
                'Harmonogram zależy od rodzaju zieleni, dostępności terenu i intensywności użytkowania. Zimowy zakres ustalamy według powierzchni, rodzaju nawierzchni i priorytetów przejść, dojazdów oraz parkingów.',
                ['Czy można połączyć prace letnie i zimowe?' => 'Tak. Przy stałej obsłudze wpisujemy oba zakresy do jednego harmonogramu z odrębnymi zasadami dla sezonu.',
                 'Jak zgłosić teren do wyceny?' => 'Podaj powierzchnię lub dołącz mapkę. Wskaż spadki, ogrodzenia, przeszkody oraz miejsca składowania śniegu lub odbioru odpadów zielonych.']),
            'prace-techniczne-i-remontowe' => service('Prace techniczne i remontowe', 'tech', 'wrench',
                'Bieżąca konserwacja nieruchomości, drobne naprawy, prace montażowe i dostawy materiałów.',
                ['Konserwacja nieruchomości', 'Drobne remonty', 'Prace montażowe', 'Dostawy materiałów i wyposażenia'],
                'Uzgadniamy, które zgłoszenia wchodzą w zakres stałej obsługi, a które wymagają odrębnej akceptacji. W obiektach czynnych wyznaczamy godziny dostępu, strefy prac i zasady odbioru.',
                ['Czy można zlecić pojedynczą naprawę?' => 'Tak. Dołącz zdjęcie, opisz objawy i dostęp do miejsca prac. Na tej podstawie ustalimy zakres lub zaproponujemy oględziny.',
                 'Czy zapewniacie materiały?' => 'Możemy uwzględnić dostawę materiałów i wyposażenia. Przed zakupem uzgadniamy parametry i sposób rozliczenia.']),
        ],
        'dla-kogo' => audienceDefaults(),
        'lokalnie' => localDefaults(),
        'strony' => [
            'start' => ['title' => 'Obsługa nieruchomości i usługi techniczne', 'intro' => 'Kompleksowa obsługa nieruchomości, terenów zewnętrznych i infrastruktury technicznej w Łomży i okolicach.'],
            'o-nas' => ['title' => 'O NOVENTIS PSA', 'intro' => 'Jesteśmy wielobranżową firmą usługową z siedzibą w Łomży. Wspieramy osoby odpowiedzialne za utrzymanie nieruchomości w codziennej pracy.', 'detail' => 'Obsługujemy Łomżę i okolice w promieniu około 100 km. Zakres, harmonogram i sposób zgłaszania spraw uzgadniamy z klientem przed rozpoczęciem współpracy.'],
            'kontakt' => ['title' => 'Kontakt i wycena', 'intro' => 'Opisz obiekt i zakres prac. Przygotujemy ofertę dopasowaną do Twoich potrzeb.'],
        ],
        'aktualnosci' => [
            'co-uwzglednic-w-zapytaniu' => ['title' => 'Co uwzględnić w zapytaniu o obsługę nieruchomości?', 'intro' => 'Pięć informacji, które ułatwiają przygotowanie porównywalnych ofert.', 'detail' => "Określ typ obiektu i podaj powierzchnię stref objętych pracami. Oddziel miejsca dostępne publicznie od pomieszczeń z kontrolą dostępu.\n\nOpisz czynności, które powinny odbywać się regularnie, i te, które zlecasz okresowo. Jeśli są dostępne, dołącz rzut, zdjęcia oraz aktualny harmonogram.\n\nWskaż terminy, ograniczenia związane z pracą obiektu oraz oczekiwany sposób zgłaszania i odbierania prac."],
            'harmonogram-calosciowej-obslugi' => ['title' => 'Jak ustalić harmonogram stałej obsługi?', 'intro' => 'Rozpisz prace powtarzalne, sezonowe i zgłaszane w trakcie użytkowania obiektu.', 'detail' => "Zacznij od stref największego ruchu, na przykład wejść, wind, sanitariatów i parkingów. Zapisz oczekiwane częstotliwości oraz okna czasowe, w których można prowadzić prace.\n\nDla prac sezonowych określ, kiedy zmienia się harmonogram i kto potwierdza rozpoczęcie dodatkowych czynności. Przy zdarzeniach pilnych ustal osobę kontaktową, kanał zgłoszenia i procedurę akceptacji kosztów."],
        ],
        'realizacje' => [],
    ]);
}

function audienceDefaults(): array
{
    $groups = [
        'spoldzielnie-mieszkaniowe' => ['Spółdzielnie mieszkaniowe', 'housing', 'building', 'Porządkujemy obsługę wielu budynków w jednym harmonogramie.', ['Sprzątanie klatek, piwnic i wejść według harmonogramu poszczególnych budynków', 'Koszenie, prace sezonowe i odśnieżanie dojść', 'Obsługa usterek oraz serwis bram i kontroli dostępu'], 'Dzielimy zasób na adresy i strefy. Z administracją uzgadniamy cykl prac, obieg zgłoszeń mieszkańców i sposób potwierdzania czynności.'],
        'wspolnoty-mieszkaniowe' => ['Wspólnoty mieszkaniowe', 'community', 'users', 'Stała obsługa części wspólnych, dopasowana do potrzeb mieszkańców i zarządu.', ['Czyszczenie wejścia, wind i klatek schodowych', 'Utrzymanie zieleni oraz przejść i parkingów', 'Drobne naprawy, wideodomofony i automatyka bramowa'], 'Możemy przygotować ofertę z oddzielną wyceną czynności cyklicznych i dodatkowych. Ułatwia to zarządowi planowanie kosztów i akceptację interwencji.'],
        'zarzadcy-nieruchomosci' => ['Zarządcy nieruchomości', 'community', 'building', 'Jedna umowa obejmująca uzgodniony zakres prac w kilku obiektach.', ['Harmonogramy dla wielu obiektów', 'Zgłoszenia techniczne z priorytetami i zasadami dostępu', 'Prace okresowe, sezonowe i przygotowanie do odbiorów'], 'Ustalamy kanały kontaktu, osoby uprawnione do akceptacji prac i sposób raportowania dla każdego adresu.'],
        'przedsiebiorstwa-i-zaklady' => ['Przedsiębiorstwa i zakłady', 'industry', 'factory', 'Obsługa obiektów biurowych, produkcyjnych i magazynowych z uwzględnieniem pracy zakładu.', ['Sprzątanie hal, magazynów i pomieszczeń socjalnych', 'Konserwacja ogrodzeń, bram i kontroli dostępu', 'Utrzymanie terenów i dróg wewnętrznych'], 'Harmonogram dopasowujemy do zmian, ruchu wózków i dostaw. Przed wejściem na obiekt określamy wymagania BHP i zasady dostępu do wydzielonych stref.'],
        'instytucje-publiczne' => ['Instytucje publiczne', 'public', 'landmark', 'Obsługa bieżąca budynków użyteczności publicznej, także w ramach postępowań ofertowych.', ['Utrzymanie sal obsługi, korytarzy i sanitariatów', 'Prace terenowe i techniczne według opisu przedmiotu zamówienia', 'Obsługa w uzgodnionych godzinach i raportowanie odbiorów'], 'Do analizy zakresu przydatne są opis zamówienia, wykaz powierzchni i planowana częstotliwość odbiorów. Możesz dołączyć dokumentację do formularza.'],
        'szkoly-i-przedszkola' => ['Szkoły i przedszkola', 'public', 'landmark', 'Zakres prac dopasowany do zajęć, przerw i okresów wolnych od nauki.', ['Utrzymanie sal, szatni i sanitariatów', 'Mycie okien i prace okresowe podczas przerw', 'Obsługa wejść, terenów zielonych i ogrodzeń'], 'Prace w strefach dostępnych dzieciom planujemy z dyrekcją. Większe prace montażowe i techniczne można zaplanować w okresach bez zajęć.'],
        'obiekty-handlowe' => ['Obiekty handlowe', 'industry', 'building', 'Obsługa stref klientów, zaplecza i otoczenia obiektów handlowych.', ['Sprzątanie ciągów komunikacyjnych i witryn', 'Utrzymanie przejść i parkingów, także zimą', 'Konserwacja bram zaplecza i obsługa zgłoszeń technicznych'], 'Rozpisujemy prace według godzin otwarcia, dostaw i szczytów ruchu. Dla stref klientów i zaplecza można ustalić różne częstotliwości obsługi.'],
        'klienci-indywidualni' => ['Klienci indywidualni', 'housing', 'building', 'Prace wokół domu i posesji w ramach pojedynczego zlecenia lub regularnej obsługi.', ['Ogrodzenia, bramy i automatyka', 'Monitoring posesji i wideodomofony', 'Koszenie, pielęgnacja zieleni i drobne naprawy'], 'Wskaż adres i dołącz zdjęcia miejsca prac. Przy zleceniach powtarzalnych ustalimy częstotliwość i zakres sezonowy.'],
    ];
    return array_map(static function (array $group): array {
        [$title, $image, $icon, $intro, $scope, $detail] = $group;
        return compact('title', 'image', 'icon', 'intro', 'scope', 'detail');
    }, $groups);
}

function localDefaults(): array
{
    $pages = [
        'sprzatanie-lomza' => ['Sprzątanie w Łomży', 'clean', 'Sprzątanie biur, klatek i obiektów komercyjnych w Łomży.', 'Podaj adresy wszystkich obsługiwanych wejść, orientacyjny metraż oraz wymagania dostępu. Dla budynków mieszkalnych określimy także częstotliwość mycia klatek i wiatrołapów.'],
        'sprzatanie-bialystok' => ['Sprzątanie w Białymstoku', 'clean', 'Obsługa powierzchni biurowych, handlowych i wspólnych w Białymstoku.', 'W obiektach z kilkoma najemcami rozpisujemy strefy wspólne i powierzchnie przypisane do firm. Do wyceny przekaż liczbę kondygnacji, godziny ochrony i zasady wjazdu na zaplecze.'],
        'sprzatanie-ostroleka' => ['Sprzątanie w Ostrołęce', 'clean', 'Stałe i okresowe prace porządkowe na terenie Ostrołęki.', 'Jeśli obiekt obejmuje magazyn i biuro, podaj oddzielnie metraż oraz rodzaj posadzki. Potwierdzimy możliwość pracy w godzinach zmiany i dostęp do wody.'],
        'ogrodzenia-lomza' => ['Ogrodzenia w Łomży', 'fence', 'Montaż ogrodzeń panelowych i przemysłowych w Łomży i okolicy.', 'Do wstępnej wyceny dołącz długość odcinków, różnice wysokości i planowane miejsce wjazdu. Uwzględnimy istniejące słupki, podmurówkę i kolizje w przebiegu ogrodzenia.'],
        'automatyka-bramowa-lomza' => ['Automatyka bramowa w Łomży', 'fence', 'Dobór, montaż i naprawa napędów do bram w Łomży.', 'Podaj typ i wymiary bramy, dzienną liczbę otwarć i informację o zasilaniu. Przy usterce opisz, czy objaw występuje przy ruszaniu, domykaniu lub w konkretnych warunkach pogodowych.'],
        'monitoring-lomza' => ['Monitoring w Łomży', 'camera', 'Monitoring CCTV i kontrola dostępu dla nieruchomości w Łomży.', 'Wskaż punkty wymagające obserwacji, na przykład wjazd, magazyn lub wejście. Szczegóły widoczności po zmroku, zasilania i tras kablowych dobierzemy do warunków obiektu.'],
        'obsluga-nieruchomosci-lomza' => ['Obsługa nieruchomości w Łomży', 'hero', 'Stała obsługa obiektów mieszkalnych, komercyjnych i publicznych w Łomży.', 'Wspólny harmonogram może objąć czystość, otoczenie i drobne prace techniczne. Przy kilku adresach ustalimy minimalny zakres dla każdego z nich i zasady zgłoszeń pilnych.'],
        'sprzatanie-wspolnot-mieszkaniowych' => ['Sprzątanie wspólnot mieszkaniowych', 'community', 'Harmonogram sprzątania dostosowany do części wspólnych budynku.', 'Ustal z zarządem częstotliwość mycia klatek, wind, przeszkleń i pomieszczeń wspólnych. Osobno zbierz informacje o sprzątaniu garażu i usuwaniu zabrudzeń nanoszonych zimą.'],
        'sprzatanie-spoldzielni-mieszkaniowych' => ['Sprzątanie spółdzielni mieszkaniowych', 'housing', 'Cykliczne sprzątanie rozproszonego zasobu mieszkaniowego.', 'Do porównania ofert przyda się wykaz budynków, klatek, kondygnacji oraz liczby wind. Uzgodnimy cykle według obciążenia poszczególnych adresów i sposób raportowania czynności.'],
    ];
    return array_map(static function (array $page): array {
        [$title, $image, $intro, $detail] = $page;
        return compact('title', 'image', 'intro', 'detail');
    }, $pages);
}

function catalogue(bool $publicOnly = true): array
{
    static $items;
    if ($items === null) {
        $items = defaults();
        $items['strony'] = fixedPages();
        if (config('DB_DSN') !== '') {
            foreach (query('SELECT kind, slug, payload, UNIX_TIMESTAMP(updated_at) AS modified FROM content') as $row) {
                $kind = $row['kind'];
                $slug = $row['slug'];
                $items[$kind][$slug] = array_replace(
                    $items[$kind][$slug] ?? [],
                    json_decode($row['payload'], true, flags: JSON_THROW_ON_ERROR),
                    ['_updated' => gmdate('Y-m-d\TH:i:s\Z', (int) $row['modified'])]
                );
            }
        }
    }
    if (!$publicOnly) {
        return $items;
    }
    $visible = $items;
    foreach (workflowStates() as $kind => $states) {
        foreach ($states as $slug => $state) {
            if ($state !== 'published') {
                unset($visible[$kind][$slug]);
            }
        }
    }
    return $visible;
}

function navigationDefaults(): array
{
    return [
        '/' => 'Strona główna', '/uslugi' => 'Usługi', '/dla-instytucji' => 'Dla instytucji publicznych',
        '/dla-kogo/przedsiebiorstwa-i-zaklady' => 'Dla firm', '/dla-kogo/klienci-indywidualni' => 'Dla klientów indywidualnych',
        '/lokalnie' => 'Obszar działania', '/realizacje' => 'Realizacje', '/aktualnosci' => 'Poradniki',
        '/o-nas' => 'O firmie', '/kontakt' => 'Kontakt',
    ];
}

function settings(): array
{
    static $values;
    return $values ??= array_replace(
        ['address' => COMPANY_ADDRESS, 'email' => COMPANY_EMAIL],
        config('DB_DSN') !== '' ? query('SELECT name, value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR) : []
    );
}

function imageUrl(?string $image): string
{
    if ($image && preg_match('/^[a-f0-9]{32}$/D', $image)) {
        return '/media/' . $image;
    }
    $allowed = [...array_keys(SERVICE_PHOTOS), 'hero', 'housing', 'community', 'industry', 'public'];
    return '/assets/' . (in_array($image, $allowed, true) ? $image : 'hero') . '.webp';
}

function imageAlt(array $item): string
{
    if (!empty($item['alt'])) {
        return $item['alt'];
    }
    $image = $item['image'] ?? '';
    if (preg_match('/^[a-f0-9]{32}$/D', $image)) {
        return (string) query('SELECT description FROM files WHERE id = ? AND lead_id IS NULL', [$image])->fetchColumn();
    }
    if (isset(SERVICE_PHOTOS[$image])) {
        return SERVICE_PHOTOS[$image] . ', zdjęcie poglądowe';
    }
    return $image !== '' ? 'Zdjęcie poglądowe' : '';
}
