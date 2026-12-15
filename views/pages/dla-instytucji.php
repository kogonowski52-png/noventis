<section class="page-section wrap split">
    <div class="prose">
        <h2>Centrum zapytań ofertowych</h2>
        <p>Zapraszamy gminy, miasta, szkoły, jednostki straży pożarnej i inne instytucje do przekazywania zapytań o prace jednorazowe i stałą obsługę obiektu.</p>
        <p>Dołącz SWZ, OPZ, przedmiar robót albo projekt umowy w formacie PDF. Podaj numer i termin postępowania oraz adres oryginalnego ogłoszenia, jeśli zostały już ustalone.</p>
        <?php if (!empty($item['detail'])): renderContent($item['detail']); endif ?>
        <div class="page-actions">
            <a class="button button-dark" href="#formularz">Prześlij zapytanie <?= icon('arrow', 17) ?></a>
            <a class="line-link" href="/assets/noventis24-katalog-uslug.pdf" download><span>Pobierz katalog usług PDF</span><?= icon('arrow', 16) ?></a>
        </div>
        <p>Przyjmujemy zaproszenia do postępowań zakupowych i przygotowujemy indywidualne wyceny. Możesz zapytać o zlecenie jednorazowe, prace cykliczne lub stałą obsługę dostosowaną do potrzeb zamawiającego.</p>
        <p>Po zapisie wyświetlimy numer zgłoszenia.</p>
    </div>
    <img class="detail-image" src="/assets/public.webp" alt="Budynek użyteczności publicznej, zdjęcie poglądowe" width="504" height="333" decoding="async">
</section>
<section class="wrap page-section">
    <h2>Zakres obsługi według typu obiektu</h2>
    <ul class="service-links">
        <?php foreach ($items['dla-kogo'] as $entrySlug => $entry):
            if (empty($entry['institution']) && $entrySlug !== 'instytucje-publiczne') continue;
        ?>
            <li><a href="/dla-kogo/<?= h($entrySlug) ?>"><?= h($entry['title']) ?> <?= icon('arrow', 15) ?></a></li>
        <?php endforeach ?>
    </ul>
</section>
