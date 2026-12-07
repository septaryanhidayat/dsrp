import 'package:flutter/material.dart';
import '../models/dsrp_models.dart';
import '../services/api_service.dart';
import '../utils/formatters.dart';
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
                          const Text('Dashboard Pembina', style: TextStyle(fontSize: 19, fontWeight: FontWeight.bold)),
                          if (_pdfUrl != null)
                            FilledButton.tonalIcon(
                              onPressed: () => DsrpFormat.openExternalUrl(_pdfUrl!),
                              icon: const Icon(Icons.picture_as_pdf, size: 16),
                              label: const Text('PDF', style: TextStyle(fontSize: 12)),
                            ),
                        ],
                      ),
                      const SizedBox(height: 12),
                      if (_aiEnabled && _groups.isNotEmpty) ...[
                        Card(
                          elevation: 0,
                          color: Colors.amber.shade50,
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16), side: BorderSide(color: Colors.amber.shade200)),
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
                                  Text(_aiText!, style: const TextStyle(fontSize: 12, height: 1.45)),
                                ],
                              ],
                            ),
                          ),
                        ),
                        const SizedBox(height: 12),
                      ],
                      ..._groups.map((g) => Card(
                            elevation: 0,
                            margin: const EdgeInsets.only(bottom: 14),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16), side: BorderSide(color: Colors.grey.shade200)),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.stretch,
                              children: [
                                Container(
                                  padding: const EdgeInsets.all(14),
                                  decoration: const BoxDecoration(
                                    color: DsrpColors.green,
                                    borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
                                  ),
                                  child: Row(
                                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                    children: [
                                      Expanded(
                                        child: Column(
                                          crossAxisAlignment: CrossAxisAlignment.start,
                                          children: [
                                            Text(g.name, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 15)),
                                            Text('${g.memberCount} Anggota • ${g.percentage}% Target', style: const TextStyle(color: Colors.white70, fontSize: 11)),
                                          ],
                                        ),
                                      ),
                                      Text(DsrpFormat.rupiah(g.totalCollected), style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
                                    ],
                                  ),
                                ),
                                ...g.members.map((m) => ListTile(
                                      dense: true,
                                      title: Text('${m.name}${m.isPembina ? " (Pembina)" : ""}', style: const TextStyle(fontWeight: FontWeight.w600)),
                                      subtitle: LinearProgressIndicator(
                                        value: (m.percentage / 100).clamp(0.0, 1.0),
                                        backgroundColor: Colors.grey.shade200,
                                        color: DsrpColors.green,
                                      ),
                                      trailing: Column(
                                        mainAxisAlignment: MainAxisAlignment.center,
                                        crossAxisAlignment: CrossAxisAlignment.end,
                                        children: [
                                          Text(DsrpFormat.rupiah(m.totalCollected), style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 12)),
                                          Text('${m.percentage}%', style: const TextStyle(fontSize: 10.5)),
                                        ],
                                      ),
                                    )),
                              ],
                            ),
                          )),
                    ],
                  ),
                ),
    );
  }
}
