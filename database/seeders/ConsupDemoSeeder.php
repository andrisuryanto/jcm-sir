<?php

namespace Database\Seeders;

use App\Enums\DocumentType;
use App\Enums\LeadershipRole;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Enums\SystemRole;
use App\Models\ApprovalSetting;
use App\Models\InspectionCategory;
use App\Models\InspectionGroup;
use App\Models\MemoAspect;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ConsupDemoSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $systemAdmin = User::query()->firstOrCreate(
            ['nrp' => 'NRPSYS001'],
            [
                'name' => 'Admin Sistem',
                'email' => 'admin@consup.test',
                'password' => Hash::make('password'),
                'system_role' => SystemRole::Admin,
                'position_title' => 'Administrator',
                'job_title_level' => 2,
                'is_active' => true,
                'must_change_password' => false,
                'last_login_at' => now(),
                'email_verified_at' => now(),
            ],
        );

        $project = Project::query()->firstOrCreate(
            ['code' => 'AZUR'],
            [
                'name' => 'Azur Residences Bali',
                'status' => ProjectStatus::Active,
                'number_format' => 'SIR/{seq}/{month_roman}/{year}',
                'memo_number_format' => 'MEMO/{seq}/{code}/{month_roman}/{year}',
                'settings' => ['report_title' => 'Laporan Supervisi AZUR'],
                'activated_at' => now(),
                'created_by' => $systemAdmin->id,
            ],
        );

        ApprovalSetting::query()->firstOrCreate(
            [
                'project_id' => $project->id,
                'document_type' => DocumentType::Memo,
            ],
            [
                'is_required' => true,
                'approver_role' => ProjectRole::ProjectHead,
            ],
        );

        $umumGroup = InspectionGroup::query()->firstOrCreate(
            [
                'project_id' => $project->id,
                'name' => 'Umum',
            ],
            [
                'description' => 'Kelompok default untuk seluruh personel proyek.',
                'is_default' => true,
                'is_active' => true,
            ],
        );

        foreach (['Struktur', 'Arsitektur', 'MEP', 'HSE'] as $index => $name) {
            InspectionCategory::query()->firstOrCreate(
                ['project_id' => $project->id, 'name' => $name],
                ['sort_order' => $index + 1, 'is_active' => true],
            );
        }

        foreach (['Mutu', 'Waktu', 'Biaya', 'Keselamatan'] as $index => $name) {
            MemoAspect::query()->firstOrCreate(
                ['project_id' => $project->id, 'name' => $name],
                ['sort_order' => $index + 1, 'is_active' => true],
            );
        }

        $personnel = [
            [
                'nrp' => 'NRPAZUR001',
                'name' => 'Admin Proyek Azur',
                'email' => 'pa.azur@consup.test',
                'position' => 'Admin Proyek',
                'level' => 3,
                'role' => ProjectRole::ProjectAdmin,
                'login' => now()->subDay(),
            ],
            [
                'nrp' => 'NRPHEAD01',
                'name' => 'Kepala Proyek Azur',
                'email' => 'head.azur@consup.test',
                'position' => 'Kepala Proyek',
                'level' => 3,
                'role' => ProjectRole::ProjectHead,
                'leadership_role' => LeadershipRole::ProjectHead,
                'login' => now()->subHours(12),
            ],
            [
                'nrp' => 'NRPCOORD01',
                'name' => 'Koordinator Supervisi',
                'email' => 'koordinator@consup.test',
                'position' => 'Koordinator Tim Supervisi',
                'level' => 3,
                'role' => ProjectRole::Coordinator,
                'login' => now()->subHours(6),
            ],
            [
                'nrp' => 'NRPINS001',
                'name' => 'Inspector Satu',
                'email' => 'inspector1@consup.test',
                'position' => 'Inspector',
                'level' => 4,
                'role' => ProjectRole::Inspector,
                'login' => now()->subHours(3),
            ],
            [
                'nrp' => 'NRPINS002',
                'name' => 'Inspector Dua',
                'email' => 'inspector2@consup.test',
                'position' => 'Inspector',
                'level' => 4,
                'role' => ProjectRole::Inspector,
                'login' => null,
            ],
        ];

        foreach ($personnel as $person) {
            $user = User::query()->firstOrCreate(
                ['nrp' => $person['nrp']],
                [
                    'name' => $person['name'],
                    'email' => $person['email'],
                    'password' => Hash::make('password'),
                    'system_role' => SystemRole::User,
                    'position_title' => $person['position'],
                    'job_title_level' => $person['level'],
                    'leadership_role' => $person['leadership_role'] ?? null,
                    'is_active' => true,
                    'must_change_password' => false,
                    'last_login_at' => $person['login'],
                    'created_by' => $systemAdmin->id,
                    'email_verified_at' => now(),
                ],
            );

            $project->users()->syncWithoutDetaching([
                $user->id => [
                    'role' => $person['role']->value,
                    'position_title' => $person['position'],
                    'added_by' => $systemAdmin->id,
                ],
            ]);

            $umumGroup->users()->syncWithoutDetaching([$user->id]);
        }
    }
}
