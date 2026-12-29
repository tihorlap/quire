<?php

namespace App\Http\Controllers;

use App\Http\Requests\DocumentRequest;
use App\Models\Document;
use App\Models\User;
use App\Support\EditorContent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DocumentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $documents = Document::visibleTo($request->user())
            // The list never needs the full text.
            ->select(['id', 'owner_id', 'title', 'excerpt', 'version', 'updated_by', 'created_at', 'updated_at'])
            ->with(['owner', 'editor', 'shares.user'])
            ->latest('updated_at')
            ->latest('id')
            ->get();

        return response()->json(['data' => $documents->map(fn (Document $document) => $this->present($document, $request->user()))]);
    }

    /** Creates a blank document, or one with imported content. */
    public function store(DocumentRequest $request): JsonResponse
    {
        $content = $request->validated('content', EditorContent::EMPTY);

        $document = Document::create([
            'owner_id' => $request->user()->id,
            'updated_by' => $request->user()->id,
            'title' => $request->validated('title', 'Untitled document'),
            'content' => $content,
            'excerpt' => EditorContent::excerpt($content),
        ]);

        return $this->respond($document, $request->user(), 201);
    }

    public function show(Request $request, Document $document): JsonResponse
    {
        Gate::authorize('view', $document);

        return $this->respond($document, $request->user());
    }

    /** Saves the title, the content, or both. Content is refused if someone saved a newer version first. */
    public function update(DocumentRequest $request, Document $document): JsonResponse
    {
        Gate::authorize('update', $document);
        $data = $request->safe()->only(['title', 'content']);
        $changes = [...$data, 'updated_by' => $request->user()->id, 'updated_at' => now()];
        $query = Document::whereKey($document->id);

        if (isset($data['content'])) {
            $version = $request->integer('version');
            $changes += ['excerpt' => EditorContent::excerpt($data['content']), 'version' => $version + 1];
            // Check and save in one statement, so two saves at the same moment cannot both win.
            $query->where('version', $version);
        }

        // MySQL also reports 0 rows when a rename changes nothing, so only a content save can conflict.
        if ($query->toBase()->update($changes) === 0 && isset($data['content'])) {
            return response()->json([
                'message' => 'Someone else saved a newer version of this document.',
                'latest' => $this->present($document->refresh(), $request->user()),
            ], 409);
        }

        return $this->respond($document->refresh(), $request->user());
    }

    public function destroy(Document $document): JsonResponse
    {
        Gate::authorize('manage', $document);
        $document->delete();

        return response()->json(['message' => 'Document deleted.']);
    }

    private function respond(Document $document, User $user, int $status = 200): JsonResponse
    {
        return response()->json(['data' => [...$this->present($document, $user), 'content' => $document->content]], $status);
    }

    /** @return array<string, mixed> */
    private function present(Document $document, User $user): array
    {
        $role = $document->roleFor($user);

        return [
            'id' => $document->id,
            'title' => $document->title,
            'excerpt' => $document->excerpt,
            'version' => $document->version,
            'role' => $role,
            'owner' => $document->owner->only(['id', 'name', 'email']),
            'updated_by' => $document->editor?->only(['id', 'name']),
            'updated_at' => $document->updated_at,
            // Only the owner sees who else has access.
            'shares' => $role === 'owner' ? $document->shares->map(ShareController::present(...))->values() : [],
        ];
    }
}
