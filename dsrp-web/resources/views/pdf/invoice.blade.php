<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tanda Terima {{ $donation->invoice_number }}</title>
    <style>
        @page { margin: 8mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #165b29; font-size: 10px; margin: 0; }
        .frame { border: 2px solid #165b29; padding: 10px; }
        table { width: 100%; border-collapse: collapse; }
        .header-table td { vertical-align: top; }
        .header-divider { border-bottom: 2px solid #165b29; padding-bottom: 6px; margin-bottom: 6px; }
        .inst-name { font-size: 11px; font-weight: bold; }
        .inst-sub { font-size: 8px; line-height: 1.3; }
        .title { font-size: 15px; font-weight: bold; text-decoration: underline; text-align: center; }
        .meta-box { border: 1px solid #165b29; font-size: 9px; font-weight: bold; }
        .meta-box td { border-bottom: 1px solid #165b29; padding: 2px 5px; }
        .meta-box tr:last-child td { border-bottom: none; }
        .field-table td { padding: 2px 0; font-size: 10px; font-weight: bold; }
        .field-value { border-bottom: 1px dotted #165b29; color: #111; padding-left: 4px; }
        .terbilang { background: #e8f5e9; border: 1px solid #165b29; padding: 5px 8px; margin: 6px 0; font-weight: bold; font-style: italic; color: #111; }
        .items-box { border: 1px solid #165b29; padding: 6px; margin-bottom: 6px; }
        .items-col { width: 50%; vertical-align: top; padding-right: 8px; }
        .item-row { padding: 1.5px 0; font-size: 9px; }
        .chk { display: inline-block; width: 9px; height: 9px; border: 1px solid #165b29; text-align: center; line-height: 9px; font-size: 8px; margin-right: 4px; }
        .chk-on { background: #165b29; color: #fff; font-weight: bold; }
        .total-box { border: 2px solid #165b29; background: #e8f5e9; padding: 4px 8px; font-size: 12px; font-weight: bold; text-align: right; color: #111; margin-top: 6px; }
        .sign-cell { width: 24%; text-align: center; font-size: 9px; font-weight: bold; vertical-align: bottom; }
        .doa-cell { width: 52%; text-align: center; font-size: 7.5px; font-style: italic; padding: 0 8px; vertical-align: middle; }
        .bank-bar { border-top: 2px solid #165b29; margin-top: 6px; padding-top: 4px; text-align: center; font-size: 9px; font-weight: bold; }
    </style>
</head>
<body>
@php
    $logoFile = public_path('images/dsrp-logo.png');
    $logoDataUri = is_file($logoFile) ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($logoFile)) : null;
@endphp
<div class="frame">
    <div class="header-divider">
        <table class="header-table">
            <tr>
                <td style="width: 48%;">
                    @if($logoDataUri)
                        <img src="{{ $logoDataUri }}" alt="DSRP" style="height: 30px; margin-bottom: 3px;"><br>
                    @endif
                    <div class="inst-name">{{ strtoupper($institutionName) }}</div>
                    <div class="inst-sub">{{ $institutionAddress }}<br>WA: {{ $institutionWa }}</div>
                </td>
                <td style="width: 26%; text-align: center; padding-top: 6px;">
                    <div class="title">TANDA TERIMA</div>
                </td>
                <td style="width: 26%;">
                    <table class="meta-box">
                        <tr><td>No. INV</td><td style="text-align:right">{{ $donation->invoice_number }}</td></tr>
                        <tr><td>Tanggal</td><td style="text-align:right">{{ $donation->donation_date->format('d M Y') }}</td></tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>

    <table class="field-table">
        <tr>
            <td style="width: 115px;">Sudah Terima Dari</td>
            <td style="width: 8px;">:</td>
            <td class="field-value">{{ $donation->donor_name }}</td>
        </tr>
        <tr>
            <td>Nomor HP / WA</td>
            <td>:</td>
            <td class="field-value">{{ $donation->donor_phone ?: '-' }}</td>
        </tr>
        <tr>
            <td>Pembayaran Via</td>
            <td>:</td>
            <td class="field-value">{{ $donation->payment_channel_name }} ({{ ucfirst($donation->verification_status) }})</td>
        </tr>
    </table>

    <div class="terbilang">
        Terbilang : {{ $terbilang }}
    </div>

    @php
        $totalPackages = count($allPackages);
        $half = (int) ceil($totalPackages / 2);
        $leftPackages = array_slice($allPackages, 0, $half);
        $rightPackages = array_slice($allPackages, $half);
    @endphp

    <div class="items-box">
        <table>
            <tr>
                <td class="items-col">
                    <div style="font-weight:bold; text-decoration:underline; margin-bottom:4px;">Jenis Donasi :</div>
                    @foreach($leftPackages as $idx => $pkgName)
                        @php $nominal = $purchasedItems[$pkgName] ?? 0; @endphp
                        <div class="item-row">
                            <span class="chk {{ $nominal > 0 ? 'chk-on' : '' }}">{{ $nominal > 0 ? 'v' : ' ' }}</span>
                            {{ ($idx + 1) . '. ' . $pkgName }}
                            @if($nominal > 0)
                                <strong style="float:right;">Rp {{ number_format($nominal, 0, ',', '.') }}</strong>
                            @endif
                        </div>
                    @endforeach
                </td>
                <td class="items-col" style="padding-right:0;">
                    <div style="height:16px;"></div>
                    @foreach($rightPackages as $idx => $pkgName)
                        @php $nominal = $purchasedItems[$pkgName] ?? 0; @endphp
                        <div class="item-row">
                            <span class="chk {{ $nominal > 0 ? 'chk-on' : '' }}">{{ $nominal > 0 ? 'v' : ' ' }}</span>
                            {{ ($half + $idx + 1) . '. ' . $pkgName }}
                            @if($nominal > 0)
                                <strong style="float:right;">Rp {{ number_format($nominal, 0, ',', '.') }}</strong>
                            @endif
                        </div>
                    @endforeach
                    <div class="total-box">JUMLAH &nbsp;&nbsp; Rp {{ number_format($donation->total_amount, 0, ',', '.') }}</div>
                </td>
            </tr>
        </table>
    </div>

    <table>
        <tr>
            <td class="sign-cell">
                Yang Menerima
                <div style="height:26px; color:#888; font-weight:normal; padding-top:8px;">(Digital)</div>
                ({{ $donation->user?->name ?? $donation->relawan_name_snapshot ?? 'Admin DSRP' }})
            </td>
            <td class="doa-cell">
                "Semoga Allah memberi pahala kepada Bapak/Ibu atas apa yang telah diberikan dan mensucikan harta yang masih tersisa."
            </td>
            <td class="sign-cell">
                Donatur
                <div style="height:26px;"></div>
                ({{ $donation->donor_name }})
            </td>
        </tr>
    </table>

    <div class="bank-bar">{{ $bankInfo }}</div>
</div>
</body>
</html>
