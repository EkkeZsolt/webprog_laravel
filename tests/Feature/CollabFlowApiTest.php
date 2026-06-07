<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Project;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CollabFlowApiTest extends TestCase
{
    use RefreshDatabase;

    protected Role $adminRole;
    protected Role $managerRole;
    protected Role $memberRole;

    protected function setUp(): void
    {
        parent::setUp();

        
        $this->adminRole = Role::create(['name' => 'Adminisztrátor', 'slug' => 'admin']);
        $this->managerRole = Role::create(['name' => 'Projektvezető', 'slug' => 'manager']);
        $this->memberRole = Role::create(['name' => 'Fejlesztő / Tag', 'slug' => 'member']);
    }

    
    
    

    public function test_user_can_register_successfully(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Teszt Elek',
            'email' => 'elek@collabflow.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['success', 'message', 'access_token', 'user'])
            ->assertJsonPath('user.role_slug', 'member');

        $this->assertDatabaseHas('users', ['email' => 'elek@collabflow.com']);
    }

    public function test_user_cannot_register_with_duplicate_email(): void
    {
        User::create([
            'name' => 'Létező Felhasználó',
            'email' => 'letezo@collabflow.com',
            'password' => bcrypt('password123'),
            'role_id' => $this->memberRole->id,
        ]);

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Másik Név',
            'email' => 'letezo@collabflow.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_user_can_login_successfully(): void
    {
        User::create([
            'name' => 'Teszt Elek',
            'email' => 'elek@collabflow.com',
            'password' => bcrypt('password123'),
            'role_id' => $this->memberRole->id,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'elek@collabflow.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['success', 'access_token', 'user']);
    }

    public function test_user_cannot_login_with_invalid_credentials(): void
    {
        User::create([
            'name' => 'Teszt Elek',
            'email' => 'elek@collabflow.com',
            'password' => bcrypt('password123'),
            'role_id' => $this->memberRole->id,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'elek@collabflow.com',
            'password' => 'rossz_jelszo',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Hibás e-mail cím vagy jelszó.',
            ]);
    }

    public function test_authenticated_user_can_get_profile(): void
    {
        $user = User::create([
            'name' => 'Kovács Péter',
            'email' => 'peter@collabflow.com',
            'password' => bcrypt('password123'),
            'role_id' => $this->memberRole->id,
        ]);

        $response = $this->actingAs($user)->getJson('/api/v1/auth/me');

        $response->assertStatus(200)
            ->assertJsonPath('user.email', 'peter@collabflow.com');
    }

    public function test_unauthenticated_user_cannot_get_profile(): void
    {
        $response = $this->getJson('/api/v1/auth/me');

        $response->assertStatus(401);
    }

    public function test_user_can_logout(): void
    {
        $user = User::create([
            'name' => 'Kovács Péter',
            'email' => 'peter@collabflow.com',
            'password' => bcrypt('password123'),
            'role_id' => $this->memberRole->id,
        ]);

        
        $token = $user->createToken('test_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/auth/logout');

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertEquals(0, $user->tokens()->count());
    }

    
    
    

    public function test_manager_can_create_project(): void
    {
        $manager = User::create([
            'name' => 'Vezető Péter',
            'email' => 'vezeto@collabflow.com',
            'password' => bcrypt('password123'),
            'role_id' => $this->managerRole->id,
        ]);

        $response = $this->actingAs($manager)->postJson('/api/v1/projects', [
            'name' => 'Teszt Projekt',
            'description' => 'Leírás',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('project.name', 'Teszt Projekt');

        $this->assertDatabaseHas('projects', ['name' => 'Teszt Projekt', 'owner_id' => $manager->id]);
    }

    public function test_member_cannot_create_project(): void
    {
        $member = User::create([
            'name' => 'Tag Tamás',
            'email' => 'tag@collabflow.com',
            'password' => bcrypt('password123'),
            'role_id' => $this->memberRole->id,
        ]);

        $response = $this->actingAs($member)->postJson('/api/v1/projects', [
            'name' => 'Tiltott Projekt',
        ]);

        $response->assertStatus(403);
    }

    public function test_project_owner_can_add_member(): void
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@collabflow.com', 'password' => bcrypt('p'), 'role_id' => $this->managerRole->id]);
        $member = User::create(['name' => 'Member', 'email' => 'member@collabflow.com', 'password' => bcrypt('p'), 'role_id' => $this->memberRole->id]);

        $project = Project::create([
            'name' => 'Owner projektje',
            'owner_id' => $owner->id
        ]);

        $response = $this->actingAs($owner)->postJson("/api/v1/projects/{$project->id}/members", [
            'email' => 'member@collabflow.com',
        ]);

        $response->assertStatus(200);
        $this->assertTrue($project->users()->where('user_id', $member->id)->exists());
    }

    public function test_non_owner_cannot_add_member(): void
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@collabflow.com', 'password' => bcrypt('p'), 'role_id' => $this->managerRole->id]);
        $otherUser = User::create(['name' => 'Other', 'email' => 'other@collabflow.com', 'password' => bcrypt('p'), 'role_id' => $this->managerRole->id]);

        $project = Project::create([
            'name' => 'Owner projektje',
            'owner_id' => $owner->id
        ]);

        $response = $this->actingAs($otherUser)->postJson("/api/v1/projects/{$project->id}/members", [
            'email' => 'member@collabflow.com',
        ]);

        $response->assertStatus(403);
    }

    
    
    

    public function test_project_owner_can_create_task(): void
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@collabflow.com', 'password' => bcrypt('p'), 'role_id' => $this->managerRole->id]);
        $project = Project::create(['name' => 'Projekt', 'owner_id' => $owner->id]);

        $response = $this->actingAs($owner)->postJson("/api/v1/projects/{$project->id}/tasks", [
            'title' => 'Új feladat',
            'description' => 'Teszt feladat',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('tasks', ['title' => 'Új feladat', 'project_id' => $project->id]);
    }

    public function test_assignee_can_update_task_status(): void
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@collabflow.com', 'password' => bcrypt('p'), 'role_id' => $this->managerRole->id]);
        $member = User::create(['name' => 'Member', 'email' => 'member@collabflow.com', 'password' => bcrypt('p'), 'role_id' => $this->memberRole->id]);

        $project = Project::create(['name' => 'Projekt', 'owner_id' => $owner->id]);
        $project->users()->attach($member->id);

        $task = Task::create([
            'project_id' => $project->id,
            'assignee_id' => $member->id,
            'title' => 'Feladat',
            'status' => 'todo',
        ]);

        
        $response = $this->actingAs($member)->patchJson("/api/v1/tasks/{$task->id}/status", [
            'status' => 'in_progress',
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => 'in_progress']);
    }

    public function test_non_assignee_member_cannot_update_task_status(): void
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@collabflow.com', 'password' => bcrypt('p'), 'role_id' => $this->managerRole->id]);
        $member1 = User::create(['name' => 'Member 1', 'email' => 'm1@collabflow.com', 'password' => bcrypt('p'), 'role_id' => $this->memberRole->id]);
        $member2 = User::create(['name' => 'Member 2', 'email' => 'm2@collabflow.com', 'password' => bcrypt('p'), 'role_id' => $this->memberRole->id]);

        $project = Project::create(['name' => 'Projekt', 'owner_id' => $owner->id]);
        $project->users()->attach([$member1->id, $member2->id]);

        $task = Task::create([
            'project_id' => $project->id,
            'assignee_id' => $member1->id, 
            'title' => 'Feladat',
            'status' => 'todo',
        ]);

        
        $response = $this->actingAs($member2)->patchJson("/api/v1/tasks/{$task->id}/status", [
            'status' => 'in_progress',
        ]);

        $response->assertStatus(403);
    }

    
    
    

    public function test_member_can_upload_file_to_task(): void
    {
        Storage::fake('local');

        $owner = User::create(['name' => 'Owner', 'email' => 'owner@collabflow.com', 'password' => bcrypt('p'), 'role_id' => $this->managerRole->id]);
        $project = Project::create(['name' => 'Projekt', 'owner_id' => $owner->id]);
        $task = Task::create(['project_id' => $project->id, 'title' => 'Feladat']);

        $file = UploadedFile::fake()->create('doksi.pdf', 500, 'application/pdf');

        $response = $this->actingAs($owner)->postJson("/api/v1/tasks/{$task->id}/attachments", [
            'file' => $file,
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('attachments', ['file_name' => 'doksi.pdf']);

        $attachment = Attachment::first();
        Storage::disk('local')->assertExists($attachment->file_path);
    }

    public function test_member_can_download_file_from_task(): void
    {
        Storage::fake('local');

        $owner = User::create(['name' => 'Owner', 'email' => 'owner@collabflow.com', 'password' => bcrypt('p'), 'role_id' => $this->managerRole->id]);
        $project = Project::create(['name' => 'Projekt', 'owner_id' => $owner->id]);
        $task = Task::create(['project_id' => $project->id, 'title' => 'Feladat']);

        
        $file = UploadedFile::fake()->create('adatok.txt', 200, 'text/plain');
        $filePath = Storage::disk('local')->putFile('attachments', $file);

        $attachment = Attachment::create([
            'task_id' => $task->id,
            'uploaded_by_id' => $owner->id,
            'file_name' => 'adatok.txt',
            'file_path' => $filePath,
            'mime_type' => 'text/plain',
            'file_size' => 200,
        ]);

        
        $response = $this->actingAs($owner)->getJson("/api/v1/attachments/{$attachment->id}/download");

        $response->assertStatus(200);
        $response->assertHeader('Content-Disposition', 'attachment; filename=adatok.txt');
    }

    public function test_non_member_cannot_download_file_from_task(): void
    {
        Storage::fake('local');

        $owner = User::create(['name' => 'Owner', 'email' => 'owner@collabflow.com', 'password' => bcrypt('p'), 'role_id' => $this->managerRole->id]);
        $nonMember = User::create(['name' => 'NonMember', 'email' => 'nm@collabflow.com', 'password' => bcrypt('p'), 'role_id' => $this->memberRole->id]);

        $project = Project::create(['name' => 'Projekt', 'owner_id' => $owner->id]);
        $task = Task::create(['project_id' => $project->id, 'title' => 'Feladat']);

        $file = UploadedFile::fake()->create('titkos.pdf', 1000);
        $filePath = Storage::disk('local')->putFile('attachments', $file);

        $attachment = Attachment::create([
            'task_id' => $task->id,
            'uploaded_by_id' => $owner->id,
            'file_name' => 'titkos.pdf',
            'file_path' => $filePath,
            'mime_type' => 'application/pdf',
            'file_size' => 1000,
        ]);

        
        $response = $this->actingAs($nonMember)->getJson("/api/v1/attachments/{$attachment->id}/download");

        $response->assertStatus(403);
    }

    
    
    

    public function test_admin_can_list_users(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@collabflow.com', 'password' => bcrypt('p'), 'role_id' => $this->adminRole->id]);

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/users');

        $response->assertStatus(200)
            ->assertJsonStructure(['success', 'users']);
    }

    public function test_non_admin_cannot_list_users(): void
    {
        $manager = User::create(['name' => 'Manager', 'email' => 'manager@collabflow.com', 'password' => bcrypt('p'), 'role_id' => $this->managerRole->id]);

        $response = $this->actingAs($manager)->getJson('/api/v1/admin/users');

        $response->assertStatus(403);
    }

    public function test_admin_can_delete_user_and_cleanup_files(): void
    {
        Storage::fake('local');

        $admin = User::create(['name' => 'Admin', 'email' => 'admin@collabflow.com', 'password' => bcrypt('p'), 'role_id' => $this->adminRole->id]);
        $userToDelete = User::create(['name' => 'DeleteMe', 'email' => 'del@collabflow.com', 'password' => bcrypt('p'), 'role_id' => $this->memberRole->id]);

        $project = Project::create(['name' => 'Projekt', 'owner_id' => $userToDelete->id]);
        $task = Task::create(['project_id' => $project->id, 'title' => 'Feladat']);

        $file = UploadedFile::fake()->create('doksi.pdf', 500);
        $filePath = Storage::disk('local')->putFile('attachments', $file);

        Attachment::create([
            'task_id' => $task->id,
            'uploaded_by_id' => $userToDelete->id,
            'file_name' => 'doksi.pdf',
            'file_path' => $filePath,
            'mime_type' => 'application/pdf',
            'file_size' => 500,
        ]);

        Storage::disk('local')->assertExists($filePath);

        
        $response = $this->actingAs($admin)->deleteJson("/api/v1/admin/users/{$userToDelete->id}");

        $response->assertStatus(200);

        
        $this->assertDatabaseMissing('users', ['id' => $userToDelete->id]);
        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);

        
        Storage::disk('local')->assertMissing($filePath);
    }
}
