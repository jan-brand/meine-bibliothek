# Meine Bibliothek

Ein gemeinsamer, privat betriebener Bibliothekskatalog auf **Laravel 13 (PHP 8.3+)**.

## Funktionsstand

- Geschlossener Login für zwei separat angelegte Benutzerkonten; keine öffentliche Registrierung
- Gemeinsamer Katalog mit Suche, Sortierung, Filtern und Buchdetailansicht
- Bibliografische Buchausgaben und separat verwaltete physische Exemplare
- Unabhängige Besitzer, Standorte und optionale Regale
- ISBN-10/ISBN-13-Prüfzifferprüfung mit einheitlicher ISBN-13-Speicherung und Dublettenhinweis
- ISBN-Metadatenvorschläge der DNB (SRU/MARC21), Open Library und Google Books, feldweise priorisiert; vor dem Speichern kontrollierbar
- Manuelle Bucherfassung, Autoren, DDC-Hauptklassen und gemeinsame Schlagwortliste
- Kamerascan mit nativer `BarcodeDetector`-API, wo der Browser dies unterstützt
- Persönliche Lesestatus (für beide sichtbar), Leseliste und private/geteilte Anmerkungen
- Hell gestaltete, responsive „Modern Heritage“-Oberfläche

**Noch nicht implementiert:** Dauerhafte Feld-Provenienz beim Import, Coveransicht, vollständige DDC-Unterklassen, Änderungsprotokoll-Einträge, Papierkorb-Rückholung, durchgehender Serienerfassungsmodus, Accountverwaltung im Webinterface und vollständige Bearbeitung/Umstellung der Sichtbarkeit vorhandener Anmerkungen. Die entsprechenden Datenbankgrundlagen sind teilweise angelegt. Externe Schnittstellen benötigen eine erreichbare Internetverbindung; ihre Verfügbarkeit und Lizenzbedingungen sind vor Produktivbetrieb zu prüfen.

## Installation

Voraussetzungen: PHP >= 8.3 mit üblichen Laravel-Extensions, Composer, Node.js mit npm und eine Datenbank (SQLite für den Einstieg).

```bash
git clone --branch feat/laravel-library-foundation https://github.com/jan-brand/meine-bibliothek.git
cd meine-bibliothek
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install
npm run build
php artisan library:user person-a@example.org --name="Person A"
php artisan library:user person-b@example.org --name="Person B"
php artisan serve
```

Solange dieser Pull Request nicht gemergt ist, bitte ausdrücklich den Entwicklungsbranch auschecken. Nach dem Merge kann wieder der Standardbranch verwendet werden.

Der Befehl `library:user` fragt das Passwort interaktiv ab; bitte die Beispiel-E-Mail-Adressen durch echte ersetzen. Keine Passwörter in der Shell-History speichern. Das Projekt ist noch nicht auf einem Server bereitgestellt.

**Wichtig:** Vor Produktivbetrieb `APP_DEBUG=false`, HTTPS, Sessions und Backups einrichten. Die webbasierte Registrierung ist nicht freigeschaltet. `composer.lock` und `package-lock.json` sollten beim ersten vollständigen Dependency-Install generiert und eingecheckt werden.

## Datenmodell

- `books`: bibliografische Ausgaben, genau eine Klassifikation
- `copies`: beliebig viele Exemplare pro Ausgabe, je ein Besitzer und ein Standort
- `owners`, `locations`, `shelves`: physische Zuordnung
- `classifications`: DDC-Hierarchie bis maximal drei Ebenen vorgesehen
- `people`, `book_person`: Personen und Rollen
- `keywords`, `book_keyword`: zentral normalisierte Schlagwörter
- `book_field_sources`: Herkunftsangaben für künftigen Metadatenimport
- `reading_statuses`, `annotations`: personenbezogene Lektüre und Anmerkungen
- `audit_logs`: vorbereitet für Änderungsprotokoll

Die Datenbank-Seed-Datei legt zunächst die drei vereinbarten Standorte, zwei Platzhalter-Besitzer und die zehn DDC-Hauptklassen an. Die konkrete DDC-Untergliederung wird unter Berücksichtigung der Nutzungsrechte ergänzt.

## Entwicklung

```bash
php artisan test
npm run build
```

Die Anwendung befindet sich in aktiver Entwicklung. Bitte vor dem Einsatz mit echten Bibliotheksdaten die Tests und das Speichermanagement verifizieren.
