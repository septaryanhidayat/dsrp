import 'package:flutter/material.dart';
import '../widgets/mobile_frame.dart';

class FaqScreen extends StatefulWidget {
  const FaqScreen({super.key});

  @override
  State<FaqScreen> createState() => _FaqScreenState();
}

class _FaqScreenState extends State<FaqScreen> {
  final _faqs = const [
    (
      q: 'Bagaimana cara input donasi bebas?',
      a: 'Pilih paket "Infaq / Shodaqoh" atau "Zakat Maal" pada pilihan jenis donasi, lalu isi nominal pada kolom Nominal.',
    ),
    (
      q: 'Apakah bukti transfer wajib diunggah?',
      a: 'Ya, bukti transfer sangat dianjurkan/wajib diunggah untuk verifikasi admin, kecuali metode pembayaran Pending.',
    ),
    (
      q: 'Bagaimana jika saya salah input data?',
      a: 'Buka menu Riwayat, ketuk tombol Edit pada kartu transaksi yang ingin diperbaiki, lalu simpan kembali.',
    ),
    (
      q: 'Kapan target global diperbarui?',
      a: 'Setiap kali relawan menyimpan laporan baru, target global dan peringkat relawan langsung diperbarui secara real-time.',
    ),
  ];

  int? _openIdx = 0;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF7FAF6),
      appBar: AppBar(
        title: const Text('Kembali', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700)),
        backgroundColor: Colors.white,
        foregroundColor: Colors.black87,
        elevation: 0,
      ),
      body: ListView(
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
                            color: isOpen ? DsrpColors.green : const Color(0xFFF9F9F9),
                            child: Text(
                              item.q,
                              style: TextStyle(
                                fontWeight: FontWeight.w700,
                                fontSize: 14.5,
                                color: isOpen ? Colors.black87 : const Color(0xFF333333),
                              ),
                            ),
                          ),
                        ),
                        if (isOpen)
                          Padding(
                            padding: const EdgeInsets.all(16),
                            child: Text(
                              item.a,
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
      ),
    );
  }
}
