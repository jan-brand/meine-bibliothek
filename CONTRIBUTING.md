# Mitwirken

Änderungen erfolgen auf Feature-Branches über Pull Requests. Kleine, fachlich zusammenhängende Commits bevorzugen. Vor dem Merge: `php artisan test`, `npm run build` und `vendor/bin/pint --test` ausführen. Neue Funktionen benötigen Regressionstests. Keine Zugangsdaten, echten Bibliotheksdaten oder `.env` einchecken. Abhängigkeiten über Composer und npm verwalten; Lockdateien gemeinsam mit Änderungen aktualisieren.
