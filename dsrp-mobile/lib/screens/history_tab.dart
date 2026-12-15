import 'package:flutter/material.dart';
import '../models/dsrp_models.dart';
import '../services/api_service.dart';
import '../utils/formatters.dart';
import '../widgets/mobile_frame.dart';

class HistoryTab extends StatefulWidget {
  final ValueChanged<DonationModel> onEdit;
  final VoidCallback? onChanged;
  final bool isAdmin;

  const HistoryTab({
    super.key,
    required this.onEdit,
    this.onChanged,
    this.isAdmin = false,
  });

  @override
  State<HistoryTab> createState() => _HistoryTabState();
}

class _HistoryTabState extends State<HistoryTab> {
  final _searchCtrl = TextEditingController();
  List<DonationModel> _donations = [];
  String _statusFilter = '';
  int? _busyInvoiceId;
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final list = await ApiService.instance.getDonations(
        search: _searchCtrl.text.trim(),
        status: _statusFilter.isEmpty ? null : _statusFilter,
      );
      if (mounted) setState(() => _donations = list);
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _delete(DonationModel d) async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Hapus Laporan'),
        content: Text('Hapus transaksi ${d.invoiceNumber} atas nama ${d.donorName}?'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Batal')),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: Colors.red),
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Hapus'),
          ),
        ],
      ),
    );
    if (confirm != true) return;
    try {
      await ApiService.instance.deleteDonation(d.id);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Laporan ${d.invoiceNumber} dihapus.')),
      );
      widget.onChanged?.call();
      _load();
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  Future<void> _handleInvoice(DonationModel d) async {
    if (_busyInvoiceId != null) return;
    setState(() => _busyInvoiceId = d.id);
    try {
      await DsrpFormat.shareOrOpenInvoicePdf(d);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    } finally {
      if (mounted) setState(() => _busyInvoiceId = null);
    }
  }

  Future<void> _handleWhatsApp(DonationModel d) async {
    if (_busyInvoiceId != null) return;
    setState(() => _busyInvoiceId = d.id);
    try {
      await DsrpFormat.sendWhatsAppReceipt(d);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    } finally {
      if (mounted) setState(() => _busyInvoiceId = null);
    }
  }

  void _showProofDialog(DonationModel d) {
    if (d.proofImageUrl == null) return;
    showDialog<void>(
      context: context,
      builder: (ctx) => Dialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
        clipBehavior: Clip.antiAlias,
        child: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              ConstrainedBox(
                constraints: const BoxConstraints(maxHeight: 380),
                child: Image.network(
                  d.proofImageUrl!,
                  fit: BoxFit.contain,
                  errorBuilder: (_, _, _) => const Padding(
                    padding: EdgeInsets.all(24),
                    child: Text('Gagal memuat pratinjau gambar.'),
                  ),
                ),
              ),
              Padding(
                padding: const EdgeInsets.all(14),
                child: Column(
                  children: [
                    Text(
                      'Bukti Transfer — ${d.donorName}',
                      textAlign: TextAlign.center,
                      style: const TextStyle(fontWeight: FontWeight.w800),
                    ),
                    const SizedBox(height: 10),
                    SizedBox(
                      width: double.infinity,
                      child: FilledButton(
                        style: FilledButton.styleFrom(backgroundColor: DsrpColors.greenDark),
                        onPressed: () => Navigator.pop(ctx),
                        child: const Text('Tutup'),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final filterOptions = const [
      ('', 'Semua'),
      ('verified', 'Terverifikasi'),
      ('pending', 'Pending'),
      ('rejected', 'Ditolak'),
    ];

    return SafeArea(
      top: false,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Container(
            margin: const EdgeInsets.fromLTRB(16, 12, 16, 8),
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
            decoration: BoxDecoration(
              gradient: DsrpColors.gradient,
              borderRadius: BorderRadius.circular(18),
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text('ARSIP SETORAN', style: TextStyle(color: DsrpColors.orange, fontSize: 10, fontWeight: FontWeight.w800)),
                      Text(
                        'Riwayat Laporan Donasi',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(fontSize: 17.5, fontWeight: FontWeight.w800, color: Colors.white),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 8),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.18),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Text(
                    '${_donations.length} Data',
                    style: const TextStyle(color: Colors.white, fontSize: 11.5, fontWeight: FontWeight.w800),
                  ),
                ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 4, 16, 6),
            child: Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: _searchCtrl,
                    onSubmitted: (_) => _load(),
                    decoration: InputDecoration(
                      hintText: 'Cari donatur atau nomor invoice...',
                      prefixIcon: const Icon(Icons.search),
                      border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                      isDense: true,
                      filled: true,
                      fillColor: Colors.white,
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                IconButton.filled(
                  onPressed: _load,
                  style: IconButton.styleFrom(backgroundColor: DsrpColors.greenDark),
                  icon: const Icon(Icons.refresh),
                ),
              ],
            ),
          ),
          SizedBox(
            height: 36,
            child: ListView.separated(
              padding: const EdgeInsets.symmetric(horizontal: 16),
              scrollDirection: Axis.horizontal,
              itemCount: filterOptions.length,
              separatorBuilder: (_, _) => const SizedBox(width: 6),
              itemBuilder: (_, idx) {
                final code = filterOptions[idx].$1;
                final label = filterOptions[idx].$2;
                final active = _statusFilter == code;
                return ChoiceChip(
                  label: Text(
                    label,
                    style: TextStyle(
                      fontSize: 11.5,
                      fontWeight: FontWeight.w700,
                      color: active ? Colors.white : DsrpColors.forest,
                    ),
                  ),
                  selected: active,
                  selectedColor: DsrpColors.forest,
                  backgroundColor: Colors.white,
                  side: BorderSide(color: active ? DsrpColors.forest : const Color(0xFFDCE8D8)),
                  showCheckmark: false,
                  onSelected: (_) {
                    setState(() => _statusFilter = code);
                    _load();
                  },
                );
              },
            ),
          ),
          const SizedBox(height: 6),
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : _error != null
                    ? Center(
                        child: Padding(
                          padding: const EdgeInsets.all(24),
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Text(_error!, textAlign: TextAlign.center, style: const TextStyle(color: Colors.red)),
                              const SizedBox(height: 12),
                              FilledButton.icon(
                                style: FilledButton.styleFrom(backgroundColor: DsrpColors.forest),
                                onPressed: _load,
                                icon: const Icon(Icons.refresh, size: 16),
                                label: const Text('Coba Lagi'),
                              ),
                            ],
                          ),
                        ),
                      )
                    : RefreshIndicator(
                        onRefresh: _load,
                        child: _donations.isEmpty
                            ? ListView(
                                children: const [
                                  SizedBox(height: 80),
                                  Center(child: Text('Belum ada riwayat donasi yang sesuai.')),
                                ],
                              )
                            : ListView.builder(
                                padding: const EdgeInsets.all(16),
                                itemCount: _donations.length,
                                itemBuilder: (_, i) {
                                  final d = _donations[i];
                                  final isPending = d.verificationStatus == 'pending';
                                  final isRejected = d.verificationStatus == 'rejected';
                                  final locked = d.isLocked && !widget.isAdmin;
                                  final busy = _busyInvoiceId == d.id;

                                  final borderColor = isRejected
                                      ? Colors.red.shade600
                                      : (isPending ? DsrpColors.orange : DsrpColors.green);
                                  final statusBg = isRejected
                                      ? const Color(0xFFFEF2F2)
                                      : (isPending ? const Color(0xFFFFF3E0) : DsrpColors.bgLight);
                                  final statusFg = isRejected
                                      ? const Color(0xFFDC2626)
                                      : (isPending ? const Color(0xFFE65100) : DsrpColors.forest);
                                  final statusLabel = isRejected
                                      ? 'Ditolak'
                                      : (isPending ? 'Pending' : 'Terverifikasi');

                                  return Container(
                                    margin: const EdgeInsets.only(bottom: 14),
                                    decoration: BoxDecoration(
                                      color: Colors.white,
                                      borderRadius: BorderRadius.circular(18),
                                      boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.04), blurRadius: 12)],
                                    ),
                                    clipBehavior: Clip.antiAlias,
                                    child: Container(
                                      padding: const EdgeInsets.all(16),
                                      decoration: BoxDecoration(
                                        border: Border(left: BorderSide(color: borderColor, width: 5)),
                                      ),
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Row(
                                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                            children: [
                                              Text(
                                                d.donationDate,
                                                style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: Colors.grey.shade500),
                                              ),
                                              Container(
                                                padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
                                                decoration: BoxDecoration(
                                                  color: statusBg,
                                                  borderRadius: BorderRadius.circular(10),
                                                ),
                                                child: Text(
                                                  statusLabel,
                                                  style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: statusFg),
                                                ),
                                              ),
                                            ],
                                          ),
                                          const SizedBox(height: 6),
                                          Text(d.donorName, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15.5)),
                                          Row(
                                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                            children: [
                                              Expanded(
                                                child: Text(
                                                  d.invoiceNumber,
                                                  overflow: TextOverflow.ellipsis,
                                                  style: TextStyle(fontSize: 11, color: Colors.grey.shade500),
                                                ),
                                              ),
                                              Text(
                                                d.paymentChannelName,
                                                style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: DsrpColors.forest),
                                              ),
                                            ],
                                          ),
                                          const SizedBox(height: 8),
                                          Container(
                                            padding: const EdgeInsets.all(10),
                                            decoration: BoxDecoration(
                                              color: const Color(0xFFF9F9F9),
                                              borderRadius: BorderRadius.circular(8),
                                            ),
                                            child: Column(
                                              children: d.items
                                                  .map((item) => Padding(
                                                        padding: const EdgeInsets.only(bottom: 3),
                                                        child: Row(
                                                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                                          children: [
                                                            Expanded(
                                                              child: Text('${item.itemName} (x${item.qty})', style: const TextStyle(fontSize: 12)),
                                                            ),
                                                            Text(
                                                              DsrpFormat.rupiah(item.subtotal),
                                                              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600),
                                                            ),
                                                          ],
                                                        ),
                                                      ))
                                                  .toList(),
                                            ),
                                          ),
                                          const SizedBox(height: 10),
                                          Row(
                                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                            children: [
                                              Text('Total Donasi:', style: TextStyle(fontSize: 12.5, color: Colors.grey.shade600)),
                                              Text(
                                                DsrpFormat.rupiah(d.totalAmount),
                                                style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16, color: DsrpColors.green),
                                              ),
                                            ],
                                          ),
                                          const Divider(height: 20),
                                          Row(
                                            children: [
                                              if (!locked)
                                                Expanded(
                                                  child: InkWell(
                                                    onTap: () => widget.onEdit(d),
                                                    child: const Row(
                                                      mainAxisAlignment: MainAxisAlignment.center,
                                                      children: [
                                                        Icon(Icons.edit_outlined, size: 16, color: DsrpColors.orange),
                                                        SizedBox(width: 4),
                                                        Text('Edit', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: DsrpColors.orange)),
                                                      ],
                                                    ),
                                                  ),
                                                )
                                              else
                                                Expanded(
                                                  child: Row(
                                                    mainAxisAlignment: MainAxisAlignment.center,
                                                    children: [
                                                      Icon(Icons.lock_outline, size: 14, color: Colors.grey.shade400),
                                                      const SizedBox(width: 3),
                                                      Text('Terkunci', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: Colors.grey.shade400)),
                                                    ],
                                                  ),
                                                ),
                                              if (d.proofImageUrl != null)
                                                Expanded(
                                                  child: InkWell(
                                                    onTap: () => _showProofDialog(d),
                                                    child: const Row(
                                                      mainAxisAlignment: MainAxisAlignment.center,
                                                      children: [
                                                        Icon(Icons.image_outlined, size: 16, color: DsrpColors.greenDark),
                                                        SizedBox(width: 4),
                                                        Text('Bukti', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: DsrpColors.greenDark)),
                                                      ],
                                                    ),
                                                  ),
                                                ),
                                              Expanded(
                                                child: InkWell(
                                                  onTap: busy ? null : () => _handleInvoice(d),
                                                  child: Row(
                                                    mainAxisAlignment: MainAxisAlignment.center,
                                                    children: [
                                                      if (busy)
                                                        const SizedBox(
                                                          width: 13,
                                                          height: 13,
                                                          child: CircularProgressIndicator(strokeWidth: 2, color: DsrpColors.forest),
                                                        )
                                                      else
                                                        const Icon(Icons.picture_as_pdf_outlined, size: 16, color: DsrpColors.forest),
                                                      const SizedBox(width: 4),
                                                      const Text('Invoice', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: DsrpColors.forest)),
                                                    ],
                                                  ),
                                                ),
                                              ),
                                              IconButton(
                                                visualDensity: VisualDensity.compact,
                                                tooltip: 'Kirim WA',
                                                icon: const Icon(Icons.send_rounded, size: 17, color: DsrpColors.green),
                                                onPressed: busy ? null : () => _handleWhatsApp(d),
                                              ),
                                              if (!locked)
                                                IconButton(
                                                  visualDensity: VisualDensity.compact,
                                                  tooltip: 'Hapus',
                                                  icon: const Icon(Icons.delete_outline, size: 17, color: Colors.red),
                                                  onPressed: () => _delete(d),
                                                ),
                                            ],
                                          ),
                                        ],
                                      ),
                                    ),
                                  );
                                },
                              ),
                      ),
          ),
        ],
      ),
    );
  }
}
