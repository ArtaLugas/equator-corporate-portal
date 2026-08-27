<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\AuthorizesModuleActions;
use App\Http\Controllers\Concerns\GeneratesUniqueSlug;
use App\Http\Controllers\Concerns\ManagesTrash;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProjectRequest;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\DB;

class ProjectController extends Controller implements HasMiddleware
{
    use AuthorizesModuleActions;
    use GeneratesUniqueSlug;
    use ManagesTrash;

    protected static string $trashModel = Project::class;

    protected static string $trashModule = 'Project';

    protected static string $trashNoun = 'project';

    protected static string $trashView = 'admin.projects.trash';

    protected static string $trashCollection = 'projects';

    public static function middleware(): array
    {
        return static::moduleMiddleware('project');
    }

    /** Featured image + every gallery image (gallery rows cascade on delete). */
    protected function trashedFiles(Model $record): array
    {
        return [$record->featured_image, ...$record->images->pluck('image')->all()];
    }

    // INDEX
    public function index(Request $request)
    {
        $query = Project::query()
            ->with(['services' => fn ($q) => $q->withTrashed()])
            ->withCount('images');

        // Search
        if ($request->filled('search')) {

            $search = trim($request->search);

            $query->searchTranslatable(
                $search,
                ['name'],
                ['slug', 'status', 'client_name', 'location']
            );
        }

        // Status Filter
        if ($request->filled('status')) {

            $query->where(
                'status',
                $request->status
            );
        }

        // Service Filter
        if ($request->filled('service')) {

            $query->whereHas(
                'services',
                fn ($q) => $q->where('services.id', $request->service)
            );
        }

        // Country Filter
        if ($request->filled('country')) {

            $query->where(
                'country',
                $request->country
            );
        }

        // Featured Filter
        if ($request->filled('featured')) {

            $query->where(
                'is_featured',
                $request->featured
            );
        }

        // Sorting
        // Date sorts use the project's start date (matching the public site), with
        // created_at as the tiebreaker for rows sharing a date / null. "Newest" is
        // the default; featured pinning is a public-only concern.
        $name = 'name_'.config('locales.default');

        match ($request->sort) {
            'oldest' => $query->oldest('start_date')->oldest(),
            'name_asc' => $query->orderBy($name),
            'name_desc' => $query->orderByDesc($name),
            default => $query->latest('start_date')->latest(),
        };

        // Pagination
        $projects = $query
            ->paginate(self::PAGINATION)
            ->withQueryString();

        // Country Options (for filter dropdown)
        $countries = Project::query()
            ->whereNotNull('country')
            ->distinct()
            ->orderBy('country')
            ->pluck('country');

        $services = Service::orderBy('name')->get();

        return view(
            'admin.projects.index',
            compact(
                'projects',
                'countries',
                'services'
            )
        );
    }

    // CREATE
    public function create()
    {
        $services = Service::orderBy('name')->get();

        return view('admin.projects.create', compact('services'));
    }

    // STORE
    public function store(ProjectRequest $request)
    {
        $validated = $request->validated();

        // Boolean Normalize
        $validated['is_featured'] = $request->boolean('is_featured');

        // Generate Slug (from the default-locale name)
        $defaultName = $validated['name_'.config('locales.default')];

        $validated['slug'] = $this->generateUniqueSlug(Project::class, $defaultName);

        $featuredImage = null;

        $galleryPaths = [];

        try {

            DB::beginTransaction();

            // Upload Featured Image
            if ($request->hasFile('featured_image')) {

                $featuredImage = $this->uploadImage(
                    $request->file('featured_image'),
                    'projects',
                    $defaultName
                );

                $validated['featured_image'] = $featuredImage;
            }

            // Create Project
            $project = Project::create($validated);

            // Sinkronkan service many-to-many.
            $project->services()->sync($validated['service_ids']);

            // Upload Gallery Images
            $galleryPaths = $this->storeGalleryImages(
                $project,
                $request->file('gallery_images', [])
            );

            // Activity Log
            activity_log(
                'Project',
                'Created project: '.$project->name
            );

            DB::commit();

            return redirect()
                ->route('admin.projects.index')
                ->with('success', 'Project created successfully.');

        } catch (\Throwable $e) {

            DB::rollBack();

            // Cleanup Uploaded Files
            $this->deleteFiles(array_merge(
                $featuredImage ? [$featuredImage] : [],
                $galleryPaths
            ));

            report($e);

            return back()
                ->withInput()
                ->with('error', friendly_error($e));
        }
    }

    // SHOW
    public function show(Project $project)
    {
        $project->load([
            'services' => fn ($q) => $q->withTrashed(),
            'images' => fn ($q) => $q->orderBy('display_order'),
        ]);

        return view(
            'admin.projects.show',
            compact('project')
        );
    }

    // EDIT
    public function edit(Project $project)
    {
        $project->load([
            'services',
            'images' => fn ($q) => $q->orderBy('display_order'),
        ]);

        $services = Service::orderBy('name')->get();

        return view(
            'admin.projects.edit',
            compact('project', 'services')
        );
    }

    // UPDATE
    public function update(ProjectRequest $request, Project $project)
    {
        $validated = $request->validated();

        // Boolean Normalize
        $validated['is_featured'] = $request->boolean('is_featured');

        // Preserve Slug (regenerate only when enabled AND name_en changed)
        $defaultLocale = config('locales.default');

        $defaultName = $validated['name_'.$defaultLocale];

        if (
            config('cms.auto_regenerate_slug', true)
            && $project->{'name_'.$defaultLocale} !== $defaultName
        ) {

            $validated['slug'] = $this->generateUniqueSlug(
                Project::class,
                $defaultName,
                $project->id
            );
        }

        $oldFeatured = $project->featured_image;

        $newFeatured = null;

        $galleryPaths = [];

        try {

            DB::beginTransaction();

            // Upload New Featured Image
            if ($request->hasFile('featured_image')) {

                $newFeatured = $this->uploadImage(
                    $request->file('featured_image'),
                    'projects',
                    $defaultName
                );

                $validated['featured_image'] = $newFeatured;
            }

            // Remove Existing Featured Image
            if (! $request->hasFile('featured_image') && $request->boolean('remove_image')) {
                $validated['featured_image'] = null;
            }

            // Update Project
            $project->update($validated);

            // Sinkronkan service many-to-many.
            $project->services()->sync($validated['service_ids']);

            // Sync Existing Gallery (caption / order / delete)
            $removedGallery = $this->syncExistingGallery($project, $request);

            // Upload New Gallery Images
            $galleryPaths = $this->storeGalleryImages(
                $project,
                $request->file('gallery_images', [])
            );

            DB::commit();

            // Cleanup Replaced / Removed Featured Image
            if ($oldFeatured && ($newFeatured || $request->boolean('remove_image'))) {
                $this->deleteFiles([$oldFeatured]);
            }

            // Cleanup Deleted Gallery Files
            $this->deleteFiles($removedGallery);

            // Activity Log
            activity_log(
                'Project',
                'Updated project: '.$project->name
            );

            // Return to the exact list page the admin came from (preserves the
            // pagination page + filters); guarded so it can't be an open redirect.
            return redirect()
                ->to(guarded_list_url($request->input('return_url'), route('admin.projects.index')))
                ->with('success', 'Project updated successfully.');

        } catch (\Throwable $e) {

            DB::rollBack();

            // Cleanup Uploaded Files
            $this->deleteFiles(array_merge(
                $newFeatured ? [$newFeatured] : [],
                $galleryPaths
            ));

            report($e);

            return back()
                ->withInput()
                ->with('error', friendly_error($e));
        }
    }

    // DESTROY (trash, bulk trash, restore + permanent delete live in ManagesTrash)
    public function destroy(Project $project)
    {
        return $this->moveToTrash($project);
    }

    // Helper: Store Gallery Images
    private function storeGalleryImages(Project $project, array $files): array
    {
        $files = array_filter($files);

        if (empty($files)) {
            return [];
        }

        $paths = [];

        $order = (int) $project->images()->max('display_order');

        foreach ($files as $file) {

            $path = $this->uploadImage($file, 'projects/gallery', $project->name);

            $paths[] = $path;

            $project->images()->create([
                'image' => $path,
                'display_order' => ++$order,
                'created_at' => now(),
            ]);
        }

        return $paths;
    }

    // Helper: Sync Existing Gallery (caption / order / delete)
    private function syncExistingGallery(Project $project, Request $request): array
    {
        $removedPaths = [];

        $deleteIds = array_map('intval', (array) $request->input('delete_images', []));

        $meta = (array) $request->input('images', []);

        foreach ($project->images()->get() as $image) {

            // Delete flagged images
            if (in_array($image->id, $deleteIds, true)) {

                if ($image->image) {
                    $removedPaths[] = $image->image;
                }

                $image->delete();

                continue;
            }

            // Update caption / display order
            if (isset($meta[$image->id])) {

                $image->update([
                    'caption' => $meta[$image->id]['caption'] ?? null,
                    'display_order' => (int) ($meta[$image->id]['display_order'] ?? $image->display_order),
                ]);
            }
        }

        return $removedPaths;
    }
}
