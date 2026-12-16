import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';
import '../config/app_config.dart';
import '../services/api_service.dart';
import '../utils/formatters.dart';
import '../widgets/mobile_frame.dart';

enum _ZakatMode { penghasilan, perdagangan, perusahaan, emas }

class ZakatScreen extends StatefulWidget {
  final VoidCallback? onPayDonation;
  final bool embedded;
  const ZakatScreen({super.key, this.onPayDonation, this.embedded = false});

  @override
  State<ZakatScreen> createState() => _ZakatScreenState();
}

class _ZakatScreenState extends State<ZakatScreen> {
  _ZakatMode _mode = _ZakatMode.penghasilan;

  // Penghasilan
  final _incomeCtrl = TextEditingController();
  final _bonusCtrl = TextEditingController();
  final _incomeDebtCtrl = TextEditingController();

  // Perdagangan
  final _modalCtrl = TextEditingController();
  final _cashCtrl = TextEditingController();
  final _piutangCtrl = TextEditingController();
  final _tradeDebtCtrl = TextEditingController();

  // Perusahaan
  final _corpAssetCtrl = TextEditingController();
  final _corpLiabilityCtrl = TextEditingController();

  // Emas
  final _goldGramCtrl = TextEditingController();
  final _goldPriceCtrl = TextEditingController();

  bool _loading = true;
  String _skRef = 'SK BAZNAS RI No. 15 Tahun 2026';
  int _monthlyNisab = 7640144;
  int _yearlyNisab = 91681728;
  int _goldPrice = 1350000;
  String _whatsapp = '6285384499599';

  @override
  void initState() {
    super.initState();
    _goldPriceCtrl.text = _goldPrice.toString();
    _loadSettings();
  }

  @override
  void dispose() {
    _incomeCtrl.dispose();
    _bonusCtrl.dispose();
    _incomeDebtCtrl.dispose();
    _modalCtrl.dispose();
    _cashCtrl.dispose();
    _piutangCtrl.dispose();
    _tradeDebtCtrl.dispose();
    _corpAssetCtrl.dispose();
    _corpLiabilityCtrl.dispose();
    _goldGramCtrl.dispose();
    _goldPriceCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadSettings() async {
    try {
      final master = await ApiService.instance.getMasterData();
      final z = master['zakat_settings'] as Map<String, dynamic>? ?? {};
      final inst = master['institution'] as Map<String, dynamic>? ?? {};
      if (!mounted) return;
      setState(() {
        _skRef = z['sk_reference']?.toString() ?? _skRef;
        _monthlyNisab = (z['monthly_nisab'] as num?)?.toInt() ?? _monthlyNisab;
        _yearlyNisab = (z['yearly_nisab'] as num?)?.toInt() ?? _yearlyNisab;
        _goldPrice = (z['gold_price_per_gram'] as num?)?.toInt() ?? _goldPrice;
        _goldPriceCtrl.text = _goldPrice.toString();
        final rawWa = (inst['whatsapp']?.toString() ?? _whatsapp).replaceAll(RegExp(r'[^0-9]'), '');
        if (rawWa.isNotEmpty) {
          _whatsapp = rawWa.startsWith('0') ? '62${rawWa.substring(1)}' : rawWa;
        }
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

  double _parseDouble(TextEditingController c) {
    final clean = c.text.replaceAll(',', '.').replaceAll(RegExp(r'[^0-9.]'), '');
    return double.tryParse(clean) ?? 0.0;
  }

  Future<void> _openPublicZakat({int? amount}) async {
    final web = await AppConfig.getWebBaseUrl();
    final url = amount != null && amount >= 10000
        ? '$web/program/zakat-maal-dsrp?amount=$amount'
        : '$web/kalkulator-zakat';
    await launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication);
  }

  Future<void> _confirmViaWhatsApp(String label, int amount) async {
    final msg = 'Assalamualaikum Admin DSRP, saya ingin menunaikan $label sebesar ${DsrpFormat.rupiah(amount)}.';
    final uri = Uri.parse('https://wa.me/$_whatsapp?text=${Uri.encodeComponent(msg)}');
    await launchUrl(uri, mode: LaunchMode.externalApplication);
  }

  @override
  Widget build(BuildContext context) {
    int netValue = 0;
    int nisabLabelValue = _monthlyNisab;
    bool wajibZakat = false;
    int zakatDue = 0;
    String modeLabel = 'Zakat Penghasilan';
    String netCaption = 'Penghasilan Bersih';

    switch (_mode) {
      case _ZakatMode.penghasilan:
        modeLabel = 'Zakat Penghasilan';
        netCaption = 'Penghasilan Bersih';
        nisabLabelValue = _monthlyNisab;
        netValue = (_parseInt(_incomeCtrl) + _parseInt(_bonusCtrl) - _parseInt(_incomeDebtCtrl)).clamp(0, 1 << 60);
        wajibZakat = netValue >= _monthlyNisab && netValue > 0;
        zakatDue = wajibZakat ? (netValue * 0.025).round() : 0;
        break;
      case _ZakatMode.perdagangan:
        modeLabel = 'Zakat Perdagangan';
        netCaption = 'Harta Niaga Bersih';
        nisabLabelValue = _yearlyNisab;
        netValue = (_parseInt(_modalCtrl) + _parseInt(_cashCtrl) + _parseInt(_piutangCtrl) - _parseInt(_tradeDebtCtrl))
            .clamp(0, 1 << 60);
        wajibZakat = netValue >= _yearlyNisab && netValue > 0;
        zakatDue = wajibZakat ? (netValue * 0.025).round() : 0;
        break;
      case _ZakatMode.perusahaan:
        modeLabel = 'Zakat Perusahaan';
        netCaption = 'Aset Lancar Bersih';
        nisabLabelValue = _yearlyNisab;
        netValue = (_parseInt(_corpAssetCtrl) - _parseInt(_corpLiabilityCtrl)).clamp(0, 1 << 60);
        wajibZakat = netValue >= _yearlyNisab && netValue > 0;
        zakatDue = wajibZakat ? (netValue * 0.025).round() : 0;
        break;
      case _ZakatMode.emas:
        modeLabel = 'Zakat Emas';
        netCaption = 'Nilai Emas Murni';
        final grams = _parseDouble(_goldGramCtrl);
        final pricePerGram = _parseInt(_goldPriceCtrl);
        nisabLabelValue = (85 * (pricePerGram > 0 ? pricePerGram : _goldPrice));
        netValue = (grams * pricePerGram).round();
        wajibZakat = grams >= 85.0 && netValue > 0;
        zakatDue = wajibZakat ? (netValue * 0.025).round() : 0;
        break;
    }

    final content = _loading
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
                        'Acuan emas ${DsrpFormat.rupiah(_goldPrice)}/gram • Kadar zakat 2,5%',
                        style: TextStyle(color: Colors.white.withValues(alpha: 0.9), fontSize: 12),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 14),
                Container(
                  padding: const EdgeInsets.all(4),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: const Color(0xFFDCE8D8)),
                  ),
                  child: Row(
                    children: [
                      _ModeTabButton(
                        label: 'Penghasilan',
                        active: _mode == _ZakatMode.penghasilan,
                        onTap: () => setState(() => _mode = _ZakatMode.penghasilan),
                      ),
                      _ModeTabButton(
                        label: 'Dagang',
                        active: _mode == _ZakatMode.perdagangan,
                        onTap: () => setState(() => _mode = _ZakatMode.perdagangan),
                      ),
                      _ModeTabButton(
                        label: 'Badan',
                        active: _mode == _ZakatMode.perusahaan,
                        onTap: () => setState(() => _mode = _ZakatMode.perusahaan),
                      ),
                      _ModeTabButton(
                        label: 'Emas',
                        active: _mode == _ZakatMode.emas,
                        onTap: () => setState(() => _mode = _ZakatMode.emas),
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
                      if (_mode == _ZakatMode.penghasilan) ...[
                        _NumberField(
                          controller: _incomeCtrl,
                          label: 'Penghasilan Rutin / Bulan',
                          onChanged: (_) => setState(() {}),
                        ),
                        const SizedBox(height: 12),
                        _NumberField(
                          controller: _bonusCtrl,
                          label: 'Bonus / Pendapatan Lainnya',
                          onChanged: (_) => setState(() {}),
                        ),
                        const SizedBox(height: 12),
                        _NumberField(
                          controller: _incomeDebtCtrl,
                          label: 'Hutang Jatuh Tempo (Opsional)',
                          onChanged: (_) => setState(() {}),
                        ),
                      ] else if (_mode == _ZakatMode.perdagangan) ...[
                        _NumberField(
                          controller: _modalCtrl,
                          label: 'Modal Putar / Stok Barang',
                          onChanged: (_) => setState(() {}),
                        ),
                        const SizedBox(height: 12),
                        _NumberField(
                          controller: _cashCtrl,
                          label: 'Kas & Saldo Bank',
                          onChanged: (_) => setState(() {}),
                        ),
                        const SizedBox(height: 12),
                        _NumberField(
                          controller: _piutangCtrl,
                          label: 'Piutang Lancar',
                          onChanged: (_) => setState(() {}),
                        ),
                        const SizedBox(height: 12),
                        _NumberField(
                          controller: _tradeDebtCtrl,
                          label: 'Hutang Jatuh Tempo',
                          onChanged: (_) => setState(() {}),
                        ),
                      ] else if (_mode == _ZakatMode.perusahaan) ...[
                        _NumberField(
                          controller: _corpAssetCtrl,
                          label: 'Total Aset Lancar',
                          onChanged: (_) => setState(() {}),
                        ),
                        const SizedBox(height: 12),
                        _NumberField(
                          controller: _corpLiabilityCtrl,
                          label: 'Kewajiban Jangka Pendek',
                          onChanged: (_) => setState(() {}),
                        ),
                      ] else ...[
                        _NumberField(
                          controller: _goldGramCtrl,
                          label: 'Berat Emas Murni (Minimal 85 Gram)',
                          prefixText: '',
                          suffixText: ' gram',
                          allowDecimal: true,
                          onChanged: (_) => setState(() {}),
                        ),
                        const SizedBox(height: 12),
                        _NumberField(
                          controller: _goldPriceCtrl,
                          label: 'Harga Emas per Gram',
                          onChanged: (_) => setState(() {}),
                        ),
                      ],
                      const Divider(height: 28),
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(
                            _mode == _ZakatMode.emas ? 'Nisab (85g Emas)' : 'Nisab Minimal',
                            style: const TextStyle(fontSize: 12, color: Colors.black54),
                          ),
                          Text(DsrpFormat.rupiah(nisabLabelValue), style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
                        ],
                      ),
                      const SizedBox(height: 8),
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(netCaption, style: const TextStyle(fontSize: 12, color: Colors.black54)),
                          Text(DsrpFormat.rupiah(netValue), style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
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
                            if (!wajibZakat && netValue > 0)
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
                      if (widget.onPayDonation != null) ...[
                        FilledButton.icon(
                          style: FilledButton.styleFrom(
                            backgroundColor: DsrpColors.forest,
                            padding: const EdgeInsets.symmetric(vertical: 13),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                          ),
                          onPressed: () {
                            if (!widget.embedded) {
                              Navigator.of(context).pop();
                            }
                            widget.onPayDonation!();
                          },
                          icon: const Icon(Icons.add_circle_outline, size: 17),
                          label: const Text('Catat Setoran Zakat di Aplikasi', style: TextStyle(fontWeight: FontWeight.w800)),
                        ),
                        const SizedBox(height: 8),
                      ],
                      if (wajibZakat) ...[
                        FilledButton.icon(
                          style: FilledButton.styleFrom(
                            backgroundColor: DsrpColors.orange,
                            padding: const EdgeInsets.symmetric(vertical: 12),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                          ),
                          onPressed: () => _confirmViaWhatsApp(modeLabel, zakatDue),
                          icon: const Icon(Icons.chat_outlined, size: 17),
                          label: const Text('Konfirmasi Zakat via WhatsApp', style: TextStyle(fontWeight: FontWeight.w800)),
                        ),
                        const SizedBox(height: 8),
                      ],
                      OutlinedButton.icon(
                        onPressed: () => _openPublicZakat(amount: wajibZakat ? zakatDue : null),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: DsrpColors.forest,
                          side: const BorderSide(color: DsrpColors.green),
                          padding: const EdgeInsets.symmetric(vertical: 12),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                        icon: const Icon(Icons.open_in_new, size: 16),
                        label: const Text('Tunaikan Zakat Online di Website', style: TextStyle(fontWeight: FontWeight.w700)),
                      ),
                    ],
                  ),
                ),
              ],
            );

    if (widget.embedded) {
      return SafeArea(top: false, child: content);
    }

    return Scaffold(
      backgroundColor: DsrpColors.bg,
      appBar: AppBar(
        title: const Text('Kalkulator Zakat', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
        backgroundColor: DsrpColors.forest,
        foregroundColor: Colors.white,
        elevation: 0,
      ),
      body: content,
    );
  }
}

class _ModeTabButton extends StatelessWidget {
  final String label;
  final bool active;
  final VoidCallback onTap;

  const _ModeTabButton({
    required this.label,
    required this.active,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return Expanded(
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(10),
        child: Container(
          padding: const EdgeInsets.symmetric(vertical: 10),
          decoration: BoxDecoration(
            color: active ? DsrpColors.forest : Colors.transparent,
            borderRadius: BorderRadius.circular(10),
          ),
          alignment: Alignment.center,
          child: Text(
            label,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(
              fontSize: 11.5,
              fontWeight: FontWeight.w800,
              color: active ? Colors.white : Colors.grey.shade600,
            ),
          ),
        ),
      ),
    );
  }
}

class _NumberField extends StatelessWidget {
  final TextEditingController controller;
  final String label;
  final ValueChanged<String> onChanged;
  final String prefixText;
  final String? suffixText;
  final bool allowDecimal;

  const _NumberField({
    required this.controller,
    required this.label,
    required this.onChanged,
    this.prefixText = 'Rp ',
    this.suffixText,
    this.allowDecimal = false,
  });

  @override
  Widget build(BuildContext context) {
    return TextField(
      controller: controller,
      keyboardType: TextInputType.numberWithOptions(decimal: allowDecimal),
      onChanged: onChanged,
      decoration: InputDecoration(
        labelText: label,
        prefixText: prefixText.isEmpty ? null : prefixText,
        suffixText: suffixText,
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
