# Architektur

Laravel MVC mit Blade und Vite. Controller validieren Eingaben und koordinieren Eloquent-Modelle. Externe Metadatenanbieter werden über BookMetadataLookup gekapselt. Buchausgaben und physische Exemplare sind getrennt. Lesestatus und Anmerkungen sind einem Benutzer zugeordnet; private Anmerkungen dürfen nur dem Verfasser angezeigt werden.

SQLite dient als lokale Entwicklungsdatenbank. Produktionsdatenbank und Hosting sind noch festzulegen. Metadatenvorschläge werden vor Speicherung geprüft. Externe Anbieter sind nicht für den manuellen Katalogbetrieb erforderlich.
