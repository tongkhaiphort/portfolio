<?php

namespace App\Http\Controllers\Api\Todo;

use App\Http\Controllers\Api\Todo\Concerns\InteractsWithTodoResources;
use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Services\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class TaskAttachmentController extends Controller
{
    use InteractsWithTodoResources;

    /**
     * Allowed safe document, archive, and image extensions/MIME formats.
     */
    private const ALLOWED_MIMES = 'pdf,doc,docx,xls,xlsx,ppt,pptx,txt,md,csv,json,rtf,odt,ods,zip,rar,7z,png,jpg,jpeg,webp,gif';

    public function __construct(private readonly TaskService $tasks) {}

    public function index(Request $request, string $taskId): JsonResponse
    {
        $task = $this->findOwned(Task::class, $request, $taskId);

        return response()->json($task->attachments()->get(), 200);
    }

    public function store(Request $request, string $taskId): JsonResponse
    {
        $task = $this->findOwned(Task::class, $request, $taskId);

        $request->validate([
            'file' => ['required_without:files', 'file', 'max:10240', 'mimes:'.self::ALLOWED_MIMES],
            'files' => ['required_without:file', 'array', 'max:10'],
            'files.*' => ['file', 'max:10240', 'mimes:'.self::ALLOWED_MIMES],
        ]);

        $uploaded = [];
        if ($request->hasFile('file')) {
            $uploaded[] = $this->tasks->storeAttachmentFromUploadedFile(
                $task,
                $request->file('file'),
                (int) $request->user()->id
            );
        }

        foreach ((array) $request->file('files', []) as $file) {
            if ($file) {
                $uploaded[] = $this->tasks->storeAttachmentFromUploadedFile(
                    $task,
                    $file,
                    (int) $request->user()->id
                );
            }
        }

        return response()->json([
            'message' => count($uploaded) === 1
                ? 'Document attached successfully'
                : count($uploaded).' documents attached successfully',
            'data' => $uploaded,
        ], 201);
    }

    public function download(Request $request, string $id): Response
    {
        $attachment = TaskAttachment::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        if (! Storage::disk($attachment->disk)->exists($attachment->path)) {
            return response()->json([
                'message' => 'Stored attachment file could not be found.',
            ], 404);
        }

        $headers = [
            'Content-Type' => $attachment->mime_type ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($request->boolean('inline')) {
            $disposition = 'inline; filename="'.addcslashes($attachment->original_name, '"\\').'"';
            $headers['Content-Disposition'] = $disposition;

            return response(Storage::disk($attachment->disk)->get($attachment->path), 200, $headers);
        }

        return Storage::disk($attachment->disk)->download(
            $attachment->path,
            $attachment->original_name,
            $headers
        );
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $attachment = TaskAttachment::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        $this->tasks->deleteAttachment($attachment);

        return response()->json([
            'message' => 'Attachment deleted successfully',
        ], 200);
    }
}
