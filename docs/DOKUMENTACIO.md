# CollabFlow - Projekt és Feladatkezelő REST API
**Webprogramozás III – Szerveroldali webalkalmazások beadandó feladat dokumentáció**

---

## 1. Választott téma és az alkalmazás célja

A projekt témája a **CollabFlow**, egy csapatmunkát és projektmenedzsmentet támogató, szerveroldali REST API backend webalkalmazás. Az alkalmazás célja, hogy strukturált felületet és backend szolgáltatást biztosítson projektek létrehozásához, csapattagok projekthez rendeléséhez, feladatok létrehozásához és nyomon követéséhez, valamint feladatspecifikus dokumentumok (fájlok) biztonságos feltöltéséhez és letöltéséhez.

Az API tisztán **JSON** alapú kommunikációt valósít meg PHP környezetben, a **Laravel** keretrendszer használatával. A relációs adatbázis kezelését az Eloquent ORM biztosítja, a hitelesítés pedig a gyári **Laravel Sanctum Bearer token** alapú munkamenet-kezeléssel történik.

---

## 2. Rendszerkövetelmények és használt Laravel csomagok

A projekt futtatásához szükséges szoftverkörnyezet (a backend **Laravel 12.0** keretrendszerre épül) és a fejlesztés során alkalmazott főbb technológiák/csomagok:

### 2.1 Rendszerkövetelmények
- **PHP verzió:** 8.2 vagy újabb (szükséges SQLite3 és PDO PHP kiterjesztésekkel)
- **Composer:** PHP függőségkezelő (a külső Laravel csomagok telepítéséhez)
- **Adatbázis motor:** SQLite (a projektben a gyors telepíthetőség érdekében beépített `database.sqlite` fájl alapú adatbázist használunk)

### 2.2 Használt Laravel csomagok (Packages)
- **Laravel Sanctum (Gyári csomag):** A kliensek biztonságos és állapottartó hitelesítéséért (Authentication) felel. Bearer tokeneket állít ki a sikeres bejelentkezés/regisztráció után, és védi a privát API végpontokat (beleértve a fájlletöltést is).
- **Laravel Storage (Beépített API):** A fájlok nem nyilvános, biztonságos, jogosultság-ellenőrzött tárolásáért felelős. A `local` lemezt konfigurálva a fájlok a `storage/app/attachments` mappába kerülnek, közvetlen külső webes hozzáférés nélkül.
- **Eloquent ORM (Beépített modul):** Az adatbázis táblák közötti bonyolult kapcsolatok (1-N, N-M pivot táblán át) tisztán objektumorientált kezelését valósítja meg, támogatva a kaszkádolt törlést (cascade) és a finomhangolt jogosultsági policy-kat.

---

## 3. Adatmodell és táblák közötti kapcsolatok

A rendszer adatbázis-sémája **6 egymással kapcsolatban álló táblát** tartalmaz, amelyek lefedik a teljes üzleti logikát.

### Adatbázis sémák leírása:
1. **`roles` (Szerepkörök)**: A felhasználók jogosultsági szintjeit határozza meg (`admin`, `manager`, `member`).
2. **`users` (Felhasználók)**: A regisztrált felhasználók adatai, minden felhasználó pontosan egy szerepkörhöz tartozik.
3. **`projects` (Projektek)**: A feladatokat összefogó projektek. Minden projektnek van egy tulajdonos felhasználója (`owner_id`).
4. **`project_user` (Projekttagok - Kapcsolótábla)**: Több-a-többhöz kapcsolatot létesít a projektek és a felhasználók között, meghatározva, hogy ki melyik projekt csapattagja.
5. **`tasks` (Feladatok)**: Egy-a-többhöz kapcsolatban áll a projektekkel. Opcionálisan hozzárendelhető egy kijelölt felelős felhasználó (`assignee_id`).
6. **`attachments` (Csatolt fájlok)**: A feladatokhoz feltöltött dokumentumok metaadatait tárolja.

### Relációk megvalósítása az ORM modellekben (Eloquent):
* **Role ↔ User** (Egy-a-többhöz): `Role::hasMany(User)` és `User::belongsTo(Role)`.
* **User ↔ Project (Tulajdonos)** (Egy-a-többhöz): `User::hasMany(Project, 'owner_id')` és `Project::belongsTo(User, 'owner_id')`.
* **User ↔ Project (Tagság)** (Több-a-többhöz): `User::belongsToMany(Project)` és `Project::belongsToMany(User)` a `project_user` pivot táblán keresztül.
* **Project ↔ Task** (Egy-a-többhöz): `Project::hasMany(Task)` és `Task::belongsTo(Project)`.
* **Task ↔ User (Felelős)** (Egy-a-többhöz): `Task::belongsTo(User, 'assignee_id')` és `User::hasMany(Task, 'assignee_id')`.
* **Task ↔ Attachment** (Egy-a-többhöz): `Task::hasMany(Attachment)` és `Attachment::belongsTo(Task)`.
* **User ↔ Attachment** (Egy-a-többhöz): `User::hasMany(Attachment, 'uploaded_by_id')` és `Attachment::belongsTo(User, 'uploaded_by_id')`.

---

## 4. Szerepkörök és jogosultsági szabályok

A rendszerben három különböző szerepkört különítünk el, amelyek befolyásolják az elvégezhető műveleteket:

1. **Adminisztrátor (`admin`)**: Teljes hozzáférés az API összes erőforrásához. Bármelyik projektet, feladatot és fájlt megtekintheti, módosíthatja vagy törölheti. Ő az egyetlen, aki kezelheti a felhasználókat és módosíthatja a szerepköreiket.
2. **Projektvezető (`manager`)**: Projektek létrehozására jogosult. A saját maga által létrehozott projektek esetében teljes jogkörrel rendelkezik (csapattagok meghívása/eltávolítása, feladatok CRUD műveletei, fájlok kezelése). Más projektjéhez nincs hozzáférése, kivéve ha tagként hozzáadták.
3. **Fejlesztő / Csapattag (`member`)**: Alapértelmezett szerepkör regisztráció után. Csak azokat a projekteket és feladatokat láthatja, amelyekhez hozzárendelték. Új projektet vagy feladatot nem hozhat létre, de a hozzá rendelt feladatok státuszát módosíthatja (`todo` ➔ `in_progress` ➔ `completed`), és fájlokat tölthet fel a feladatokhoz.

### Finomhangolt jogosultsági szabályok (Laravel Policy-k):
* **Feladat módosítása/törlése:** Csak a projekt tulajdonosa, a projekthez rendelt vezető, vagy adminisztrátor végezheti el.
* **Feladat státusz frissítése:** Elvégezheti a feladat felelőse (assignee) is, a projekt vezetője vagy adminisztrátor. Más csapattag nem módosíthatja.
* **Fájlletöltés:** Csak a projekt tagjai, a tulajdonosa, vagy adminisztrátor kezdeményezheti a csatolt fájlok letöltését.

---

## 5. API végpontok listája és specifikációja

A kérések fejlécében a hitelesítéshez meg kell adni az `Authorization: Bearer <token>` fejlécet a védett végpontok esetén. A válaszok minden esetben JSON formátumúak.

| Metódus | Végpont | Leírás | Szükséges Szerepkör | Hitelesítés |
| :--- | :--- | :--- | :--- | :--- |
| **POST** | `/api/v1/auth/register` | Új felhasználó regisztrációja | Bárki (Alapértelmezetten `member` szerepkört kap) | Nyilvános |
| **POST** | `/api/v1/auth/login` | Bejelentkezés és token kiállítása | Bárki | Nyilvános |
| **POST** | `/api/v1/auth/logout` | Kijelentkezés és token visszavonása | Bármely bejelentkezett felhasználó | Sanctum token |
| **GET** | `/api/v1/auth/me` | Bejelentkezett profil lekérése | Bármely bejelentkezett felhasználó | Sanctum token |
| **GET** | `/api/v1/projects` | Felhasználó projektjeinek listázása | Bármely bejelentkezett felhasználó (csak a sajátok) | Sanctum token |
| **POST** | `/api/v1/projects` | Új projekt létrehozása | `admin` vagy `manager` | Sanctum token |
| **GET** | `/api/v1/projects/{id}` | Egy projekt részletei és tagjai | Projekt tag, tulajdonos vagy `admin` | Sanctum token |
| **PUT** | `/api/v1/projects/{id}` | Projekt adatainak szerkesztése | Projekt tulajdonos vagy `admin` | Sanctum token |
| **DELETE** | `/api/v1/projects/{id}` | Projekt törlése | Projekt tulajdonos vagy `admin` | Sanctum token |
| **POST** | `/api/v1/projects/{id}/members` | Csapattag hozzáadása a projekthez | Projekt tulajdonos vagy `admin` | Sanctum token |
| **DELETE** | `/api/v1/projects/{id}/members/{userId}` | Csapattag eltávolítása a projektből | Projekt tulajdonos vagy `admin` | Sanctum token |
| **GET** | `/api/v1/projects/{id}/tasks` | Projekt feladatainak listázása | Projekt tag, tulajdonos vagy `admin` | Sanctum token |
| **POST** | `/api/v1/projects/{id}/tasks` | Új feladat létrehozása a projektben | Projekt tulajdonos, projektvezető tag vagy `admin` | Sanctum token |
| **GET** | `/api/v1/tasks/{id}` | Feladat részletes adatai és fájljai | Projekt tag, tulajdonos vagy `admin` | Sanctum token |
| **PUT** | `/api/v1/tasks/{id}` | Feladat módosítása | Projekt tulajdonos, projektvezető tag vagy `admin` | Sanctum token |
| **PATCH** | `/api/v1/tasks/{id}/status`| Feladat státuszának frissítése | Feladat felelős, projekt vezető vagy `admin` | Sanctum token |
| **DELETE** | `/api/v1/tasks/{id}` | Feladat törlése | Projekt tulajdonos vagy `admin` | Sanctum token |
| **POST** | `/api/v1/tasks/{id}/attachments` | Új fájl feltöltése a feladathoz | Projekt tag, tulajdonos vagy `admin` | Sanctum token |
| **GET** | `/api/v1/attachments/{id}/download` | Csatolt fájl biztonságos letöltése | Projekt tag, tulajdonos vagy `admin` | Sanctum token |
| **DELETE** | `/api/v1/attachments/{id}` | Csatolt fájl törlése | Feltöltő felhasználó, projekt tulajdonos vagy `admin` | Sanctum token |
| **GET** | `/api/v1/admin/users` | Összes regisztrált felhasználó listája | Kizárólag `admin` | Sanctum token |
| **PATCH** | `/api/v1/admin/users/{id}/role` | Felhasználó szerepkörének módosítása | Kizárólag `admin` | Sanctum token |
| **DELETE** | `/api/v1/admin/users/{id}` | Felhasználó törlése a rendszerből | Kizárólag `admin` | Sanctum token |

---

### 5.1 Főbb végpontok kérés/válasz formátumai (JSON példák)

#### 1. Regisztráció (`POST /api/v1/auth/register`)
* **Kérés (Request body):**
```json
{
  "name": "Minta János",
  "email": "janos@collabflow.com",
  "password": "password123",
  "password_confirmation": "password123"
}
```
* **Sikeres Válasz (201 Created):**
```json
{
  "success": true,
  "message": "Sikeres regisztráció!",
  "access_token": "1|abcde...",
  "token_type": "Bearer",
  "user": {
    "id": 8,
    "name": "Minta János",
    "email": "janos@collabflow.com",
    "role": "Fejlesztő / Tag",
    "role_slug": "member"
  }
}
```

#### 2. Bejelentkezés (`POST /api/v1/auth/login`)
* **Kérés (Request body):**
```json
{
  "email": "admin@collabflow.com",
  "password": "password123"
}
```
* **Sikeres Válasz (200 OK):**
```json
{
  "success": true,
  "message": "Sikeres bejelentkezés!",
  "access_token": "2|lmnop...",
  "token_type": "Bearer",
  "user": {
    "id": 1,
    "name": "Fő Adminisztrátor",
    "email": "admin@collabflow.com",
    "role": "Adminisztrátor",
    "role_slug": "admin"
  }
}
```

#### 3. Új feladat létrehozása (`POST /api/v1/projects/{projectId}/tasks`)
* **Kérés (Request body):**
```json
{
  "title": "Dokumentáció véglegesítése",
  "description": "REST API végpontok táblázatának és a telepítési útmutatónak a leírása.",
  "assignee_id": 4,
  "due_date": "2026-06-15"
}
```
* **Sikeres Válasz (201 Created):**
```json
{
  "success": true,
  "message": "Feladat sikeresen létrehozva!",
  "task": {
    "id": 10,
    "project_id": 1,
    "title": "Dokumentáció véglegesítése",
    "description": "REST API végpontok táblázatának...",
    "assignee_id": 4,
    "status": "todo",
    "due_date": "2026-06-15T00:00:00.000000Z",
    "updated_at": "2026-06-07T19:20:00.000000Z",
    "created_at": "2026-06-07T19:20:00.000000Z"
  }
}
```

#### 4. Hibás kérés és validációs hiba kezelése (422 Unprocessable Entity)
* **Válasz (Pl. ha a regisztrációnál már foglalt e-mail címet adunk meg):**
```json
{
  "success": false,
  "message": "A megadott adatok érvénytelenek.",
  "errors": {
    "email": [
      "Ez az e-mail cím már használatban van."
    ]
  }
}
```

---

## 6. Fájlfeltöltési és fájlletöltési működés részletes bemutatása

A fájlkezelés teljes mértékben a Laravel Storage modulját használja, a biztonságot szem előtt tartva.

### 6.1 Fájl Feltöltés (`POST /api/v1/tasks/{id}/attachments`)
1. A kliens hitelesített kérést indít (Bearer tokennel), a fájlt `multipart/form-data` formában küldi el a kérés `file` mezőjében.
2. A controller ellenőrzi a jogosultságot: a felhasználónak tagjának kell lennie az adott feladatot tartalmazó projektnek.
3. Validáljuk a fájlt: a maximális méret 10 MB, az engedélyezett formátumok: pdf, docx, doc, xls, xlsx, png, jpg, jpeg, zip, txt.
4. **Fájl mentése:** A **`Storage::disk('local')->putFile('attachments', $file)`** segítségével elmentjük a fájlt a nem nyilvános `storage/app/attachments` mappába. Ez a fájlt egy véletlenszerűen generált névvel tárolja el, így közvetlenül a webről semmilyen direkt URL-lel nem érhető el.
5. **Metaadatok rögzítése:** Az adatbázis `attachments` táblájában rögzítjük a fájl nevét, belső elérési útját, MIME típusát, méretét, a feltöltő felhasználó azonosítóját és a kapcsolódó feladat id-ját.

### 6.2 Fájl Letöltés (`GET /api/v1/attachments/{id}/download`)
1. A fájlok letöltéséhez a kliensnek le kell kérnie a `GET /api/v1/attachments/{id}/download` végpontot.
2. A végpont a **védett API útvonalak** között található, így kötelező megadni a hitelesítő Bearer tokent.
3. A szerver a `AttachmentPolicy` segítségével ellenőrzi, hogy a bejelentkezett felhasználónak van-e hozzáférése a fájlhoz (tagja-e a projektnek). Jogosultság hiányában `403 Forbidden` JSON választ ad vissza a szerver.
4. Ha a jogosultság-ellenőrzés sikeres, a szerver ellenőrzi a fájl fizikai létezését a lemezen.
5. **Letöltés kiszolgálása:** A **`Storage::disk('local')->download($filePath, $originalName)`** segítségével a szerver visszaküldi a fájlt a kliensnek, beállítva a letöltést kezdeményező HTTP fejléceket (MIME típus, Content-Disposition az eredeti fájlnévvel).

---

## 7. Telepítés és futtatás követelményei

A backend és a tesztkliens futtatásához a következő lépések szükségesek:

### Rendszerkövetelmények:
* PHP 8.2 vagy újabb verzió
* Composer
* SQLite3 támogatás PHP-ben

### Telepítés lépései:

1. **Csatolások telepítése:**
   Navigálj a projekt gyökérmappájába és futtasd:
   ```bash
   composer install
   ```

2. **Környezeti konfiguráció (.env):**
   Hozd létre a `.env` fájlt az `.env.example` alapján:
   ```bash
   copy .env.example .env
   ```

3. **SQLite Adatbázis inicializálása:**
   Hozz létre egy üres fájlt a `database` könyvtárban:
   *Windows (PowerShell):*
   ```powershell
   New-Item -Path database\database.sqlite -ItemType File -Force
   ```

4. **Applikációs kulcs generálása:**
   ```bash
   php artisan key:generate
   ```

5. **Adatbázis sémák létrehozása és mintaadatok betöltése (Seed):**
   ```bash
   php artisan migrate:fresh --seed
   ```
   *Megjegyzés: Ez a parancs létrehozza a 6 táblát, és feltölti a rendszert teszt felhasználókkal (admin, manager, tagok), projektekkel és feladatokkal.*

6. **Lokális fejlesztői szerver elindítása:**
   ```bash
   php artisan serve
   ```
   Az API és az interaktív React tesztkliens elérhetővé válik a **`http://localhost:8000`** címen. A gyökér címre való navigáláskor a Laravel automatikusan átirányít a modern, interaktív tesztfelületre (`http://localhost:8000/test-client.html`), ahol azonnal tesztelhető a bejelentkezés, a projektek, a státuszmódosítás, valamint a fájl feltöltése és letöltése.

---

## 8. Rendszer tesztelési útmutató

A rendszer három különböző szinten tesztelhető teljes körűen: automated PHP Feature tesztekkel, Postman kollekció-futtatóval (Runner), valamint az interaktív webes React klienssel.

### 8.1 Automatikus PHP egység- és integrációs tesztek (Backend)
A backend tartalmaz egy robusztus, 22 tesztesetet magában foglaló tesztcsomagot, amely lefedi a sikeres és sikertelen (hibaágas) forgatókönyveket (pl. rossz jelszó, duplikált email regisztráció, illetéktelen fájlletöltés elutasítása, feladat státuszmódosítási jogok, admin általi felhasználó törlés és lemeztakarítás).

Futtatás:
```bash
php artisan test
```

### 8.2 Postman Gyűjtemény egyben történő futtatása (Collection Runner)
A gyűjtemény úgy lett felépítve, hogy a kérések egymás után, automatizáltan is lefuthatnak a Postman-en belül, tesztelve a teljes folyamatot a regisztrációtól a fájlkezelésen át az adminisztrációig.

**Lépések a teljes gyűjtemény egyidejű lefutásához (Collection Runner):**
1. Importáld a `docs/CollabFlow.postman_collection.json` fájlt a Postman-be (**Import** gomb -> Fájl kiválasztása).
2. A bal oldali oldalsávban vigyél az egérmutatót a **CollabFlow REST API** gyűjtemény fölé, és kattints a mellette megjelenő három pontra (`...`).
3. Válaszd a **Run collection** (Gyűjtemény futtatása) opciót.
4. A megjelenő ablakban ellenőrizd, hogy az összes kérés (Hitelesítés, Projektek, Feladatok, Csatolmányok, Adminisztráció) ki legyen jelölve.
5. Biztosítsd, hogy a jobb oldali panelen a `baseUrl` változó értéke `http://localhost:8000/api/v1` legyen (a szerverednek futnia kell a háttérben: `php artisan serve`).
6. Kattints a kék **Run CollabFlow REST API** gombra.
7. A Postman sorban, automatikusan végrehajtja az összes kérést, kimenti a hitelesítési tokeneket a háttérben, és kijelzi az összes kérés válasz- és státuszkódját (pl. 200 OK, 201 Created).

### 8.3 Interaktív Webes Tesztelés (React Tesztkliens)
Ha vizuálisan szeretnéd ellenőrizni és kipróbálni az alkalmazást:
1. Indítsd el a szervert: `php artisan serve`.
2. Nyisd meg a böngésződben a **`http://localhost:8000`** címet (vagy közvetlenül a `http://localhost:8000/test-client.html` oldalt).
3. A felületen bejelentkezhetsz a beépített gombokkal (Admin vagy Csapattag token gombbal azonnal), regisztrálhatsz új fiókot, létrehozhatsz projekteket, feladatokat, módosíthatod a feladatok státuszát, valamint fájlokat tölthetsz fel és tölthetsz le.
4. A jobb oldali **Valós Idejű API Logger** sávban másodpercre pontosan láthatod a háttérben kiküldött HTTP kéréseket, a küldött JSON törzset és a szerver válaszát (Response JSON), ami tökéletes segítség a bemutatáshoz és a hibakereséshez.

