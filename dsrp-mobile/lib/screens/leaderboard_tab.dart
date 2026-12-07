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
      child: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? Center(child: Text(_error!, style: const TextStyle(color: Colors.red)))
              : RefreshIndicator(
                  onRefresh: _load,
                  child: ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      const Text('Papan Peringkat Relawan', style: TextStyle(fontSize: 19, fontWeight: FontWeight.bold)),
                      const SizedBox(height: 12),
                      ..._rows.map((r) {
                        final isMe = r.userId == widget.currentUserId;
                        return Card(
                          elevation: 0,
                          color: isMe ? Colors.green.shade50 : Colors.white,
                          margin: const EdgeInsets.only(bottom: 10),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14),
                            side: BorderSide(color: isMe ? DsrpColors.green : Colors.grey.shade200),
                          ),
                          child: ListTile(
                            leading: CircleAvatar(
                              backgroundColor: r.rank <= 3 ? DsrpColors.orange : Colors.grey.shade200,
                              foregroundColor: r.rank <= 3 ? Colors.white : Colors.black87,
                              child: Text('${r.rank}', style: const TextStyle(fontWeight: FontWeight.bold)),
                            ),
                            title: Text(r.name, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
                            subtitle: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                if (r.halaqahName != null)
                                  Text(r.halaqahName!, style: TextStyle(fontSize: 11, color: Colors.grey.shade600)),
                                const SizedBox(height: 4),
                                LinearProgressIndicator(
                                  value: (r.percentage / 100).clamp(0.0, 1.0),
                                  minHeight: 6,
                                  borderRadius: BorderRadius.circular(6),
                                  backgroundColor: Colors.grey.shade200,
                                  color: DsrpColors.green,
                                ),
                              ],
                            ),
                            trailing: Column(
                              mainAxisAlignment: MainAxisAlignment.center,
                              crossAxisAlignment: CrossAxisAlignment.end,
                              children: [
                                Text(DsrpFormat.rupiah(r.totalCollected), style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 12.5, color: DsrpColors.green)),
                                Text('${r.percentage}%', style: TextStyle(fontSize: 11, color: Colors.grey.shade600)),
                              ],
                            ),
                          ),
                        );
                      }),
                    ],
                  ),
                ),
    );
  }
}
