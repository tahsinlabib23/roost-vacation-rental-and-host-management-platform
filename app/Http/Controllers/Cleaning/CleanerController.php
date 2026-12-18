<?php

namespace App\Http\Controllers\Cleaning;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCleanerRequest;
use App\Http\Requests\UpdateCleanerRequest;
use App\Models\Cleaner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CleanerController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Cleaner::class);

        return view('cleaning.crew.index', [
            'cleaners' => $request->user()->cleaners()
                ->withCount(['cleaningTasks as open_tasks_count' => fn ($query) => $query->open()])
                ->orderByDesc('is_active')->orderBy('name')->get(),
        ]);
    }

    public function store(StoreCleanerRequest $request): RedirectResponse
    {
        $cleaner = $request->user()->cleaners()->create($request->validated());

        return $this->backToCrew("{$cleaner->name} joined your crew.");
    }

    public function edit(Cleaner $cleaner): View
    {
        Gate::authorize('update', $cleaner);

        return view('cleaning.crew.edit', ['cleaner' => $cleaner]);
    }

    public function update(UpdateCleanerRequest $request, Cleaner $cleaner): RedirectResponse
    {
        $cleaner->update($request->validated());

        return $this->backToCrew("{$cleaner->name} has been updated.");
    }

    public function destroy(Cleaner $cleaner): RedirectResponse
    {
        Gate::authorize('delete', $cleaner);
        $cleaner->delete();

        return $this->backToCrew("{$cleaner->name} was removed from your crew.");
    }

    private function backToCrew(string $status): RedirectResponse
    {
        return redirect()->route('host.cleaners.index')->with('status', $status);
    }
}
