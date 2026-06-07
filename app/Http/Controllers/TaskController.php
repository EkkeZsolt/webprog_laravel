<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TaskController extends Controller
{
    
    public function store(Request $request, Project $project)
    {
        Gate::authorize('createTask', $project);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'assignee_id' => 'nullable|integer|exists:users,id',
            'due_date' => 'nullable|date',
        ]);

        
        if (isset($validated['assignee_id'])) {
            if (!$project->users()->where('user_id', $validated['assignee_id'])->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Csak olyan tagot lehet felelősként megjelölni, aki tagja a projektnek.',
                ], 422);
            }
        }

        $task = Task::create([
            'project_id' => $project->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'assignee_id' => $validated['assignee_id'] ?? null,
            'status' => 'todo',
            'due_date' => $validated['due_date'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Feladat sikeresen létrehozva!',
            'task' => $task->load('assignee')
        ], 201);
    }

    
    public function show(Task $task)
    {
        Gate::authorize('view', $task);

        return response()->json([
            'success' => true,
            'task' => $task->load(['project', 'assignee', 'attachments.uploadedBy'])
        ]);
    }

    
    public function update(Request $request, Task $task)
    {
        Gate::authorize('update', $task);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'assignee_id' => 'nullable|integer|exists:users,id',
            'due_date' => 'nullable|date',
            'status' => 'required|string|in:todo,in_progress,completed',
        ]);

        
        if (isset($validated['assignee_id'])) {
            if (!$task->project->users()->where('user_id', $validated['assignee_id'])->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Csak olyan tagot lehet felelősként megjelölni, aki tagja a projektnek.',
                ], 422);
            }
        }

        $task->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Feladat sikeresen frissítve!',
            'task' => $task->load('assignee')
        ]);
    }

    
    public function updateStatus(Request $request, Task $task)
    {
        Gate::authorize('updateStatus', $task);

        $validated = $request->validate([
            'status' => 'required|string|in:todo,in_progress,completed',
        ]);

        $task->update([
            'status' => $validated['status']
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Feladat státusza sikeresen módosítva!',
            'task' => $task->load('assignee')
        ]);
    }

    
    public function destroy(Task $task)
    {
        Gate::authorize('delete', $task);

        $task->delete();

        return response()->json([
            'success' => true,
            'message' => 'Feladat sikeresen törölve!',
        ]);
    }
}
