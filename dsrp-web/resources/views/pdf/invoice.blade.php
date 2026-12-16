<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tanda Terima {{ $donation->invoice_number }}</title>
    <style>
        @page { margin: 8mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #1a5d1a; font-size: 9.5px; margin: 0; }
        .frame { border: 2px solid #1a5d1a; padding: 8px 10px; }
        table { width: 100%; border-collapse: collapse; }
        .header-divider { border-bottom: 2px solid #1a5d1a; padding-bottom: 5px; margin-bottom: 5px; }
        .inst-name { font-size: 9.5px; font-weight: bold; }
        .inst-sub { font-size: 7.5px; line-height: 1.25; }
        .title { font-size: 14px; font-weight: bold; text-decoration: underline; text-align: center; }
        .bismillah { font-size: 8.5px; color: #1a5d1a; margin-bottom: 2px; font-style: italic; text-align: center; }
        .meta-box { border: 1.2px solid #1a5d1a; font-size: 8.5px; font-weight: bold; }
        .meta-box td { border-bottom: 1px solid #1a5d1a; padding: 2px 5px; }
        .meta-box tr:last-child td { border-bottom: none; }
        .field-table td { padding: 2px 0; font-size: 9.5px; font-weight: bold; }
        .field-value { border-bottom: 1px dotted #1a5d1a; color: #111; padding-left: 5px; }
        .terbilang { background: #e8f5e9; border: 1px solid #1a5d1a; padding: 4px 8px; margin: 5px 0; font-weight: bold; font-style: italic; color: #111; }
        .items-box { border: 1px solid #1a5d1a; padding: 6px; margin-bottom: 6px; position: relative; }
        .items-col { width: 50%; vertical-align: top; padding-right: 8px; }
        .item-row { padding: 1.5px 0; font-size: 8.5px; }
        .chk { display: inline-block; width: 9px; height: 9px; border: 1px solid #1a5d1a; text-align: center; line-height: 9px; font-size: 7.5px; margin-right: 4px; }
        .chk-on { background: #1a5d1a; color: #fff; font-weight: bold; }
        .total-box { border: 2px solid #1a5d1a; background: #e8f5e9; padding: 4px 8px; font-size: 11px; font-weight: bold; text-align: right; color: #111; margin-top: 6px; }
        .sign-cell { width: 25%; text-align: center; font-size: 8.5px; font-weight: bold; vertical-align: bottom; }
        .doa-cell { width: 50%; text-align: center; font-size: 7.5px; font-style: italic; padding: 0 8px; vertical-align: middle; color: #1a5d1a; }
        .bank-bar { border-top: 2px solid #1a5d1a; margin-top: 5px; padding-top: 4px; text-align: center; font-size: 8.5px; font-weight: bold; }
    </style>
</head>
<body>
@php
    $logoFile = public_path('images/dsrp-logo.png');
    $yakesmaFile = public_path('images/yakesma-logo.png');
    $logoDataUri = is_file($logoFile) ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($logoFile)) : null;
    $yakesmaDataUri = is_file($yakesmaFile) ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($yakesmaFile)) : null;
@endphp
<div class="frame">
    <div class="header-divider">
        <table>
            <tr>
                <td style="width: 48%; vertical-align: top;">
                    <div style="margin-bottom: 3px;">
                        @if($logoDataUri)
                            <img src="{{ $logoDataUri }}" alt="DSRP" style="height: 28px; vertical-align: middle; margin-right: 6px;">
                        @endif
                        @if($yakesmaDataUri)
                            <img src="{{ $yakesmaDataUri }}" alt="Yakesma" style="height: 24px; vertical-align: middle;">
                        @endif
                    </div>
                    <div class="inst-name">{{ strtoupper($institutionName) }}</div>
                    <div class="inst-sub">{{ $institutionAddress }}<br>WA: {{ $institutionWa }}</div>
                </td>
                <td style="width: 26%; text-align: center; vertical-align: middle;">
                    <div class="bismillah">Bismillahirrahmanirrahim</div>
                    <div class="title">TANDA TERIMA</div>
                </td>
                <td style="width: 26%; vertical-align: top;">
                    <table class="meta-box">
                        <tr><td>Nomor:</td><td style="text-align:right">{{ $donation->invoice_number }}</td></tr>
                        <tr><td>TGL:</td><td style="text-align:right">{{ $donation->donation_date->format('d M Y') }}</td></tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>

    <table class="field-table">
        <tr>
            <td style="width: 112px;">Sudah Terima Dari</td>
            <td style="width: 8px;">:</td>
            <td class="field-value">{{ $donation->donor_name }}</td>
        </tr>
        <tr>
            <td>Nomor HP/WA</td>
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
        Terbilang : &nbsp; {{ $terbilang }}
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
                                <strong style="float:right; color:#111;">Rp {{ number_format($nominal, 0, ',', '.') }}</strong>
                            @endif
                        </div>
                    @endforeach
                </td>
                <td class="items-col" style="padding-right:0;">
                    <div style="height:14px;"></div>
                    @foreach($rightPackages as $idx => $pkgName)
                        @php $nominal = $purchasedItems[$pkgName] ?? 0; @endphp
                        <div class="item-row">
                            <span class="chk {{ $nominal > 0 ? 'chk-on' : '' }}">{{ $nominal > 0 ? 'v' : ' ' }}</span>
                            {{ ($half + $idx + 1) . '. ' . $pkgName }}
                            @if($nominal > 0)
                                <strong style="float:right; color:#111;">Rp {{ number_format($nominal, 0, ',', '.') }}</strong>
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
            <td class="sign-cell" style="vertical-align: top;">
                <div>Yang Menerima</div>
                @if(!empty($qrCodeDataUri))
                    <div style="margin: 3px auto 2px; text-align: center;">
                        <img src="{{ $qrCodeDataUri }}" alt="QR Validasi" style="width: 52px; height: 52px; border: 1px solid #1a5d1a; padding: 1px; background: #fff;">
                        <div style="font-size: 6.5px; color: #144d17; font-weight: bold; line-height: 1.15; margin-top: 1px;">
                            Scan Cek Keaslian &bull; {{ strtoupper(substr($verificationCode ?? '', 0, 8)) }}
                        </div>
                    </div>
                @else
                    <div style="height: 36px;"></div>
                @endif
                <div>( {{ $donation->user?->name ?? $donation->relawan_name_snapshot ?? 'Admin DSRP' }} )</div>
            </td>
            <td class="doa-cell">
                "Semoga Allah memberi pahala kepada Bapak/Ibu atas apa yang telah diberikan dan semoga Allah memberikan apa saja yang masih tersisa dan mensucikannya."<br>
                <small>*Insyaa Allah dana yang diberikan Muzaki bersumber dari dana yang halal*</small>
            </td>
            <td class="sign-cell" style="vertical-align: top;">
                <div>Donatur</div>
                <div style="height: 58px;"></div>
                <div>( {{ $donation->donor_name }} )</div>
            </td>
        </tr>
    </table>

    <div class="bank-bar">{{ $bankInfo }}</div>
</div>
</body>
</html>
