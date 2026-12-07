import 'package:flutter/material.dart';
import '../models/dsrp_models.dart';
import '../services/api_service.dart';
import '../utils/formatters.dart';
import '../widgets/mobile_frame.dart';

class HomeTab extends StatefulWidget {
  final UserModel user;
  final VoidCallback onQuickInput;
  final VoidCallback onViewHistory;
  final VoidCallback onViewRanking;

  const HomeTab({
    super.key,
    required this.user,
    required this.onQuickInput,
    required this.onViewHistory,
    required this.onViewRanking,
  });

  @override
  State<HomeTab> createState() => _HomeTabState();
}

class _HomeTabState extends State<HomeTab> {
  Map<String, dynamic>? _dashboard;
  bool _loading = true;
  String? _error;

  bool _aiEnabled = false;
  bool _loadingAi = false;
  String? _aiCoachingText;
  String? _aiModel;

  @override
  void initState() {
    super.initState();
    _loadData();
  }

  Future<void> _loadData() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final results = await Future.wait([
        ApiService.instance.getDashboard(),
        ApiService.instance.isAiEnabled(),
      ]);
      if (!mounted) return;
      setState(() {
        _dashboard = results[0] as Map<String, dynamic>;
        _aiEnabled = results[1] as bool;
      });
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _fetchAiCoaching({bool refresh = false}) async {
    setState(() => _loadingAi = true);
    try {
      final res = await ApiService.instance.getVolunteerCoaching(refresh: refresh);
      if (!mounted) return;
      setState(() {
        _aiCoachingText = res['analysis']?.toString();
        _aiModel = res['model']?.toString();
      });
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    } finally {
      if (mounted) setState(() => _loadingAi = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final uStats = _dashboard?['user_stats'] as Map<String, dynamic>? ?? {};
    final gStats = _dashboard?['global_stats'] as Map<String, dynamic>? ?? {};

    return SafeArea(
      child: RefreshIndicator(
        onRefresh: _loadData,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            // Header Card
            Container(
              padding: const EdgeInsets.all(18),
              decoration: BoxDecoration(
                gradient: const LinearGradient(
                  colors: [DsrpColors.green, DsrpColors.greenDark],
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                ),
                borderRadius: BorderRadius.circular(22),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      CircleAvatar(
                        radius: 22,
                        backgroundColor: Colors.white24,
                        backgroundImage: widget.user.profilePhotoUrl != null
                            ? NetworkImage(widget.user.profilePhotoUrl!)
                            : null,
                        child: widget.user.profilePhotoUrl == null
                            ? const Icon(Icons.person, color: Colors.white)
                            : null,
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text('Assalamu\'alaikum,', style: TextStyle(color: Colors.white70, fontSize: 12)),
                            Text(
                              widget.user.name,
                              style: const TextStyle(color: Colors.white, fontSize: 17, fontWeight: FontWeight.bold),
                            ),
                            if (widget.user.halaqahName != null)
                              Text(widget.user.halaqahName!, style: const TextStyle(color: Colors.amberAccent, fontSize: 11)),
                          ],
                        ),
                      ),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                        decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(10)),
                        child: Image.asset('assets/images/dsrp_logo.png', height: 22, fit: BoxFit.contain),
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      _statBadge('CAPAIAN', DsrpFormat.rupiah((uStats['total_collected'] as num?) ?? 0)),
                      _statBadge('TARGET', '${uStats['percentage'] ?? 0}%'),
                      _statBadge('RANKING', '#${uStats['rank'] ?? '-'}'),
                    ],
                  ),
                ],
              ),
            ),

            const SizedBox(height: 16),

            if (_loading)
              const Padding(padding: EdgeInsets.all(24), child: Center(child: CircularProgressIndicator()))
            else if (_error != null)
              Card(
                color: Colors.red.shade50,
                child: Padding(
                  padding: const EdgeInsets.all(14),
                  child: Text(_error!, style: TextStyle(color: Colors.red.shade800)),
                ),
              )
            else ...[
              // Quick Menu
              Row(
                children: [
                  _quickBtn(Icons.add_box_rounded, 'Input Data', DsrpColors.green, widget.onQuickInput),
                  const SizedBox(width: 10),
                  _quickBtn(Icons.receipt_long_rounded, 'Riwayat', DsrpColors.orange, widget.onViewHistory),
                  const SizedBox(width: 10),
                  _quickBtn(Icons.emoji_events_rounded, 'Ranking', Colors.teal, widget.onViewRanking),
                ],
              ),

              const SizedBox(height: 16),

              // Global Progress Card
              Card(
                elevation: 0,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18), side: BorderSide(color: Colors.grey.shade200)),
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          const Text('Pencapaian Global DSRP', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
                          Text('${gStats['percentage'] ?? 0}%', style: const TextStyle(fontWeight: FontWeight.bold, color: DsrpColors.green)),
                        ],
                      ),
                      const SizedBox(height: 6),
                      Text(
                        '${DsrpFormat.rupiah((gStats['total_collected'] as num?) ?? 0)} / ${DsrpFormat.rupiah((gStats['target'] as num?) ?? 0)}',
                        style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
                      ),
                      const SizedBox(height: 10),
                      ClipRRect(
                        borderRadius: BorderRadius.circular(8),
                        child: LinearProgressIndicator(
                          minHeight: 10,
                          value: (((gStats['percentage'] as num?)?.toDouble() ?? 0) / 100).clamp(0.0, 1.0),
                          backgroundColor: Colors.grey.shade200,
                          color: DsrpColors.green,
                        ),
                      ),
                    ],
                  ),
                ),
              ),

              const SizedBox(height: 14),

              // Gemini AI Coaching Card (only shown when enabled in Admin Settings)
              if (_aiEnabled)
                Card(
                  elevation: 0,
                  color: Colors.amber.shade50,
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18), side: BorderSide(color: Colors.amber.shade200)),
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            const Icon(Icons.auto_awesome, color: DsrpColors.orange, size: 20),
                            const SizedBox(width: 8),
                            const Expanded(
                              child: Text('Evaluasi & Saran AI Gemini', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
                            ),
                            TextButton(
                              onPressed: _loadingAi ? null : () => _fetchAiCoaching(refresh: _aiCoachingText != null),
                              child: Text(_loadingAi ? 'Menganalisa...' : (_aiCoachingText == null ? 'Analisa' : 'Refresh')),
                            ),
                          ],
                        ),
                        if (_aiCoachingText != null) ...[
                          const Divider(),
                          if (_aiModel != null)
                            Text('Model: $_aiModel', style: TextStyle(fontSize: 10, color: Colors.grey.shade600)),
                          const SizedBox(height: 6),
                          Text(_aiCoachingText!, style: const TextStyle(fontSize: 12.5, height: 1.45)),
                        ] else
                          Text(
                            'Tekan "Analisa" untuk mendapatkan saran strategi fundraising berdasarkan histori capaian Anda.',
                            style: TextStyle(fontSize: 12, color: Colors.grey.shade700),
                          ),
                      ],
                    ),
                  ),
                ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _statBadge(String label, String value) {
    return Expanded(
      child: Container(
        margin: const EdgeInsets.symmetric(horizontal: 3),
        padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 6),
        decoration: BoxDecoration(color: Colors.white12, borderRadius: BorderRadius.circular(12)),
        child: Column(
          children: [
            Text(label, style: const TextStyle(color: Colors.white70, fontSize: 10, fontWeight: FontWeight.w600)),
            const SizedBox(height: 2),
            Text(value, style: const TextStyle(color: Colors.white, fontSize: 12.5, fontWeight: FontWeight.bold), overflow: TextOverflow.ellipsis),
          ],
        ),
      ),
    );
  }

  Widget _quickBtn(IconData icon, String label, Color color, VoidCallback onTap) {
    return Expanded(
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(16),
        child: Container(
          padding: const EdgeInsets.symmetric(vertical: 14),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: Colors.grey.shade200),
          ),
          child: Column(
            children: [
              Icon(icon, color: color, size: 26),
              const SizedBox(height: 6),
              Text(label, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600)),
            ],
          ),
        ),
      ),
    );
  }
}
