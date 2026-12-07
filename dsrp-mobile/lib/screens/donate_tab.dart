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
  final VoidCallback onSaved;
  const DonateTab({super.key, required this.onSaved});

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
      setState(() {
        _packages = master['packages'] as List<DonationPackage>;
        _channels = master['channels'] as List<PaymentChannel>;
        _sumberOptions = master['sumber_options'] as List<String>;
        _selectedChannel = _channels.isNotEmpty ? _channels.first : null;
        _selectedSumber = _sumberOptions.contains('Eksternal') ? 'Eksternal' : _sumberOptions.first;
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
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Laporan donasi berhasil disimpan!')));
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

    return SafeArea(
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          const Text('Input Donasi Multi-Item', style: TextStyle(fontSize: 19, fontWeight: FontWeight.bold)),
          const SizedBox(height: 14),

          // Tanggal & Sumber
          Row(
            children: [
              Expanded(
                child: InkWell(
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
                    decoration: const InputDecoration(labelText: 'Tanggal Donasi', border: OutlineInputBorder()),
                    child: Text('${_selectedDate.day}/${_selectedDate.month}/${_selectedDate.year}'),
                  ),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: DropdownButtonFormField<String>(
                  initialValue: _selectedSumber,
                  decoration: const InputDecoration(labelText: 'Sumber', border: OutlineInputBorder()),
                  items: _sumberOptions.map((s) => DropdownMenuItem(value: s, child: Text(s))).toList(),
                  onChanged: (v) => setState(() => _selectedSumber = v ?? _selectedSumber),
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),

          // Multi-item rows
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text('Rincian Item Donasi', style: TextStyle(fontWeight: FontWeight.bold)),
              TextButton.icon(
                onPressed: () => setState(() => _items.add(_DraftItem())),
                icon: const Icon(Icons.add_circle, size: 18),
                label: const Text('Tambah Item'),
              ),
            ],
          ),
          ..._items.asMap().entries.map((entry) {
            final idx = entry.key;
            final row = entry.value;
            return Card(
              elevation: 0,
              margin: const EdgeInsets.only(bottom: 10),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14), side: BorderSide(color: Colors.grey.shade300)),
              child: Padding(
                padding: const EdgeInsets.all(12),
                child: Column(
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: DropdownButtonFormField<DonationPackage>(
                            initialValue: row.package,
                            isExpanded: true,
                            decoration: const InputDecoration(labelText: 'Jenis Donasi', border: OutlineInputBorder(), isDense: true),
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
                        ),
                        if (_items.length > 1)
                          IconButton(
                            onPressed: () => setState(() => _items.removeAt(idx)),
                            icon: const Icon(Icons.delete_outline, color: Colors.red),
                          ),
                      ],
                    ),
                    const SizedBox(height: 10),
                    Row(
                      children: [
                        SizedBox(
                          width: 90,
                          child: DropdownButtonFormField<int>(
                            initialValue: row.qty,
                            decoration: const InputDecoration(labelText: 'Qty', border: OutlineInputBorder(), isDense: true),
                            items: List.generate(20, (i) => i + 1).map((q) => DropdownMenuItem(value: q, child: Text('$q'))).toList(),
                            onChanged: (q) => setState(() => row.qty = q ?? 1),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: TextField(
                            controller: row.priceCtrl,
                            keyboardType: TextInputType.number,
                            onChanged: (_) => setState(() {}),
                            decoration: const InputDecoration(labelText: 'Nominal Satuan (Rp)', border: OutlineInputBorder(), isDense: true),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            );
          }),

          Container(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
            decoration: BoxDecoration(color: Colors.green.shade50, borderRadius: BorderRadius.circular(12)),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text('Total Donasi', style: TextStyle(fontWeight: FontWeight.bold)),
                Text(DsrpFormat.rupiah(_grandTotal), style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 17, color: DsrpColors.green)),
              ],
            ),
          ),
          const SizedBox(height: 16),

          DropdownButtonFormField<PaymentChannel>(
            initialValue: _selectedChannel,
            decoration: const InputDecoration(labelText: 'Tujuan Transfer / Pembayaran', border: OutlineInputBorder()),
            items: _channels.map((c) => DropdownMenuItem(value: c, child: Text(c.name))).toList(),
            onChanged: (v) => setState(() => _selectedChannel = v),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _donorNameCtrl,
            decoration: const InputDecoration(labelText: 'Nama Donatur', border: OutlineInputBorder()),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _donorPhoneCtrl,
            keyboardType: TextInputType.phone,
            decoration: const InputDecoration(labelText: 'Nomor HP / WhatsApp Donatur', border: OutlineInputBorder()),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _notesCtrl,
            maxLines: 2,
            decoration: const InputDecoration(labelText: 'Keterangan (Opsional)', border: OutlineInputBorder()),
          ),
          const SizedBox(height: 14),

          // Upload Bukti Transfer + Gemini OCR
          Card(
            elevation: 0,
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14), side: BorderSide(color: Colors.grey.shade300)),
            child: Padding(
              padding: const EdgeInsets.all(12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(
                    _proofFile != null ? 'Bukti terpilih: ${_proofFile!.name}' : 'Upload Bukti Transfer (Opsional)',
                    style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600),
                  ),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: () => _pickProof(ImageSource.gallery),
                          icon: const Icon(Icons.photo_library_outlined, size: 18),
                          label: const Text('Galeri'),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: () => _pickProof(ImageSource.camera),
                          icon: const Icon(Icons.camera_alt_outlined, size: 18),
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
          ),

          const SizedBox(height: 20),
          FilledButton(
            onPressed: _submitting ? null : _submit,
            style: FilledButton.styleFrom(
              backgroundColor: DsrpColors.green,
              padding: const EdgeInsets.symmetric(vertical: 15),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
            ),
            child: _submitting
                ? const SizedBox(height: 18, width: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                : const Text('SIMPAN LAPORAN DONASI', style: TextStyle(fontWeight: FontWeight.bold)),
          ),
        ],
      ),
    );
  }
}
