# Betrieb mit Docker Compose

## Erstinstallation

Voraussetzungen: Docker Engine mit Compose v2, ein geschützter Server und für externen Zugriff ein HTTPS-Reverse-Proxy.

1. Repository auschecken, `cp .env.example .env` ausführen.
2. In .env APP_ENV=production, APP_DEBUG=false, APP_URL auf die tatsächliche HTTPS-Adresse, SESSION_SECURE_COOKIE=true und SESSION_ENCRYPT=true setzen. Bei ausschließlich lokalem HTTP-Test SESSION_SECURE_COOKIE=false verwenden.
3. Image bauen und Anwendungsschlüssel erzeugen:

```sh
docker compose build
docker compose run --rm --no-deps app php artisan key:generate --show
```

Den ausgegebenen Schlüssel als APP_KEY in der lokalen .env eintragen und sicher separat verwahren. Nicht veröffentlichen. Die Schlüsselgenerierung nur bei Erstinstallation durchführen.

```sh
docker compose run --rm --no-deps --user www-data app sh -c 'mkdir -p storage/app/private/data && touch storage/app/private/data/library.sqlite && php artisan migrate --seed --force'
docker compose run --rm --no-deps --user www-data app php artisan library:user person-a@example.org --name="Person A"
docker compose run --rm --no-deps --user www-data app php artisan library:user person-b@example.org --name="Person B"
docker compose up -d
docker compose ps
```

E-Mail-Adressen durch die tatsächlichen ersetzen. Der Server lauscht nur auf 127.0.0.1:8080. HTTPS am Reverse-Proxy terminieren, Host- und Forwarded-Proto-Header korrekt setzen und die Proxy-Vertrauenskonfiguration vor Freigabe prüfen. Kamera benötigt HTTPS (oder localhost). Keine öffentlichen Zugriffe auf Datenbank, storage oder .env erlauben. Die SQLite-Konfiguration ist für einen einzelnen App-Host gedacht.

## Sicherung

Der Scheduler erstellt täglich um 03:00 Uhr (Europe/Berlin) einen konsistenten SQLite-Snapshot und behält standardmäßig 14 Dateien. Manuell:

```sh
docker compose exec --user www-data app php artisan library:backup
docker compose exec --user www-data app ls -l storage/app/private/backups
```

Backups enthalten vertrauliche Daten einschließlich Passwort-Hashes und privater Anmerkungen. Kopien außerhalb des Servers verschlüsselt aufbewahren. APP_KEY und .env separat sicher sichern; nicht zusammen mit öffentlich zugänglichen Dateien ablegen. Lokale Snapshots allein sind kein Schutz vor Hostverlust. Den Sicherungsstatus regelmäßig prüfen.

## Wiederherstellung (offline)

Nur auf einem vertrauenswürdigen Host mit passender Anwendungsversion durchführen. Vorher alle schreibenden Prozesse stoppen, insbesondere App, Scheduler, Worker und externe Jobs. Nicht gleichzeitig mit einem laufenden Backup wiederherstellen.

```sh
docker compose stop scheduler app
docker compose run --rm --no-deps --user www-data app php artisan library:restore library-YYYYMMDD-HHMMSS-XXXXXXXXXXXX.sqlite --offline
```

Dateinamen durch den tatsächlichen Snapshot ersetzen. Der Befehl überprüft Integrität und Katalogtabellen, legt eine separate Rückfallsicherung der bisherigen Datenbank an und ersetzt die Datenbank offline. Die Rückfallsicherung wird nicht automatisch gelöscht. Bei Fehlern nicht starten, sondern Zustand und Sicherungen prüfen.

```sh
docker compose run --rm --no-deps --user www-data app php artisan migrate --force
docker compose up -d
docker compose ps
```

Nach dem Start Anmeldung, Katalog, Exemplare und Sichtbarkeit privater Notizen prüfen. Niemals `docker compose down -v` ausführen, sofern das persistente Volume erhalten bleiben soll.

## Updates

Vor jedem Update eine Sicherung erstellen und extern sichern. Neue Version zunächst mit einer Testdatenbank prüfen. App und Scheduler stoppen, Image neu bauen, Migrationen im einmaligen Container ausführen und Dienste starten. Seed-Daten nur bei Erstinstallation einspielen. Bei Rückkehr zu einer älteren Version ggf. auch die passende Datenbanksicherung wiederherstellen.
