<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\AuthorizesModuleActions;
use App\Http\Controllers\Concerns\ManagesTrash;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\NewsRequest;
use App\Models\News;
use App\Models\NewsCategory;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class NewsController extends Controller implements HasMiddleware
{
    use AuthorizesModuleActions;
    use ManagesTrash;

    protected static string $trashModel = News::class;

    protected static string $trashModule = 'News';

    protected static string $trashNoun = 'news';

    protected static string $trashView = 'admin.news.trash';

    protected static string $trashCollection = 'news';

    public static function middleware(): array
    {
        return static::moduleMiddleware('news');
    }

    protected static function trashCountNoun(): string
    {
        return 'article';
    }

    protected function trashQuery(): Builder
    {
        return News::onlyTrashed()->with('category')->latest('deleted_at');
    }

    /** news_tag rows are removed by the DB (cascadeOnDelete); the image is not. */
    protected function trashedFiles(Model $record): array
    {
        return [$record->image];
    }

    // INDEX
    public function index(Request $request)
    {
        $query = News::query()
            ->with(['category', 'tags']);

        // Search
        if ($request->filled('search')) {

            $search = trim($request->search);

            $query->where(fn ($q) => $q
                ->searchTranslatable($search, ['title'], ['slug', 'status'])
                ->orWhereHas('category', fn ($c) => $c->searchTranslatable($search, ['name'])));
        }

        // Filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }

        if ($request->filled('featured')) {
            $query->where('is_featured', $request->featured);
        }

        if ($request->filled('tag')) {
            $query->whereHas('tags', fn ($q) => $q->where('tags.id', $request->tag));
        }

        // Sorting
        $title = 'title_'.config('locales.default');

        match ($request->sort) {
            'oldest' => $query->oldest(),
            'title_asc' => $query->orderBy($title),
            'title_desc' => $query->orderByDesc($title),
            'most_viewed' => $query->orderByDesc('views_count'),
            'published' => $query->orderByDesc('published_at'),
            default => $query->latest(),
        };

        $news = $query
            ->paginate(self::PAGINATION)
            ->withQueryString();

        $categories = NewsCategory::orderBy('name_'.config('locales.default'))->get();

        $tags = Tag::orderBy('name')->get();

        return view(
            'admin.news.index',
            compact('news', 'categories', 'tags')
        );
    }

    // CREATE
    public function create()
    {
        $categories = NewsCategory::orderBy('name_'.config('locales.default'))->get();

        return view('admin.news.create', compact('categories'));
    }

    // STORE
    public function store(NewsRequest $request)
    {
        $validated = $request->validated();

        $validated['is_featured'] = $request->boolean('is_featured');

        $defaultTitle = $validated['title_'.config('locales.default')];

        $validated['slug'] = $this->generateUniqueSlug($defaultTitle);

        $validated['published_at'] = $this->resolvePublishedAt($validated);

        $imagePath = null;

        try {

            DB::beginTransaction();

            if ($request->hasFile('image')) {

                $imagePath = $this->uploadImage(
                    $request->file('image'),
                    'news',
                    $defaultTitle
                );

                $validated['image'] = $imagePath;
            }

            $news = News::create($validated);

            $this->syncTags($news, $request->input('tags', []));

            activity_log('News', 'Created news: '.$news->title);

            DB::commit();

            return redirect()
                ->route('admin.news.index')
                ->with('success', 'News created successfully.');

        } catch (\Throwable $e) {

            DB::rollBack();

            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }

            report($e);

            return back()
                ->withInput()
                ->with('error', friendly_error($e));
        }
    }

    // SHOW
    public function show(News $news)
    {
        $news->load(['category', 'tags']);

        return view('admin.news.show', compact('news'));
    }

    // EDIT
    public function edit(News $news)
    {
        $news->load('tags');

        $categories = NewsCategory::orderBy('name_'.config('locales.default'))->get();

        return view('admin.news.edit', compact('news', 'categories'));
    }

    // UPDATE
    public function update(NewsRequest $request, News $news)
    {
        $validated = $request->validated();

        $validated['is_featured'] = $request->boolean('is_featured');

        $defaultLocale = config('locales.default');

        $defaultTitle = $validated['title_'.$defaultLocale];

        // Regenerate the slug only when enabled (config) AND the default-locale
        // title actually changed.
        if (
            config('cms.auto_regenerate_slug', true)
            && $news->{'title_'.$defaultLocale} !== $defaultTitle
        ) {
            $validated['slug'] = $this->generateUniqueSlug($defaultTitle, $news->id);
        }

        $validated['published_at'] = $this->resolvePublishedAt($validated, $news);

        $oldImage = $news->image;

        $newImage = null;

        try {

            DB::beginTransaction();

            if ($request->hasFile('image')) {

                $newImage = $this->uploadImage(
                    $request->file('image'),
                    'news',
                    $defaultTitle
                );

                $validated['image'] = $newImage;
            }

            if (! $request->hasFile('image') && $request->boolean('remove_image')) {
                $validated['image'] = null;
            }

            $news->update($validated);

            $this->syncTags($news, $request->input('tags', []));

            DB::commit();

            if ($oldImage && ($newImage || $request->boolean('remove_image'))) {
                Storage::disk('public')->delete($oldImage);
            }

            activity_log('News', 'Updated news: '.$news->title);

            return redirect()
                ->to(guarded_list_url($request->input('return_url'), route('admin.news.index')))
                ->with('success', 'News updated successfully.');

        } catch (\Throwable $e) {

            DB::rollBack();

            if ($newImage) {
                Storage::disk('public')->delete($newImage);
            }

            report($e);

            return back()
                ->withInput()
                ->with('error', friendly_error($e));
        }
    }

    // DESTROY (trash, bulk trash, restore + permanent delete live in ManagesTrash)
    public function destroy(News $news)
    {
        return $this->moveToTrash($news);
    }

    // Helper: Sync Tags (find or create by slug)
    private function syncTags(News $news, array $tagNames): void
    {
        $ids = [];

        foreach ($tagNames as $name) {

            $name = trim((string) $name);

            if ($name === '') {
                continue;
            }

            $slug = Str::slug($name);

            if ($slug === '') {
                continue;
            }

            $tag = Tag::firstOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'created_at' => now()]
            );

            $ids[] = $tag->id;
        }

        $news->tags()->sync($ids);
    }

    // Helper: Resolve published_at
    private function resolvePublishedAt(array $validated, ?News $news = null): ?string
    {
        // Explicit value provided.
        if (! empty($validated['published_at'])) {
            return $validated['published_at'];
        }

        // Auto-stamp when publishing without an explicit date.
        if (($validated['status'] ?? null) === 'published') {
            return $news?->published_at?->toDateTimeString() ?? now()->toDateTimeString();
        }

        return null;
    }

    // Helper: Unique Slug
    private function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($title);

        $slug = $baseSlug;

        $count = 1;

        while (
            News::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $baseSlug.'-'.$count++;
        }

        return $slug;
    }
}
