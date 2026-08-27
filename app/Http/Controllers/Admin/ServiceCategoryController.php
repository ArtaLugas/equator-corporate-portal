<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\AuthorizesModuleActions;
use App\Http\Controllers\Concerns\GeneratesUniqueSlug;
use App\Http\Controllers\Concerns\ManagesTrash;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ServiceCategoryRequest;
use App\Models\ServiceCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\Storage;

class ServiceCategoryController extends Controller implements HasMiddleware
{
    use AuthorizesModuleActions;
    use GeneratesUniqueSlug;
    use ManagesTrash {
        forceDelete as private trashForceDelete;
    }

    protected static string $trashModel = ServiceCategory::class;

    protected static string $trashModule = 'Service Category';

    protected static string $trashNoun = 'service category';

    protected static string $trashView = 'admin.service-categories.trash';

    protected static string $trashCollection = 'categories';

    public static function middleware(): array
    {
        return static::moduleMiddleware('service-category');
    }

    protected static function trashCountNoun(): string
    {
        return 'category';
    }

    /** The trash list shows how many services each category still holds. */
    protected function trashQuery(): Builder
    {
        return ServiceCategory::onlyTrashed()->withCount('services')->latest('deleted_at');
    }

    protected function trashedFiles(Model $record): array
    {
        return [$record->image];
    }

    // INDEX
    public function index(Request $request)
    {
        $query = ServiceCategory::query()
            ->withCount('services');

        // Search
        if ($request->filled('search')) {

            $search = trim($request->search);

            $query->searchTranslatable($search, ['name'], ['slug']);
        }

        // Status Filter
        if ($request->filled('status')) {

            $query->where(
                'status',
                $request->status
            );
        }

        // Sorting
        $name = 'name_'.config('locales.default');

        match ($request->sort) {
            'oldest' => $query->oldest(),
            'name_asc' => $query->orderBy($name),
            'name_desc' => $query->orderByDesc($name),
            'display_order' => $query->orderBy('display_order'),
            default => $query->latest(),
        };

        // Pagination
        $categories = $query
            ->paginate(self::PAGINATION)
            ->withQueryString();

        return view(
            'admin.service-categories.index',
            compact('categories')
        );
    }

    // CREATE
    public function create()
    {
        return view('admin.service-categories.create');
    }

    // STORE
    public function store(ServiceCategoryRequest $request)
    {
        $validated = $request->validated();

        // Default Value
        $validated['display_order'] ??= 1;

        // Generate Slug (from the default-locale name)
        $defaultName = $validated['name_'.config('locales.default')];

        $validated['slug'] = $this->generateUniqueSlug(
            ServiceCategory::class,
            $defaultName
        );

        $imagePath = null;

        try {

            // Upload Image
            if ($request->hasFile('image')) {

                $imagePath = $this->uploadImage(

                    $request->file('image'),

                    'service-categories',

                    $defaultName
                );

                $validated['image'] = $imagePath;
            }

            // Create Category
            $category = ServiceCategory::create($validated);

            // Activity Log
            activity_log(

                'Service Category',

                'Created service category: '.$category->name
            );

            return redirect()
                ->route('admin.service-categories.index')
                ->with(
                    'success',
                    'Service category created successfully.'
                );

        } catch (\Throwable $e) {

            // Cleanup Uploaded Image
            if ($imagePath) {

                Storage::disk('public')
                    ->delete($imagePath);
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
    public function show(ServiceCategory $serviceCategory)
    {
        $serviceCategory->loadCount('services');

        return view(
            'admin.service-categories.show',
            [
                'category' => $serviceCategory,
            ]
        );
    }

    // EDIT
    public function edit(ServiceCategory $serviceCategory)
    {
        return view(
            'admin.service-categories.edit',
            [
                'category' => $serviceCategory,
            ]
        );
    }

    // UPDATE
    public function update(
        ServiceCategoryRequest $request,
        ServiceCategory $serviceCategory
    ) {

        $validated = $request->validated();

        // Default Value
        $validated['display_order'] ??= 1;

        // Preserve Slug (regenerate only when the default-locale name changes)
        $defaultLocale = config('locales.default');

        $defaultName = $validated['name_'.$defaultLocale];

        // Regenerate the slug only when enabled (config) AND the default-locale
        // name actually changed — keeps it efficient and lets permalinks be
        // frozen after go-live by flipping cms.auto_regenerate_slug to false.
        if (
            config('cms.auto_regenerate_slug', true)
            && $serviceCategory->{'name_'.$defaultLocale} !== $defaultName
        ) {

            $validated['slug'] = $this->generateUniqueSlug(

                ServiceCategory::class,

                $defaultName,

                $serviceCategory->id
            );
        }

        $oldImage = $serviceCategory->image;

        $newImage = null;

        try {

            // Upload New Image
            if ($request->hasFile('image')) {

                $newImage = $this->uploadImage(

                    $request->file('image'),

                    'service-categories',

                    $defaultName
                );

                $validated['image'] = $newImage;
            }

            // Remove Image
            if (! $request->hasFile('image') && $request->boolean('remove_image')) {

                $validated['image'] = null;
            }

            // Update Category
            $serviceCategory->update($validated);

            // Delete Old Image
            if ($newImage && $oldImage) {

                Storage::disk('public')
                    ->delete($oldImage);
            }

            // Remove Existing Image
            if (
                $request->boolean('remove_image')
                && $oldImage
            ) {

                Storage::disk('public')
                    ->delete($oldImage);
            }

            // Activity Log
            activity_log(

                'Service Category',

                'Updated service category: '.$serviceCategory->name
            );

            return redirect()
                ->to(guarded_list_url($request->input('return_url'), route('admin.service-categories.index')))
                ->with(
                    'success',
                    'Service category updated successfully.'
                );

        } catch (\Throwable $e) {

            // Cleanup Uploaded Image
            if ($newImage) {

                Storage::disk('public')
                    ->delete($newImage);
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

    // DESTROY (trash, bulk trash + restore live in ManagesTrash)
    public function destroy(ServiceCategory $serviceCategory)
    {
        // A category that still holds services (trashed ones included) is never
        // removed — the services would be orphaned.
        if ($serviceCategory->services()->withTrashed()->exists()) {
            return back()->with('error', __('flash.in_use'));
        }

        return $this->moveToTrash($serviceCategory);
    }

    // FORCE DELETE — same "still in use" guard, before the permanent delete.
    public function forceDelete(int $id): RedirectResponse
    {
        $category = ServiceCategory::onlyTrashed()->findOrFail($id);

        if ($category->services()->withTrashed()->exists()) {
            return back()->with('error', __('flash.in_use'));
        }

        return $this->trashForceDelete($id);
    }
}
