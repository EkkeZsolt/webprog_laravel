<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Gate;

class AttachmentController extends Controller
{
    
    public function store(Request $request, Task $task)
    {
        
        Gate::authorize('view', $task);

        $request->validate([
            'file' => 'required|file|max:10240|mimes:pdf,docx,doc,xls,xlsx,png,jpg,jpeg,zip,txt', 
        ]);

        $file = $request->file('file');

        
        $path = Storage::disk('local')->putFile('attachments', $file);

        if (!$path) {
            return response()->json([
                'success' => false,
                'message' => 'Fájlmentési hiba történt a szerveren.',
            ], 500);
        }

        
        $attachment = Attachment::create([
            'task_id' => $task->id,
            'uploaded_by_id' => $request->user()->id,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'mime_type' => $file->getClientMimeType() ?? $file->getMimeType(),
            'file_size' => $file->getSize(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Fájl sikeresen feltöltve!',
            'attachment' => $attachment->load('uploadedBy')
        ], 201);
    }

    
    public function download(Attachment $attachment)
    {
        
        Gate::authorize('view', $attachment);

        
        if (!Storage::disk('local')->exists($attachment->file_path)) {
            return response()->json([
                'success' => false,
                'message' => 'A kért fájl nem található a tárhelyen.',
            ], 404);
        }

        
        return Storage::disk('local')->download($attachment->file_path, $attachment->file_name);
    }

    
    public function destroy(Attachment $attachment)
    {
        Gate::authorize('delete', $attachment);

        
        if (Storage::disk('local')->exists($attachment->file_path)) {
            Storage::disk('local')->delete($attachment->file_path);
        }

        
        $attachment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Csatolt fájl sikeresen törölve!',
        ]);
    }
}
