<?php

namespace Database\Seeders;

use App\Enums\InspectionStatus;
use App\Models\Inspection;
use App\Models\InspectionCategory;
use App\Models\InspectionGroup;
use App\Models\InspectionStatusLog;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkArea;
use App\Models\WorkPackage;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class FindingDemoSeeder extends Seeder
{
    public function run(): void
    {
        $project = Project::where('code', 'AZUR')->firstOrFail();
        $umumGroup = InspectionGroup::firstOrCreate(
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
        $categories = InspectionCategory::where('project_id', $project->id)->get()->keyBy('name');
        $inspector1 = User::where('nrp', 'NRPINS001')->firstOrFail();
        $inspector2 = User::where('nrp', 'NRPINS002')->firstOrFail();
        $positions = [
            $inspector1->id => $project->users()->whereKey($inspector1->id)->first()?->pivot->position_title,
            $inspector2->id => $project->users()->whereKey($inspector2->id)->first()?->pivot->position_title,
        ];

        $templates = [
            [
                'category' => 'Struktur',
                'work_name' => 'Pekerjaan Struktur',
                'items' => [
                    [
                        'work_area' => 'Lantai 3 - Kolom K1',
                        'description' => '<p>Ditemukan retak rambut pada kolom K1 lantai 3, panjang ±25 cm dengan lebar 0.2 mm. Retak bersifat diagonal mengindikasikan tegangan geser.</p>',
                        'follow_up' => '<p>Lakukan injeksi epoxy pada retakan. Pasang strain gauge untuk monitoring. Laporkan ke konsultan struktur dalam 2x24 jam.</p>',
                        'status' => InspectionStatus::Open,
                    ],
                    [
                        'work_area' => 'Lantai 2 - Balok B2',
                        'description' => '<p>Bekisting balok B2 belum dibuka sesuai jadwal. Umur beton baru 7 hari, belum memenuhi syarat minimum 21 hari untuk komponen struktural.</p>',
                        'follow_up' => '<p>Tunda pembukaan bekisting hingga umur beton mencapai minimal 21 hari atau hasil uji kuat tekan beton ≥ 85% fc\'.</p>',
                        'status' => InspectionStatus::Closed,
                    ],
                    [
                        'work_area' => 'Basement - Pondasi P7',
                        'description' => '<p>Pemasangan tulangan pondasi P7 tidak sesuai shop drawing. Jarak sengkang 25 cm, seharusnya 15 cm pada zona kritis (1/4 panjang dari muka kolom).</p>',
                        'follow_up' => '<p>Hentikan pengecoran. Perbaiki jarak sengkang sesuai gambar kerja. Minta approval konsultan sebelum lanjut pengecoran.</p>',
                        'status' => InspectionStatus::Open,
                    ],
                ],
            ],
            [
                'category' => 'Arsitektur',
                'work_name' => 'Pekerjaan Arsitektur',
                'items' => [
                    [
                        'work_area' => 'Unit 2B - Dinding Kamar Mandi',
                        'description' => '<p>Pemasangan keramik dinding kamar mandi unit 2B tidak rapih. Nat tidak lurus, perbedaan ketinggian antar keramik melebihi toleransi 1 mm.</p>',
                        'follow_up' => '<p>Bongkar pemasangan keramik pada area yang tidak memenuhi standar. Pasang ulang dengan pengawasan supervisor. Gunakan spacer yang sesuai.</p>',
                        'status' => InspectionStatus::Open,
                    ],
                    [
                        'work_area' => 'Koridor Lantai 1',
                        'description' => '<p>Cat dinding koridor lantai 1 mengelupas pada area seluas ±2 m². Diduga karena permukaan tidak kering sempurna saat pengecatan dilakukan.</p>',
                        'follow_up' => '<p>Kupas cat yang mengelupas, haluskan permukaan, aplikasikan primer, kemudian cat ulang sesuai spesifikasi. Pastikan kelembaban dinding < 15% sebelum pengecatan.</p>',
                        'status' => InspectionStatus::Closed,
                    ],
                    [
                        'work_area' => 'Fasad Barat - Level 4',
                        'description' => '<p>Pemasangan ACP (Aluminium Composite Panel) fasad barat level 4 memiliki celah tidak seragam. Beberapa panel tidak rata dan terlihat bergelombang saat terkena cahaya matahari langsung.</p>',
                        'follow_up' => '<p>Periksa kondisi rangka sub-struktur. Pasang ulang panel yang tidak rata. Pastikan flatness tidak melebihi 1mm per 1200mm.</p>',
                        'status' => InspectionStatus::Open,
                    ],
                    [
                        'work_area' => 'Lobby Utama',
                        'description' => '<p>Plafon gypsum lobby utama mengalami defleksi ±15 mm pada area tengah. Terdapat noda air yang mengindikasikan kebocoran dari lantai di atasnya.</p>',
                        'follow_up' => '<p>Identifikasi sumber kebocoran di lantai 2. Perbaiki sumber bocor terlebih dahulu sebelum penggantian plafon. Pasang waterproofing di area yang bocor.</p>',
                        'status' => InspectionStatus::Open,
                    ],
                ],
            ],
            [
                'category' => 'MEP',
                'work_name' => 'Pekerjaan MEP',
                'items' => [
                    [
                        'work_area' => 'Shaft Mekanikal Lantai 5',
                        'description' => '<p>Pipa air bersih 2" di shaft mekanikal lantai 5 mengalami kebocoran pada sambungan elbow. Terdapat genangan air sekitar 500ml di dasar shaft.</p>',
                        'follow_up' => '<p>Isolasi jaringan pipa pada area tersebut. Ganti fitting yang bocor dengan material baru. Lakukan pressure test 1.5x tekanan kerja selama 2 jam sebelum sistem diaktifkan kembali.</p>',
                        'status' => InspectionStatus::Closed,
                    ],
                    [
                        'work_area' => 'Panel Listrik - Lantai 3',
                        'description' => '<p>Panel distribusi listrik lantai 3 belum dilengkapi label pada setiap MCB sesuai persyaratan. Beberapa kabel tidak terikat rapih dan melewati area basah tanpa conduit yang sesuai.</p>',
                        'follow_up' => '<p>Pasang label identifikasi pada semua MCB. Rapikan routing kabel dan pasang conduit waterproof pada area basah. Pekerjaan harus selesai sebelum inspeksi PLN.</p>',
                        'status' => InspectionStatus::Open,
                    ],
                    [
                        'work_area' => 'Rooftop - Unit AC Chiller',
                        'description' => '<p>Instalasi unit outdoor AC chiller di rooftop tidak memiliki vibration isolator yang memadai. Getaran unit terasa pada struktur bangunan hingga lantai di bawahnya.</p>',
                        'follow_up' => '<p>Pasang anti-vibration mount sesuai spesifikasi teknis. Lakukan balancing ulang pada fan coil. Verifikasi dengan pengukuran getaran ≤ 2mm/s RMS.</p>',
                        'status' => InspectionStatus::Open,
                    ],
                ],
            ],
            [
                'category' => 'HSE',
                'work_name' => 'Pekerjaan HSE',
                'items' => [
                    [
                        'work_area' => 'Lantai 6 - Area Scaffolding',
                        'description' => '<p>Scaffolding di lantai 6 tidak memiliki toe board (papan kaki) pada ketinggian >2m. Terdapat material bangunan yang diletakkan di platform tanpa pengaman jatuh yang memadai.</p>',
                        'follow_up' => '<p>Pasang toe board pada semua scaffold di ketinggian >2m segera. Stop pekerjaan di area tersebut hingga kondisi aman. Berikan safety briefing ulang kepada pekerja terkait.</p>',
                        'status' => InspectionStatus::Open,
                    ],
                    [
                        'work_area' => 'Gudang Material - Basement',
                        'description' => '<p>APAR (Alat Pemadam Api Ringan) di gudang material basement sudah kadaluarsa sejak 3 bulan lalu. Jalur evakuasi terhalang oleh tumpukan material sisa.</p>',
                        'follow_up' => '<p>Ganti APAR yang kadaluarsa dengan yang baru (tipe ABC, 6kg). Bersihkan jalur evakuasi dalam 1x24 jam. Pasang petunjuk arah evakuasi yang jelas.</p>',
                        'status' => InspectionStatus::Closed,
                    ],
                    [
                        'work_area' => 'Seluruh Area Proyek',
                        'description' => '<p>Ditemukan beberapa pekerja tidak menggunakan APD lengkap (helm, rompi, sepatu safety) di area aktif konstruksi. Terutama pada tim subkontraktor plumbing.</p>',
                        'follow_up' => '<p>Hentikan pekerja yang tidak memakai APD. Lakukan safety induction ulang untuk subkontraktor plumbing. Terapkan sistem denda sesuai kontrak untuk pelanggaran APD berulang.</p>',
                        'status' => InspectionStatus::Open,
                    ],
                    [
                        'work_area' => 'Tower Crane Area',
                        'description' => '<p>Radius swing tower crane melewati area publik tanpa barrier pengaman yang memadai. Rambu peringatan tidak terlihat jelas dan sebagian rusak.</p>',
                        'follow_up' => '<p>Pasang barrier rigit (pagar besi) pada radius bahaya tower crane. Ganti rambu peringatan yang rusak. Koordinasikan dengan operator crane untuk pembatasan operasi saat area publik ramai.</p>',
                        'status' => InspectionStatus::Open,
                    ],
                ],
            ],
        ];

        $seqNum = Inspection::where('project_id', $project->id)->count();
        $romanMonths = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];

        foreach ($templates as $group) {
            $category = $categories->get($group['category']);
            if (! $category) {
                continue;
            }

            $workPackage = WorkPackage::firstOrCreate(
                ['project_id' => $project->id, 'name' => $group['work_name']],
                ['sort_order' => 0, 'is_active' => true],
            );

            foreach ($group['items'] as $idx => $item) {
                $seqNum++;
                $inspector = $idx % 2 === 0 ? $inspector1 : $inspector2;
                $inspectedAt = Carbon::now()->subDays(rand(1, 60))->subHours(rand(0, 8));
                $month = $romanMonths[$inspectedAt->month];
                $docNumber = sprintf('SIR/%03d/%s/%d', $seqNum, $month, $inspectedAt->year);
                $workArea = WorkArea::firstOrCreate(
                    ['project_id' => $project->id, 'name' => $item['work_area']],
                    ['sort_order' => 0, 'is_active' => true],
                );

                $inspection = Inspection::create([
                    'project_id' => $project->id,
                    'document_number' => $docNumber,
                    'category_id' => $category->id,
                    'group_id' => $umumGroup->id,
                    'created_by' => $inspector->id,
                    'inspector_name' => $inspector->name,
                    'inspector_position' => $positions[$inspector->id],
                    'inspected_at' => $inspectedAt,
                    'work_area' => $workArea->name,
                    'work_name' => $workPackage->name,
                    'work_package_id' => $workPackage->id,
                    'work_area_id' => $workArea->id,
                    'description' => $item['description'],
                    'follow_up' => $item['follow_up'] ?? null,
                    'status' => $item['status']->value,
                    'closed_at' => $item['status'] === InspectionStatus::Closed
                        ? $inspectedAt->copy()->addDays(rand(1, 5))
                        : null,
                    'closed_by' => $item['status'] === InspectionStatus::Closed
                        ? $inspector->id
                        : null,
                ]);

                // Status log — open
                InspectionStatusLog::create([
                    'inspection_id' => $inspection->id,
                    'from_status' => null,
                    'to_status' => InspectionStatus::Open->value,
                    'changed_by' => $inspector->id,
                    'created_at' => $inspectedAt,
                ]);

                // Status log — closed (jika ditutup)
                if ($item['status'] === InspectionStatus::Closed) {
                    InspectionStatusLog::create([
                        'inspection_id' => $inspection->id,
                        'from_status' => InspectionStatus::Open->value,
                        'to_status' => InspectionStatus::Closed->value,
                        'changed_by' => $inspector->id,
                        'note' => 'Perbaikan telah dilaksanakan dan diverifikasi.',
                        'created_at' => $inspection->closed_at,
                    ]);
                }
            }
        }

        $this->command->info('✓ '.$seqNum.' findings demo berhasil dibuat.');
    }
}
