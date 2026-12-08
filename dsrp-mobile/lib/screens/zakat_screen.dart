import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';
import '../services/api_service.dart';
import '../utils/formatters.dart';
import '../widgets/mobile_frame.dart';

class ZakatScreen extends StatefulWidget {
  const ZakatScreen({super.key});

  @override
  State<ZakatScreen> createState() => _ZakatScreenState();
}

class _ZakatScreenState extends State<ZakatScreen> {
  final _incomeCtrl = TextEditingController();
  final _bonusCtrl = TextEditingController();
  final _assetCtrl = TextEditingController();
  final _debtCtrl = TextEditingController();

  bool _loading = true;
  bool _isMaalMode = false;
  String _skRef = 'SK BAZNAS RI No. 15 Tahun 2026';
  int _monthlyNisab = 7640144;
  int _yearlyNisab = 91681728;
  int _goldPrice = 1350000;

  @override
  void initState() {
    super.initState();
    _loadSettings();
  }

  @override
  void dispose() {
    _incomeCtrl.dispose();
    _bonusCtrl.dispose();
    _assetCtrl.dispose();
    _debtCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadSettings() async {
    try {
      final master = await ApiService.instance.getMasterData();
      final z = master['zakat_settings'] as Map<String, dynamic>? ?? {};
      if (!mounted) return;
      setState(() {
        _skRef = z['sk_reference']?.toString() ?? _skRef;
        _monthlyNisab = (z['monthly_nisab'] as num?)?.toInt() ?? _monthlyNisab;
        _yearlyNisab = (z['yearly_nisab'] as num?)?.toInt() ?? _yearlyNisab;
        _goldPrice = (z['gold_price_per_gram'] as num?)?.toInt() ?? _goldPrice;
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  int _parseInt(TextEditingController c) {
    final clean = c.text.replaceAll(RegExp(r'[^0-9]'), '');
    return int.tryParse(clean) ?? 0;
  }

  Future<void> _openPublicZakat() async {
    final uri = Uri.parse('https://dsrp.or.id/kalkulator-zakat');
    await launchUrl(uri, mode: LaunchMode.externalApplication);
  }

  @override
  Widget build(BuildContext context) {
    final totalIncome = _parseInt(_incomeCtrl) + _parseInt(_bonusCtrl);
    final netAssets = (_parseInt(_assetCtrl) - _parseInt(_debtCtrl)).clamp(0, 1 << 60);
    final activeTotal = _isMaalMode ? netAssets : totalIncome;
    final activeNisab = _isMaalMode ? _yearlyNisab : _monthlyNisab;
    final wajibZakat = activeTotal >= activeNisab && activeTotal > 0;
    final zakatDue = wajibZakat ? (activeTotal * 0.025).round() : 0;

    return Scaffold(
      backgroundColor: DsrpColors.bg,
      appBar: AppBar(
        title: const Text('Kalkulator Zakat', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
        backgroundColor: DsrpColors.forest,
        foregroundColor: Colors.white,
        elevation: 0,
      ),
      body: MobileViewportShell(
        child: _loading
            ? const Center(child: CircularProgressIndicator())
            : ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      gradient: DsrpColors.gradient,
                      borderRadius: BorderRadius.circular(18),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                          decoration: BoxDecoration(
                            color: DsrpColors.orange,
                            borderRadius: BorderRadius.circular(20),
                          ),
                          child: Text(
                            _skRef,
                            style: const TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.w800),
                          ),
                        ),
                        const SizedBox(height: 10),
                        const Text(
                          'Hitung Kewajiban Zakat Anda',
                          style: TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          'Acuan emas ${DsrpFormat.rupiah(_goldPrice)}/gram • Nisab 2,5%',
                          style: TextStyle(color: Colors.white.withValues(alpha: 0.9), fontSize: 12),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 14),
                  Container(
                    padding: const EdgeInsets.all(5),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: const Color(0xFFDCE8D8)),
                    ),
                    child: Row(
                      children: [
                        Expanded(
                          child: InkWell(
                            onTap: () => setState(() => _isMaalMode = false),
                            borderRadius: BorderRadius.circular(10),
                            child: Container(
                              padding: const EdgeInsets.symmetric(vertical: 10),
                              decoration: BoxDecoration(
                                color: !_isMaalMode ? DsrpColors.forest : Colors.transparent,
                                borderRadius: BorderRadius.circular(10),
                              ),
                              alignment: Alignment.center,
                              child: Text(
                                'Zakat Penghasilan',
                                style: TextStyle(
                                  fontSize: 12.5,
                                  fontWeight: FontWeight.w800,
                                  color: !_isMaalMode ? Colors.white : Colors.grey.shade600,
                                ),
                              ),
                            ),
                          ),
                        ),
                        Expanded(
                          child: InkWell(
                            onTap: () => setState(() => _isMaalMode = true),
                            borderRadius: BorderRadius.circular(10),
                            child: Container(
                              padding: const EdgeInsets.symmetric(vertical: 10),
                              decoration: BoxDecoration(
                                color: _isMaalMode ? DsrpColors.forest : Colors.transparent,
                                borderRadius: BorderRadius.circular(10),
                              ),
                              alignment: Alignment.center,
                              child: Text(
                                'Zakat Maal (Harta)',
                                style: TextStyle(
                                  fontSize: 12.5,
                                  fontWeight: FontWeight.w800,
                                  color: _isMaalMode ? Colors.white : Colors.grey.shade600,
                                ),
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 14),
                  Container(
                    padding: const EdgeInsets.all(18),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(18),
                      border: Border.all(color: const Color(0xFFDCE8D8)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        if (!_isMaalMode) ...[
                          _NumberField(
                            controller: _incomeCtrl,
                            label: 'Penghasilan Rutin / Bulan (Rp)',
                            onChanged: (_) => setState(() {}),
                          ),
                          const SizedBox(height: 12),
                          _NumberField(
                            controller: _bonusCtrl,
                            label: 'Bonus / Pendapatan Lainnya (Rp)',
                            onChanged: (_) => setState(() {}),
                          ),
                        ] else ...[
                          _NumberField(
                            controller: _assetCtrl,
                            label: 'Total Simpanan / Emas / Saham 1 Tahun (Rp)',
                            onChanged: (_) => setState(() {}),
                          ),
                          const SizedBox(height: 12),
                          _NumberField(
                            controller: _debtCtrl,
                            label: 'Hutang Jatuh Tempo (Rp)',
                            onChanged: (_) => setState(() {}),
                          ),
                        ],
                        const Divider(height: 28),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            const Text('Nisab Minimal', style: TextStyle(fontSize: 12, color: Colors.black54)),
                            Text(DsrpFormat.rupiah(activeNisab), style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
                          ],
                        ),
                        const SizedBox(height: 8),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Text(_isMaalMode ? 'Harta Bersih' : 'Total Penghasilan', style: const TextStyle(fontSize: 12, color: Colors.black54)),
                            Text(DsrpFormat.rupiah(activeTotal), style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
                          ],
                        ),
                        const SizedBox(height: 12),
                        Container(
                          padding: const EdgeInsets.all(14),
                          decoration: BoxDecoration(
                            color: wajibZakat ? DsrpColors.bgLight : const Color(0xFFFFF8ED),
                            borderRadius: BorderRadius.circular(14),
                            border: Border.all(color: wajibZakat ? DsrpColors.leafBright : const Color(0xFFFFCC80)),
                          ),
                          child: Column(
                            children: [
                              Text(
                                wajibZakat ? 'WAJIB ZAKAT (2,5%)' : 'BELUM MENCAPAI NISAB',
                                style: TextStyle(
                                  fontSize: 11.5,
                                  fontWeight: FontWeight.w800,
                                  color: wajibZakat ? DsrpColors.forest : const Color(0xFFC75B00),
                                ),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                DsrpFormat.rupiah(zakatDue),
                                style: TextStyle(
                                  fontSize: 22,
                                  fontWeight: FontWeight.w900,
                                  color: wajibZakat ? DsrpColors.forest : const Color(0xFFE65100),
                                ),
                              ),
                              if (!wajibZakat && activeTotal > 0)
                                const Padding(
                                  padding: EdgeInsets.only(top: 4),
                                  child: Text(
                                    'Anda tetap dapat menunaikan Infaq / Shodaqoh terbaik.',
                                    textAlign: TextAlign.center,
                                    style: TextStyle(fontSize: 11.5, color: Colors.black54),
                                  ),
                                ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 14),
                        OutlinedButton.icon(
                          onPressed: _openPublicZakat,
                          style: OutlinedButton.styleFrom(
                            foregroundColor: DsrpColors.forest,
                            side: const BorderSide(color: DsrpColors.green),
                            padding: const EdgeInsets.symmetric(vertical: 12),
                          ),
                          icon: const Icon(Icons.open_in_new, size: 16),
                          label: const Text('Buka di Website DSRP', style: TextStyle(fontWeight: FontWeight.w700)),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
      ),
    );
  }
}

class _NumberField extends StatelessWidget {
  final TextEditingController controller;
  final String label;
  final ValueChanged<String> onChanged;

  const _NumberField({
    required this.controller,
    required this.label,
    required this.onChanged,
  });

  @override
  Widget build(BuildContext context) {
    return TextField(
      controller: controller,
      keyboardType: TextInputType.number,
      onChanged: onChanged,
      decoration: InputDecoration(
        labelText: label,
        prefixText: 'Rp ',
        filled: true,
        fillColor: const Color(0xFFF8FAF8),
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: Color(0xFFDCE8D8)),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: DsrpColors.green, width: 1.5),
        ),
      ),
    );
  }
}
