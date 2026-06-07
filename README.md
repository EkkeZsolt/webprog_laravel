# CollabFlow - Projekt- és Feladatkezelő REST API

A **CollabFlow** egy szerveroldali, adatbázis-alapú REST API backend webalkalmazás, amely a csapatmunkát és projektmenedzsmentet támogatja. Segítségével a szervezetek projekteket hozhatnak létre, csapattagokat rendelhetnek hozzájuk, feladatokat oszthatnak ki, valamint feladatspecifikus fájlokat tölthetnek fel és le biztonságos módon.

## Főbb jellemzők
- **Technológiai Stack:** Laravel 12.0 (PHP 8.2+), SQLite relációs adatbázis, Eloquent ORM.
- **Hitelesítés:** Gyári Laravel Sanctum Bearer tokenes hitelesítés.
- **Szerepkörök és Jogosultságok:** Három szintű szerepkör-kezelés (Rendszergazda, Projektvezető, Fejlesztő/Tag) finomhangolt Laravel Policy szabályokkal.
- **Biztonságos Fájlkezelés:** Laravel Storage használatával a nem publikus helyi tárhelyen (`storage/app/attachments`), hitelesített és jogosultság-ellenőrzött letöltési végponttal.
- **Interaktív Tesztfelület:** Egy modern, sötét tónusú Single Page React tesztkliens a böngészőben való gyors manuális teszteléshez és valós idejű hálózati kérésnaplózáshoz (API Logger).

---

## Dokumentációk és Teszteszközök

A beadandóhoz kapcsolódó összes leírás és tesztelőeszköz megtalálható a **`docs/`** mappában:

- 📄 **Rendszerdokumentáció:** [docs/DOKUMENTACIO.md](docs/DOKUMENTACIO.md) – A választott téma részletes bemutatása, adatmodell és táblák kapcsolatai, jogosultsági mátrix, API végpontok JSON példákkal, valamint a fájlkezelés leírása.
- 📦 **Postman Gyűjtemény:** [docs/CollabFlow.postman_collection.json](docs/CollabFlow.postman_collection.json) – Beimportálható JSON kollekció, amellyel az összes kérés egyetlen kattintással lefuttatható (Postman Collection Runner) automatikus token-mentéssel.

---

## Gyors Telepítési Útmutató

A futtatáshoz kövesd az alábbi egyszerű lépéseket:

1. **Függőségek telepítése:**
   ```bash
   composer install
   ```

2. **Környezeti konfiguráció (.env):**
   ```bash
   copy .env.example .env
   ```

3. **Üres SQLite fájl létrehozása:**
   *Windows (PowerShell):*
   ```powershell
   New-Item -Path database\database.sqlite -ItemType File -Force
   ```

4. **Applikációs kulcs generálása:**
   ```bash
   php artisan key:generate
   ```

5. **Adatbázis sémák és mintaadatok betöltése (Seed):**
   ```bash
   php artisan migrate:fresh --seed
   ```

6. **Szerver elindítása:**
   ```bash
   php artisan serve
   ```
   A szerver a **`http://localhost:8000`** címen válik elérhetővé, amely automatikusan átirányít a webes React tesztkliensre (`http://localhost:8000/test-client.html`).

---

## Rendszer Tesztelése
- **Automatizált PHP tesztek:** `php artisan test` (22 passzoló integrációs teszteset, 54 állítással a sikeres és hibaágak ellenőrzésére).
- **Postman Runner:** Nyisd meg a Postman-t, válaszd ki a beimportált gyűjteményt, kattints a *Run collection* lehetőségre a teljes folyamat egyidejű teszteléséhez.
