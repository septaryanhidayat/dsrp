import 'dart:typed_data';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import '../models/dsrp_models.dart';
import '../services/api_service.dart';
import '../utils/formatters.dart';
import '../widgets/formatted_ai_text.dart';
import '../widgets/mobile_frame.dart';

class _DraftItem {
  DonationPackage? package;
  final TextEditingController qtyCtrl = TextEditingController(text: '1');
  final TextEditingController priceCtrl = TextEditingController();

  int get qty {
    final parsed = int.tryParse(qtyCtrl.text.replaceAll(RegExp(r'[^0-9]'), '')) ?? 1;
    return parsed.clamp(1, 1000);
  }

  void setQty(int next) {
    final clamped = next.clamp(1, 1000);
    qtyCtrl.text = clamped.toString();
  }

  void dispose() {
    qtyCtrl.dispose();
    priceCtrl.dispose();
  }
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
  Uint8List? _proofPreviewBytes;
  bool _loadingMaster = true;
  String? _masterError;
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
    _disposeAllItems();
    super.dispose();
  }

  void _disposeAllItems() {
    for (final item in _items) {
      item.dispose();
    }
    _items.clear();
  }

  bool get _isProofOptional {
    final ch = _selectedChannel;
    if (ch == null) return false;
    if (ch.isPendingStatus) return true;
    final code = ch.code.toLowerCase();
    final name = ch.name.toLowerCase();
    return code == 'tunai' || code == 'cash' || name.contains('tunai') || name.contains('pending');
  }

  Future<void> _loadMaster() async {
    setState(() {
      _loadingMaster = true;
      _masterError = null;
    });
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
        _sumberOptions = sumbers.isNotEmpty ? sumbers : ['SDM', 'Wali Siswa', 'Eksternal'];

        if (existing != null) {
          _donorNameCtrl.text = existing.donorName;
          _donorPhoneCtrl.text = existing.donorPhone ?? '';
          _notesCtrl.text = existing.notes ?? '';
          _selectedDate = DateTime.tryParse(existing.donationDate) ?? DateTime.now();
          if (existing.sumberDonasi != null && _sumberOptions.contains(existing.sumberDonasi)) {
            _selectedSumber = existing.sumberDonasi!;
          }
          _selectedChannel = chans.cast<PaymentChannel?>().firstWhere(
                (c) => c?.name == existing.paymentChannelName,
                orElse: () => chans.isNotEmpty ? chans.first : null,
              );

          _disposeAllItems();
          if (existing.items.isNotEmpty) {
            for (final it in existing.items) {
              final draft = _DraftItem()
                ..setQty(it.qty)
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
          _selectedChannel ??= chans.isNotEmpty ? chans.first : null;
          _selectedSumber = _sumberOptions.contains('Eksternal') ? 'Eksternal' : _sumberOptions.first;
        }

        _aiEnabled = results[1] as bool;
        _loadingMaster = false;
      });
    } catch (e) {
      if (mounted) {
        setState(() {
          _loadingMaster = false;
          _masterError = e.toString();
        });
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
      final bytes = await picked.readAsBytes();
      if (!mounted) return;
      setState(() {
        _proofFile = picked;
        _proofPreviewBytes = bytes;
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

  void _applyOcrToForm() {
    final ocr = _ocrResult;
    if (ocr == null) return;

    setState(() {
      final dateStr = ocr['transfer_date']?.toString() ?? '';
      final parsedDate = DateTime.tryParse(dateStr);
      if (parsedDate != null) {
        _selectedDate = parsedDate;
      }

      final sender = ocr['sender_name']?.toString().trim() ?? '';
      if (sender.isNotEmpty && _donorNameCtrl.text.trim().isEmpty) {
        _donorNameCtrl.text = sender;
      }

      final chName = ocr['payment_channel']?.toString().toLowerCase().trim() ?? '';
      if (chName.isNotEmpty) {
        for (final ch in _channels) {
          final lower = ch.name.toLowerCase();
          if (lower.contains(chName) || chName.contains(lower)) {
            _selectedChannel = ch;
            break;
          }
        }
      }

      final detected = (ocr['detected_amount'] as num?)?.toInt() ?? 0;
      if (detected >= 100 && _items.length == 1) {
        final first = _items.first;
        final fixedPrice = first.package?.defaultPrice ?? 0;
        if (fixedPrice == 0 || first.priceCtrl.text.trim().isEmpty) {
          first.setQty(1);
          first.priceCtrl.text = detected.toString();
        }
      }
    });

    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(content: Text('Hasil baca bukti transfer telah diterapkan ke formulir.')),
    );
  }

  Future<void> _submit() async {
    if (_donorNameCtrl.text.trim().isEmpty || _selectedChannel == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Nama donatur dan metode pembayaran wajib diisi.')),
      );
      return;
    }

    final payloadItems = <Map<String, dynamic>>[];
    for (var i = 0; i < _items.length; i++) {
      final row = _items[i];
      final price = int.tryParse(row.priceCtrl.text.replaceAll(RegExp(r'[^0-9]'), '')) ?? 0;
      if (row.package == null) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Pilih jenis donasi pada baris ke-${i + 1}.')),
        );
        return;
      }
      if (price < 100) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Nominal minimal Rp 100 pada baris ke-${i + 1}.')),
        );
        return;
      }
      payloadItems.add({
        'donation_package_id': row.package!.id,
        'unit_price': price,
        'qty': row.qty,
      });
    }

    final isEdit = widget.existing != null;
    final hasExistingProof = isEdit && (widget.existing?.proofImageUrl?.isNotEmpty ?? false);
    if (!_isProofOptional && _proofFile == null && !hasExistingProof) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Unggah foto bukti transfer atau pilih metode Tunai / Pending.')),
      );
      return;
    }

    setState(() => _submitting = true);
    try {
      final dateStr =
          '${_selectedDate.year}-${_selectedDate.month.toString().padLeft(2, '0')}-${_selectedDate.day.toString().padLeft(2, '0')}';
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
        _proofPreviewBytes = null;
        _ocrResult = null;
        _disposeAllItems();
        _items.add(_DraftItem());
      });
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(widget.existing != null ? 'Laporan berhasil diperbarui!' : 'Laporan donasi berhasil disimpan!'),
        ),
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

    if (_masterError != null && _packages.isEmpty) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(_masterError!, textAlign: TextAlign.center, style: TextStyle(color: Colors.red.shade800)),
              const SizedBox(height: 12),
              FilledButton.icon(
                style: FilledButton.styleFrom(backgroundColor: DsrpColors.forest),
                onPressed: _loadMaster,
                icon: const Icon(Icons.refresh, size: 17),
                label: const Text('Muat Ulang Formulir'),
              ),
            ],
          ),
        ),
      );
    }

    final isEdit = widget.existing != null;
    final hasAccountHint = _selectedChannel?.accountNumber != null && _selectedChannel!.accountNumber!.trim().isNotEmpty;

    return SafeArea(
      top: false,
      child: RefreshIndicator(
        onRefresh: _loadMaster,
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
                  Text('Catat paket donasi, unggah bukti transfer & cek otomatis', style: TextStyle(color: Colors.white70, fontSize: 11.5)),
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
                            items: _packages
                                .map((p) => DropdownMenuItem(value: p, child: Text(p.name, overflow: TextOverflow.ellipsis)))
                                .toList(),
                            onChanged: (pkg) {
                              setState(() {
                                row.package = pkg;
                                if (pkg != null && pkg.defaultPrice > 0) {
                                  row.priceCtrl.text = pkg.defaultPrice.toString();
                                } else {
                                  row.priceCtrl.clear();
                                }
                              });
                            },
                          ),
                          const SizedBox(height: 10),
                          Row(
                            children: [
                              Container(
                                decoration: BoxDecoration(
                                  color: Colors.white,
                                  borderRadius: BorderRadius.circular(10),
                                  border: Border.all(color: Colors.grey.shade400),
                                ),
                                child: Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    IconButton(
                                      visualDensity: VisualDensity.compact,
                                      constraints: const BoxConstraints(minWidth: 30, minHeight: 36),
                                      padding: EdgeInsets.zero,
                                      onPressed: row.qty > 1 ? () => setState(() => row.setQty(row.qty - 1)) : null,
                                      icon: const Icon(Icons.remove, size: 16),
                                    ),
                                    SizedBox(
                                      width: 42,
                                      child: TextField(
                                        controller: row.qtyCtrl,
                                        keyboardType: TextInputType.number,
                                        textAlign: TextAlign.center,
                                        onChanged: (_) => setState(() {}),
                                        decoration: const InputDecoration(
                                          isDense: true,
                                          border: InputBorder.none,
                                          contentPadding: EdgeInsets.symmetric(vertical: 8),
                                        ),
                                        style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13.5),
                                      ),
                                    ),
                                    IconButton(
                                      visualDensity: VisualDensity.compact,
                                      constraints: const BoxConstraints(minWidth: 30, minHeight: 36),
                                      padding: EdgeInsets.zero,
                                      onPressed: row.qty < 1000 ? () => setState(() => row.setQty(row.qty + 1)) : null,
                                      icon: const Icon(Icons.add, size: 16),
                                    ),
                                  ],
                                ),
                              ),
                              const SizedBox(width: 10),
                              Expanded(
                                child: TextField(
                                  controller: row.priceCtrl,
                                  keyboardType: TextInputType.number,
                                  onChanged: (_) => setState(() {}),
                                  decoration: InputDecoration(
                                    labelText: 'Nominal (Rp)',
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
                                  onPressed: () {
                                    setState(() {
                                      final removed = _items.removeAt(idx);
                                      removed.dispose();
                                    });
                                  },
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
                        Flexible(
                          child: Text(
                            'Total: ${DsrpFormat.rupiah(_grandTotal)}',
                            style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 18, color: DsrpColors.green),
                          ),
                        ),
                      ],
                    ),
                  ),

                  const SizedBox(height: 16),

                  DropdownButtonFormField<PaymentChannel>(
                    initialValue: _selectedChannel,
                    isExpanded: true,
                    decoration: InputDecoration(
                      labelText: 'Tujuan Transfer / Pembayaran',
                      border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                    items: _channels
                        .map((c) => DropdownMenuItem(value: c, child: Text(c.name, overflow: TextOverflow.ellipsis)))
                        .toList(),
                    onChanged: (v) => setState(() => _selectedChannel = v),
                  ),
                  if (hasAccountHint) ...[
                    const SizedBox(height: 8),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
                      decoration: BoxDecoration(
                        color: DsrpColors.bgLight,
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(color: const Color(0xFFCDE6BE)),
                      ),
                      child: Text(
                        'Nomor Tujuan: ${_selectedChannel!.accountNumber}'
                        '${(_selectedChannel!.accountName != null && _selectedChannel!.accountName!.isNotEmpty) ? ' a.n. ${_selectedChannel!.accountName}' : ''}',
                        style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: DsrpColors.forest),
                      ),
                    ),
                  ],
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
                              : (isEdit && widget.existing!.proofImageUrl != null
                                  ? 'Bukti tersimpan (pilih baru jika ganti)'
                                  : (_isProofOptional ? 'Bukti Pembayaran (Opsional)' : 'Bukti Transfer (Wajib)')),
                          style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600),
                        ),
                        if (_proofPreviewBytes != null) ...[
                          const SizedBox(height: 8),
                          ClipRRect(
                            borderRadius: BorderRadius.circular(10),
                            child: ConstrainedBox(
                              constraints: const BoxConstraints(maxHeight: 160),
                              child: Image.memory(_proofPreviewBytes!, fit: BoxFit.contain),
                            ),
                          ),
                        ],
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
                            label: Text(_analyzingAi ? 'Sedang Membaca Foto Bukti...' : 'Baca Otomatis dari Foto Bukti'),
                          ),
                        ],
                        if (_analyzingAi) ...[
                          const SizedBox(height: 8),
                          const DsrpAiLoadingCard(
                            title: 'Membaca Foto Bukti Transfer...',
                            subtitle: 'Mohon tunggu sebentar, sistem sedang membaca nominal, tanggal, dan metode pembayaran dari foto bukti Anda.',
                            estimatedSeconds: 15,
                          ),
                        ],
                        if (!_analyzingAi && _ocrResult != null) ...[
                          const SizedBox(height: 8),
                          Container(
                            padding: const EdgeInsets.all(10),
                            decoration: BoxDecoration(
                              color: (_ocrResult!['amount_matches'] == false) ? Colors.red.shade50 : const Color(0xFFF1F8E9),
                              borderRadius: BorderRadius.circular(10),
                              border: Border.all(
                                color: (_ocrResult!['amount_matches'] == false)
                                    ? Colors.red.shade200
                                    : const Color(0xFFA5D67A),
                              ),
                            ),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.stretch,
                              children: [
                                Text(
                                  'Terbaca: ${_ocrResult!['detected_amount'] != null ? DsrpFormat.rupiah(_ocrResult!['detected_amount'] as num) : '-'} '
                                  '(${_ocrResult!['payment_channel'] ?? '-'})\n${_ocrResult!['summary'] ?? ''}',
                                  style: const TextStyle(fontSize: 12),
                                ),
                                const SizedBox(height: 8),
                                FilledButton.icon(
                                  style: FilledButton.styleFrom(
                                    backgroundColor: DsrpColors.forest,
                                    padding: const EdgeInsets.symmetric(vertical: 8),
                                  ),
                                  onPressed: _applyOcrToForm,
                                  icon: const Icon(Icons.check_circle_outline, size: 16),
                                  label: const Text('Gunakan Hasil Baca ke Formulir', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                                ),
                              ],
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
                            ? const SizedBox(
                                height: 18,
                                width: 18,
                                child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                              )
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
      ),
    );
  }
}
