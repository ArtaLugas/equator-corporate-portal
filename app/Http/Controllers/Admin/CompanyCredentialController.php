<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\AuthorizesModuleActions;
use App\Http\Controllers\Concerns\GeneratesUniqueSlug;
use App\Http\Controllers\Concerns\ManagesTrash;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CompanyCredentialRequest;
use App\Models\CompanyCredential;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CompanyCredentialController extends Controller implements HasMiddleware
{
    use AuthorizesModuleActions;
    use GeneratesUniqueSlug;
    use ManagesTrash {
        forceDelete as private trashForceDelete;
    }

    protected static string $trashModel = CompanyCredential::class;

    protected static string $trashModule = 'Company Credential';

    protected static string $trashNoun = 'credential';

    protected static string $trashView = 'admin.company-credentials.trash';

    protected static string $trashCollection = 'credentials';

    /**
     * Gate each resource action behind its "company-credential.{ability}"
     * permission, matching the sidebar's @can('company-credential.view') so a
     * restricted role cannot reach these endpoints directly. Permanent deletion
     * stays super-admin-only via the untouched CompanyCredentialPolicy.
     */
    public static function middleware(): array
    {
        return static::moduleMiddleware('company-credential');
    }

    // INDEX
    public function index(Request $request)
    {
        $query = CompanyCredential::query()
            ->search($request->search)
            ->category($request->category)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('featured'), fn ($q) => $q->where('featured', $request->boolean('featured')));

        $default = config('locales.default');

        match ($request->sort) {
            'oldest' => $query->oldest(),
            'title_asc' => $query->orderBy("title_{$default}"),
            'title_desc' => $query->orderByDesc("title_{$default}"),
            default => $query->ordered(),
        };

        $credentials = $query->withCount('items')->paginate(self::PAGINATION)->withQueryString();

        $categories = array_keys(config('credentials.categories', []));

        return view('admin.company-credentials.index', compact('credentials', 'categories'));
    }

    public function create()
    {
        $categories = array_keys(config('credentials.categories', []));

        return view('admin.company-credentials.create', compact('categories'));
    }

    // STORE
    public function store(CompanyCredentialRequest $request)
    {
        $validated = $request->validated();
        $default = config('locales.default');
        $defaultTitle = $validated["title_{$default}"];

        $validated['featured'] = $request->boolean('featured');
        $validated['slug'] = $this->generateUniqueSlug(CompanyCredential::class, $defaultTitle);

        $imagePath = $attachmentPath = null;

        try {
            DB::beginTransaction();

            if ($request->hasFile('image')) {
                $validated['image'] = $imagePath = $this->uploadImage($request->file('image'), 'credentials', $defaultTitle);
            }

            if ($request->hasFile('attachment')) {
                $validated['attachment'] = $attachmentPath = $this->storeAttachment($request->file('attachment'));
            }

            $credential = CompanyCredential::create($validated);

            $this->syncItems($credential, (array) $request->input('items', []));

            activity_log('Company Credential', 'Created credential: '.$credential->title);

            DB::commit();

            return redirect()->route('admin.company-credentials.index')
                ->with('success', 'Credential created successfully.');
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->deleteFiles([$imagePath, $attachmentPath]);
            report($e);

            return back()->withInput()->with('error', friendly_error($e));
        }
    }

    public function show(CompanyCredential $companyCredential)
    {
        $companyCredential->load('items');

        return view('admin.company-credentials.show', ['credential' => $companyCredential]);
    }

    public function edit(CompanyCredential $companyCredential)
    {
        $companyCredential->load('items');
        $categories = array_keys(config('credentials.categories', []));

        return view('admin.company-credentials.edit', ['credential' => $companyCredential, 'categories' => $categories]);
    }

    // UPDATE
    public function update(CompanyCredentialRequest $request, CompanyCredential $companyCredential)
    {
        $validated = $request->validated();
        $default = config('locales.default');
        $defaultTitle = $validated["title_{$default}"];

        $validated['featured'] = $request->boolean('featured');

        // Regenerate slug only when enabled AND the default-locale title changed.
        if (config('cms.auto_regenerate_slug', true) && $companyCredential->{"title_{$default}"} !== $defaultTitle) {
            $validated['slug'] = $this->generateUniqueSlug(CompanyCredential::class, $defaultTitle, $companyCredential->id);
        }

        $oldImage = $companyCredential->image;
        $oldAttachment = $companyCredential->attachment;
        $newImage = $newAttachment = null;

        try {
            DB::beginTransaction();

            if ($request->hasFile('image')) {
                $validated['image'] = $newImage = $this->uploadImage($request->file('image'), 'credentials', $defaultTitle);
            } elseif ($request->boolean('remove_image')) {
                $validated['image'] = null;
            }

            if ($request->hasFile('attachment')) {
                $validated['attachment'] = $newAttachment = $this->storeAttachment($request->file('attachment'));
            } elseif ($request->boolean('remove_attachment')) {
                $validated['attachment'] = null;
            }

            $companyCredential->update($validated);

            $this->syncItems(
                $companyCredential,
                (array) $request->input('items', []),
                array_map('intval', (array) $request->input('deleted_items', []))
            );

            activity_log('Company Credential', 'Updated credential: '.$companyCredential->title);

            DB::commit();

            // Clean up replaced/removed files after the row is safely committed.
            if ($newImage && $oldImage) {
                $this->deleteFiles([$oldImage]);
            }
            if ($request->boolean('remove_image') && ! $newImage && $oldImage) {
                $this->deleteFiles([$oldImage]);
            }
            if ($newAttachment && $oldAttachment) {
                $this->deleteFiles([$oldAttachment]);
            }
            if ($request->boolean('remove_attachment') && ! $newAttachment && $oldAttachment) {
                $this->deleteFiles([$oldAttachment]);
            }

            return redirect()->to(guarded_list_url($request->input('return_url'), route('admin.company-credentials.index')))
                ->with('success', 'Credential updated successfully.');
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->deleteFiles([$newImage, $newAttachment]);
            report($e);

            return back()->withInput()->with('error', friendly_error($e));
        }
    }

    // DESTROY (trash, bulk trash + restore live in ManagesTrash)
    public function destroy(CompanyCredential $companyCredential)
    {
        return $this->moveToTrash($companyCredential);
    }

    /** Credential items cascade via FK; the stored files do not. */
    protected function trashedFiles(Model $record): array
    {
        return [$record->image, $record->attachment];
    }

    // FORCE DELETE — permanent removal stays super-admin-only.
    public function forceDelete(int $id): RedirectResponse
    {
        $this->authorize('forceDelete', CompanyCredential::class);

        return $this->trashForceDelete($id);
    }

    // Helpers
    private function syncItems(CompanyCredential $credential, array $items, array $deletedIds = []): void
    {
        if ($deletedIds) {
            $credential->items()->whereIn('id', $deletedIds)->delete();
        }

        foreach (array_values($items) as $i => $row) {
            if (blank($row['title_en'] ?? null)) {
                continue; // skip empty repeater rows
            }

            $data = [
                'title_en' => $row['title_en'],
                'title_id' => $row['title_id'] ?? null,
                'description_en' => $row['description_en'] ?? null,
                'description_id' => $row['description_id'] ?? null,
                'display_order' => (int) ($row['display_order'] ?? $i),
            ];

            if (! empty($row['id'])) {
                $credential->items()->whereKey((int) $row['id'])->update($data);
            } else {
                $credential->items()->create($data);
            }
        }
    }

    private function storeAttachment(UploadedFile $file): string
    {
        $filename = time().'-'.Str::random(6).'.'.$file->getClientOriginalExtension();

        return $file->storeAs('credentials/attachments', $filename, 'public');
    }
}
