import 'package:flutter/material.dart';
import '../models/dsrp_models.dart';
import '../services/api_service.dart';
import '../utils/formatters.dart';
import '../widgets/formatted_ai_text.dart';
import '../widgets/mobile_frame.dart';

class PembinaTab extends StatefulWidget {
  const PembinaTab({super.key});

  @override
  State<PembinaTab> createState() => _PembinaTabState();
}

class _PembinaTabState extends State<PembinaTab> {
  List<HalaqahGroup> _groups = [];
  String? _pdfUrl;
  bool _loading = true;
  bool _aiEnabled = false;
  bool _loadingAi = false;
  String? _aiText;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final results = await Future.wait([
        ApiService.instance.getPembinaHalaqahs(),
        ApiService.instance.isAiEnabled(),
      ]);
      final res = results[0] as Map<String, dynamic>;
      if (!mounted) return;
      setState(() {
        _groups = res['groups'] as List<HalaqahGroup>;
        _pdfUrl = res['report_pdf_link']?.toString();
        _aiEnabled = results[1] as bool;
      });
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _runAiInsight(int? halaqahId) async {
    setState(() => _loadingAi = true);
    try {
      final res = await ApiService.instance.getHalaqahInsight(halaqahId: halaqahId, refresh: true);
      if (mounted) setState(() => _aiText = res['analysis']?.toString());
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    } finally {
      if (mounted) setState(() => _loadingAi = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      top: false,
      child: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? Center(child: Text(_error!, style: const TextStyle(color: Colors.red)))
              : RefreshIndicator(
                  onRefresh: _load,
                  child: ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          const Text('Dashboard Pembina', style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
                          if (_pdfUrl != null)
                            FilledButton.icon(
                              style: FilledButton.styleFrom(
                                backgroundColor: DsrpColors.forest,
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                              ),
                              onPressed: () => DsrpFormat.openExternalUrl(_pdfUrl!),
                              icon: const Icon(Icons.picture_as_pdf, size: 15),
                              label: const Text('Download', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
                            ),
                        ],
                      ),
                      const SizedBox(height: 14),
                      if (_aiEnabled && _groups.isNotEmpty) ...[
                        Card(
                          elevation: 0,
                          color: Colors.amber.shade50,
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14), side: BorderSide(color: Colors.amber.shade200)),
                          child: Padding(
                            padding: const EdgeInsets.all(14),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.stretch,
                              children: [
                                Row(
                                  children: [
                                    const Icon(Icons.auto_awesome, color: DsrpColors.orange, size: 18),
                                    const SizedBox(width: 8),
                                    const Expanded(child: Text('Analisa Halaqah (Gemini AI)', style: TextStyle(fontWeight: FontWeight.bold))),
                                    TextButton(
                                      onPressed: _loadingAi ? null : () => _runAiInsight(_groups.first.id),
                                      child: Text(_loadingAi ? 'Memproses...' : 'Analisa'),
                                    ),
                                  ],
                                ),
                                if (_aiText != null) ...[
                                  const Divider(),
                                  FormattedAiText(
                                    text: _aiText!,
                                    baseStyle: const TextStyle(fontSize: 12.5, height: 1.48, color: Color(0xFF1E293B)),
                                  ),
                                ],
                              ],
                            ),
                          ),
                        ),
                        const SizedBox(height: 12),
                      ],
                      ..._groups.map((g) => Container(
                            margin: const EdgeInsets.only(bottom: 16),
                            decoration: BoxDecoration(
                              color: Colors.white,
                              borderRadius: BorderRadius.circular(14),
                              border: Border.all(color: Colors.grey.shade300),
                              boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.04), blurRadius: 8)],
                            ),
                            clipBehavior: Clip.antiAlias,
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.stretch,
                              children: [
                                Padding(
                                  padding: const EdgeInsets.all(14),
                                  child: Row(
                                    children: [
                                      CircleAvatar(
                                        radius: 21,
                                        backgroundColor: DsrpColors.bgLight,
                                        backgroundImage: (g.pembinaPhotoUrl != null && g.pembinaPhotoUrl!.isNotEmpty)
                                            ? NetworkImage(g.pembinaPhotoUrl!)
                                            : null,
                                        child: (g.pembinaPhotoUrl == null || g.pembinaPhotoUrl!.isEmpty)
                                            ? Text(
                                                g.pembinaName.isNotEmpty ? g.pembinaName[0].toUpperCase() : 'P',
                                                style: const TextStyle(color: DsrpColors.forest, fontWeight: FontWeight.w800),
                                              )
                                            : null,
                                      ),
                                      const SizedBox(width: 11),
                                      Expanded(
                                        child: Column(
                                          crossAxisAlignment: CrossAxisAlignment.start,
                                          children: [
                                            Text(g.name, style: const TextStyle(color: DsrpColors.forest, fontWeight: FontWeight.w800, fontSize: 15)),
                                            const SizedBox(height: 2),
                                            Text(
                                              'Pembina: ${g.pembinaName} • ${g.memberCount} Anggota',
                                              style: TextStyle(color: Colors.grey.shade600, fontSize: 11.5),
                                            ),
                                          ],
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                                Container(
                                  color: const Color(0xFFF8FAF7),
                                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                                  child: const Row(
                                    children: [
                                      Expanded(flex: 3, child: Text('Nama Anggota', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: DsrpColors.forest))),
                                      Expanded(flex: 2, child: Text('Capaian (Rp)', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: DsrpColors.forest))),
                                      Expanded(flex: 2, child: Text('Progress', textAlign: TextAlign.right, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: DsrpColors.forest))),
                                    ],
                                  ),
                                ),
                                ...g.members.map((m) => Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                                      decoration: BoxDecoration(
                                        color: m.isPembina ? DsrpColors.bgLight : Colors.white,
                                        border: const Border(top: BorderSide(color: Color(0xFFF1F5F0))),
                                      ),
                                      child: Row(
                                        children: [
                                          Expanded(
                                            flex: 3,
                                            child: Row(
                                              children: [
                                                CircleAvatar(
                                                  radius: 14,
                                                  backgroundColor: DsrpColors.bgLight,
                                                  backgroundImage: (m.profilePhotoUrl != null && m.profilePhotoUrl!.isNotEmpty)
                                                      ? NetworkImage(m.profilePhotoUrl!)
                                                      : null,
                                                  child: (m.profilePhotoUrl == null || m.profilePhotoUrl!.isEmpty)
                                                      ? Text(
                                                          m.name.isNotEmpty ? m.name[0].toUpperCase() : 'R',
                                                          style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: DsrpColors.forest),
                                                        )
                                                      : null,
                                                ),
                                                const SizedBox(width: 8),
                                                Expanded(
                                                  child: Wrap(
                                                    spacing: 5,
                                                    crossAxisAlignment: WrapCrossAlignment.center,
                                                    children: [
                                                      Text(m.name, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12)),
                                                      if (m.isPembina)
                                                        Container(
                                                          padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1.5),
                                                          decoration: BoxDecoration(color: DsrpColors.green, borderRadius: BorderRadius.circular(3)),
                                                          child: const Text('PEMBINA', style: TextStyle(color: Colors.white, fontSize: 8.5, fontWeight: FontWeight.w800)),
                                                        ),
                                                    ],
                                                  ),
                                                ),
                                              ],
                                            ),
                                          ),
                                          Expanded(
                                            flex: 2,
                                            child: Text(DsrpFormat.rupiah(m.totalCollected), style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: DsrpColors.forest)),
                                          ),
                                          Expanded(
                                            flex: 2,
                                            child: Row(
                                              children: [
                                                Expanded(
                                                  child: ClipRRect(
                                                    borderRadius: BorderRadius.circular(4),
                                                    child: LinearProgressIndicator(
                                                      minHeight: 7,
                                                      value: (m.percentage / 100).clamp(0.0, 1.0),
                                                      backgroundColor: Colors.grey.shade200,
                                                      color: m.percentage >= 100 ? DsrpColors.green : DsrpColors.orange,
                                                    ),
                                                  ),
                                                ),
                                                const SizedBox(width: 6),
                                                Text('${m.percentage}%', style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700)),
                                              ],
                                            ),
                                          ),
                                        ],
                                      ),
                                    )),
                                Container(
                                  color: DsrpColors.forest,
                                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 11),
                                  child: Row(
                                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                    children: [
                                      const Text('TOTAL KELOMPOK', style: TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 11.5)),
                                      Text(
                                        '${DsrpFormat.rupiah(g.totalCollected)} (${g.percentage}% dari Target)',
                                        style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w700, fontSize: 11.5),
                                      ),
                                    ],
                                  ),
                                ),
                              ],
                            ),
                          )),
                    ],
                  ),
                ),
    );
  }
}
