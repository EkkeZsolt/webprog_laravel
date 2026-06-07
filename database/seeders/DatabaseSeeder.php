<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    
    public function run(): void
    {
        
        $adminRole = Role::create([
            'name' => 'Adminisztrátor',
            'slug' => 'admin',
        ]);

        $managerRole = Role::create([
            'name' => 'Projektvezető',
            'slug' => 'manager',
        ]);

        $memberRole = Role::create([
            'name' => 'Fejlesztő / Tag',
            'slug' => 'member',
        ]);

        
        $admin = User::create([
            'name' => 'Fő Adminisztrátor',
            'email' => 'admin@collabflow.com',
            'password' => Hash::make('password123'),
            'role_id' => $adminRole->id,
        ]);

        $manager1 = User::create([
            'name' => 'Kovács Péter',
            'email' => 'manager1@collabflow.com',
            'password' => Hash::make('password123'),
            'role_id' => $managerRole->id,
        ]);

        $manager2 = User::create([
            'name' => 'Szabó Mária',
            'email' => 'manager2@collabflow.com',
            'password' => Hash::make('password123'),
            'role_id' => $managerRole->id,
        ]);

        $member1 = User::create([
            'name' => 'Kiss Gábor',
            'email' => 'member1@collabflow.com',
            'password' => Hash::make('password123'),
            'role_id' => $memberRole->id,
        ]);

        $member2 = User::create([
            'name' => 'Tóth Bence',
            'email' => 'member2@collabflow.com',
            'password' => Hash::make('password123'),
            'role_id' => $memberRole->id,
        ]);

        $member3 = User::create([
            'name' => 'Németh Anna',
            'email' => 'member3@collabflow.com',
            'password' => Hash::make('password123'),
            'role_id' => $memberRole->id,
        ]);

        $member4 = User::create([
            'name' => 'Horváth Dániel',
            'email' => 'member4@collabflow.com',
            'password' => Hash::make('password123'),
            'role_id' => $memberRole->id,
        ]);

        
        $project1 = Project::create([
            'name' => 'CollabFlow API Fejlesztés',
            'description' => 'A Webprogramozás III beadandó projekt- és feladatkezelő REST API-jának elkészítése Laravel környezetben.',
            'owner_id' => $manager1->id,
            'status' => 'active',
        ]);

        $project2 = Project::create([
            'name' => 'Lumina LMS Weboldal',
            'description' => 'Egy modern, reszponzív tananyagkezelő rendszer frontend fejlesztése React segítségével.',
            'owner_id' => $manager2->id,
            'status' => 'active',
        ]);

        $project3 = Project::create([
            'name' => 'Archivált Teszt Projekt',
            'description' => 'Egy már lezárult és archivált projekt a jogosultságok teszteléséhez.',
            'owner_id' => $manager1->id,
            'status' => 'archived',
        ]);

        
        $project1->users()->attach([$member1->id, $member2->id]);
        $project2->users()->attach([$member2->id, $member3->id, $member4->id]);
        $project3->users()->attach([$member1->id, $member4->id]);

        
        
        Task::create([
            'project_id' => $project1->id,
            'assignee_id' => $member1->id,
            'title' => 'Adatbázis sémák megtervezése',
            'description' => 'A 6 egymással kapcsolt adatbázistábla migrációs fájljainak és Eloquent modelljeinek elkészítése.',
            'status' => 'completed',
            'due_date' => Carbon::now()->subDays(5),
        ]);

        Task::create([
            'project_id' => $project1->id,
            'assignee_id' => $member2->id,
            'title' => 'Laravel Sanctum hitelesítés beállítása',
            'description' => 'A Sanctum Bearer tokenes hitelesítés és a regisztrációs/bejelentkezési API végpontok megvalósítása.',
            'status' => 'in_progress',
            'due_date' => Carbon::now()->addDays(3),
        ]);

        Task::create([
            'project_id' => $project1->id,
            'assignee_id' => $member1->id,
            'title' => 'Aláírt URL fájlletöltés megvalósítása',
            'description' => 'A 15 perces lejáró aláírt letöltési linkek generálása és a fájl letöltését biztosító végpont lekódolása.',
            'status' => 'todo',
            'due_date' => Carbon::now()->addDays(7),
        ]);

        Task::create([
            'project_id' => $project2->id,
            'assignee_id' => $member3->id,
            'title' => 'UI dizájn és wireframe tervezés',
            'description' => 'A weboldal felületének és felhasználói élményének megtervezése Figma segítségével.',
            'status' => 'completed',
            'due_date' => Carbon::now()->subDays(2),
        ]);

        Task::create([
            'project_id' => $project2->id,
            'assignee_id' => $member4->id,
            'title' => 'React komponensek létrehozása',
            'description' => 'A dashboard, bejelentkezés és fájlkezelő React komponensek lefejlesztése.',
            'status' => 'in_progress',
            'due_date' => Carbon::now()->addDays(4),
        ]);

        Task::create([
            'project_id' => $project2->id,
            'assignee_id' => $member2->id,
            'title' => 'REST API integráció és tesztelés',
            'description' => 'A frontend React alkalmazás összekötése a Laravel REST API-val.',
            'status' => 'todo',
            'due_date' => Carbon::now()->addDays(10),
        ]);

        $projects = [$project1, $project2, $project3];
        $titles = [
            'Refaktorálás', 'Code review', 'Bugfix: bejelentkezési hiba', 
            'API dokumentáció frissítése', 'Docker környezet beállítása', 
            'CSS stílusok finomhangolása', 'Unit tesztek írása', 
            'Performance optimalizáció', 'Biztonsági audit elvégzése', 
            'Adatbázis indexek hozzáadása', 'Szerver oldali validáció javítása', 
            'E-mail értesítések beállítása'
        ];
        $descriptions = [
            'Ezt a feladatot a fejlesztési folyamat során felmerült technikai adósság csökkentése érdekében kell elvégezni.',
            'Kérlek vizsgáld meg a kódot és tegyél javaslatokat a minőség javítására.',
            'A felhasználók jelezték, hogy bizonyos esetekben nem tudnak belépni. Ezt minél előbb javítani kell.',
            'Az összes végpontot és paramétert részletesen le kell írni a külső partnerek számára.',
            'Készíts egy docker-compose.yml fájlt, amellyel egyetlen paranccsal elindítható a teljes projekt.',
            'A reszponzivitás érdekében néhány Tailwind osztályt át kell írni a rugalmasabb megjelenésért.',
            'A lefedettség növelése érdekében írj teszteket a legújabb funkciókra.',
            'Az adatbázis lekérdezések lassúak, optimalizálni kell az SQL hívásokat.',
            'Vizsgáld meg, hogy nincs-e SQL injection vagy XSS sérülékenység a rendszerben.',
            'A lekérdezési sebesség növelése érdekében hozz létre indexeket a leggyakrabban keresett oszlopokra.',
            'Ellenőrizd a beérkező adatok típusait és méretkorlátait minden controllerben.',
            'Küldjünk automatikus e-mailt a csapattagoknak, ha új feladatot rendelnek hozzájuk.'
        ];
        $statuses = ['todo', 'in_progress', 'completed'];

        foreach ($projects as $project) {
            $memberIds = $project->users()->pluck('users.id')->toArray();
            $taskCount = rand(3, 7);
            for ($i = 0; $i < $taskCount; $i++) {
                $assigneeId = !empty($memberIds) && rand(0, 1) ? $memberIds[array_rand($memberIds)] : null;
                $daysOffset = rand(-5, 14);
                Task::create([
                    'project_id' => $project->id,
                    'assignee_id' => $assigneeId,
                    'title' => $titles[array_rand($titles)] . ' #' . rand(100, 999),
                    'description' => $descriptions[array_rand($descriptions)],
                    'status' => $statuses[array_rand($statuses)],
                    'due_date' => Carbon::now()->addDays($daysOffset),
                ]);
            }
        }
    }
}
