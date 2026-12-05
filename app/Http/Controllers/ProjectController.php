<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $owner = $request->user();
        $projects = $owner->projects()
            ->withCount(['tasks as open_tasks_count' => fn (Builder $query) => $query
                ->inWorkload($owner)->active()->where('is_completed', false)])
            ->orderBy('name')
            ->paginate(24);

        return view('projects.index', compact('projects'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100']]);
        $project = $request->user()->projects()->firstOrCreate($data);

        return redirect()->route('tasks.index', ['project' => $project->id]);
    }

    public function update(Request $request, string $project): RedirectResponse
    {
        $owner = $request->user();
        $entry = $owner->projects()->findOrFail($project);
        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('projects', 'name')->where('user_id', $owner->id)->ignore($entry),
            ],
        ]);
        $entry->update($data);

        return redirect()->route('tasks.index', ['project' => $entry->id])->with('status', 'Nama proyek diperbarui.');
    }
}
