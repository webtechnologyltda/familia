<?php

use App\Support\Permissions\PermissionCatalog;
use App\Support\Reports\FamilyReportType;
use Database\Seeders\PermissionSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            PermissionCatalog::register();

            foreach ([
                'view_any_campista' => ['widget_family_registration_summary', 'widget_family_checkins'],
                'update_campista' => ['invite_waitlisted_family', 'refund_family_registration'],
                'update_lancamento' => ['allocate_family_payment'],
                'export_campista' => ['page_family_reports'],
                ...collect(FamilyReportType::cases())->mapWithKeys(
                    fn (FamilyReportType $report) => [$report->permission() => ['page_family_reports']],
                )->all(),
            ] as $previous => $abilities) {
                $permission = Permission::where('guard_name', 'web')->where('name', $previous)->first();
                $permission?->roles()->each(fn ($role) => $role->givePermissionTo($abilities));
                $permission?->users()->each(fn ($user) => $user->givePermissionTo($abilities));
            }

            (new PermissionSeeder)->run();
        });
    }

    public function down(): void
    {
        // Preserve assigned profiles and permissions configured after deployment.
    }
};
