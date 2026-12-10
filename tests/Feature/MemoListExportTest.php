<?php

namespace Tests\Feature;

use App\Actions\CreateMemoAction;
use App\Enums\DocumentType;
use App\Enums\InspectionStatus;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Models\ApprovalSetting;
use App\Models\Inspection;
use App\Models\InspectionCategory;
use App\Models\Memo;
use App\Models\MemoAspect;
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

class MemoListExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_period_filter_limits_published_memos_to_recent_records(): void
    {
        $project = $this->project('MEMOPER1');
        $inspector = $this->member($project, 'NRPMEMPER1', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $inspector, 'SIR/001/MEMOPER1/2026');
        $recent = $this->memo($inspector, $inspection);
        $this->backdate($this->memo($inspector, $inspection), 40);
        $this->backdate($this->memo($inspector, $inspection), 100);
        $session = [ActiveProjectService::SESSION_KEY => $project->id];

        $this->actingAs($inspector)
            ->withSession($session)
            ->get(route('memos.index', ['period' => '7d']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.period', '7d')
                ->where('memos.total', 1)
                ->where('memos.data.0.id', $recent->id));

        $this->actingAs($inspector)
            ->withSession($session)
            ->get(route('memos.index', ['period' => '90d']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.period', '90d')
                ->where('memos.total', 2));

        $this->actingAs($inspector)
            ->withSession($session)
            ->get(route('memos.index', ['period' => 'all']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('memos.total', 3));
    }

    public function test_export_downloads_formatted_memo_xlsx_matching_active_period_filter(): void
    {
        Storage::fake('local');

        $project = $this->project('MEMOEXP1');
        $inspector = $this->member($project, 'NRPMEMEXP1', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $inspector, 'SIR/001/MEMOEXP1/2026');
        $recent = $this->memo($inspector, $inspection, [
            'photos' => [UploadedFile::fake()->image('bukti.jpg')],
        ]);
        $this->backdate($this->memo($inspector, $inspection), 100);

        $response = $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('memos.export', ['period' => '7d']));

        $response->assertOk();
        $this->assertStringContainsString('spreadsheetml', $response->headers->get('content-type') ?? '');
        $this->assertStringContainsString('.xlsx', $response->headers->get('content-disposition') ?? '');

        $file = $response->baseResponse->getFile();
        $this->assertNotFalse($file);

        $worksheet = IOFactory::load($file->getPathname())->getActiveSheet();
        $rows = $worksheet->toArray();

        $this->assertSame('MEMO', $rows[1][0]);
        $this->assertStringContainsString('MEMOEXP1', (string) $rows[2][0]);
        $this->assertSame([
            'No. Dokumen',
            'Tanggal Terbit',
            'Aspek',
            'Dikeluarkan Oleh',
            'Kepada',
            'Nama Pekerjaan',
            'Area Pekerjaan',
            'Isi Memo',
            'Instruksi',
            'Foto',
            'Status',
            'Tanggal Diterima',
            'Tanggal Ditutup',
        ], $rows[3]);
        $this->assertCount(5, $rows);
        $this->assertSame($recent->document_number, $rows[4][0]);
        $this->assertSame($this->indonesianDate($recent->issued_at), $rows[4][1]);
        $this->assertSame('Mutu', $rows[4][2]);
        $this->assertSame('Open', $rows[4][10]);

        $this->assertSame('thin', $worksheet->getStyle('A4')->getBorders()->getLeft()->getBorderStyle());
        $this->assertSame('thin', $worksheet->getStyle('M5')->getBorders()->getRight()->getBorderStyle());

        $drawingCoordinates = collect($worksheet->getDrawingCollection())
            ->map(fn ($drawing) => $drawing->getCoordinates())
            ->all();
        $this->assertContains('A1', $drawingCoordinates);
        $this->assertContains('J5', $drawingCoordinates);
    }

    private function project(string $code): Project
    {
        $project = Project::create([
            'code' => $code,
            'name' => 'Proyek '.$code,
            'status' => ProjectStatus::Active,
            'number_format' => 'SIR/{seq}/{code}/{year}',
            'memo_number_format' => 'MEMO/{seq}/{code}/{year}',
        ]);

        MemoAspect::create(['project_id' => $project->id, 'name' => 'Mutu']);

        ApprovalSetting::where('project_id', $project->id)
            ->where('document_type', DocumentType::Memo)
            ->update(['is_required' => false]);

        return $project;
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

    private function inspection(Project $project, User $creator, string $number): Inspection
    {
        $category = InspectionCategory::firstOrCreate([
            'project_id' => $project->id,
            'name' => 'Struktur',
        ]);

        return Inspection::create([
            'project_id' => $project->id,
            'document_number' => $number,
            'category_id' => $category->id,
            'group_id' => $project->inspectionGroups()->where('name', 'Umum')->firstOrFail()->id,
            'created_by' => $creator->id,
            'inspector_name' => $creator->name,
            'inspected_at' => now(),
            'work_area' => 'Area A',
            'description' => 'Temuan',
            'follow_up' => 'Perbaiki',
            'status' => InspectionStatus::Open->value,
        ]);
    }

    /** @param array<string, mixed> $overrides */
    private function memo(User $creator, Inspection $inspection, array $overrides = []): Memo
    {
        return app(CreateMemoAction::class)->execute($creator, $inspection, array_merge([
            'aspect_id' => MemoAspect::query()->where('project_id', $inspection->project_id)->firstOrFail()->id,
            'addressee' => 'PT Kontraktor',
            'work_name' => 'Pekerjaan Struktur',
            'work_area' => 'Area A',
            'body' => 'Isi memo',
            'instruction' => 'Instruksi',
            'cc' => [],
            'deadline_days' => 3,
            'issued_at' => now()->toDateString(),
        ], $overrides));
    }

    private function backdate(Memo $memo, int $daysAgo): void
    {
        $memo->forceFill([
            'created_at' => now()->subDays($daysAgo),
            'updated_at' => now()->subDays($daysAgo),
        ])->saveQuietly();
    }

    private function indonesianDate(mixed $date): string
    {
        $months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $carbon = Carbon::parse($date);

        return $carbon->day.' '.$months[$carbon->month - 1].' '.$carbon->year;
    }
}
