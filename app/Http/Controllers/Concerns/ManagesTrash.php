<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

/**
 * The soft-delete plumbing every content module shares: trash listing, move to
 * trash (single + bulk), restore, and permanent delete with its file cleanup.
 *
 * A controller opts in by declaring what differs — nothing else:
 *
 *     use ManagesTrash;
 *
 *     protected static string $trashModel = Partner::class;
 *     protected static string $trashModule = 'Partner';        // activity-log module
 *     protected static string $trashNoun = 'partner';          // "Moved partner to trash: …"
 *     protected static string $trashView = 'admin.partners.trash';
 *     protected static string $trashCollection = 'partners';   // view variable
 *
 * Optional: $trashCountNoun when the bulk message uses a different word
 * ("3 member(s)" for team members), plus the trashQuery() / trashedFiles()
 * hooks for eager loading and stored files.
 *
 * destroy() stays in the controller because implicit route-model binding matches
 * on the parameter NAME ({partner} → $partner), which a shared signature cannot
 * satisfy; it delegates here in one line via moveToTrash().
 */
trait ManagesTrash
{
    // ---- Hooks -----------------------------------------------------------

    /** Word used in the "{n} x(s)" bulk messages. Override when it differs. */
    protected static function trashCountNoun(): string
    {
        return static::$trashNoun;
    }

    /** The trashed listing. Override to eager-load, count or filter. */
    protected function trashQuery(): Builder
    {
        return static::$trashModel::onlyTrashed()->latest('deleted_at');
    }

    /** Stored file paths to remove once a record is deleted for good. */
    protected function trashedFiles(Model $record): array
    {
        return [];
    }

    /** How a record is named in the activity log. */
    protected function trashLabel(Model $record): string
    {
        return (string) ($record->name ?? $record->title ?? '#'.$record->getKey());
    }

    // ---- Actions ---------------------------------------------------------

    public function trash()
    {
        return view(static::$trashView, [
            static::$trashCollection => $this->trashQuery()->paginate(self::PAGINATION),
        ]);
    }

    /** Called by each controller's destroy() with its route-bound record. */
    protected function moveToTrash(Model $record): RedirectResponse
    {
        try {
            $label = $this->trashLabel($record);

            $record->delete();

            activity_log(static::$trashModule, 'Moved '.static::$trashNoun.' to trash: '.$label);

            return back()->with('success', $this->trashSubject().' moved to trash.');
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', friendly_error($e));
        }
    }

    public function bulkDestroy(): RedirectResponse
    {
        $ids = array_map('intval', (array) request()->input('ids', []));

        if (empty($ids)) {
            return back()->with('error', __('flash.none_selected'));
        }

        $count = static::$trashModel::whereIn('id', $ids)->get()->each->delete()->count();

        $noun = static::trashCountNoun();

        activity_log(static::$trashModule, "Bulk moved {$count} {$noun}(s) to trash.");

        return back()->with('success', "{$count} {$noun}(s) moved to trash.");
    }

    public function restore(int $id): RedirectResponse
    {
        try {
            $record = static::$trashModel::onlyTrashed()->findOrFail($id);

            $record->restore();

            activity_log(static::$trashModule, 'Restored '.static::$trashNoun.': '.$this->trashLabel($record));

            return back()->with('success', $this->trashSubject().' restored successfully.');
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', friendly_error($e));
        }
    }

    public function forceDelete(int $id): RedirectResponse
    {
        try {
            $record = static::$trashModel::onlyTrashed()->findOrFail($id);

            // Read the label + files BEFORE the row (and its cascaded children)
            // are gone; the model instance survives the delete, the rows do not.
            $label = $this->trashLabel($record);
            $files = $this->trashedFiles($record);

            $record->forceDelete();

            Storage::disk('public')->delete(array_filter($files));

            activity_log(static::$trashModule, 'Permanently deleted '.static::$trashNoun.': '.$label);

            return back()->with('success', $this->trashSubject().' permanently deleted.');
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', friendly_error($e));
        }
    }

    /** "partner" → "Partner", for the start of a flash message. */
    private function trashSubject(): string
    {
        return ucfirst(static::$trashNoun);
    }
}
