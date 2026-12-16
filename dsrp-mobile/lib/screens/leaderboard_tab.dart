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
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(18),
                          border: Border.all(color: const Color(0xFFDCE8D8)),
                          boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.04), blurRadius: 12)],
                        ),
                        child: _rows.isEmpty
                            ? const Padding(
                                padding: EdgeInsets.symmetric(vertical: 28),
                                child: Center(child: Text('Belum ada data peringkat relawan.')),
                              )
                            : Column(
                                children: _rows.asMap().entries.map((entry) {
                                  final idx = entry.key;
                                  final r = entry.value;
                                  final isZero = r.totalCollected <= 0;
                                  final isMe = r.userId == widget.currentUserId;

                                  var bg = isMe ? const Color(0xFFF4FAF2) : Colors.white;
                                  var borderLeft = const Color(0xFFEEEEEE);
                                  var medal = '';
                                  if (idx == 0 && !isZero) {
                                    bg = const Color(0xFFFFFDE7);
                                    borderLeft = const Color(0xFFFFD700);
                                    medal = '🥇';
                                  } else if (idx == 1 && !isZero) {
                                    bg = const Color(0xFFF8FAFC);
                                    borderLeft = const Color(0xFFC0C0C0);
                                    medal = '🥈';
                                  } else if (idx == 2 && !isZero) {
                                    bg = const Color(0xFFFFF8ED);
                                    borderLeft = const Color(0xFFCD7F32);
                                    medal = '🥉';
                                  }

                                  return Container(
                                    margin: const EdgeInsets.only(bottom: 10),
                                    decoration: BoxDecoration(
                                      color: bg,
                                      borderRadius: BorderRadius.circular(14),
                                      border: Border.all(color: isMe ? DsrpColors.green : const Color(0xFFEEEEEE), width: isMe ? 1.5 : 1),
                                    ),
                                    clipBehavior: Clip.antiAlias,
                                    child: Container(
                                      padding: const EdgeInsets.all(12),
                                      decoration: BoxDecoration(
                                        border: Border(left: BorderSide(color: borderLeft, width: 5)),
                                      ),
                                      child: Row(
                                        children: [
                                          Container(
                                            width: 30,
                                            height: 30,
                                            alignment: Alignment.center,
                                            decoration: BoxDecoration(
                                              color: idx < 3 && !isZero ? const Color(0xFFFFF3E0) : DsrpColors.bgLight,
                                              borderRadius: BorderRadius.circular(9),
                                            ),
                                            child: Text(
                                              '#${r.rank}',
                                              style: TextStyle(
                                                fontSize: 11,
                                                fontWeight: FontWeight.w800,
                                                color: idx < 3 && !isZero ? const Color(0xFFE65100) : DsrpColors.forest,
                                              ),
                                            ),
                                          ),
                                          const SizedBox(width: 8),
                                          DsrpAvatarCircle(
                                            photoUrl: r.profilePhotoUrl,
                                            size: 40,
                                            fallbackLetter: r.name.isNotEmpty ? r.name[0].toUpperCase() : '${r.rank}',
                                            borderWidth: 1.5,
                                            borderColor: DsrpColors.leafBright,
                                          ),
                                          const SizedBox(width: 10),
                                          Expanded(
                                            child: Column(
                                              crossAxisAlignment: CrossAxisAlignment.start,
                                              children: [
                                                Row(
                                                  children: [
                                                    Expanded(
                                                      child: Text(
                                                        '${r.name}${medal.isNotEmpty ? ' $medal' : ''}',
                                                        overflow: TextOverflow.ellipsis,
                                                        style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5),
                                                      ),
                                                    ),
                                                    if (isMe)
                                                      Container(
                                                        margin: const EdgeInsets.only(left: 4),
                                                        padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                                                        decoration: BoxDecoration(color: DsrpColors.forest, borderRadius: BorderRadius.circular(10)),
                                                        child: const Text('Saya', style: TextStyle(color: Colors.white, fontSize: 9.5, fontWeight: FontWeight.w800)),
                                                      ),
                                                    if (isZero)
                                                      Container(
                                                        margin: const EdgeInsets.only(left: 4),
                                                        padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                                                        decoration: BoxDecoration(
                                                          color: Colors.red.shade50,
                                                          borderRadius: BorderRadius.circular(10),
                                                          border: Border.all(color: Colors.red.shade200),
                                                        ),
                                                        child: Text('Belum Setor', style: TextStyle(color: Colors.red.shade700, fontSize: 9.5, fontWeight: FontWeight.bold)),
                                                      ),
                                                  ],
                                                ),
                                                const SizedBox(height: 2),
                                                Text(
                                                  '${(r.volunteerCode ?? '').isNotEmpty ? 'ID ${r.volunteerCode} • ' : ''}${r.transactionCount} transaksi',
                                                  maxLines: 1,
                                                  overflow: TextOverflow.ellipsis,
                                                  style: TextStyle(fontSize: 11, color: Colors.grey.shade500),
                                                ),
                                                const SizedBox(height: 6),
                                                Row(
                                                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                                  children: [
                                                    Flexible(
                                                      child: Text(
                                                        DsrpFormat.rupiah(r.totalCollected),
                                                        overflow: TextOverflow.ellipsis,
                                                        style: const TextStyle(fontWeight: FontWeight.w800, color: DsrpColors.forest, fontSize: 13.5),
                                                      ),
                                                    ),
                                                    Container(
                                                      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                                                      decoration: BoxDecoration(color: DsrpColors.bgLight, borderRadius: BorderRadius.circular(6)),
                                                      child: Text('${r.percentage}%', style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: DsrpColors.green)),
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
                                }).toList(),
                              ),
                      ),
                    ],
                  ),
                ),
    );
  }
}
