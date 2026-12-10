<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Laporan Inspeksi Inspector</title>
    <style>
        @page {
            margin: 14mm 12mm;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 8.5pt;
            color: #000;
            line-height: 1.4;
        }

        /* ── Header ── */
        .header {
            text-align: center;
            margin-bottom: 6mm;
        }

        .header img {
            width: 22mm;
            height: auto;
            display: block;
            margin: 0 auto 3mm;
        }

        .header h1 {
            font-size: 14pt;
            margin: 0 0 1mm;
        }

        .header .project {
            font-size: 9.5pt;
            font-weight: bold;
            color: #333;
        }

        /* ── Divider ── */
        .divider {
            border: none;
            border-top: 1px solid #ccc;
            margin: 4mm 0;
        }

        /* ── Filters ── */
        .filters {
            font-size: 7.5pt;
            margin-bottom: 5mm;
            border-collapse: collapse;
        }

        .filters td {
            padding: 1mm 2mm;
        }

        /* ── Section ── */
        section {
            margin-top: 5mm;
            page-break-inside: avoid;
        }

        h2 {
            font-size: 10pt;
            margin: 0 0 2mm;
        }

        /* ── Report table ── */
        table.report {
            width: 100%;
            border-collapse: collapse;
        }

        table.report th,
        table.report td {
            border: 1px solid #333;
            padding: 2mm 2.5mm;
            text-align: left;
        }

        table.report th {
            background: #f3f4f6;
            font-weight: bold;
        }

        .num {
            text-align: right;
        }

        /* ── Pie chart ── */
        .pie-wrapper {
            display: table;
            width: 100%;
            margin-top: 3mm;
        }

        .pie-cell {
            display: table-cell;
            width: 55mm;
            vertical-align: middle;
        }

        .pie-legend-cell {
            display: table-cell;
            vertical-align: middle;
            padding-left: 6mm;
        }

        .legend-row {
            margin-bottom: 2mm;
            font-size: 8pt;
        }

        .legend-swatch {
            display: inline-block;
            width: 8pt;
            height: 8pt;
            border-radius: 2pt;
            margin-right: 2mm;
            vertical-align: middle;
        }

        /* ── Footer ── */
        .footer {
            margin-top: 8mm;
            font-size: 7pt;
            color: #555;
        }
    </style>
</head>

<body>

    {{-- ── Header: logo + judul di tengah ── --}}
    <div class="header">
        @if ($logo)
        <img src="{{ $logo }}" alt="Logo JCM-SIR">
        @endif
        <h1>Laporan Inspeksi Inspector</h1>
        <div class="project">{{ $projectName }}</div>
    </div>

    <hr class="divider">

    {{-- ── Filter aktif ── --}}
    <table class="filters">
        @foreach ($filters as $filter)
        <tr>
            <td><strong>{{ $filter['label'] }}:</strong></td>
            <td>{{ $filter['value'] }}</td>
        </tr>
        @endforeach
    </table>

    {{-- ── Monitoring ── --}}
    <section>
        <h2>Monitoring</h2>
        <table class="report">
            <thead>
                <tr>
                    <th>Indikator</th>
                    <th class="num">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($monitoring as $row)
                <tr>
                    <td>{{ $row['label'] }}</td>
                    <td class="num">{{ $row['value'] }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    {{-- ── Distribusi Inspeksi — tabel + pie chart SVG ── --}}
    <section>
        <h2>Distribusi Inspeksi</h2>

        @php
        // Palet warna untuk slice
        $palette = ['#2563eb','#16a34a','#d97706','#dc2626','#7c3aed','#0891b2','#be185d','#65a30d'];

        // Hitung total aktual dari data (hindari float rounding dari percent string)
        $rawTotal = collect($distribution)->sum(fn($r) => (int) str_replace('.', '', $r['total']));

        // Bangun slice: hitung sudut dari angka total, bukan dari string percent
        $slices = [];
        $angleStart = -90; // mulai dari puncak (jam 12)
        foreach ($distribution as $i => $row) {
        $count = (int) str_replace('.', '', $row['total']);
        $angle = $rawTotal > 0 ? ($count / $rawTotal) * 360 : 0;
        $slices[] = [
        'name' => $row['name'],
        'total' => $row['total'],
        'percent' => $row['percent'],
        'color' => $palette[$i % count($palette)],
        'start' => $angleStart,
        'end' => $angleStart + $angle,
        ];
        $angleStart += $angle;
        }

        // Helper: titik pada lingkaran (cx=50, cy=50, r=50)
        $point = fn(float $deg): string =>
        sprintf('%.4f,%.4f',
        50 + 50 * cos(deg2rad($deg)),
        50 + 50 * sin(deg2rad($deg))
        );
        @endphp

        <div class="pie-wrapper">

            {{-- SVG Pie Chart --}}
            <div class="pie-cell">
                <svg viewBox="0 0 100 100" width="52mm" height="52mm" xmlns="http://www.w3.org/2000/svg">
                    @if ($rawTotal === 0)
                    {{-- Data kosong — lingkaran abu --}}
                    <circle cx="50" cy="50" r="50" fill="#e5e7eb" />
                    <text x="50" y="54" text-anchor="middle" font-size="7" fill="#6b7280">Tidak ada data</text>
                    @elseif (count($slices) === 1)
                    {{-- Satu kategori — lingkaran penuh --}}
                    <circle cx="50" cy="50" r="50" fill="{{ $slices[0]['color'] }}" />
                    @else
                    @foreach ($slices as $slice)
                    @if ($slice['end'] - $slice['start'] < 0.1)
                        @continue
                        @endif
                        @php
                        $largeArc=($slice['end'] - $slice['start'])> 180 ? 1 : 0;
                        $p1 = $point($slice['start']);
                        $p2 = $point($slice['end'] - 0.001); // hindari overlap saat tepat 360
                        @endphp
                        <path
                            d="M50,50 L{{ $p1 }} A50,50 0 {{ $largeArc }},1 {{ $p2 }} Z"
                            fill="{{ $slice['color'] }}"
                            stroke="#fff"
                            stroke-width="0.5" />
                        @endforeach
                        @endif
                </svg>
            </div>

            {{-- Legenda --}}
            <div class="pie-legend-cell">
                @foreach ($slices as $slice)
                <div class="legend-row">
                    <span class="legend-swatch" style="background:{{ $slice['color'] }};"></span>
                    <strong>{{ $slice['name'] }}</strong>
                    — {{ $slice['total'] }} SIR ({{ $slice['percent'] }})
                </div>
                @endforeach
                @if ($rawTotal === 0)
                <div class="legend-row" style="color:#6b7280;">Belum ada SIR pada filter ini.</div>
                @endif
            </div>

        </div>

        {{-- Tabel distribusi di bawah pie chart --}}
        <table class="report" style="margin-top:3mm;">
            <thead>
                <tr>
                    <th>Kategori</th>
                    <th class="num">Jumlah</th>
                    <th class="num">Persentase</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($distribution as $row)
                <tr>
                    <td>{{ $row['name'] }}</td>
                    <td class="num">{{ $row['total'] }}</td>
                    <td class="num">{{ $row['percent'] }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="3">Belum ada SIR pada filter ini.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    {{-- ── Closing Performance ── --}}
    <section>
        <h2>Closing Performance</h2>
        <table class="report">
            <thead>
                <tr>
                    <th>Kategori</th>
                    <th class="num">Total</th>
                    <th class="num">Closed</th>
                    <th class="num">Open</th>
                    <th class="num">Closing Rate</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($performance as $row)
                <tr>
                    <td>{{ $row['name'] }}</td>
                    <td class="num">{{ $row['total'] }}</td>
                    <td class="num">{{ $row['closed'] }}</td>
                    <td class="num">{{ $row['open'] }}</td>
                    <td class="num">{{ $row['closing_rate'] }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="5">Belum ada SIR pada filter ini.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <div class="footer">
        Dibuat {{ $generated_at }} oleh {{ $generated_by }} · Closing rate = SIR closed dibagi SIR yang dibuat pada periode terpilih.
    </div>

</body>

</html>