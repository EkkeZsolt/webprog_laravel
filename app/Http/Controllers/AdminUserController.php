<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminUserController extends Controller
{
    
    public function index()
    {
        $users = User::with('role')->get();

        return response()->json([
            'success' => true,
            'users' => $users
        ]);
    }

    
    public function updateRole(Request $request, User $user)
    {
        $validated = $request->validate([
            'role_id' => 'required|integer|exists:roles,id',
        ]);

        
        if ($user->id === $request->user()->id && $validated['role_id'] != $user->role_id) {
            return response()->json([
                'success' => false,
                'message' => 'Biztonsági okokból saját magad szerepkörét nem módosíthatod.',
            ], 422);
        }

        $user->update([
            'role_id' => $validated['role_id']
        ]);

        $updatedRole = Role::find($validated['role_id']);

        return response()->json([
            'success' => true,
            'message' => "A(z) {$user->name} felhasználó új szerepköre sikeresen beállítva: {$updatedRole->name}.",
            'user' => $user->load('role')
        ]);
    }

    
    public function destroy(Request $request, User $user)
    {
        
        if ($user->id === $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Biztonsági okokból saját magad nem törölheted.',
            ], 422);
        }

        
        foreach ($user->attachments as $attachment) {
            if (Storage::disk('local')->exists($attachment->file_path)) {
                Storage::disk('local')->delete($attachment->file_path);
            }
        }

        
        foreach ($user->ownedProjects as $project) {
            foreach ($project->tasks as $task) {
                foreach ($task->attachments as $attachment) {
                    if (Storage::disk('local')->exists($attachment->file_path)) {
                        Storage::disk('local')->delete($attachment->file_path);
                    }
                }
            }
        }

        
        $user->delete();

        return response()->json([
            'success' => true,
            'message' => "A(z) {$user->name} felhasználó és minden hozzá kapcsolódó projekt, feladat, fájl sikeresen törölve lett."
        ]);
    }
}
