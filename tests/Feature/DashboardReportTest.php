<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_generate_report_page_loads(): void
    {
        $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin')
            ->get(route('admin.dashboard.report'))
            ->assertOk()
            ->assertSee('Dashboard Report');
    }

    public function test_csv_export_downloads_with_summary_and_visitor_rows(): void
    {
        $response = $this->actingAs(Admin::factory()->create(), 'admin')
            ->get(route('admin.dashboard.export'));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);     // Excel-friendly BOM
        $this->assertStringContainsString('Total Services', $csv); // summary block
        $this->assertStringContainsString('Unique Visitors', $csv); // visitor table header
    }

    public function test_dashboard_shows_recent_activity_only_to_super_admin(): void
    {
        // Regular admin: restricted message.
        $this->actingAs(Admin::factory()->create(), 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('restricted to super admins');

        // Super admin: sees the View all link to activity logs.
        $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('View all');
    }
}
