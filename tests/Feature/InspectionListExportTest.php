<?php

namespace Tests\Feature;

use App\Enums\InspectionStatus;
use App\Enums\PhotoType;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Models\Inspection;
use App\Models\InspectionCategory;
use App\Models\Project;
use App\Models\User;
use App\Services\ActiveProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class InspectionListExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_period_filter_limits_inspections_to_recent_records(): void
    {
        $project = $this->project('PERIOD1');
        $inspector = $this->member($project, 'NRPPERIOD1', ProjectRole::Inspector);
        $recent = $this->inspection($project, $inspector, 'SIR/RECENT/PERIOD1', 1);
        $this->inspection($project, $inspector, 'SIR/MONTH/PERIOD1', 40);
        $this->inspection($project, $inspector, 'SIR/OLD/PERIOD1', 100);
        $session = [ActiveProjectService::SESSION_KEY => $project->id];

        $this->actingAs($inspector)
            ->withSession($session)
            ->get(route('findings.index', ['period' => '7d']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.period', '7d')
                ->where('inspections.total', 1)
                ->where('inspections.data.0.id', $recent->id));

        $this->actingAs($inspector)
            ->withSession($session)
            ->get(route('findings.index', ['period' => '30d']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.period', '30d')
                ->where('inspections.total', 1));

        $this->actingAs($inspector)
            ->withSession($session)
            ->get(route('findings.index', ['period' => '90d']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.period', '90d')
                ->where('inspections.total', 2));

        $this->actingAs($inspector)
            ->withSession($session)
            ->get(route('findings.index', ['period' => 'all']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.period', 'all')
                ->where('inspections.total', 3));
    }

    public function test_export_downloads_xlsx_matching_active_period_filter(): void
    {
        Storage::fake('local');

        $project = $this->project('EXPORT1');
        $inspector = $this->member($project, 'NRPEXPORT1', ProjectRole::Inspector);
        $recent = $this->inspection($project, $inspector, 'SIR/RECENT/EXPORT1', 1);
        $this->inspection($project, $inspector, 'SIR/OLD/EXPORT1', 100);
        $recent->photos()->create([
            'type' => PhotoType::Finding,
            'disk' => 'local',
            'path' => UploadedFile::fake()->image('temuan.jpg')->store('inspections/test', 'local'),
            'original_name' => 'temuan.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 123,
            'sort_order' => 1,
            'uploaded_by' => $inspector->id,
        ]);

        $response = $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('findings.export', ['period' => '7d']));

        $response->assertOk();
        $this->assertStringContainsString('spreadsheetml', $response->headers->get('content-type') ?? '');
        $this->assertStringContainsString('.xlsx', $response->headers->get('content-disposition') ?? '');

        $file = $response->baseResponse->getFile();
        $this->assertNotFalse($file);

        $worksheet = IOFactory::load($file->getPathname())->getActiveSheet();
        $rows = $worksheet->toArray();

        $this->assertSame('SITE INSPECTION REPORT', $rows[1][0]);
        $this->assertSame([
            'No. Dokumen',
            'Tanggal Inspeksi',
            'Kategori',
            'Inspector',
            'Nama Pekerjaan',
            'Area Pekerjaan',
            'Temuan',
            'Foto',
            'Tindak Lanjut',
            'Status',
        ], $rows[3]);
        $this->assertCount(5, $rows);
        $this->assertSame($recent->document_number, $rows[4][0]);
        $this->assertSame($this->indonesianDate($recent->inspected_at), $rows[4][1]);
        $this->assertSame('Struktur', $rows[4][2]);
        $this->assertSame($inspector->name, $rows[4][3]);
        $this->assertSame('Open', $rows[4][9]);
        $this->assertSame('thin', $worksheet->getStyle('A4')->getBorders()->getLeft()->getBorderStyle());
        $this->assertSame('thin', $worksheet->getStyle('J5')->getBorders()->getRight()->getBorderStyle());

        $drawingCoordinates = collect($worksheet->getDrawingCollection())
            ->map(fn ($drawing) => $drawing->getCoordinates())
            ->all();
        $this->assertContains('A1', $drawingCoordinates);
        $this->assertContains('H5', $drawingCoordinates);
    }

    private function indonesianDate(mixed $date): string
    {
        $months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $carbon = Carbon::parse($date);

        return $carbon->day.' '.$months[$carbon->month - 1].' '.$carbon->year;
    }

    private function project(string $code): Project
    {
        return Project::create([
            'code' => $code,
            'name' => 'Proyek '.$code,
            'status' => ProjectStatus::Active,
            'number_format' => 'SIR/{seq}/{code}/{year}',
            'memo_number_format' => 'MEMO/{seq}/{code}/{year}',
        ]);
    }

    private function member(Project $project, string $nrp, ProjectRole $role): User
    {
        $user = User::factory()->create(['nrp' => $nrp]);
        $project->users()->attach($user, [
            'role' => $role->value,
            'position_title' => 'Posisi '.$role->value,
        ]);

        return $user;
    }

    private function inspection(Project $project, User $creator, string $number, int $daysAgo): Inspection
    {
        $category = InspectionCategory::firstOrCreate([
            'project_id' => $project->id,
            'name' => 'Struktur',
        ]);

        $inspection = Inspection::create([
            'project_id' => $project->id,
            'document_number' => $number,
            'category_id' => $category->id,
            'group_id' => $project->inspectionGroups()->where('name', 'Umum')->firstOrFail()->id,
            'created_by' => $creator->id,
            'inspector_name' => $creator->name,
            'inspected_at' => now()->subDays($daysAgo),
            'work_area' => 'Area A',
            'description' => '<p>Temuan</p>',
            'follow_up' => 'Perbaiki',
            'status' => InspectionStatus::Open->value,
        ]);

        $inspection->forceFill([
            'created_at' => now()->subDays($daysAgo),
            'updated_at' => now()->subDays($daysAgo),
        ])->saveQuietly();

        return $inspection->refresh();
    }
}
