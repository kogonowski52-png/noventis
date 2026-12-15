# Kampanie jednorazowych ofert NOVENTIS24 2.4.0

## Aktualizacja przez FTP na home.pl

1. Wykonaj kopię plików i pełny eksport bazy. Przechowuj kopie poza katalogiem publicznym.
2. Rozpakuj ZIP i wgraj zawartość przez FTP do istniejącej instalacji. Zachowaj `.env`, `storage/` i dotychczasowe ustawienia hostingu. Katalog publiczny pozostaje `public/`. Paczka zawiera zależności Composer.
3. W panelu NOVENTIS24 przejdź do **Ustawienia → Aktualizacja bazy danych** i zastosuj migrację `008_one_off_campaigns.sql`. Tworzy dodatkowe tabele. Migracja zachowuje rejestr rozmów, dotychczasowe zgody, użycia uprawnień, kampanie i konfigurację.
4. Sprawdź rejestr rozmów i stan globalnej wysyłki w **Korespondencji**. Istniejące zadanie cron-job.org nadal korzysta z POST do `/api/kolejka-pocztowa` przez HTTPS, z dotychczasowym nagłówkiem `Authorization: Bearer …`. Przy harmonogramie uruchamianym co minutę kolejka podejmuje próbę w pierwszym dostępnym cyklu.

Zachowaj rejestr użyć z migracji 008 razem z kopią bazy. Po wysyłkach z v2.4 wcześniejsza wersja aplikacji nie sprawdza nowego rejestru użyć. W razie cofnięcia kodu zatrzymaj zadanie harmonogramu i wstrzymaj korespondencję handlową do czasu uzgodnienia danych. Przy odtworzeniu kopii sprawdź próby SMTP wykonane po jej utworzeniu.

## Zaznaczenie i weryfikacja

W **Korespondencja → Rejestr rozmów** wybierz kilka kategorii lub użyj filtrów adresu, statusu i dat. Zakres zaznaczenia może obejmować zaznaczone wiersze, wszystkie widoczne wpisy lub wszystkie wyniki filtrów ze wszystkich stron. Jedna operacja obejmuje do 5000 rekordów. Zestaw wskazanych wpisów jest zapamiętany przez 30 minut i zawiera wersję każdego wpisu.

Wybierz **Zweryfikuj zbiorczo**, sprawdź listę, wpisz wspólny potwierdzony zakres i podaj odniesienie do wykazu dokumentacji. Dowód musi być możliwy do powiązania z każdym adresem i datą rozmowy w zatwierdzanej grupie. Jeśli część wpisów nie ma takiej dokumentacji, zawęź zaznaczenie przed zatwierdzeniem. Weryfikacja działa na oczekujących wpisach i omija wykluczenia, wycofania, użyte uprawnienia oraz wpisy zmienione po wyborze. Import CSV pozostawia wpisy do weryfikacji. Zbiorcze zatwierdzenie daje prawo do jednej oferty w udokumentowanym zakresie. Zgody na przyszłe kampanie mają odrębny obieg.

## Kampania

1. Zaznacz wpisy i wybierz **Nowa kampania jednorazowych ofert**. Wybierz wspólny potwierdzony zakres z weryfikacji. Wpisy z innym zakresem są pomijane. Gdy w zaznaczeniu jest kilka uprawnionych rozmów dla jednego adresu, do kampanii kwalifikuje się jeden wpis.
2. Wpisz temat i treść HTML. Edytor umożliwia użycie firmowego logo, zdjęć z adresów HTTPS, odnośników i automatycznej stopki. Zapisz szkic, sprawdź podgląd i opcjonalnie wykonaj test na `kogonowski52@gmail.com`. Test nie zużywa uprawnienia odbiorcy z rejestru.
3. Wybierz datę i godziny wysyłki, dni tygodnia oraz odstęp 5, 10, 15, 20, 30 lub 60 minut. Harmonogram używa czasu polskiego. Przy równych godzinach okno obejmuje całą dobę. Okno przechodzące przez północ należy do dnia jego rozpoczęcia.
4. Potwierdź zgodność treści z udokumentowanym wspólnym zakresem, zatwierdź kampanię i ją uruchom. Zatwierdzoną kampanię można wstrzymać, wznowić albo anulować. Globalne wstrzymanie i limity SMTP są wspólne dla istniejących kolejek.
5. Każda próba dotyczy jednego adresu. Wysyłka ponownie sprawdza zakres, wersję wpisu, wykluczenia, wycofania i wykorzystanie uprawnienia. Zużycie jest zapisywane przy rozpoczęciu próby SMTP i obowiązuje także podczas indywidualnej wysyłki. Odrzucona albo niepotwierdzona próba zużywa uprawnienie.
6. Statystyki obejmują zakwalifikowanych odbiorców, pozycje oczekujące, przyjęcia przez SMTP, pominięcia i błędy. Pominięcia obejmują również anulowane pozycje. Przyjęcie przez serwer SMTP nie jest potwierdzeniem dostarczenia do skrzynki.
