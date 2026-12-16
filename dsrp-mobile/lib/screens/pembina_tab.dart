import 'package:flutter/material.dart';
import '../models/dsrp_models.dart';
import '../services/api_service.dart';
import '../utils/formatters.dart';
import '../widgets/formatted_ai_text.dart';
import '../widgets/mobile_frame.dart';

class PembinaTab extends StatefulWidget {
  final bool isAdmin;
  const PembinaTab({super.key, this.isAdmin = false});

  @override
  State<PembinaTab> createState() => _PembinaTabState();
}

class _PembinaTabState extends State<PembinaTab> {
  List<HalaqahGroup> _groups = [];
  int? _selectedGroupId;
  bool _loading = true;
  bool _downloadingPdf = false;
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
      final loadedGroups = res['groups'] as List<HalaqahGroup>;
      setState(() {
        _groups = loadedGroups;
        _aiEnabled = results[1] as bool;
        if (!widget.isAdmin && loadedGroups.isNotEmpty) {
          final stillExists = loadedGroups.any((g) => g.id == _selectedGroupId);
          if (!stillExists) {
            _selectedGroupId = loadedGroups.first.id;
          }
        }
      });
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _downloadFreshReportPdf() async {
    if (_downloadingPdf) return;
    setState(() => _downloadingPdf = true);
    try {
      final res = await ApiService.instance.getPembinaHalaqahs();
      final freshUrl = res['report_pdf_link']?.toString();
      if (freshUrl == null || freshUrl.isEmpty) {
        throw ApiException('Tautan laporan PDF belum tersedia.');
      }
      await DsrpFormat.openExternalUrl(freshUrl);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    } finally {
      if (mounted) setState(() => _downloadingPdf = false);
    }
  }

  Future<void> _runAiInsight({required bool refresh}) async {
    setState(() => _loadingAi = true);
    try {
      final targetId = _selectedGroupId ?? (widget.isAdmin ? null : (_groups.isNotEmpty ? _groups.first.id : null));
      final res = await ApiService.instance.getHalaqahInsight(
        halaqahId: targetId,
        refresh: refresh,
      );
      if (mounted) setState(() => _aiText = res['analysis']?.toString());
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    } finally {
      if (mounted) setState(() => _loadingAi = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final totalMembers = _groups.fold<int>(0, (sum, g) => sum + g.memberCount);
    final totalCollected = _groups.fold<int>(0, (sum, g) => sum + g.totalCollected);
    final totalTarget = _groups.fold<int>(0, (sum, g) => sum + g.targetAmount);
    final overallPct = totalTarget > 0 ? ((totalCollected / totalTarget) * 100).toStringAsFixed(1) : '0.0';

    return SafeArea(
      top: false,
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
                  child: ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      Container(
                        padding: const EdgeInsets.all(16),
                        decoration: BoxDecoration(
                          gradient: DsrpColors.gradient,
                          borderRadius: BorderRadius.circular(20),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                const Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text('DASHBOARD PEMBINA', style: TextStyle(color: DsrpColors.orange, fontSize: 10, fontWeight: FontWeight.w800)),
                                      Text(
                                        'Monitor Kelompok Relawan',
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: TextStyle(fontSize: 17.5, fontWeight: FontWeight.w800, color: Colors.white),
                                      ),
                                    ],
                                  ),
                                ),
                                const SizedBox(width: 8),
                                FilledButton.icon(
                                  style: FilledButton.styleFrom(
                                    backgroundColor: Colors.white,
                                    foregroundColor: DsrpColors.forest,
                                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                    padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 8),
                                  ),
                                  onPressed: _downloadingPdf || _groups.isEmpty ? null : _downloadFreshReportPdf,
                                  icon: _downloadingPdf
                                      ? const SizedBox(
                                          width: 13,
                                          height: 13,
                                          child: CircularProgressIndicator(strokeWidth: 2, color: DsrpColors.forest),
                                        )
                                      : const Icon(Icons.picture_as_pdf, size: 15),
                                  label: const Text('PDF', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800)),
                                ),
                              ],
                            ),
                            const SizedBox(height: 12),
                            Row(
                              children: [
                                _MiniKpi(label: 'KELOMPOK', value: '${_groups.length}'),
                                const SizedBox(width: 6),
                                _MiniKpi(label: 'RELAWAN', value: '$totalMembers'),
                                const SizedBox(width: 6),
                                _MiniKpi(label: 'CAPAIAN', value: '$overallPct%'),
                              ],
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 14),

                      if (_aiEnabled && _groups.isNotEmpty) ...[
                        Card(
                          elevation: 0,
                          color: Colors.amber.shade50,
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(16),
                            side: BorderSide(color: Colors.amber.shade200),
                          ),
                          child: Padding(
                            padding: const EdgeInsets.all(14),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.stretch,
                              children: [
                                Row(
                                  children: [
                                    const Icon(Icons.auto_awesome, color: DsrpColors.orange, size: 18),
                                    const SizedBox(width: 8),
                                    const Expanded(
                                      child: Text('Analisa Cerdas Kelompok', style: TextStyle(fontWeight: FontWeight.w800)),
                                    ),
                                    TextButton(
                                      onPressed: _loadingAi ? null : () => _runAiInsight(refresh: _aiText != null),
                                      child: Text(_loadingAi ? 'Memproses...' : (_aiText == null ? 'Analisa' : 'Perbarui')),
                                    ),
                                  ],
                                ),
                                if (widget.isAdmin || _groups.length > 1) ...[
                                  const SizedBox(height: 6),
                                  DropdownButtonFormField<int?>(
                                    initialValue: _selectedGroupId,
                                    isExpanded: true,
                                    decoration: InputDecoration(
                                      labelText: 'Pilih Kelompok',
                                      filled: true,
                                      fillColor: Colors.white,
                                      isDense: true,
                                      border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                                    ),
                                    items: [
                                      if (widget.isAdmin)
                                        const DropdownMenuItem<int?>(
                                          value: null,
                                          child: Text('Seluruh Kelompok DSRP', overflow: TextOverflow.ellipsis),
                                        ),
                                      ..._groups.map(
                                        (g) => DropdownMenuItem<int?>(
                                          value: g.id,
                                          child: Text(g.name, overflow: TextOverflow.ellipsis),
                                        ),
                                      ),
                                    ],
                                    onChanged: (val) => setState(() => _selectedGroupId = val),
                                  ),
                                ],
                                if (_loadingAi) ...[
                                  const SizedBox(height: 10),
                                  const DsrpAiLoadingCard(
                                    title: 'Menganalisa Kinerja Kelompok Relawan...',
                                    subtitle: 'Mohon tunggu sebentar, sedang merangkum data setoran anggota kelompok dan saran strategi.',
                                    estimatedSeconds: 18,
                                  ),
                                ] else if (_aiText != null) ...[
                                  const Divider(height: 18),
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

                      if (_groups.isEmpty)
                        Container(
                          padding: const EdgeInsets.all(28),
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(18),
                            border: Border.all(color: const Color(0xFFDCE8D8)),
                          ),
                          child: const Center(
                            child: Text(
                              'Anda belum terdaftar sebagai pembina kelompok relawan.',
                              textAlign: TextAlign.center,
                              style: TextStyle(color: Colors.black54),
                            ),
                          ),
                        )
                      else
                        ..._groups.map(
                          (g) => Container(
                            margin: const EdgeInsets.only(bottom: 16),
                            decoration: BoxDecoration(
                              color: Colors.white,
                              borderRadius: BorderRadius.circular(16),
                              border: Border.all(color: const Color(0xFFDCE8D8)),
                              boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.04), blurRadius: 8)],
                            ),
                            clipBehavior: Clip.antiAlias,
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.stretch,
                              children: [
                                Padding(
                                  padding: const EdgeInsets.all(14),
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Row(
                                        children: [
                                          DsrpAvatarCircle(
                                            photoUrl: g.pembinaPhotoUrl,
                                            size: 44,
                                            fallbackLetter: g.pembinaName.isNotEmpty ? g.pembinaName[0].toUpperCase() : 'P',
                                            borderWidth: 1.8,
                                            borderColor: DsrpColors.green,
                                          ),
                                          const SizedBox(width: 11),
                                          Expanded(
                                            child: Column(
                                              crossAxisAlignment: CrossAxisAlignment.start,
                                              children: [
                                                Text(
                                                  g.name,
                                                  maxLines: 1,
                                                  overflow: TextOverflow.ellipsis,
                                                  style: const TextStyle(color: DsrpColors.forest, fontWeight: FontWeight.w800, fontSize: 15),
                                                ),
                                                const SizedBox(height: 2),
                                                Text(
                                                  'Pembina: ${g.pembinaName} • ${g.memberCount} Anggota',
                                                  maxLines: 1,
                                                  overflow: TextOverflow.ellipsis,
                                                  style: TextStyle(color: Colors.grey.shade600, fontSize: 11.5),
                                                ),
                                              ],
                                            ),
                                          ),
                                        ],
                                      ),
                                      const SizedBox(height: 10),
                                      ClipRRect(
                                        borderRadius: BorderRadius.circular(6),
                                        child: LinearProgressIndicator(
                                          minHeight: 7,
                                          value: (g.percentage / 100).clamp(0.0, 1.0),
                                          backgroundColor: const Color(0xFFEEF5EC),
                                          color: DsrpColors.green,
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
                                      Expanded(flex: 2, child: Text('Capaian', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: DsrpColors.forest))),
                                      Expanded(flex: 2, child: Text('Progress', textAlign: TextAlign.right, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: DsrpColors.forest))),
                                    ],
                                  ),
                                ),
                                ...g.members.map(
                                  (m) => Container(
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
                                              DsrpAvatarCircle(
                                                photoUrl: m.profilePhotoUrl,
                                                size: 30,
                                                fallbackLetter: m.name.isNotEmpty ? m.name[0].toUpperCase() : 'R',
                                                borderWidth: 1.2,
                                                borderColor: DsrpColors.leafBright,
                                              ),
                                              const SizedBox(width: 8),
                                              Expanded(
                                                child: Column(
                                                  crossAxisAlignment: CrossAxisAlignment.start,
                                                  children: [
                                                    Text(
                                                      m.name,
                                                      maxLines: 1,
                                                      overflow: TextOverflow.ellipsis,
                                                      style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12),
                                                    ),
                                                    if (m.isPembina)
                                                      Container(
                                                        margin: const EdgeInsets.only(top: 2),
                                                        padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1),
                                                        decoration: BoxDecoration(color: DsrpColors.green, borderRadius: BorderRadius.circular(3)),
                                                        child: const Text('PEMBINA', style: TextStyle(color: Colors.white, fontSize: 8.5, fontWeight: FontWeight.w800)),
                                                      ),
                                                  ],
                                                ),
                                              ),
                                            ],
                                          ),
                                        ),
                                        const SizedBox(width: 4),
                                        Expanded(
                                          flex: 2,
                                          child: Text(
                                            DsrpFormat.rupiah(m.totalCollected),
                                            maxLines: 1,
                                            overflow: TextOverflow.ellipsis,
                                            style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: DsrpColors.forest),
                                          ),
                                        ),
                                        const SizedBox(width: 4),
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
                                              const SizedBox(width: 5),
                                              Text('${m.percentage}%', style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700)),
                                            ],
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                ),
                                Container(
                                  color: DsrpColors.forest,
                                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 11),
                                  child: Row(
                                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                    children: [
                                      const Text('TOTAL KELOMPOK', style: TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 11)),
                                      const SizedBox(width: 8),
                                      Flexible(
                                        child: Text(
                                          '${DsrpFormat.rupiah(g.totalCollected)} (${g.percentage}%)',
                                          textAlign: TextAlign.right,
                                          overflow: TextOverflow.ellipsis,
                                          style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w700, fontSize: 11.5),
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                    ],
                  ),
                ),
    );
  }
}

class _MiniKpi extends StatelessWidget {
  final String label;
  final String value;
  const _MiniKpi({required this.label, required this.value});

  @override
  Widget build(BuildContext context) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 6),
        decoration: BoxDecoration(
          color: Colors.white.withValues(alpha: 0.15),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: Colors.white.withValues(alpha: 0.22)),
        ),
        child: Column(
          children: [
            Text(label, style: const TextStyle(color: Colors.white70, fontSize: 9.5, fontWeight: FontWeight.w700)),
            const SizedBox(height: 2),
            Text(value, style: const TextStyle(color: Colors.white, fontSize: 14, fontWeight: FontWeight.w800)),
          ],
        ),
      ),
    );
  }
}
