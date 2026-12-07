<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Capaian Halaqah DSRP</title>
    <style>
        @page { margin: 14mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #1f2937; font-size: 11px; }
        .header { border-bottom: 3px solid #009640; padding-bottom: 8px; margin-bottom: 14px; }
        .header h2 { margin: 0; color: #009640; font-size: 16px; }
        .header p { margin: 2px 0 0; font-size: 10px; color: #4b5563; }
        .summary-bar { background: #ecfdf5; border: 1px solid #a7f3d0; padding: 8px 12px; margin-bottom: 14px; font-weight: bold; }
        .group-card { border: 1px solid #d1d5db; margin-bottom: 14px; }
        .group-title { background: #009640; color: #fff; padding: 6px 10px; font-weight: bold; font-size: 12px; }
        .group-meta { background: #f9fafb; padding: 5px 10px; font-size: 10px; border-bottom: 1px solid #e5e7eb; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border-bottom: 1px solid #e5e7eb; padding: 6px 10px; text-align: left; }
        th { background: #f3f4f6; font-size: 10px; }
        .num { text-align: right; }
        .total-row { background: #f0fdf4; font-weight: bold; }
    </style>
</head>
<body>
@php
    $logoFile = public_path('images/dsrp-logo.png');
    $logoDataUri = is_file($logoFile) ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($logoFile)) : null;
@endphp
    <div class="header">
        @if($logoDataUri)
            <img src="{{ $logoDataUri }}" alt="DSRP" style="height: 34px; margin-bottom: 4px;">
        @endif
        <h2>{{ $institutionName }} — Laporan Capaian Kelompok Halaqah</h2>
        <p>Dicetak pada: {{ $printedAt }} WIB</p>
    </div>

    <div class="summary-bar">
        Total Penghimpunan Global: Rp {{ number_format($globalTotal, 0, ',', '.') }}
        / Target Rp {{ number_format($globalTarget, 0, ',', '.') }}
        ({{ $globalTarget > 0 ? round(($globalTotal / $globalTarget) * 100, 1) : 0 }}%)
    </div>

    @foreach($groups as $group)
        <div class="group-card">
            <div class="group-title">{{ $group['name'] }}</div>
            <div class="group-meta">
                Pembina: <strong>{{ $group['pembina_name'] }}</strong> |
                Anggota: {{ $group['member_count'] }} orang |
                Target Kelompok: Rp {{ number_format($group['target_amount'], 0, ',', '.') }}
            </div>
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Relawan</th>
                        <th class="num">Transaksi</th>
                        <th class="num">Capaian (Rp)</th>
                        <th class="num">Progress</th>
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
                            <td class="num">{{ $member['transaction_count'] }}</td>
                            <td class="num">Rp {{ number_format($member['total_collected'], 0, ',', '.') }}</td>
                            <td class="num">{{ $member['percentage'] }}%</td>
                        </tr>
                    @endforeach
                    <tr class="total-row">
                        <td colspan="3">TOTAL KELOMPOK</td>
                        <td class="num">Rp {{ number_format($group['total_collected'], 0, ',', '.') }}</td>
                        <td class="num">{{ $group['percentage'] }}%</td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endforeach
</body>
</html>
