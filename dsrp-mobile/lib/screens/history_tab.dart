import 'package:flutter/material.dart';
import '../models/dsrp_models.dart';
import '../services/api_service.dart';
import '../utils/formatters.dart';
import '../widgets/mobile_frame.dart';

class HistoryTab extends StatefulWidget {
  final ValueChanged<DonationModel> onEdit;
  const HistoryTab({super.key, required this.onEdit});

  @override
  State<HistoryTab> createState() => _HistoryTabState();
}

class _HistoryTabState extends State<HistoryTab> {
  final _searchCtrl = TextEditingController();
  List<DonationModel> _donations = [];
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
      final list = await ApiService.instance.getDonations(search: _searchCtrl.text.trim());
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
      _load();
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  void _showProofDialog(DonationModel d) {
    if (d.proofImageUrl == null) return;
    showDialog<void>(
      context: context,
      builder: (ctx) => Dialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
        clipBehavior: Clip.antiAlias,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Image.network(
              d.proofImageUrl!,
              fit: BoxFit.contain,
              errorBuilder: (_, _, _) => const Padding(
                padding: EdgeInsets.all(24),
                child: Text('Gagal memuat pratinjau gambar.'),
              ),
            ),
            Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
                children: [
                  Text('Bukti Transfer — ${d.donorName}', style: const TextStyle(fontWeight: FontWeight.w800)),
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
    );
  }

  @override
  Widget build(BuildContext context) {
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
                const Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('ARSIP SETORAN', style: TextStyle(color: DsrpColors.orange, fontSize: 10, fontWeight: FontWeight.w800)),
                    Text('Riwayat Laporan Donasi', style: TextStyle(fontSize: 17.5, fontWeight: FontWeight.w800, color: Colors.white)),
                  ],
                ),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                  decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.18), borderRadius: BorderRadius.circular(12)),
                  child: Text('${_donations.length} Data', style: const TextStyle(color: Colors.white, fontSize: 11.5, fontWeight: FontWeight.w800)),
                ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 6, 16, 8),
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
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : _error != null
                    ? Center(child: Text(_error!, style: const TextStyle(color: Colors.red)))
                    : RefreshIndicator(
                        onRefresh: _load,
                        child: _donations.isEmpty
                            ? ListView(
                                children: const [
                                  SizedBox(height: 80),
                                  Center(child: Text('Belum ada riwayat donasi.')),
                                ],
                              )
                            : ListView.builder(
                                padding: const EdgeInsets.all(16),
                                itemCount: _donations.length,
                                itemBuilder: (_, i) {
                                  final d = _donations[i];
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
                                      decoration: const BoxDecoration(
                                        border: Border(left: BorderSide(color: DsrpColors.green, width: 5)),
                                      ),
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Row(
                                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                            children: [
                                              Text(d.donationDate, style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: Colors.grey.shade400)),
                                              Container(
                                                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                                                decoration: BoxDecoration(
                                                  color: d.verificationStatus == 'pending' ? const Color(0xFFFFF3E0) : DsrpColors.bgLight,
                                                  borderRadius: BorderRadius.circular(10),
                                                ),
                                                child: Text(
                                                  d.paymentChannelName,
                                                  style: TextStyle(
                                                    fontSize: 11,
                                                    fontWeight: FontWeight.w700,
                                                    color: d.verificationStatus == 'pending' ? const Color(0xFFE65100) : DsrpColors.green,
                                                  ),
                                                ),
                                              ),
                                            ],
                                          ),
                                          const SizedBox(height: 8),
                                          Text(d.donorName, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15.5)),
                                          Text(d.invoiceNumber, style: TextStyle(fontSize: 10.5, color: Colors.grey.shade400)),
                                          const SizedBox(height: 8),
                                          Container(
                                            padding: const EdgeInsets.all(10),
                                            decoration: BoxDecoration(color: const Color(0xFFF9F9F9), borderRadius: BorderRadius.circular(8)),
                                            child: Column(
                                              children: d.items
                                                  .map((item) => Padding(
                                                        padding: const EdgeInsets.only(bottom: 3),
                                                        child: Row(
                                                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                                          children: [
                                                            Expanded(child: Text('${item.itemName} (x${item.qty})', style: const TextStyle(fontSize: 12))),
                                                            Text(DsrpFormat.rupiah(item.subtotal), style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600)),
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
                                                  onTap: () => DsrpFormat.shareOrOpenInvoicePdf(d),
                                                  child: const Row(
                                                    mainAxisAlignment: MainAxisAlignment.center,
                                                    children: [
                                                      Icon(Icons.picture_as_pdf_outlined, size: 16, color: DsrpColors.forest),
                                                      SizedBox(width: 4),
                                                      Text('Invoice', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: DsrpColors.forest)),
                                                    ],
                                                  ),
                                                ),
                                              ),
                                              IconButton(
                                                visualDensity: VisualDensity.compact,
                                                tooltip: 'Kirim WA',
                                                icon: const Icon(Icons.send_rounded, size: 17, color: DsrpColors.green),
                                                onPressed: () => DsrpFormat.sendWhatsAppReceipt(d),
                                              ),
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
