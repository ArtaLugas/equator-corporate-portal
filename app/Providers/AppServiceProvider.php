<?php

namespace App\Providers;

use App\Mail\Transport\BrevoApiTransport;
use App\Models\AboutContent;
use App\Models\AboutHistory;
use App\Models\AboutSection;
use App\Models\Admin;
use App\Models\CompanyCredential;
use App\Models\CompanyCredentialItem;
use App\Models\CompanyDocument;
use App\Models\CoreValue;
use App\Models\HeroBanner;
use App\Models\KeyMetric;
use App\Models\Partner;
use App\Models\Project;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Team;
use App\Observers\HomeContentCacheObserver;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Models whose changes must invalidate the cached public payloads
     * (homepage and/or About page).
     */
    private const HOME_CONTENT_MODELS = [
        HeroBanner::class,
        KeyMetric::class,
        Service::class,
        ServiceCategory::class,
        Project::class,
        CoreValue::class,
        Partner::class,
        AboutSection::class,
        AboutContent::class,
        AboutHistory::class,
        Team::class,
        CompanyDocument::class,
        CompanyCredential::class,
        CompanyCredentialItem::class,
    ];

    public function boot(): void
    {
        // Paginasi: gunakan tampilan kustom yang elegan & profesional secara global.
        // (defaultSimpleView dibiarkan bawaan Laravel karena view ini memakai $elements/total()).
        Paginator::defaultView('vendor.pagination.equator');

        // i18n: locale lives in the URL prefix ({locale?}). Default it to ''
        // globally so the default locale stays unprefixed AND positional
        // route() calls (e.g. route('news.show', $slug)) keep their argument
        // aligned to {slug} in every context — including the unprefixed
        // sitemap, console commands, and tests. SetLocale overrides it to the
        // active non-default locale per request.
        URL::defaults(['locale' => '']);

        // Register the Brevo HTTP API mail transport (used when BREVO_API_KEY is
        // set — see App\Services\BrevoMailConfigurator). Delivers over HTTPS so
        // it survives shared hosting that blocks outbound SMTP.
        Mail::extend('brevo-api', function (array $config) {
            return new BrevoApiTransport((string) ($config['key'] ?? ''));
        });

        // NOTE: deliberately NO global Gate::before super-admin bypass. AdminPolicy
        // relies on its own before() returning null (not true) for super admins so
        // that delete() can still block self-deletion — a blanket true would short-
        // circuit that guard. Super admins instead hold every permission via the
        // super_admin role (see RolePermissionSeeder), which satisfies the string
        // permission gates without overriding the model policies' protective logic.
        Gate::define('view-activity-logs', fn (Admin $admin) => $admin->isSuperAdmin());

        foreach (self::HOME_CONTENT_MODELS as $model) {
            $model::observe(HomeContentCacheObserver::class);
        }

        // Share notification data with the admin topbar. Wrapped defensively so a
        // missing table / transient DB issue degrades gracefully instead of
        // crashing every admin page.
        View::composer('admin.partials.topbar', function ($view) {
            $unreadCount = 0;
            $items = collect();

            try {
                /** @var Admin|null $admin */
                $admin = auth('admin')->user();

                if ($admin) {
                    $unreadCount = $admin->unreadNotifications()->count();
                    $items = $admin->notifications()->latest()->take(8)->get();
                }
            } catch (\Throwable $e) {
                report($e);
            }

            $view->with([
                'notifUnreadCount' => $unreadCount,
                'notifItems' => $items,
            ]);
        });
    }
}
