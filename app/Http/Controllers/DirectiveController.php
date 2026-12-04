<?php

namespace App\Http\Controllers;

use App\Support\SaveDirective;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use JsonException;

class DirectiveController extends Controller
{
    public function index(Request $request): View
    {
        return view('directives.index', [
            'directives' => $request->user()->directives()
                ->withCount(['tasks', 'tasks as completed_count' => fn ($query) => $query->where('is_completed', true)])
                ->latest('id')->paginate(20),
        ]);
    }

    public function show(Request $request, string $id): View
    {
        $directive = $request->user()->directives()->with('tasks')->findOrFail($id);

        return view('directives.show', [
            'directive' => $directive,
            'stages' => $directive->tasks->groupBy('stage'),
        ]);
    }

    public function create(): View
    {
        return view('directives.import');
    }

    public function store(Request $request, SaveDirective $save): RedirectResponse
    {
        $data = $request->validate(['payload' => ['required', 'string', 'max:160000']]);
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

        $result = $save->handle($request->user(), $payload);

        return redirect()->route('directives.show', $result['id'])->with('status', $result['created_count']
            ? $result['created_count'].' tugas ditambahkan.'
            : 'Arahan ini sudah tersimpan.');
    }

    public function storeFromApi(Request $request, SaveDirective $save): JsonResponse
    {
        abort_unless($request->user()->can('tasks.create'), 403);

        $result = $save->handle($request->user(), $request->json()->all());

        return response()->json($result, $result['created_count'] ? 201 : 200);
    }
}
