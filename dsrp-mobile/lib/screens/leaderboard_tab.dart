import 'package:flutter/material.dart';
import '../models/dsrp_models.dart';
import '../services/api_service.dart';
import '../utils/formatters.dart';
import '../widgets/mobile_frame.dart';

class LeaderboardTab extends StatefulWidget {
  final int currentUserId;
  const LeaderboardTab({super.key, required this.currentUserId});

  @override
  State<LeaderboardTab> createState() => _LeaderboardTabState();
}

class _LeaderboardTabState extends State<LeaderboardTab> {
  List<LeaderboardRow> _rows = [];
  bool _loading = true;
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
      final list = await ApiService.instance.getLeaderboard();
      if (mounted) setState(() => _rows = list);
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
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
                      Container(
                        padding: const EdgeInsets.all(18),
                        decoration: BoxDecoration(
                          gradient: DsrpColors.gradient,
                          borderRadius: BorderRadius.circular(20),
                        ),
                        child: const Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text('APRESIASI RELAWAN', style: TextStyle(color: DsrpColors.orange, fontSize: 10.5, fontWeight: FontWeight.w800)),
                            SizedBox(height: 2),
                            Text('Papan Peringkat Realtime', style: TextStyle(color: Colors.white, fontSize: 19, fontWeight: FontWeight.w800)),
                            SizedBox(height: 2),
                            Text('Kontribusi terverifikasi seluruh relawan DSRP', style: TextStyle(color: Colors.white70, fontSize: 12)),
                          ],
                        ),
                      ),
                      const SizedBox(height: 14),
                      Container(
                        padding: const EdgeInsets.all(16),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(18),
                          border: Border.all(color: const Color(0xFFDCE8D8)),
                          boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.04), blurRadius: 12)],
                        ),
                        child: Column(
                          children: [
                            ..._rows.asMap().entries.map((entry) {
                              final idx = entry.key;
                              final r = entry.value;
                              final isZero = r.totalCollected <= 0;
                              final isMe = r.userId == widget.currentUserId;

                              var bg = Colors.white;
                              var borderLeft = const Color(0xFFEEEEEE);
                              var medal = '';
                              if (idx == 0 && !isZero) {
                                bg = const Color(0xFFFFFDE7);
                                borderLeft = const Color(0xFFFFD700);
                                medal = '🥇';
                              } else if (idx == 1 && !isZero) {
                                bg = const Color(0xFFF5F5F5);
                                borderLeft = const Color(0xFFC0C0C0);
                                medal = '🥈';
                              } else if (idx == 2 && !isZero) {
                                bg = const Color(0xFFFFF3E0);
                                borderLeft = const Color(0xFFCD7F32);
                                medal = '🥉';
                              }

                              return Container(
                                margin: const EdgeInsets.only(bottom: 10),
                                decoration: BoxDecoration(
                                  color: bg,
                                  borderRadius: BorderRadius.circular(14),
                                  border: Border.all(color: isMe ? DsrpColors.green : const Color(0xFFEEEEEE)),
                                ),
                                clipBehavior: Clip.antiAlias,
                                child: Container(
                                  padding: const EdgeInsets.all(14),
                                  decoration: BoxDecoration(
                                    border: Border(left: BorderSide(color: borderLeft, width: 5)),
                                  ),
                                  child: Row(
                                    children: [
                                      CircleAvatar(
                                        radius: 19,
                                        backgroundColor: DsrpColors.bgLight,
                                        backgroundImage: (r.profilePhotoUrl != null && r.profilePhotoUrl!.isNotEmpty)
                                            ? NetworkImage(r.profilePhotoUrl!)
                                            : null,
                                        child: (r.profilePhotoUrl == null || r.profilePhotoUrl!.isEmpty)
                                            ? Text(
                                                '${r.rank}',
                                                style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 12.5, color: DsrpColors.forest),
                                              )
                                            : null,
                                      ),
                                      const SizedBox(width: 12),
                                      Expanded(
                                        child: Column(
                                          crossAxisAlignment: CrossAxisAlignment.start,
                                          children: [
                                            Row(
                                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                              children: [
                                                Expanded(
                                                  child: Text(
                                                    '${r.name} $medal',
                                                    overflow: TextOverflow.ellipsis,
                                                    style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5),
                                                  ),
                                                ),
                                                if (isZero)
                                                  Container(
                                                    padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                                                    decoration: BoxDecoration(color: const Color(0xFFF44336), borderRadius: BorderRadius.circular(10)),
                                                    child: const Text('Kosong', style: TextStyle(color: Colors.white, fontSize: 10, fontWeight: FontWeight.bold)),
                                                  ),
                                              ],
                                            ),
                                            const SizedBox(height: 6),
                                            Row(
                                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                              children: [
                                                Text(
                                                  DsrpFormat.rupiah(r.totalCollected),
                                                  style: const TextStyle(fontWeight: FontWeight.w800, color: DsrpColors.green, fontSize: 13.5),
                                                ),
                                                Container(
                                                  padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                                                  decoration: BoxDecoration(color: Colors.grey.shade200, borderRadius: BorderRadius.circular(5)),
                                                  child: Text('${r.percentage}% Target', style: TextStyle(fontSize: 10.5, color: Colors.grey.shade700)),
                                                ),
                                              ],
                                            ),
                                            if (!isZero) ...[
                                              const SizedBox(height: 6),
                                              ClipRRect(
                                                borderRadius: BorderRadius.circular(4),
                                                child: LinearProgressIndicator(
                                                  value: (r.percentage / 100).clamp(0.0, 1.0),
                                                  minHeight: 4.5,
                                                  backgroundColor: Colors.grey.shade200,
                                                  color: DsrpColors.green,
                                                ),
                                              ),
                                            ],
                                          ],
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                              );
                            }),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
    );
  }
}
