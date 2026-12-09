import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import '../models/dsrp_models.dart';
import '../services/api_service.dart';
import '../utils/formatters.dart';
import '../widgets/mobile_frame.dart';

class _DraftItem {
  DonationPackage? package;
  int qty = 1;
  final TextEditingController priceCtrl = TextEditingController();
}

class DonateTab extends StatefulWidget {
  final DonationModel? existing;
  final VoidCallback? onCancelEdit;
  final VoidCallback onSaved;

  const DonateTab({
    super.key,
    this.existing,
    this.onCancelEdit,
    required this.onSaved,
  });

  @override
  State<DonateTab> createState() => _DonateTabState();
}

class _DonateTabState extends State<DonateTab> {
  final _donorNameCtrl = TextEditingController();
  final _donorPhoneCtrl = TextEditingController();
  final _notesCtrl = TextEditingController();

  DateTime _selectedDate = DateTime.now();
  String _selectedSumber = 'Eksternal';
  PaymentChannel? _selectedChannel;

  List<DonationPackage> _packages = [];
  List<PaymentChannel> _channels = [];
  List<String> _sumberOptions = ['SDM', 'Wali Siswa', 'Eksternal'];
  final List<_DraftItem> _items = [_DraftItem()];

  XFile? _proofFile;
  bool _loadingMaster = true;
  bool _submitting = false;
  bool _aiEnabled = false;
  bool _analyzingAi = false;
  Map<String, dynamic>? _ocrResult;

  @override
  void initState() {
    super.initState();
    _loadMaster();
  }

  @override
  void dispose() {
    _donorNameCtrl.dispose();
    _donorPhoneCtrl.dispose();
    _notesCtrl.dispose();
    for (final item in _items) {
      item.priceCtrl.dispose();
    }
    super.dispose();
  }

  Future<void> _loadMaster() async {
    try {
      final results = await Future.wait([
        ApiService.instance.getMasterData(),
        ApiService.instance.isAiEnabled(),
      ]);
      final master = results[0] as Map<String, dynamic>;
      if (!mounted) return;

      final pkgs = master['packages'] as List<DonationPackage>;
      final chans = master['channels'] as List<PaymentChannel>;
      final sumbers = master['sumber_options'] as List<String>;
      final existing = widget.existing;

      setState(() {
        _packages = pkgs;
        _channels = chans;
        _sumberOptions = sumbers;

        if (existing != null) {
          _donorNameCtrl.text = existing.donorName;
          _donorPhoneCtrl.text = existing.donorPhone ?? '';
          _notesCtrl.text = existing.notes ?? '';
          _selectedDate = DateTime.tryParse(existing.donationDate) ?? DateTime.now();
          if (existing.sumberDonasi != null && sumbers.contains(existing.sumberDonasi)) {
            _selectedSumber = existing.sumberDonasi!;
          }
          _selectedChannel = chans.cast<PaymentChannel?>().firstWhere(
                (c) => c?.name == existing.paymentChannelName,
                orElse: () => chans.isNotEmpty ? chans.first : null,
              );

          for (final old in _items) {
            old.priceCtrl.dispose();
          }
          _items.clear();
          if (existing.items.isNotEmpty) {
            for (final it in existing.items) {
              final draft = _DraftItem()
                ..qty = it.qty
                ..package = pkgs.cast<DonationPackage?>().firstWhere(
                      (p) => p?.id == it.donationPackageId || p?.name == it.itemName,
                      orElse: () => pkgs.isNotEmpty ? pkgs.first : null,
                    );
              draft.priceCtrl.text = it.unitPrice.toString();
              _items.add(draft);
            }
          } else {
            _items.add(_DraftItem());
          }
        } else {
          _selectedChannel = chans.isNotEmpty ? chans.first : null;
          _selectedSumber = sumbers.contains('Eksternal') ? 'Eksternal' : sumbers.first;
        }

        _aiEnabled = results[1] as bool;
        _loadingMaster = false;
      });
    } catch (e) {
      if (mounted) {
        setState(() => _loadingMaster = false);
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    }
  }

  int get _grandTotal {
    var sum = 0;
    for (final row in _items) {
      final price = int.tryParse(row.priceCtrl.text.replaceAll(RegExp(r'[^0-9]'), '')) ?? 0;
      sum += price * row.qty;
    }
    return sum;
  }

  Future<void> _pickProof(ImageSource source) async {
    final picked = await ImagePicker().pickImage(source: source, imageQuality: 80, maxWidth: 1600);
    if (picked != null && mounted) {
      setState(() {
        _proofFile = picked;
        _ocrResult = null;
      });
    }
  }

  Future<void> _analyzeProofWithGemini() async {
    if (_proofFile == null) return;
    setState(() => _analyzingAi = true);
    try {
      final result = await ApiService.instance.analyzeProofWithAi(
        _proofFile!,
        expectedAmount: _grandTotal > 0 ? _grandTotal : null,
      );
      if (!mounted) return;
      setState(() => _ocrResult = result);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    } finally {
      if (mounted) setState(() => _analyzingAi = false);
    }
  }

  Future<void> _submit() async {
    if (_donorNameCtrl.text.trim().isEmpty || _selectedChannel == null) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Nama donatur dan kanal pembayaran wajib diisi.')));
      return;
    }

    final payloadItems = <Map<String, dynamic>>[];
    for (final row in _items) {
      final price = int.tryParse(row.priceCtrl.text.replaceAll(RegExp(r'[^0-9]'), '')) ?? 0;
      if (row.package != null && price > 0) {
        payloadItems.add({
          'donation_package_id': row.package!.id,
          'unit_price': price,
          'qty': row.qty,
        });
      }
    }

    if (payloadItems.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Isi minimal satu item donasi dengan nominal valid.')));
      return;
    }

    setState(() => _submitting = true);
    try {
      final dateStr = '${_selectedDate.year}-${_selectedDate.month.toString().padLeft(2, '0')}-${_selectedDate.day.toString().padLeft(2, '0')}';
      await ApiService.instance.submitDonation(
        editId: widget.existing?.id,
        donationDate: dateStr,
        sumberDonasi: _selectedSumber,
        paymentChannelId: _selectedChannel!.id,
        donorName: _donorNameCtrl.text.trim(),
        donorPhone: _donorPhoneCtrl.text.trim(),
        notes: _notesCtrl.text.trim(),
        items: payloadItems,
        proofFile: _proofFile,
      );

      if (!mounted) return;
      _donorNameCtrl.clear();
      _donorPhoneCtrl.clear();
      _notesCtrl.clear();
      setState(() {
        _proofFile = null;
        _ocrResult = null;
        _items.clear();
        _items.add(_DraftItem());
      });
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(widget.existing != null ? 'Laporan berhasil diperbarui!' : 'Laporan donasi berhasil disimpan!')),
      );
      widget.onSaved();
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loadingMaster) {
      return const Center(child: CircularProgressIndicator());
    }

    final isEdit = widget.existing != null;

    return SafeArea(
      top: false,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Container(
            margin: const EdgeInsets.only(bottom: 14),
            padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 15),
            decoration: BoxDecoration(
              gradient: DsrpColors.gradient,
              borderRadius: BorderRadius.circular(20),
            ),
            child: const Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('PORTAL ZISWAF', style: TextStyle(color: DsrpColors.orange, fontSize: 10, fontWeight: FontWeight.w800)),
                SizedBox(height: 2),
                Text('Input Laporan Donasi', style: TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800)),
                SizedBox(height: 2),
                Text('Multi-item paket donasi, bukti transfer & analisa Gemini AI', style: TextStyle(color: Colors.white70, fontSize: 11.5)),
              ],
            ),
          ),
          Container(
            padding: const EdgeInsets.all(18),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(20),
              border: Border.all(color: const Color(0xFFDCE8D8)),
              boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.04), blurRadius: 12)],
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        isEdit
                            ? 'Edit Laporan (${widget.existing!.invoiceNumber})'
                            : 'Input Laporan Donasi (Multi Item)',
                        style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
                      ),
                    ),
                    if (isEdit && widget.onCancelEdit != null)
                      TextButton(onPressed: widget.onCancelEdit, child: const Text('Batal')),
                  ],
                ),
                const SizedBox(height: 16),

                InkWell(
                  onTap: () async {
                    final picked = await showDatePicker(
                      context: context,
                      initialDate: _selectedDate,
                      firstDate: DateTime(2024),
                      lastDate: DateTime(2030),
                    );
                    if (picked != null) setState(() => _selectedDate = picked);
                  },
                  child: InputDecorator(
                    decoration: InputDecoration(
                      labelText: 'Tanggal Donasi',
                      border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                      suffixIcon: const Icon(Icons.calendar_today_outlined, size: 18),
                    ),
                    child: Text('${_selectedDate.day}/${_selectedDate.month}/${_selectedDate.year}'),
                  ),
                ),
                const SizedBox(height: 14),

                DropdownButtonFormField<String>(
                  initialValue: _selectedSumber,
                  decoration: InputDecoration(
                    labelText: 'Sumber Donasi',
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  items: _sumberOptions.map((s) => DropdownMenuItem(value: s, child: Text(s))).toList(),
                  onChanged: (v) => setState(() => _selectedSumber = v ?? _selectedSumber),
                ),
                const SizedBox(height: 16),

                const Text('Rincian Donasi', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 14)),
                const SizedBox(height: 8),

                ..._items.asMap().entries.map((entry) {
                  final idx = entry.key;
                  final row = entry.value;
                  final unit = int.tryParse(row.priceCtrl.text.replaceAll(RegExp(r'[^0-9]'), '')) ?? 0;
                  final sub = unit * row.qty;

                  return Container(
                    margin: const EdgeInsets.only(bottom: 10),
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: const Color(0xFFFAFAFA),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: Colors.grey.shade200),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        DropdownButtonFormField<DonationPackage>(
                          initialValue: row.package,
                          isExpanded: true,
                          decoration: InputDecoration(
                            labelText: 'Jenis Donasi',
                            filled: true,
                            fillColor: Colors.white,
                            border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                            isDense: true,
                          ),
                          items: _packages.map((p) => DropdownMenuItem(value: p, child: Text(p.name, overflow: TextOverflow.ellipsis))).toList(),
                          onChanged: (pkg) {
                            setState(() {
                              row.package = pkg;
                              if (pkg != null && pkg.defaultPrice > 0) {
                                row.priceCtrl.text = pkg.defaultPrice.toString();
                              }
                            });
                          },
                        ),
                        const SizedBox(height: 10),
                        Row(
                          children: [
                            SizedBox(
                              width: 82,
                              child: DropdownButtonFormField<int>(
                                initialValue: row.qty,
                                decoration: InputDecoration(
                                  labelText: 'Qty',
                                  filled: true,
                                  fillColor: Colors.white,
                                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                                  isDense: true,
                                ),
                                items: List.generate(30, (i) => i + 1).map((q) => DropdownMenuItem(value: q, child: Text('$q'))).toList(),
                                onChanged: (q) => setState(() => row.qty = q ?? 1),
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: TextField(
                                controller: row.priceCtrl,
                                keyboardType: TextInputType.number,
                                onChanged: (_) => setState(() {}),
                                decoration: InputDecoration(
                                  labelText: 'Nominal',
                                  filled: true,
                                  fillColor: Colors.white,
                                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                                  isDense: true,
                                ),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 8),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Text(DsrpFormat.rupiah(sub), style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13.5)),
                            if (_items.length > 1)
                              FilledButton.icon(
                                style: FilledButton.styleFrom(
                                  backgroundColor: const Color(0xFFF44336),
                                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                                  minimumSize: Size.zero,
                                ),
                                onPressed: () => setState(() => _items.removeAt(idx)),
                                icon: const Icon(Icons.delete_outline, size: 16),
                                label: const Text('Hapus', style: TextStyle(fontSize: 11)),
                              ),
                          ],
                        ),
                      ],
                    ),
                  );
                }),

                Align(
                  alignment: Alignment.centerLeft,
                  child: FilledButton.icon(
                    style: FilledButton.styleFrom(backgroundColor: DsrpColors.orange),
                    onPressed: () => setState(() => _items.add(_DraftItem())),
                    icon: const Icon(Icons.add_circle, size: 17),
                    label: const Text('Tambah Item Lain', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 12.5)),
                  ),
                ),

                const SizedBox(height: 12),

                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                  decoration: BoxDecoration(color: DsrpColors.bgLight, borderRadius: BorderRadius.circular(12)),
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.end,
                    children: [
                      Text(
                        'Total: ${DsrpFormat.rupiah(_grandTotal)}',
                        style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 18, color: DsrpColors.green),
                      ),
                    ],
                  ),
                ),

                const SizedBox(height: 16),

                DropdownButtonFormField<PaymentChannel>(
                  initialValue: _selectedChannel,
                  decoration: InputDecoration(
                    labelText: 'Tujuan Transfer / Pembayaran',
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  items: _channels.map((c) => DropdownMenuItem(value: c, child: Text(c.name))).toList(),
                  onChanged: (v) => setState(() => _selectedChannel = v),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: _donorNameCtrl,
                  decoration: InputDecoration(
                    labelText: 'Nama Donatur',
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: _donorPhoneCtrl,
                  keyboardType: TextInputType.phone,
                  decoration: InputDecoration(
                    labelText: 'Nomor HP / WA',
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: _notesCtrl,
                  maxLines: 3,
                  decoration: InputDecoration(
                    labelText: 'Keterangan',
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                ),
                const SizedBox(height: 14),

                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: Colors.grey.shade300),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Text(
                        _proofFile != null
                            ? 'Bukti terpilih: ${_proofFile!.name}'
                            : (isEdit && widget.existing!.proofImageUrl != null ? 'Bukti tersimpan (pilih baru jika ganti)' : 'Bukti Transfer (Wajib)'),
                        style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600),
                      ),
                      const SizedBox(height: 8),
                      Row(
                        children: [
                          Expanded(
                            child: OutlinedButton.icon(
                              onPressed: () => _pickProof(ImageSource.gallery),
                              icon: const Icon(Icons.photo_library_outlined, size: 17),
                              label: const Text('Galeri'),
                            ),
                          ),
                          const SizedBox(width: 8),
                          Expanded(
                            child: OutlinedButton.icon(
                              onPressed: () => _pickProof(ImageSource.camera),
                              icon: const Icon(Icons.camera_alt_outlined, size: 17),
                              label: const Text('Kamera'),
                            ),
                          ),
                        ],
                      ),
                      if (_aiEnabled && _proofFile != null) ...[
                        const SizedBox(height: 8),
                        FilledButton.tonalIcon(
                          onPressed: _analyzingAi ? null : _analyzeProofWithGemini,
                          icon: const Icon(Icons.auto_awesome, color: DsrpColors.orange),
                          label: Text(_analyzingAi ? 'Mengekstrak struk dengan Gemini...' : 'Cek Nominal Struk via Gemini AI'),
                        ),
                      ],
                      if (_ocrResult != null) ...[
                        const SizedBox(height: 8),
                        Container(
                          padding: const EdgeInsets.all(10),
                          decoration: BoxDecoration(
                            color: (_ocrResult!['amount_matches'] == false) ? Colors.red.shade50 : Colors.amber.shade50,
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: Text(
                            'Gemini OCR: Terdeteksi ${_ocrResult!['detected_amount'] != null ? DsrpFormat.rupiah(_ocrResult!['detected_amount'] as num) : '-'} '
                            '(${_ocrResult!['payment_channel'] ?? '-'})\n${_ocrResult!['summary'] ?? ''}',
                            style: const TextStyle(fontSize: 12),
                          ),
                        ),
                      ],
                    ],
                  ),
                ),

                const SizedBox(height: 18),
                InkWell(
                  onTap: _submitting ? null : _submit,
                  borderRadius: BorderRadius.circular(14),
                  child: Container(
                    padding: const EdgeInsets.symmetric(vertical: 16),
                    decoration: BoxDecoration(
                      gradient: DsrpColors.gradient,
                      borderRadius: BorderRadius.circular(14),
                    ),
                    child: Center(
                      child: _submitting
                          ? const SizedBox(height: 18, width: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                          : Text(
                              isEdit ? 'PERBARUI LAPORAN' : 'SIMPAN LAPORAN',
                              style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 15),
                            ),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
