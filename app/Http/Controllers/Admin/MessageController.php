<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\AuthorizesModuleActions;
use App\Http\Controllers\Concerns\ManagesTrash;
use App\Http\Controllers\Controller;
use App\Http\Requests\SendMessageReplyRequest;
use App\Mail\ContactMessageReplyMail;
use App\Models\Message;
use App\Services\LeadAnalytics;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class MessageController extends Controller implements HasMiddleware
{
    use AuthorizesModuleActions;
    use ManagesTrash {
        trash as private trashIndex;
        bulkDestroy as private trashBulkDestroy;
        restore as private trashRestore;
        forceDelete as private trashForceDelete;
    }

    protected static string $trashModel = Message::class;

    protected static string $trashModule = 'Messages';

    protected static string $trashNoun = 'message';

    protected static string $trashView = 'admin.messages.trash';

    protected static string $trashCollection = 'messages';

    /**
     * Gate each action behind its "message.{ability}" permission. Mirrors the
     * sidebar's @can('message.view') so a restricted role that cannot see the
     * Messages menu also cannot reach its endpoints directly. The non-REST
     * actions map to the module's extra abilities; reply in particular has no
     * in-method policy call, so this middleware is its only authorization gate.
     * Super-admin-only actions (destroy/trash/restore/forceDelete) keep their
     * stricter MessagePolicy checks on top of the can:message.delete gate.
     */
    public static function middleware(): array
    {
        return static::moduleMiddleware('message', [
            'view' => ['analytics'],
            'reply' => ['reply'],
            'archive' => ['archive', 'unarchive'],
            'spam' => ['markSpam', 'markUnread'],
        ]);
    }

    // INDEX
    public function index(Request $request)
    {
        $messages = Message::query()
            ->search($request->search)
            ->status($request->status)
            ->latest()
            ->paginate(self::PAGINATION)
            ->withQueryString();

        // Per-status counters for the filter tabs.
        $counts = Message::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts['all'] = (int) $counts->sum();

        return view('admin.messages.index', compact('messages', 'counts'));
    }

    // LEAD ANALYTICS (mini-CRM dashboard)
    public function analytics(LeadAnalytics $analytics)
    {
        $data = $analytics->summary();

        return view('admin.messages.analytics', compact('data'));
    }

    // SHOW (auto mark as read)
    public function show(Message $message)
    {
        // Auto-transition unread → read on open.
        if ($message->isUnread()) {
            $message->update(['status' => Message::STATUS_READ]);
            activity_log('Messages', 'Message Viewed: #'.$message->id.' from '.$message->email);
        }

        $message->load('replies.admin');

        return view('admin.messages.show', compact('message'));
    }

    // REPLY
    public function reply(SendMessageReplyRequest $request, Message $message)
    {
        $validated = $request->validated();

        try {

            DB::transaction(function () use ($message, $validated) {

                $now = now();

                $message->replies()->create([
                    'admin_id' => auth('admin')->id(),
                    'subject' => $validated['subject'],
                    'reply_message' => $validated['reply_message'],
                    'sent_at' => $now,
                ]);

                $message->update([
                    'status' => Message::STATUS_REPLIED,
                    'replied_at' => $now,
                ]);
            });

            // Send the reply through Brevo SMTP (queued).
            Mail::to($message)->send(new ContactMessageReplyMail(
                $message,
                $validated['subject'],
                $validated['reply_message'],
            ));

            activity_log('Messages', 'Message Replied: #'.$message->id.' to '.$message->email);

            return back()->with('success', 'Reply sent successfully.');

        } catch (\Throwable $e) {

            report($e);

            return back()->with('error', friendly_error($e));
        }
    }

    // ARCHIVE / UNARCHIVE
    public function archive(Message $message)
    {
        $message->update([
            'status' => Message::STATUS_ARCHIVED,
            'archived_at' => now(),
        ]);

        activity_log('Messages', 'Message Archived: #'.$message->id);

        return back()->with('success', 'Message archived.');
    }

    public function unarchive(Message $message)
    {
        $message->update([
            'status' => Message::STATUS_READ,
            'archived_at' => null,
        ]);

        activity_log('Messages', 'Message Unarchived: #'.$message->id);

        return back()->with('success', 'Message moved back to inbox.');
    }

    // SPAM / RESTORE FROM SPAM
    public function markSpam(Message $message)
    {
        $message->update(['status' => Message::STATUS_SPAM]);

        activity_log('Messages', 'Marked as Spam: #'.$message->id);

        return back()->with('success', 'Message marked as spam.');
    }

    public function markUnread(Message $message)
    {
        $message->update(['status' => Message::STATUS_UNREAD]);

        activity_log('Messages', 'Message restored to inbox (unread): #'.$message->id);

        return back()->with('success', 'Message restored to inbox.');
    }

    // DESTROY (soft delete → trash) — Super Admin only
    public function destroy(Message $message)
    {
        $this->authorize('delete', Message::class);

        // Redirect to the inbox, NOT back(): this action is triggered from the
        // message detail page, and back() would return to that same detail URL —
        // which now 404s because the message is soft-deleted and the show route's
        // implicit binding excludes trashed records.
        return $this->moveToTrash($message)
            ->setTargetUrl(route('admin.messages.index'));
    }

    /*
     * The trash and everything reachable from it stay Super-Admin-only
     * (MessagePolicy) on top of the can:message.view / can:message.delete
     * middleware — the plumbing itself lives in ManagesTrash.
     */
    public function trash()
    {
        $this->authorize('viewTrash', Message::class);

        return $this->trashIndex();
    }

    public function bulkDestroy(): RedirectResponse
    {
        $this->authorize('delete', Message::class);

        return $this->trashBulkDestroy();
    }

    public function restore(int $id): RedirectResponse
    {
        $this->authorize('restore', Message::class);

        return $this->trashRestore($id);
    }

    public function forceDelete(int $id): RedirectResponse
    {
        $this->authorize('forceDelete', Message::class);

        return $this->trashForceDelete($id);
    }

    /** Messages are identified by id + sender in the audit log, not by name. */
    protected function trashLabel(Model $record): string
    {
        return '#'.$record->getKey().' from '.$record->email;
    }
}
