<form method="post" class="admin-panel">
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
    <p>Aktualizacja uruchamia oczekujące migracje do bazy wskazanej w konfiguracji. Przed aktualizacją wykonaj kopię bazy i katalogu storage.</p>
    <label class="choice"><input type="checkbox" name="backup" value="yes" required> Mam aktualną kopię zapasową.</label>
    <button type="submit" class="button button-lime">Uruchom migracje</button>
</form>
