<?php

namespace App\Http\Controllers\Cleaning;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateCleaningTaskRequest;
use App\Models\CleaningTask;
use App\Services\TurnoverService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CleaningScheduleController extends Controller
{
    public function index(Request $request, TurnoverService $service): View
    {
        Gate::authorize('viewAny', CleaningTask::class);

        $host = $request->user();
        $cleaners = $host->cleaners()->orderBy('name')->get();
        $input = $request->validate([
            'status' => ['nullable', Rule::in(['open', 'all', ...CleaningTask::STATUSES])],
            'property' => ['nullable', 'integer', Rule::exists('properties', 'id')->where('host_id', $host->id)],
            'cleaner' => ['nullable', Rule::in(['unassigned', ...$cleaners->modelKeys()])],
            'booking' => ['nullable', 'integer'],
        ]);
        $bookingId = isset($input['booking']) ? (int) $input['booking'] : null;
        $filters = [
            // A link from a reservation shows its cleaning whatever state it is in.
            'status' => $input['status'] ?? ($bookingId ? 'all' : 'open'),
            'property' => isset($input['property']) ? (int) $input['property'] : null,
            'cleaner' => $input['cleaner'] ?? null,
            'booking' => $bookingId,
        ];

        return view('cleaning.index', [
            ...$service->scheduleFor($host, $filters),
            'filters' => $filters,
            'cleaners' => $cleaners,
            'properties' => $host->properties()->orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function update(UpdateCleaningTaskRequest $request, CleaningTask $cleaningTask, TurnoverService $service): RedirectResponse
    {
        $task = $service->updateTask($request->user(), $cleaningTask, $request->validated());

        return back(fallback: route('host.cleaning.index'))->with('status', match ($request->validated('status')) {
            CleaningTask::STATUS_IN_PROGRESS => "Cleaning started at {$task->property->title}.",
            CleaningTask::STATUS_COMPLETED => "{$task->property->title} is clean and ready.",
            default => 'Cleaning updated.',
        });
    }
}
