<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\AuthorizesModuleActions;
use App\Http\Controllers\Concerns\GeneratesUniqueSlug;
use App\Http\Controllers\Concerns\ManagesTrash;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ServiceRequest;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\Storage;

class ServiceController extends Controller implements HasMiddleware
{
    use AuthorizesModuleActions;
    use GeneratesUniqueSlug;
    use ManagesTrash;

    protected static string $trashModel = Service::class;

    protected static string $trashModule = 'Service';

    protected static string $trashNoun = 'service';

    protected static string $trashView = 'admin.services.trash';

    protected static string $trashCollection = 'services';

    public static function middleware(): array
    {
        return static::moduleMiddleware('service');
    }

    /** The trash list shows each service's category, trashed ones included. */
    protected function trashQuery(): Builder
    {
        return Service::onlyTrashed()
            ->with(['category' => fn ($q) => $q->withTrashed()])
            ->latest('deleted_at');
    }

    protected function trashedFiles(Model $record): array
    {
        return [$record->image];
    }

    // INDEX
    public function index(Request $request)
    {
        $query = Service::query()

            ->with([
                'category' => fn ($q) => $q->withTrashed(),
            ]);

        // Search
        if ($request->filled('search')) {

            $search = trim($request->search);

            // searchTranslatable() nests its own OR group, so the category
            // constraint never leaks out of whereHas' EXISTS.
            $query->where(fn ($q) => $q
                ->searchTranslatable($search, ['name'], ['slug', 'status'])
                ->orWhereHas('category', fn ($c) => $c->searchTranslatable($search, ['name'])));
        }

        // Status Filter
        if ($request->filled('status')) {

            $query->where(
                'status',
                $request->status
            );
        }

        // Category Filter
        if ($request->filled('category')) {

            $query->where(
                'category_id',
                $request->category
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
        $name = 'name_'.config('locales.default');

        match ($request->sort) {
            'oldest' => $query->oldest(),
            'name_asc' => $query->orderBy($name),
            'name_desc' => $query->orderByDesc($name),
            default => $query->latest(),
        };

        // Pagination
        $services = $query
            ->paginate(self::PAGINATION)
            ->withQueryString();

        // Categories
        $categories = ServiceCategory::query()
            ->where('status', 'active')
            ->orderBy('name_'.config('locales.default'))
            ->get();

        return view(
            'admin.services.index',
            compact(
                'services',
                'categories'
            )
        );
    }

    // CREATE
    public function create()
    {
        $categories = ServiceCategory::query()

            ->where('status', 'active')

            ->orderBy('name_'.config('locales.default'))

            ->get();

        return view(
            'admin.services.create',
            compact('categories')
        );
    }

    // STORE
    public function store(ServiceRequest $request)
    {
        $validated = $request->validated();

        // Boolean Normalize
        $validated['is_featured'] =
            $request->boolean('is_featured');

        // Generate Slug (from the default-locale name)
        $defaultName = $validated['name_'.config('locales.default')];

        $validated['slug'] = $this->generateUniqueSlug(
            Service::class,
            $defaultName
        );

        $imagePath = null;

        try {

            // Upload Image
            if ($request->hasFile('image')) {

                $imagePath = $this->uploadImage(

                    $request->file('image'),

                    'services',

                    $defaultName
                );

                $validated['image'] = $imagePath;
            }

            // Create Service
            $service = Service::create($validated);

            // Activity Log
            activity_log(

                'Service',

                'Created service: '.$service->name
            );

            return redirect()
                ->route('admin.services.index')
                ->with(
                    'success',
                    'Service created successfully.'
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
    public function show(Service $service)
    {
        $service->load([
            'category' => fn ($q) => $q->withTrashed(),
        ]);

        return view(
            'admin.services.show',
            compact('service')
        );
    }

    // EDIT
    public function edit(Service $service)
    {
        $categories = ServiceCategory::query()

            ->where('status', 'active')

            ->orderBy('name_'.config('locales.default'))

            ->get();

        return view(
            'admin.services.edit',
            compact(
                'service',
                'categories'
            )
        );
    }

    // UPDATE
    public function update(
        ServiceRequest $request,
        Service $service
    ) {

        $validated = $request->validated();

        // Boolean Normalize
        $validated['is_featured'] =
            $request->boolean('is_featured');

        // Preserve Slug (regenerate only when the default-locale name changes)
        $defaultLocale = config('locales.default');

        $defaultName = $validated['name_'.$defaultLocale];

        // Regenerate the slug only when enabled (config) AND the default-locale
        // name actually changed — keeps it efficient and lets permalinks be
        // frozen after go-live by flipping cms.auto_regenerate_slug to false.
        if (
            config('cms.auto_regenerate_slug', true)
            && $service->{'name_'.$defaultLocale} !== $defaultName
        ) {

            $validated['slug'] = $this->generateUniqueSlug(

                Service::class,

                $defaultName,

                $service->id
            );
        }

        $oldImage = $service->image;

        $newImage = null;

        try {

            // Upload New Image
            if ($request->hasFile('image')) {

                $newImage = $this->uploadImage(

                    $request->file('image'),

                    'services',

                    $defaultName
                );

                $validated['image'] = $newImage;
            }

            // Remove Existing Image
            if (! $request->hasFile('image') && $request->boolean('remove_image')) {

                $validated['image'] = null;
            }

            // Update Service
            $service->update($validated);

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

                'Service',

                'Updated service: '.$service->name
            );

            return redirect()
                ->to(guarded_list_url($request->input('return_url'), route('admin.services.index')))
                ->with(
                    'success',
                    'Service updated successfully.'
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

    // DESTROY (trash, bulk trash, restore + permanent delete live in ManagesTrash)
    public function destroy(Service $service)
    {
        return $this->moveToTrash($service);
    }
}
