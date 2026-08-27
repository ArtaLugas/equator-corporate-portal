<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\AuthorizesModuleActions;
use App\Http\Controllers\Concerns\ManagesTrash;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TeamRequest;
use App\Models\Team;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\Storage;

class TeamController extends Controller implements HasMiddleware
{
    use AuthorizesModuleActions, ManagesTrash;

    protected static string $trashModel = Team::class;

    protected static string $trashModule = 'Team';

    protected static string $trashNoun = 'team member';

    protected static string $trashView = 'admin.teams.trash';

    protected static string $trashCollection = 'teams';

    public static function middleware(): array
    {
        return static::moduleMiddleware('team');
    }

    protected static function trashCountNoun(): string
    {
        return 'member';
    }

    protected function trashedFiles(Model $record): array
    {
        return [$record->photo];
    }

    // INDEX
    public function index(Request $request)
    {
        $query = Team::query();

        // Search
        if ($request->filled('search')) {

            $search = trim($request->search);

            $query->searchTranslatable($search, ['position'], ['name', 'email']);
        }

        // Status Filter
        if ($request->filled('status')) {

            $query->where(
                'status',
                $request->status
            );
        }

        // Sorting
        match ($request->sort) {
            'oldest' => $query->oldest(),
            'name_asc' => $query->orderBy('name'),
            'name_desc' => $query->orderByDesc('name'),
            'display_order' => $query->orderBy('display_order'),
            default => $query->latest(),
        };

        // Pagination
        $teams = $query
            ->paginate(self::PAGINATION)
            ->withQueryString();

        return view(
            'admin.teams.index',
            compact('teams')
        );
    }

    // CREATE
    public function create()
    {
        return view('admin.teams.create');
    }

    // STORE
    public function store(TeamRequest $request)
    {
        $validated = $request->validated();

        // Default Display Order
        $validated['display_order'] ??= 1;

        $photoPath = null;

        try {

            // Upload Photo
            if ($request->hasFile('photo')) {

                $photoPath = $this->uploadImage(

                    $request->file('photo'),

                    'teams',

                    $validated['name']
                );

                $validated['photo'] = $photoPath;
            }

            // Create Team
            $team = Team::create($validated);

            // Activity Log
            activity_log(

                'Team',

                'Created team member: '.$team->name
            );

            return redirect()
                ->route('admin.teams.index')
                ->with(
                    'success',
                    'Team member created successfully.'
                );

        } catch (\Throwable $e) {

            // Cleanup Uploaded Photo
            if ($photoPath) {

                Storage::disk('public')
                    ->delete($photoPath);
            }

            report($e);

            return back()
                ->withInput()
                ->with(
                    'error',
                    friendly_error($e)
                );
        }
    }

    // SHOW
    public function show(Team $team)
    {
        return view(
            'admin.teams.show',
            compact('team')
        );
    }

    // EDIT
    public function edit(Team $team)
    {
        return view(
            'admin.teams.edit',
            compact('team')
        );
    }

    // UPDATE
    public function update(
        TeamRequest $request,
        Team $team
    ) {

        $validated = $request->validated();

        // Default Display Order
        $validated['display_order'] ??= 1;

        $oldPhoto = $team->photo;

        $newPhoto = null;

        try {

            // Upload New Photo
            if ($request->hasFile('photo')) {

                $newPhoto = $this->uploadImage(

                    $request->file('photo'),

                    'teams',

                    $validated['name']
                );

                $validated['photo'] = $newPhoto;
            }

            // Remove Existing Photo
            if (! $request->hasFile('photo') && $request->boolean('remove_image')) {

                $validated['photo'] = null;
            }

            // Update Team
            $team->update($validated);

            // Delete Old Photo (replaced)
            if ($newPhoto && $oldPhoto) {

                Storage::disk('public')
                    ->delete($oldPhoto);
            }

            // Delete Old Photo (removed)
            if (
                $request->boolean('remove_image')
                && $oldPhoto
            ) {

                Storage::disk('public')
                    ->delete($oldPhoto);
            }

            // Activity Log
            activity_log(

                'Team',

                'Updated team member: '.$team->name
            );

            return redirect()
                ->to(guarded_list_url($request->input('return_url'), route('admin.teams.index')))
                ->with(
                    'success',
                    'Team member updated successfully.'
                );

        } catch (\Throwable $e) {

            // Cleanup Uploaded Photo
            if ($newPhoto) {

                Storage::disk('public')
                    ->delete($newPhoto);
            }

            report($e);

            return back()
                ->withInput()
                ->with(
                    'error',
                    friendly_error($e)
                );
        }
    }

    // DESTROY (trash, bulk trash, restore + permanent delete live in ManagesTrash)
    public function destroy(Team $team)
    {
        return $this->moveToTrash($team);
    }
}
