<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProjectController extends Controller
{
    
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->hasRole('admin')) {
            $projects = Project::with('owner')->get();
        } else {
            $projects = Project::with('owner')
                ->where('owner_id', $user->id)
                ->orWhereHas('users', function ($query) use ($user) {
                    $query->where('user_id', $user->id);
                })
                ->get();
        }

        return response()->json([
            'success' => true,
            'projects' => $projects
        ]);
    }

    
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $project = Project::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'owner_id' => $request->user()->id,
            'status' => 'active',
        ]);

        
        $project->users()->attach($request->user()->id);

        return response()->json([
            'success' => true,
            'message' => 'Projekt sikeresen létrehozva!',
            'project' => $project->load('owner')
        ], 201);
    }

    
    public function show(Project $project)
    {
        Gate::authorize('view', $project);

        return response()->json([
            'success' => true,
            'project' => $project->load(['owner', 'users.role'])
        ]);
    }

    
    public function update(Request $request, Project $project)
    {
        Gate::authorize('update', $project);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|string|in:active,archived',
        ]);

        $project->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Projekt adatai sikeresen frissítve!',
            'project' => $project->load('owner')
        ]);
    }

    
    public function destroy(Project $project)
    {
        Gate::authorize('delete', $project);

        $project->delete();

        return response()->json([
            'success' => true,
            'message' => 'Projekt sikeresen törölve!',
        ]);
    }

    
    public function addMember(Request $request, Project $project)
    {
        Gate::authorize('manageMembers', $project);

        $validated = $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        $userToAdd = User::where('email', $validated['email'])->first();

        
        if ($project->users()->where('user_id', $userToAdd->id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Ez a felhasználó már tagja a projektnek.',
            ], 422);
        }

        
        $project->users()->attach($userToAdd->id);

        return response()->json([
            'success' => true,
            'message' => 'Csapattag sikeresen hozzáadva a projekthez!',
            'user' => [
                'id' => $userToAdd->id,
                'name' => $userToAdd->name,
                'email' => $userToAdd->email,
                'role' => $userToAdd->role->name
            ]
        ]);
    }

    
    public function removeMember(Project $project, User $member)
    {
        Gate::authorize('manageMembers', $project);

        
        if ($project->owner_id === $member->id) {
            return response()->json([
                'success' => false,
                'message' => 'A projekt tulajdonosát nem lehet eltávolítani a projektből.',
            ], 422);
        }

        
        if (!$project->users()->where('user_id', $member->id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Ez a felhasználó nem tagja a projektnek.',
            ], 422);
        }

        
        $project->users()->detach($member->id);

        
        $project->tasks()->where('assignee_id', $member->id)->update(['assignee_id' => null]);

        return response()->json([
            'success' => true,
            'message' => 'Csapattag sikeresen eltávolítva a projektből.',
        ]);
    }

    
    public function tasks(Project $project)
    {
        Gate::authorize('view', $project);

        $tasks = $project->tasks()->with(['assignee', 'attachments'])->get();

        return response()->json([
            'success' => true,
            'tasks' => $tasks
        ]);
    }
}
