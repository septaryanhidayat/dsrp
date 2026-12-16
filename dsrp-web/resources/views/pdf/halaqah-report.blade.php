<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kinerja Kelompok Relawan DSRP</title>
    <style>
        @page { margin: 14mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #1f2937; font-size: 10.5px; margin: 0; }
        .header { text-align: center; border-bottom: 2.5px solid #1a5d1a; padding-bottom: 10px; margin-bottom: 14px; }
        .header h2 { margin: 4px 0 2px; color: #1a5d1a; font-size: 14px; letter-spacing: 0.4px; }
        .header p { margin: 0; font-size: 10px; color: #374151; }
        .group-card { border: 1px solid #d1d5db; margin-bottom: 14px; }
        .group-title { background: #1a5d1a; color: #fff; padding: 7px 10px; font-weight: bold; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border-bottom: 1px solid #e5e7eb; padding: 6px 10px; text-align: left; }
        th { background: #f3f6f3; color: #1a5d1a; font-size: 10px; font-weight: bold; }
        .num { text-align: right; }
        .pct-low { color: #dc2626; font-weight: bold; }
        .pct-ok { color: #16a34a; font-weight: bold; }
        .group-footer { background: #f3f4f6; border-top: 1px solid #d1d5db; padding: 7px 10px; font-weight: bold; font-size: 10px; }
    </style>
</head>
<body>
@php
    $logoFile = public_path('images/dsrp-logo.png');
    $logoDataUri = is_file($logoFile) ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($logoFile)) : null;
@endphp
    <div class="header">
        @if($logoDataUri)
            <img src="{{ $logoDataUri }}" alt="DSRP" style="height: 36px; margin-bottom: 2px;">
        @endif
        <h2>LAPORAN KINERJA KELOMPOK RELAWAN</h2>
        <p>{{ $institutionName }} | Per: {{ $printedAt }} WIB | Capaian Global: Rp {{ number_format($globalTotal, 0, ',', '.') }}</p>
    </div>

    @foreach($groups as $group)
        <div class="group-card">
            <div class="group-title">
                Kelompok: {{ $group['name'] }} (Pembina: {{ $group['pembina_name'] }})
            </div>
            <table>
                <thead>
                    <tr>
                        <th style="width: 34px;">No</th>
                        <th>Nama Anggota</th>
                        <th class="num">Capaian</th>
                        <th class="num">% Pribadi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($group['members'] as $idx => $member)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td>
                                {{ $member['name'] }}
                                @if($member['is_pembina']) <strong>(Pembina)</strong> @endif
                            </td>
                            <td class="num">Rp {{ number_format($member['total_collected'], 0, ',', '.') }}</td>
                            <td class="num {{ $member['percentage'] >= 100 ? 'pct-ok' : 'pct-low' }}">
                                {{ $member['percentage'] }}%
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="group-footer">
                <table style="width:100%;">
                    <tr>
                        <td>Total Target Kelompok: Rp {{ number_format($group['target_amount'], 0, ',', '.') }}</td>
                        <td class="num">Total Capaian: Rp {{ number_format($group['total_collected'], 0, ',', '.') }} ({{ $group['percentage'] }}%)</td>
                    </tr>
                </table>
            </div>
        </div>
    @endforeach
</body>
</html>
