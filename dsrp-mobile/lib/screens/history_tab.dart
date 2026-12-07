import 'package:flutter/material.dart';
import '../models/dsrp_models.dart';
import '../services/api_service.dart';
import '../utils/formatters.dart';
import '../widgets/mobile_frame.dart';

class HistoryTab extends StatefulWidget {
  const HistoryTab({super.key});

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

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      child: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
            child: Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: _searchCtrl,
                    onSubmitted: (_) => _load(),
                    decoration: InputDecoration(
                      hintText: 'Cari donatur atau nomor invoice...',
                      prefixIcon: const Icon(Icons.search),
                      border: OutlineInputBorder(borderRadius: BorderRadius.circular(14)),
                      isDense: true,
                      filled: true,
                      fillColor: Colors.white,
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                IconButton.filled(
                  onPressed: _load,
                  style: IconButton.styleFrom(backgroundColor: DsrpColors.green),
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
                                  return Card(
                                    elevation: 0,
                                    margin: const EdgeInsets.only(bottom: 12),
                                    shape: RoundedRectangleBorder(
                                      borderRadius: BorderRadius.circular(16),
                                      side: BorderSide(color: Colors.grey.shade200),
                                    ),
                                    child: Padding(
                                      padding: const EdgeInsets.all(14),
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Row(
                                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                            children: [
                                              Text(d.donationDate, style: TextStyle(fontSize: 11, color: Colors.grey.shade600)),
                                              Container(
                                                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                                decoration: BoxDecoration(
                                                  color: d.verificationStatus == 'pending' ? Colors.amber.shade100 : Colors.green.shade100,
                                                  borderRadius: BorderRadius.circular(20),
                                                ),
                                                child: Text(
                                                  '${d.paymentChannelName} • ${d.verificationStatus}',
                                                  style: TextStyle(
                                                    fontSize: 10.5,
                                                    fontWeight: FontWeight.bold,
                                                    color: d.verificationStatus == 'pending' ? Colors.amber.shade900 : DsrpColors.greenDark,
                                                  ),
                                                ),
                                              ),
                                            ],
                                          ),
                                          const SizedBox(height: 6),
                                          Text(d.donorName, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15)),
                                          Text(d.invoiceNumber, style: TextStyle(fontSize: 11, color: Colors.grey.shade500)),
                                          const Divider(height: 16),
                                          ...d.items.map((item) => Padding(
                                                padding: const EdgeInsets.only(bottom: 2),
                                                child: Row(
                                                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                                  children: [
                                                    Text('${item.itemName} (x${item.qty})', style: const TextStyle(fontSize: 12)),
                                                    Text(DsrpFormat.rupiah(item.subtotal), style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600)),
                                                  ],
                                                ),
                                              )),
                                          const SizedBox(height: 8),
                                          Row(
                                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                            children: [
                                              Text(
                                                DsrpFormat.rupiah(d.totalAmount),
                                                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15, color: DsrpColors.green),
                                              ),
                                              Row(
                                                children: [
                                                  if (d.proofImageUrl != null)
                                                    IconButton(
                                                      tooltip: 'Lihat Bukti',
                                                      icon: const Icon(Icons.image_outlined, size: 20, color: Colors.blue),
                                                      onPressed: () => DsrpFormat.openExternalUrl(d.proofImageUrl!),
                                                    ),
                                                  IconButton(
                                                    tooltip: 'Invoice PDF',
                                                    icon: const Icon(Icons.picture_as_pdf_outlined, size: 20, color: DsrpColors.green),
                                                    onPressed: () => DsrpFormat.shareOrOpenInvoicePdf(d),
                                                  ),
                                                  IconButton(
                                                    tooltip: 'Kirim WA Donatur',
                                                    icon: const Icon(Icons.send_rounded, size: 20, color: Colors.teal),
                                                    onPressed: () => DsrpFormat.sendWhatsAppReceipt(d),
                                                  ),
                                                  IconButton(
                                                    tooltip: 'Hapus',
                                                    icon: const Icon(Icons.delete_outline, size: 20, color: Colors.red),
                                                    onPressed: () => _delete(d),
                                                  ),
                                                ],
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
