<?php

namespace App\Http\Controllers;

use App\Support\DirectiveReview;
use App\Support\DirectiveTaskWriter;
use App\Support\SaveDirective;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use JsonException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class DirectiveController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('directives.index', [
            'directives' => $user->directives()
                ->select(['id', 'title', 'project', 'summary', 'published_at'])
                ->withCount([
                    'tasks' => fn ($query) => $query->inWorkload($user)->active(),
                    'tasks as completed_count' => fn ($query) => $query->inWorkload($user)->active()->where('is_completed', true),
                ])
                ->latest('id')->paginate(20),
        ]);
    }

    public function show(Request $request, string $id): View|RedirectResponse
    {
        $directive = $request->user()->directives()->findOrFail($id);
        if (! $directive->isPublished()) {
            return redirect()->route('directives.review', $directive);
        }

        $directive->load(['tasks' => fn ($query) => $query->inWorkload($request->user())->active()->with('assignedUser')->orderBy('id')]);

        return view('directives.show', [
            'directive' => $directive,
            'stages' => $directive->tasks->groupBy('stage'),
        ]);
    }

    public function create(Request $request): View
    {
        $projects = $request->user()->projects()->orderBy('name')->get();
        $selectedProject = $request->query('project');
        abort_if($selectedProject !== null && ! $projects->contains(fn ($project) => (string) $project->id === $selectedProject), 404);

        return view('directives.import', compact('projects', 'selectedProject'));
    }

    public function store(Request $request, SaveDirective $save): RedirectResponse
    {
        $data = $request->validate([
            'payload' => ['required', 'string', 'max:160000'],
            'project_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $text = trim($data['payload']);
        if (preg_match('/\A```(?:json)?\s*(.*?)\s*```\z/is', $text, $matches)) {
            $text = $matches[1];
        }

        try {
            $payload = json_decode($text, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $payload = null;
        }

        if (! is_array($payload) || array_is_list($payload)) {
            throw ValidationException::withMessages(['payload' => 'Tempel satu objek JSON dari jawaban AI.']);
        }

        $payload['project_id'] = $data['project_id'] ?? null;
        $directive = $save->handle($request->user(), $payload, 'web');

        return redirect()->to($save->result($directive)['url'])->with('status', match (true) {
            $directive->wasRecentlyCreated => 'Draf tersimpan. Tinjau pilihan tugas sebelum menerbitkan.',
            $directive->isPublished() => 'Arahan ini sudah diterbitkan.',
            default => 'Draf arahan ini sudah tersimpan.',
        });
    }

    public function storeFromApi(Request $request, SaveDirective $save): JsonResponse
    {
        abort_unless($request->user()->can('tasks.create'), 403);

        ['directive' => $directive, 'created_count' => $createdCount] = $save->handleFromAssistant($request->user(), $request->json()->all(), 'api');

        $created = $directive->wasRecentlyCreated || $createdCount > 0;

        return response()->json($save->result($directive, $createdCount), $created ? 201 : 200);
    }

    public function review(Request $request, string $id, DirectiveTaskWriter $tasks): View|RedirectResponse
    {
        $directive = $request->user()->directives()->findOrFail($id);
        if ($directive->draft_payload === null) {
            return redirect()->route('directives.show', $directive);
        }

        $editing = $request->boolean('edit');

        return view('directives.review', [
            'directive' => $directive,
            'draft' => $directive->draft_payload,
            'editing' => $editing,
            'operations' => $editing ? [] : $tasks->plan($directive),
        ]);
    }

    public function updateDraft(Request $request, string $id, DirectiveReview $review): RedirectResponse
    {
        $version = $request->validate(['version' => ['required', 'integer', 'min:1']])['version'];
        try {
            $review->update($request->user(), $id, (int) $version, $request->all());
        } catch (ConflictHttpException $conflict) {
            return $this->reviewConflict($request, $id, $conflict);
        }

        return redirect()->route('directives.review', $id)->with('status', 'Perubahan draf tersimpan.');
    }

    public function publish(Request $request, string $id, DirectiveReview $review): RedirectResponse
    {
        $version = $request->validate(['version' => ['required', 'integer', 'min:1']])['version'];
        try {
            $directive = $review->publish($request->user(), $id, (int) $version);
        } catch (ConflictHttpException $conflict) {
            return $this->reviewConflict($request, $id, $conflict);
        }

        return redirect()->route('directives.show', $directive)->with('status', 'Arahan diterbitkan.');
    }

    public function revise(Request $request, string $id, DirectiveReview $review): RedirectResponse
    {
        $directive = $review->revise($request->user(), $id);

        return redirect()->route('directives.review', $directive);
    }

    public function cancelRevision(Request $request, string $id, DirectiveReview $review): RedirectResponse
    {
        $version = $request->validate(['version' => ['required', 'integer', 'min:1']])['version'];
        try {
            $review->cancelRevision($request->user(), $id, (int) $version);
        } catch (ConflictHttpException $conflict) {
            return $this->reviewConflict($request, $id, $conflict);
        }

        return redirect()->route('directives.show', $id)->with('status', 'Draf revisi dibatalkan.');
    }

    private function reviewConflict(Request $request, string $id, ConflictHttpException $conflict): RedirectResponse
    {
        if ($request->expectsJson()) {
            throw $conflict;
        }

        return redirect()->route('directives.review', $id)->withErrors(['version' => $conflict->getMessage()]);
    }
}
