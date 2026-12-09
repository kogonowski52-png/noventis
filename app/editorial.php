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

    $pages['strony']['start']['seo_title'] = 'Obsługa nieruchomości i usługi techniczne | NOVENTIS PSA';
    $pages['strony']['kontakt']['detail'] = 'Prześlij lokalizację, typ obiektu i prace do wykonania. Jeśli porównujesz oferty, dołącz aktualny harmonogram lub prosty wykaz powierzchni. Możesz również [zamówić rozmowę](/wycena?rozmowa=1#formularz).';
    $pages['strony']['o-nas']['detail'] .= "\n\n## Jak porównać zakresy\n\nDla prac cyklicznych uzgadniamy osobno harmonogram, zadania sezonowe oraz sposób rozliczenia prac dodatkowych. Zacznij od [przeglądu usług](/uslugi) albo [wybierz typ obiektu](/dla-kogo).";
    $pages['strony']['lokalnie'] = [
        'seo_title' => 'Obsługa nieruchomości w regionie | NOVENTIS PSA',
        'seo_description' => 'Wybierz wskazówki do zapytania w Łomży, Ostrołęce, Zambrowie, Białymstoku, Kolnie, Grajewie, Wysokiem Mazowieckiem i Ostrowi Mazowieckiej.',
        'detail' => 'Siedziba NOVENTIS znajduje się w Łomży. W zapytaniu o obsługę poza miastem podaj pełny adres i liczbę obiektów. Ocenimy warunki dojazdu, częstotliwość potrzebnych wizyt i możliwość połączenia prac w harmonogram. Jeśli Twojej miejscowości nie ma w katalogu, [podaj adres we wniosku o wycenę](/wycena#formularz).',
    ];
    $pages['strony']['wycena'] = [
        'detail' => 'Podaj adres lub miejscowość, przeznaczenie obiektu i prace, których oczekujesz. Rzut, zdjęcia albo obecny harmonogram ułatwią porównanie zakresów. Dane potrzebne do wyceny różnią się zależnie od [rodzaju usługi](/uslugi).',
    ];
    return $pages;
}
