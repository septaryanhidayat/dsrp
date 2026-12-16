import 'package:flutter/material.dart';
import '../models/dsrp_models.dart';
import '../services/api_service.dart';
import '../widgets/mobile_frame.dart';

class FaqScreen extends StatefulWidget {
  final bool embedded;
  const FaqScreen({super.key, this.embedded = false});

  @override
  State<FaqScreen> createState() => _FaqScreenState();
}

class _FaqScreenState extends State<FaqScreen> {
  static const List<FaqItem> _defaultFaqs = [
    FaqItem(
      question: 'Bagaimana cara input donasi bebas?',
      answer: 'Pilih paket "Infaq / Shodaqoh" atau "Zakat Maal" pada pilihan jenis donasi, lalu isi nominal pada kolom Nominal.',
    ),
    FaqItem(
      question: 'Apakah bukti transfer wajib diunggah?',
      answer: 'Ya, bukti transfer sangat dianjurkan/wajib diunggah untuk verifikasi admin, kecuali metode pembayaran Pending.',
    ),
    FaqItem(
      question: 'Bagaimana jika saya salah input data?',
      answer: 'Buka menu Riwayat, ketuk tombol Edit pada kartu transaksi yang ingin diperbaiki, lalu simpan kembali.',
    ),
    FaqItem(
      question: 'Kapan target global diperbarui?',
      answer: 'Setiap kali relawan menyimpan laporan baru, target global dan peringkat relawan langsung diperbarui secara real-time.',
    ),
    FaqItem(
      question: 'Bagaimana cara mengunduh Tanda Terima (Invoice)?',
      answer: 'Masuk ke menu Riwayat lalu ketuk tombol Invoice pada kartu transaksi untuk mengunduh atau membagikan PDF Tanda Terima resmi.',
    ),
  ];

  List<FaqItem> _faqs = _defaultFaqs;
  int? _openIdx = 0;

  @override
  void initState() {
    super.initState();
    _syncFaqs();
  }

  Future<void> _syncFaqs() async {
    try {
      final master = await ApiService.instance.getMasterData();
      final remoteFaqs = (master['faqs'] as List<FaqItem>?) ?? [];
      if (mounted && remoteFaqs.isNotEmpty) {
        setState(() => _faqs = remoteFaqs);
      }
    } catch (_) {
      // Keep default offline FAQs when unreachable
    }
  }

  @override
  Widget build(BuildContext context) {
    final content = ListView(
      padding: const EdgeInsets.all(16),
      children: [
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(22),
              boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.04), blurRadius: 16)],
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Pertanyaan Sering Diajukan',
                  style: TextStyle(fontSize: 19, fontWeight: FontWeight.w800, color: DsrpColors.textMain),
                ),
                const SizedBox(height: 16),
                ...List.generate(_faqs.length, (idx) {
                  final item = _faqs[idx];
                  final isOpen = _openIdx == idx;
                  return Container(
                    margin: const EdgeInsets.only(bottom: 12),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: Colors.grey.shade200),
                      boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.03), blurRadius: 8)],
                    ),
                    clipBehavior: Clip.antiAlias,
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        InkWell(
                          onTap: () => setState(() => _openIdx = isOpen ? null : idx),
                          child: Container(
                            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                            color: isOpen ? DsrpColors.forest : const Color(0xFFF9F9F9),
                            child: Row(
                              children: [
                                Expanded(
                                  child: Text(
                                    item.question,
                                    style: TextStyle(
                                      fontWeight: FontWeight.w700,
                                      fontSize: 14,
                                      color: isOpen ? Colors.white : const Color(0xFF333333),
                                    ),
                                  ),
                                ),
                                const SizedBox(width: 8),
                                Icon(
                                  isOpen ? Icons.keyboard_arrow_up_rounded : Icons.keyboard_arrow_down_rounded,
                                  color: isOpen ? Colors.white : Colors.grey.shade600,
                                ),
                              ],
                            ),
                          ),
                        ),
                        if (isOpen)
                          Padding(
                            padding: const EdgeInsets.all(16),
                            child: Text(
                              item.answer,
                              style: const TextStyle(fontSize: 13.5, color: Color(0xFF555555), height: 1.5),
                            ),
                          ),
                      ],
                    ),
                  );
                }),
              ],
            ),
          ),
        ],
      );

    if (widget.embedded) {
      return SafeArea(top: false, child: content);
    }

    return Scaffold(
      backgroundColor: const Color(0xFFF7FAF6),
      appBar: AppBar(
        title: const Text('Panduan & FAQ Relawan', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
        backgroundColor: DsrpColors.forest,
        foregroundColor: Colors.white,
        elevation: 0,
      ),
      body: content,
    );
  }
}
