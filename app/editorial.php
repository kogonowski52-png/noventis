<?php

declare(strict_types=1);

function editorialDefaults(array $pages): array
{
    require __DIR__ . '/editorial/services.php';
    require __DIR__ . '/editorial/audiences.php';
    require __DIR__ . '/editorial/locations.php';
    require __DIR__ . '/editorial/guides.php';

    foreach (['uslugi' => $services, 'dla-kogo' => $audiences, 'lokalnie' => $locations, 'aktualnosci' => $guides] as $kind => $entries) {
        foreach ($entries as $slug => $entry) {
            $base = $pages[$kind][$slug] ?? [];
            if (isset($base['faq'], $entry['faq'])) {
                $entry['faq'] = array_replace($base['faq'], $entry['faq']);
            }
            $pages[$kind][$slug] = array_replace($base, $entry);
        }
    }

    $pages['strony']['start']['seo_title'] = 'Obsługa nieruchomości w Łomży i okolicach | NOVENTIS24';
    $pages['strony']['start']['hero_title'] = 'Kompleksowa obsługa nieruchomości,';
    $pages['strony']['start']['hero_accent'] = 'terenów zewnętrznych i infrastruktury technicznej.';
    $pages['strony']['start']['detail'] = <<<'TEXT'
## Jak przebiega współpraca

1. Wskaż adres obiektu, potrzebne usługi i oczekiwany termin. Możesz dołączyć zdjęcia lub wykaz powierzchni.

2. Doprecyzujemy zakres i w razie potrzeby zaproponujemy wizję lokalną. Przy kilku usługach ustalimy wspólny harmonogram albo wyszczególnimy prace dodatkowe.

3. Otrzymasz indywidualną wycenę i warunki współpracy. Przed rozpoczęciem uzgodnimy dostęp do obiektu, sposób odbioru i kontakt w sprawie bieżących zmian.
TEXT;
    $pages['strony']['start']['faq'] = [
        'Czy można połączyć kilka usług w jednej ofercie?' => 'Tak. Opisz nieruchomość i wybierz potrzebne usługi. Zakresy można wycenić osobno i uzgodnić wspólny harmonogram.',
        'Czy przyjmujecie zlecenia jednorazowe?' => 'Tak. Możesz zgłosić pojedyncze prace, na przykład sprzątanie po remoncie, naprawę bramy lub koszenie działki.',
        'Czy instytucja może przesłać dokumentację postępowania?' => 'Tak. W centrum zapytań można załączyć dokumenty PDF i podać numer, adres oraz termin postępowania.',
        'Od czego zależy dostępność poza Łomżą?' => 'Od adresu, rodzaju usług i częstotliwości prac. Podaj dokładną miejscowość lub adres, żebyśmy mogli potwierdzić możliwość dojazdu.',
    ];
    $pages['strony']['start']['seo_description'] = 'Sprzątanie, brukarstwo, ogrodzenia, monitoring i stała obsługa nieruchomości w Łomży i w promieniu około 100 km. Zapytaj o wycenę dla swojego obiektu.';
    $pages['strony']['kontakt']['detail'] = 'Prześlij lokalizację, typ obiektu i prace do wykonania. Jeśli porównujesz oferty, dołącz aktualny harmonogram lub prosty wykaz powierzchni. Możesz również [zamówić rozmowę](/wycena?rozmowa=1#formularz).';
    $pages['strony']['o-nas']['detail'] .= "\n\nObsługujemy instytucje publiczne, przedsiębiorstwa, zarządców oraz klientów indywidualnych. Możesz zlecić pojedynczą pracę lub połączyć sprzątanie, obsługę terenu i prace techniczne w jednym harmonogramie. Każdą wycenę przygotowujemy dla konkretnego obiektu, z uwzględnieniem dostępu, terminów i sposobu odbioru.";
    $pages['strony']['o-nas']['detail'] .= "\n\n## Jak porównać zakresy\n\nDla prac cyklicznych uzgadniamy osobno harmonogram, zadania sezonowe oraz sposób rozliczenia prac dodatkowych. Zacznij od [przeglądu usług](/uslugi) albo [wybierz typ obiektu](/dla-kogo).";
    $pages['strony']['lokalnie'] = [
        'seo_title' => 'Obsługa nieruchomości w regionie | NOVENTIS PSA',
        'seo_description' => 'Wybierz wskazówki do zapytania w Łomży, Ostrołęce, Zambrowie, Białymstoku, Kolnie, Grajewie, Wysokiem Mazowieckiem i Ostrowi Mazowieckiej.',
        'detail' => 'Siedziba NOVENTIS znajduje się w Łomży. W zapytaniu o obsługę poza miastem podaj pełny adres i liczbę obiektów. Ocenimy warunki dojazdu, częstotliwość potrzebnych wizyt i możliwość połączenia prac w harmonogram. Dojazd uzgadniamy między innymi dla Piątnicy, Nowogrodu, Śniadowa, Stawisk, Wizny, Jedwabnego, Miastkowa, Tykocina, Czyżewa, Szepietowa, Szczuczyna, Rajgrodu, Myszyńca, Kadzidła, Rzekunia, Czerwina i Różana. Jeśli Twojej miejscowości nie ma w katalogu, [podaj adres w zapytaniu o wycenę](/wycena#formularz).',
    ];
    $pages['strony']['wycena'] = [
        'detail' => 'Podaj adres lub miejscowość, przeznaczenie obiektu i prace, których oczekujesz. Rzut, zdjęcia albo obecny harmonogram ułatwią porównanie zakresów. Dane potrzebne do wyceny różnią się zależnie od [rodzaju usługi](/uslugi).',
    ];
    return $pages;
}
