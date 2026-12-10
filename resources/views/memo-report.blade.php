<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Memo {{ $memo['document_number'] ?: '' }}</title>
    <style>
        @page {
            margin: 10mm 12mm;
        }

        body {
            /* DejaVu Sans mendukung simbol kotak centang (☐ ☑). Jika diganti Helvetica,
               simbol tersebut tidak tampil. */
            font-family: DejaVu Sans, sans-serif;
            font-size: 8.5pt;
            color: #000;
            line-height: 1.4;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .frame {
            margin-bottom: 0;
        }

        .frame + .frame {
            margin-top: -1px;
        }

        .frame > tr,
        .frame > tbody > tr {
            page-break-inside: avoid;
        }

        .frame > tr.splittable,
        .frame > tbody > tr.splittable {
            page-break-inside: auto;
        }

        .row-cell {
            border: 1px solid #000;
            padding: 0;
            vertical-align: top;
        }

        .pad {
            padding: 2mm 2.5mm;
        }

        /* Tabel dalam baris: pemisah vertikal lewat border-left */
        .split td {
            padding: 2mm 2.5mm;
            vertical-align: top;
        }

        .split .sep {
            border-left: 1px solid #000;
        }

        .center {
            text-align: center;
        }

        .lbl {
            font-weight: bold;
        }

        .muted {
            color: #6b7280;
        }

        .small {
            font-size: 7pt;
        }

        /* Header */
        .logo {
            width: 36mm;
        }

        .logo-placeholder {
            font-size: 7pt;
            color: #6b7280;
        }

        .title {
            font-size: 12pt;
            font-weight: bold;
        }

        .project-label {
            margin-top: 1mm;
            font-size: 7pt;
            font-weight: bold;
        }

        .project-name {
            font-size: 8pt;
            font-weight: bold;
        }

        .meta {
            font-size: 7.5pt;
            font-weight: bold;
        }

        .meta-sub {
            margin-top: 0.8mm;
            font-size: 7pt;
        }

        .badge {
            display: inline-block;
            margin-top: 1.5mm;
            padding: 0.5mm 2mm;
            border: 1px solid #000;
            font-size: 7pt;
            font-weight: bold;
        }

        /* Daftar "Hal" (aspek) */
        .aspect {
            margin-top: 0.8mm;
            font-size: 8pt;
        }

        .box {
            font-size: 10pt;
        }

        /* Area / Pekerjaan */
        .kv td {
            padding: 0 1mm 0 0;
            border: none;
            vertical-align: top;
        }

        .kv .k {
            width: 20mm;
            font-weight: bold;
        }

        .kv .c {
            width: 3mm;
        }

        /* Isi memo (bentuk surat) */
        .body-cell {
            padding: 2.5mm 3mm;
        }

        .letter {
            text-align: justify;
        }

        .para {
            margin-top: 3mm;
        }

        .photos {
            margin-top: 3mm;
        }

        .photos td {
            width: 50%;
            padding: 1.5mm;
            text-align: center;
            vertical-align: top;
            border: none;
        }

        .photo-wrap {
            width: 60mm;
            margin: 0 auto;
        }

        .photos img {
            width: 100%;
            max-height: 62mm;
            object-fit: contain;
        }

        .caption {
            margin-top: 1mm;
            font-size: 7pt;
            color: #4b5563;
        }

        /* Tanda tangan */
        .sign-left {
            height: 30mm;
        }

        .sign-line {
            margin-top: 21mm;
            width: 90%;
            border-top: 1px solid #000;
            padding-top: 0.5mm;
            font-size: 6.5pt;
        }

        .sign-box {
            height: 14mm;
            text-align: center;
        }

        .sign-img {
            height: 14mm;
        }

        .footer {
            margin-top: 2mm;
            color: #555;
            font-size: 7pt;
            text-align: right;
            page-break-inside: avoid;
        }
    </style>
</head>

<body>
    @php
    // Daftar aspek untuk kotak centang. Gunakan $aspects (semua aspek proyek dengan penanda
    // 'checked'); jika tidak ada, tampilkan satu aspek dari $memo['aspect'] sebagai terpilih.
    $aspectList = !empty($aspects)
    ? $aspects
    : (!empty($memo['aspect']) ? [['name' => $memo['aspect'], 'checked' => true]] : []);

    $received = $memo['received_at'] ?? null;
    $received = ($received === '-' || $received === '') ? null : $received;

    $closedAt = $memo['closed_at'] ?? null;
    $isClosed = !empty($closedAt) && $closedAt !== '-';
    @endphp

    <table class="frame">
        {{-- Header: logo | MEMO + proyek | nomor --}}
        <tr>
            <td class="row-cell">
                <table class="split">
                    <tr>
                        <td style="width: 27%; vertical-align: middle;">
                            @if (!empty($logo))
                            <img class="logo" src="{{ $logo }}" alt="Logo">
                            @else
                            <span class="logo-placeholder">Logo tidak tersedia</span>
                            @endif
                        </td>
                        <td class="sep center" style="width: 43%; vertical-align: middle;">
                            <div class="title">M E M O</div>
                            <div class="project-label">PROJECT</div>
                            <div class="project-name">{{ mb_strtoupper($projectName, 'UTF-8') }}</div>
                        </td>
                        <td class="sep" style="width: 30%; vertical-align: middle;">
                            <div class="meta">No. : {{ $memo['document_number'] ?: '-' }}</div>
                            @if (!empty($memo['inspection_number']))
                            <div class="meta-sub">Ref. SIR : {{ $memo['inspection_number'] }}</div>
                            @endif
                            @if (!empty($memo['status']))
                            <div class="meta-sub">Status : {{ $memo['status'] }}</div>
                            @endif
                            @if (!empty($label))
                            <div class="badge">{{ $label }}</div>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        {{-- Hal (aspek) | Kepada Yth dan Up --}}
        <tr>
            <td class="row-cell">
                <table class="split">
                    <tr>
                        <td style="width: 27%;">
                            <div class="lbl">Hal :</div>
                            @foreach ($aspectList as $aspect)
                            <div class="aspect"><span class="box">{!! !empty($aspect['checked']) ? '&#9745;' : '&#9744;' !!}</span> {{ $aspect['name'] }}</div>
                            @endforeach
                        </td>
                        <td class="sep" style="width: 73%;">
                            <div><span class="lbl">Kepada Yth :</span> {{ $memo['addressee'] ?: '-' }}</div>
                            @if (!empty($memo['attention_to']))
                            <div style="margin-top: 1.5mm;"><span class="lbl">Up.</span> {{ $memo['attention_to'] }}</div>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        {{-- Area dan pekerjaan --}}
        <tr>
            <td class="row-cell pad">
                <div class="lbl">Agar diperhatikan/dilaksanakan hal-hal sebagai berikut :</div>
                <table class="kv" style="margin-top: 0.5mm;">
                    <tr>
                        <td class="k">Area</td>
                        <td class="c">:</td>
                        <td>{{ $memo['work_area'] ?: '-' }}</td>
                    </tr>
                    <tr>
                        <td class="k">Pekerjaan</td>
                        <td class="c">:</td>
                        <td>{{ $memo['work_name'] ?: '-' }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="frame">
        {{-- Isi memo (bentuk surat) --}}
        <tr class="splittable">
            <td class="row-cell body-cell">
                <div class="letter">
                    <div>Dengan hormat,</div>
                    <div class="para" style="margin-top: 1.5mm;">{!! nl2br(e($memo['body'])) !!}</div>

                    @if (count($photos) === 0)
                    <div class="para center muted">Tidak ada foto terlampir.</div>
                    @else
                    <table class="photos">
                        @foreach (array_chunk($photos, 2) as $pair)
                        <tr>
                            @foreach ($pair as $photo)
                            <td colspan="{{ count($pair) === 1 ? 2 : 1 }}">
                                <div class="photo-wrap">
                                    <img src="{{ $photo['data_uri'] }}" alt="Foto memo">
                                </div>
                                @if (!empty($photo['caption']))
                                <div class="caption">{{ $photo['caption'] }}</div>
                                @endif
                            </td>
                            @endforeach
                        </tr>
                        @endforeach
                    </table>
                    <div class="center lbl" style="margin-top: 1mm;">Dokumentasi Temuan</div>
                    @endif

                    <div class="para lbl">Kami instruksikan kontraktor {{ $memo['addressee'] ?: '-' }} untuk :</div>
                    <div>{!! nl2br(e($memo['instruction'])) !!}</div>

                    @if (!empty($memo['deadline_days']))
                    <div class="para">Terkait hal tersebut di atas kami minta tindak lanjut paling lambat <strong>{{ $memo['deadline_days'] }} hari</strong> setelah memo ini dikeluarkan.</div>
                    @elseif (!empty($memo['deadline_at']) && $memo['deadline_at'] !== '-')
                    <div class="para">Terkait hal tersebut di atas kami minta tindak lanjut paling lambat <strong>{{ $memo['deadline_at'] }}</strong>.</div>
                    @endif
                    <div style="margin-top: 1mm;">Demikian kami sampaikan agar segera ditindaklanjuti, terima kasih.</div>
                </div>
            </td>
        </tr>
    </table>

    <table class="frame">
        {{-- Tembusan --}}
        <tr>
            <td class="row-cell pad"><span class="lbl">cc. :</span> {{ $memo['cc'] ?: '-' }}</td>
        </tr>

        {{-- Persetujuan / status dokumen --}}
        <tr>
            <td class="row-cell pad">
                @if (!empty($approval))
                <span class="lbl">Disetujui secara elektronik oleh :</span> {{ $approval['name'] }} ({{ $approval['position'] }}) pada {{ $approval['decided_at'] }}
                @if (!empty($approval['verification_qr']))
                <div class="center" style="margin-top: 2mm;">
                    <img src="{{ $approval['verification_qr'] }}" alt="QR verifikasi dokumen" style="width: 28mm; height: 28mm;">
                    <div class="small">Pindai untuk verifikasi</div>
                </div>
                @endif
                @if (!empty($approval['verification_url']))
                <div class="small" style="margin-top: 1mm; word-wrap: break-word;">URL verifikasi: <strong>{{ $approval['verification_url'] }}</strong></div>
                @endif
                @elseif (!empty($published_without_approval))
                <span class="lbl">Keterangan :</span> Memo terbit tanpa persetujuan sesuai pengaturan proyek.
                @else
                <span class="lbl">Keterangan :</span> Dokumen ini berlabel DRAFT dan belum final.
                @endif
            </td>
        </tr>

        {{-- Penutupan (hanya bila memo sudah ditutup) --}}
        @if ($isClosed)
        <tr>
            <td class="row-cell pad">
                <span class="lbl">Penutupan :</span> Ditutup tgl {{ $closedAt }}.
                <span class="lbl">Catatan :</span> {{ $memo['closing_note'] ?: '-' }}
            </td>
        </tr>
        @endif

        {{-- Diterima | Dikeluarkan --}}
        <tr>
            <td class="row-cell">
                <table class="split">
                    <tr>
                        <td style="width: 50%;">Diterima tgl : {{ $received }}</td>
                        <td class="sep" style="width: 50%;">Dikeluarkan tgl : <strong>{{ $memo['issued_at'] ?: '-' }}</strong></td>
                    </tr>
                </table>
            </td>
        </tr>

        {{-- Tanda tangan --}}
        <tr>
            <td class="row-cell">
                <table class="split">
                    <tr>
                        <td class="sign-left" style="width: 50%;">
                            <div class="sign-line">Tanda tangan &amp; Nama Jelas</div>
                        </td>
                        <td class="sep center" style="width: 50%;">
                            <div class="sign-box">
                                @if (!empty($signature))
                                <img class="sign-img" src="{{ $signature }}" alt="Tanda tangan">
                                @endif
                            </div>
                            <div class="lbl">{{ $memo['issuer_name'] }}</div>
                            @if (!empty($memo['issuer_position']))
                            <div class="small">{{ $memo['issuer_position'] }}</div>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="footer">Dicetak oleh {{ $generated_by }} pada {{ $generated_at }}.</div>
</body>

</html>