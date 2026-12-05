# Release checklist

## Before first stable release

- [x] Laravel application, authenticated catalog, copies and reading functions implemented
- [x] PHP and JavaScript test workflow
- [x] SQLite snapshot and offline restore regression tests passed (run 47408575124)
- [x] Container integration workflow added
- [ ] Container workflow passes on the exact release commit
- [ ] Generate, review and commit composer.lock and package-lock.json; use composer install and npm ci for builds
- [ ] Audit runtime and development dependencies
- [ ] Verify login, logout, CSRF, private annotations and protected files
- [ ] Verify actual DNB, Open Library and Google Books responses with representative ISBNs
- [ ] Verify native and fallback camera scanning on Android and iOS over HTTPS
- [ ] Complete DDC licensing review before distributing further classification schedules
- [ ] Configure trusted reverse proxy and secure cookies for actual deployment
- [ ] Test encrypted off-host backups and restore to a fresh host
- [ ] Update README, review migrations and establish rollback procedure
- [ ] Review and merge pull request; create release tag only after approval

No production data or secrets may enter CI, repository history or release assets.
