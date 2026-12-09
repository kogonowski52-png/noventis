<section class="page-section wrap"><div class="prose">
<?php if (!empty($item['detail'])): ?>
    <div id="formularz-dane"><?php foreach (preg_split('/\R\s*\R/u', $item['detail']) as $paragraph): ?><p><?= nl2br(h($paragraph)) ?></p><?php endforeach ?></div>
    <?php if ($mode === 'cookies'): ?><button class="button button-dark" type="button" data-cookie-open>Zmień ustawienia cookie</button><?php endif ?>
<?php elseif ($mode === 'polityka-prywatnosci'): ?>
    <h2 id="formularz-dane">Dane z formularza</h2>
    <p>Administratorem danych jest NOVENTIS Prosta Spółka Akcyjna z siedzibą w Łomży. W sprawach związanych z ochroną danych skorzystaj z <a href="/kontakt">dostępnych kanałów kontaktu</a>.</p>
    <p>Przetwarzamy dane podane w formularzu i załącznikach w celu przygotowania oferty, zorganizowania rozmowy lub odpowiedzi na pytanie. Podstawą są działania przed zawarciem umowy podejmowane na Twoje żądanie (art. 6 ust. 1 lit. b RODO) lub uzasadniony interes administratora polegający na prowadzeniu korespondencji z przedstawicielami firm i instytucji (lit. f). Podanie danych jest dobrowolne, ale dane wymagane są potrzebne do obsługi zgłoszenia.</p>
    <h2>Odbiorcy i okres przechowywania</h2>
    <p>Dostęp mogą mieć upoważnione osoby oraz dostawcy hostingu, poczty i wsparcia IT. Dane przechowujemy przez czas obsługi sprawy, a w razie zawarcia umowy przez okres wymagany obowiązkami prawnymi lub potrzebny do ustalenia, dochodzenia lub obrony roszczeń.</p>
    <h2>Twoje prawa</h2>
    <p>Możesz żądać dostępu do danych, sprostowania, usunięcia lub ograniczenia przetwarzania, wnieść sprzeciw oraz skorzystać z prawa do przenoszenia danych, gdy ma zastosowanie. Przysługuje Ci prawo skargi do Prezesa Urzędu Ochrony Danych Osobowych. Dane z formularza nie służą do zautomatyzowanego podejmowania decyzji.</p>
    <h2>Analityka</h2>
    <p>Analityka Google Analytics jest opcjonalna i uruchamia się po zgodzie, gdy została włączona w serwisie. Zgoda może zostać wycofana w ustawieniach cookie. Dane analityczne mogą być przetwarzane przez dostawcę Google także poza Europejskim Obszarem Gospodarczym zgodnie z mechanizmami transferu stosowanymi przez dostawcę.</p>
    <a href="/cookies">Przeczytaj informacje o plikach cookie</a>
<?php else: ?>
    <h2>Pliki niezbędne</h2><p>Sesyjny plik noventis_session obsługuje logowanie, formularze i ochronę przed fałszowaniem żądań. Wybór dotyczący analityki przechowujemy lokalnie w przeglądarce pod nazwą noventis_analytics.</p>
    <h2>Opcjonalna analityka</h2><p>Jeśli analityka została włączona w serwisie i wyrazisz zgodę, Google Analytics może używać plików _ga i _ga_* do pomiaru ruchu oraz zdarzeń. Możesz zmienić decyzję w każdej chwili.</p>
    <button class="button button-dark" type="button" data-cookie-open>Zmień ustawienia cookie</button>
<?php endif ?>
</div></section>
