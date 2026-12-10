<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>{{ $inspection['document_number'] }}</title>
    <style>
        @page {
            margin: 14mm 12mm;
        }

        body {
            /* DejaVu Sans aman untuk karakter Unicode. Untuk tampilan lebih mirip Arial
               (template lama), ganti ke Helvetica: hanya mendukung karakter Latin/Windows-1252. */
            font-family: DejaVu Sans, sans-serif;
            font-size: 8.5pt;
            color: #000;
            line-height: 1.4;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        /* Satu tabel berbingkai, setiap bagian adalah satu baris */
        .frame tr {
            page-break-inside: avoid;
        }

        .cell {
            border: 1px solid #000;
            padding: 2mm 2.5mm;
            vertical-align: top;
        }

        .cell-flush {
            padding: 0;
        }

        /* Header: logo | judul | nomor dan tanggal */
        .hdr td {
            padding: 2mm 2.5mm;
            vertical-align: middle;
        }

        .hdr .sep {
            border-left: 1px solid #000;
        }

        .logo {
            width: 34mm;
        }

        .logo-placeholder {
            font-size: 7pt;
            color: #6b7280;
        }

        .title {
            font-size: 10.5pt;
            font-weight: bold;
        }

        .project {
            margin-top: 1mm;
            font-size: 6.5pt;
            font-weight: bold;
        }

        .meta {
            font-size: 7pt;
            font-weight: bold;
        }

        .center {
            text-align: center;
        }

        .lbl {
            font-weight: bold;
        }

        .prose {
            margin-top: 0.5mm;
            white-space: pre-wrap;
        }

        .muted {
            color: #6b7280;
        }

        /* Foto: judul di tengah, foto di tengah, dua kolom bila lebih dari satu */
        .photos {
            margin-top: 2mm;
        }

        .photos td {
            width: 50%;
            padding: 1.5mm;
            text-align: center;
            vertical-align: top;
            border: none;
        }

        .photos img {
            width: 70mm;
        }

        .caption {
            margin-top: 1mm;
            font-size: 7pt;
            color: #4b5563;
        }

        .status-open {
            font-weight: bold;
            color: #dc2626;
        }

        .status-other {
            font-weight: bold;
        }

        .sign-box {
            height: 14mm;
            margin: 1mm 0;
            text-align: center;
        }

        .sign-img {
            height: 14mm;
        }
    </style>
</head>

<body>
    @php
    $statusAwal = (string) $inspection['status_awal'];
    $statusClass = strtoupper($statusAwal) === 'OPEN' ? 'status-open' : 'status-other';
    @endphp

    <table class="frame">
        {{-- Header --}}
        <tr>
            <td class="cell cell-flush" colspan="2">
                <table class="hdr">
                    <tr>
                        <td style="width: 25%;">
                            @if (!empty($logo))
                            <img class="logo" src="{{ $logo }}" alt="Logo">
                            @else
                            <span class="logo-placeholder">Logo tidak tersedia</span>
                            @endif
                        </td>
                        <td class="sep center" style="width: 50%;">
                            <div class="title">SITE INSPECTION REPORT (SIR)</div>
                            <div class="project">{{ mb_strtoupper($projectName, 'UTF-8') }}@if (!empty($companyName)) - {{ mb_strtoupper($companyName, 'UTF-8') }}@endif</div>
                        </td>
                        <td class="sep" style="width: 25%;">
                            <div class="meta">No. SIR : {{ $inspection['document_number'] }}</div>
                            <div class="meta" style="margin-top: 1mm;">Tanggal : {{ $inspection['inspection_date'] }}</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        {{-- Kategori | Area pekerjaan --}}
        <tr>
            <td class="cell" style="width: 50%;"><span class="lbl">Kategori :</span> {{ $inspection['category'] }}</td>
            <td class="cell" style="width: 50%;"><span class="lbl">Area Pekerjaan :</span> {{ $inspection['work_area'] }}</td>
        </tr>

        {{-- Inspector --}}
        <tr>
            <td class="cell" colspan="2"><span class="lbl">Nama Inspector :</span> {{ $inspection['inspector_name'] }}</td>
        </tr>

        {{-- Keterangan temuan --}}
        <tr>
            <td class="cell" colspan="2">
                <div class="lbl">Keterangan Temuan / Masalah :</div>
                <div class="prose">{{ $inspection['description'] ?: '-' }}</div>
            </td>
        </tr>

        {{-- Dokumentasi foto --}}
        <tr>
            <td class="cell" colspan="2">
                <div class="lbl center">Dokumentasi Foto Temuan</div>
                @if (count($photos) === 0)
                <div class="center muted" style="margin-top: 2mm;">Tidak ada foto yang terlampir.</div>
                @else
                <table class="photos">
                    @foreach (array_chunk($photos, 2) as $row)
                    <tr>
                        @foreach ($row as $photo)
                        <td colspan="{{ count($row) === 1 ? 2 : 1 }}">
                            <img src="{{ $photo['data_uri'] }}" alt="Dokumentasi temuan">
                            @if (!empty($photo['caption']))
                            <div class="caption">{{ $photo['caption'] }}</div>
                            @endif
                        </td>
                        @endforeach
                    </tr>
                    @endforeach
                </table>
                @endif
            </td>
        </tr>

        {{-- Tindak lanjut --}}
        <tr>
            <td class="cell" colspan="2">
                <div class="lbl">Tindak Lanjut Yang Diperlukan :</div>
                <div class="prose">{{ $inspection['follow_up'] ?: '-' }}</div>
            </td>
        </tr>

        {{-- Status awal | Tanda tangan --}}
        <tr>
            <td class="cell" style="width: 50%;">
                <span class="lbl">Status Awal :</span>
                <span class="{{ $statusClass }}">{{ $statusAwal }}</span>
            </td>
            <td class="cell" style="width: 50%;">
                <div class="lbl center">Tanda Tangan Inspector:</div>
                <div class="sign-box">
                    @if (!empty($signature))
                    <img class="sign-img" src="{{ $signature }}" alt="Tanda tangan">
                    @endif
                </div>
                <div class="center">({{ $inspection['inspector_name'] }})</div>
            </td>
        </tr>
    </table>
</body>

</html>