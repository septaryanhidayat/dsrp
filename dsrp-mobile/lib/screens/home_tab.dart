import 'dart:async';
import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';
import '../models/dsrp_models.dart';
import '../services/api_service.dart';
import '../utils/formatters.dart';
import '../widgets/formatted_ai_text.dart';
import '../widgets/mobile_frame.dart';
import '../widgets/update_patch_banner.dart';
import 'faq_screen.dart';
import 'zakat_screen.dart';

class HomeTab extends StatefulWidget {
  final UserModel user;
  final VoidCallback onQuickInput;
  final VoidCallback onViewHistory;
  final VoidCallback onViewRanking;
  final VoidCallback onViewProfile;
  final VoidCallback? onViewPembina;
  final VoidCallback onLogout;
  final ValueChanged<Map<String, dynamic>>? onUserStatsLoaded;

  const HomeTab({
    super.key,
    required this.user,
    required this.onQuickInput,
    required this.onViewHistory,
    required this.onViewRanking,
    required this.onViewProfile,
    this.onViewPembina,
    required this.onLogout,
    this.onUserStatsLoaded,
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

  final PageController _bannerCtrl = PageController();
  Timer? _bannerTimer;
  int _bannerIndex = 0;

  static const _banners = [
    'assets/images/banners/banner_quran.webp',
    'assets/images/banners/banner_semeru.png',
    'assets/images/banners/banner_sumatera.webp',
    'assets/images/banners/banner_beasiswa.webp',
    'assets/images/banners/banner_ifthar.webp',
  ];

  static const List<InfoCardItem> _defaultInfoCards = [
    InfoCardItem(
      title: 'Mari Berbagi untuk Sesama',
      subtitle: 'Bantu penuhi kebutuhan pangan pokok mereka...',
      detail: 'Uluran tangan Anda melalui paket Sembako Bahagia (Rp 100.000) sangat berarti bagi keluarga pra-sejahtera.',
      imageUrl: 'assets/images/programs/sembako_bahagia.jpg',
      fallbackAsset: 'assets/images/programs/sembako_bahagia.jpg',
    ),
    InfoCardItem(
      title: 'Tunaikan Fidyah bagi Sesama',
      subtitle: 'Sempurnakan kewajiban dengan memberi makan fakir...',
      detail: 'Bayar fidyah Anda dengan mudah dan amanah sebesar Rp 45.000 per hari.',
      imageUrl: 'assets/images/programs/fidyah.jpg',
      fallbackAsset: 'assets/images/programs/fidyah.jpg',
    ),
    InfoCardItem(
      title: 'Zakat Fitrah untuk Sesama',
      subtitle: 'Sucikan hati dengan berbagi di hari yang fitri...',
      detail: 'Salurkan zakat fitrah sebesar Rp 37.500 agar para mustahik ikut berbahagia di hari raya.',
      imageUrl: 'assets/images/programs/zakat_fitrah.jpg',
      fallbackAsset: 'assets/images/programs/zakat_fitrah.jpg',
    ),
    InfoCardItem(
      title: 'Berbagi Buka untuk Sesama',
      subtitle: 'Sedekah hidangan berbuka bagi pejuang nafkah...',
      detail: 'Indahnya berbagi paket Ifthar & Sahur Berkah mulai Rp 35.000 per porsi.',
      imageUrl: 'assets/images/programs/ifthar_sahur.jpg',
      fallbackAsset: 'assets/images/programs/ifthar_sahur.jpg',
    ),
  ];

  List<String> _bannerUrls = [];
  List<InfoCardItem> _infoCards = _defaultInfoCards;

  @override
  void initState() {
    super.initState();
    _loadData();
    _bannerTimer = Timer.periodic(const Duration(seconds: 4), (_) {
      if (!mounted || !_bannerCtrl.hasClients) return;
      final count = _bannerUrls.isNotEmpty ? _bannerUrls.length : _banners.length;
      _bannerIndex = (_bannerIndex + 1) % count;
      _bannerCtrl.animateToPage(
        _bannerIndex,
        duration: const Duration(milliseconds: 450),
        curve: Curves.easeInOut,
      );
    });
  }

  @override
  void dispose() {
    _bannerTimer?.cancel();
    _bannerCtrl.dispose();
    super.dispose();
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
        ApiService.instance.getMasterData(),
      ]);
      if (!mounted) return;
      final dash = results[0] as Map<String, dynamic>;
      final master = results[2] as Map<String, dynamic>;
      final remoteBanners = (master['banners'] as List<String>?) ?? [];
      final remoteCards = (master['info_cards'] as List<InfoCardItem>?) ?? [];
      setState(() {
        _dashboard = dash;
        _aiEnabled = results[1] as bool;
        _bannerUrls = remoteBanners;
        if (remoteCards.isNotEmpty) {
          _infoCards = remoteCards;
        }
      });
      final uStats = dash['user_stats'] as Map<String, dynamic>? ?? {};
      widget.onUserStatsLoaded?.call(uStats);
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

  void _showFlyerDialog({
    required String title,
    required String detail,
    required String imageUrl,
    String fallbackAsset = 'assets/images/programs/info_grafis.png',
  }) {
    showDialog<void>(
      context: context,
      builder: (ctx) => Dialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
        clipBehavior: Clip.antiAlias,
        child: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              ConstrainedBox(
                constraints: const BoxConstraints(maxHeight: 360),
                child: _DynamicPosterImage(
                  imageUrl: imageUrl,
                  fallbackAsset: fallbackAsset,
                ),
              ),
              Padding(
                padding: const EdgeInsets.all(18),
                child: Column(
                  children: [
                    Text(title, textAlign: TextAlign.center, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                    const SizedBox(height: 8),
                    Text(detail, textAlign: TextAlign.center, style: const TextStyle(fontSize: 13, color: Colors.black54)),
                    const SizedBox(height: 16),
                    SizedBox(
                      width: double.infinity,
                      child: FilledButton(
                        style: FilledButton.styleFrom(backgroundColor: DsrpColors.greenDark),
                        onPressed: () => Navigator.pop(ctx),
                        child: const Text('Tutup'),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final uStats = _dashboard?['user_stats'] as Map<String, dynamic>? ?? {};
    final gStats = _dashboard?['global_stats'] as Map<String, dynamic>? ?? {};
    final gTotal = (gStats['total_collected'] as num?) ?? 0;
    final gTarget = (gStats['target'] as num?) ?? 150000000;
    final gTargetJt = gTarget > 0 ? (gTarget / 1000000).round() : 0;
    final gPct = ((gStats['percentage'] as num?)?.toDouble() ?? 0).clamp(0.0, 100.0);

    return SafeArea(
      top: false,
      child: RefreshIndicator(
        onRefresh: _loadData,
        child: ListView(
          padding: const EdgeInsets.only(bottom: 24),
          children: [
            // 1. Floating Rounded Green Portal Header Card (matching Web Portal)
            DsrpPortalHeader(
              user: widget.user,
              userStats: uStats,
              onHomeTap: _loadData,
              onPembinaTap: widget.onViewPembina,
              onLogoutTap: widget.onLogout,
            ),

            // 1b. Game-Style In-App Patch Download / Restart Banner (when active)
            const AppUpdateFloatingBanner(),

            const SizedBox(height: 14),

            // 2. White-Framed Banner Carousel Slider with Chevrons & Dots
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16),
                child: Column(
                  children: [
                    Container(
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(18),
                        border: Border.all(color: Colors.white, width: 4),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withValues(alpha: 0.08),
                            blurRadius: 16,
                            offset: const Offset(0, 6),
                          ),
                        ],
                      ),
                      clipBehavior: Clip.antiAlias,
                      child: AspectRatio(
                        aspectRatio: 1280 / 669,
                        child: Stack(
                          children: [
                            PageView.builder(
                              controller: _bannerCtrl,
                              itemCount: _bannerUrls.isNotEmpty ? _bannerUrls.length : _banners.length,
                              onPageChanged: (idx) => setState(() => _bannerIndex = idx),
                              itemBuilder: (_, idx) {
                                if (_bannerUrls.isNotEmpty) {
                                  return Image.network(
                                    _bannerUrls[idx],
                                    fit: BoxFit.contain,
                                    errorBuilder: (_, _, _) => Image.asset(_banners[idx % _banners.length], fit: BoxFit.contain),
                                  );
                                }
                                return Image.asset(_banners[idx], fit: BoxFit.contain);
                              },
                            ),
                            Align(
                              alignment: Alignment.centerLeft,
                              child: IconButton(
                                style: IconButton.styleFrom(backgroundColor: Colors.black.withValues(alpha: 0.25)),
                                onPressed: () {
                                  final count = _bannerUrls.isNotEmpty ? _bannerUrls.length : _banners.length;
                                  final prev = (_bannerIndex - 1 + count) % count;
                                  _bannerCtrl.animateToPage(prev, duration: const Duration(milliseconds: 300), curve: Curves.easeOut);
                                },
                                icon: const Icon(Icons.chevron_left_rounded, color: Colors.white, size: 24),
                              ),
                            ),
                            Align(
                              alignment: Alignment.centerRight,
                              child: IconButton(
                                style: IconButton.styleFrom(backgroundColor: Colors.black.withValues(alpha: 0.25)),
                                onPressed: () {
                                  final count = _bannerUrls.isNotEmpty ? _bannerUrls.length : _banners.length;
                                  final next = (_bannerIndex + 1) % count;
                                  _bannerCtrl.animateToPage(next, duration: const Duration(milliseconds: 300), curve: Curves.easeOut);
                                },
                                icon: const Icon(Icons.chevron_right_rounded, color: Colors.white, size: 24),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(height: 8),
                    Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: List.generate(_bannerUrls.isNotEmpty ? _bannerUrls.length : _banners.length, (idx) {
                        final active = idx == _bannerIndex;
                        return AnimatedContainer(
                          duration: const Duration(milliseconds: 200),
                          margin: const EdgeInsets.symmetric(horizontal: 3),
                          width: active ? 16 : 6,
                          height: 6,
                          decoration: BoxDecoration(
                            color: active ? DsrpColors.forest : Colors.grey.shade300,
                            borderRadius: BorderRadius.circular(4),
                          ),
                        );
                      }),
                    ),
                  ],
                ),
            ),

            const SizedBox(height: 14),

            if (_loading)
              const Padding(padding: EdgeInsets.all(20), child: Center(child: CircularProgressIndicator()))
            else if (_error != null)
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 16),
                child: Card(
                  color: Colors.red.shade50,
                  child: Padding(
                    padding: const EdgeInsets.all(14),
                    child: Text(_error!, style: TextStyle(color: Colors.red.shade800)),
                  ),
                ),
              )
            else ...[
              // 3. Unified White Quick-Menu Card (4x2 Grid matching Web Portal)
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 16),
                child: Container(
                  padding: const EdgeInsets.fromLTRB(10, 14, 10, 14),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(color: const Color(0xFFE6EFE3)),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withValues(alpha: 0.04),
                        blurRadius: 14,
                        offset: const Offset(0, 4),
                      ),
                    ],
                  ),
                  child: GridView.count(
                    crossAxisCount: 4,
                    mainAxisSpacing: 10,
                    crossAxisSpacing: 4,
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    childAspectRatio: 0.90,
                    children: [
                      _MenuTile(icon: Icons.send_rounded, label: 'Input Data', onTap: widget.onQuickInput),
                      _MenuTile(icon: Icons.history_rounded, label: 'Riwayat', onTap: widget.onViewHistory),
                      _MenuTile(icon: Icons.trending_up_rounded, label: 'Ranking', onTap: widget.onViewRanking),
                      if (widget.onViewPembina != null)
                        _MenuTile(icon: Icons.groups_rounded, label: 'Kelompok', onTap: widget.onViewPembina!)
                      else
                        _MenuTile(icon: Icons.account_circle_rounded, label: 'Profil', onTap: widget.onViewProfile),
                      _MenuTile(
                        icon: Icons.calculate_rounded,
                        label: 'Zakat',
                        onTap: () => Navigator.of(context).push(
                          MaterialPageRoute(builder: (_) => const ZakatScreen()),
                        ),
                      ),
                      _MenuTile(
                        icon: Icons.badge_rounded,
                        label: 'Relawan',
                        onTap: () => launchUrl(Uri.parse('https://dsrp.or.id/relawan'), mode: LaunchMode.externalApplication),
                      ),
                      _MenuTile(
                        icon: Icons.info_rounded,
                        label: 'Info',
                        onTap: () => _showFlyerDialog(
                          title: 'DSRP App v2.0.2',
                          detail: 'Aplikasi Pelaporan & Penghimpunan ZISWAF Dompet Sosial Robbani Peduli dengan pembaruan fitur otomatis (OTA).',
                          imageUrl: 'assets/images/programs/info_grafis.png',
                          fallbackAsset: 'assets/images/programs/info_grafis.png',
                        ),
                      ),
                      _MenuTile(
                        icon: Icons.help_rounded,
                        label: 'FAQ',
                        onTap: () => Navigator.of(context).push(
                          MaterialPageRoute(builder: (_) => const FaqScreen()),
                        ),
                      ),
                    ],
                  ),
                ),
              ),

              const SizedBox(height: 18),

              // 4. Global Progress Card matching 2. Home User (Mobile).png
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 16),
                child: Container(
                  padding: const EdgeInsets.all(18),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(18),
                    border: Border.all(color: const Color(0xFFF0F4F0)),
                    boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.04), blurRadius: 14)],
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        crossAxisAlignment: CrossAxisAlignment.baseline,
                        textBaseline: TextBaseline.alphabetic,
                        children: [
                          Text(
                            DsrpFormat.rupiah(gTotal),
                            style: const TextStyle(fontSize: 23, fontWeight: FontWeight.w800, color: DsrpColors.textMain),
                          ),
                          const SizedBox(width: 6),
                          Text(
                            '/ $gTargetJt Jt',
                            style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Colors.grey.shade500),
                          ),
                        ],
                      ),
                      const SizedBox(height: 12),
                      ClipRRect(
                        borderRadius: BorderRadius.circular(10),
                        child: LinearProgressIndicator(
                          minHeight: 14,
                          value: (gPct / 100).clamp(0.0, 1.0),
                          backgroundColor: Colors.grey.shade200,
                          color: DsrpColors.green,
                        ),
                      ),
                      const SizedBox(height: 10),
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(
                            'PENCAPAIAN GLOBAL',
                            style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Colors.grey.shade500),
                          ),
                          Text(
                            '${gStats['percentage'] ?? 0}%',
                            style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: DsrpColors.textMain),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
              ),

              if (_aiEnabled) ...[
                const SizedBox(height: 14),
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 16),
                  child: Card(
                    elevation: 0,
                    color: Colors.amber.shade50,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(18),
                      side: BorderSide(color: Colors.amber.shade200),
                    ),
                    child: Padding(
                      padding: const EdgeInsets.all(14),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              const Icon(Icons.auto_awesome, color: DsrpColors.orange, size: 20),
                              const SizedBox(width: 8),
                              const Expanded(
                                child: Text('Evaluasi AI Gemini', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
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
                            FormattedAiText(
                              text: _aiCoachingText!,
                              baseStyle: const TextStyle(fontSize: 12.5, height: 1.48, color: Color(0xFF1E293B)),
                            ),
                          ],
                        ],
                      ),
                    ),
                  ),
                ),
              ],

              const SizedBox(height: 16),

              // 4b. Top 5 Relawan Preview Card (Matching Web Portal Dashboard)
              if ((_dashboard?['top_leaderboard'] as List<dynamic>? ?? []).isNotEmpty) ...[
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 16),
                  child: Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(18),
                      border: Border.all(color: const Color(0xFFDCE8D8)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            const Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text('PERINGKAT REALTIME', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: DsrpColors.orange)),
                                Text('Top 5 Relawan DSRP', style: TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: DsrpColors.forest)),
                              ],
                            ),
                            TextButton(
                              onPressed: widget.onViewRanking,
                              child: const Text('Lengkap →', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12)),
                            ),
                          ],
                        ),
                        const Divider(height: 14),
                        ...(_dashboard!['top_leaderboard'] as List<dynamic>).take(5).map((raw) {
                          final row = Map<String, dynamic>.from(raw as Map);
                          final rank = row['rank'] ?? '-';
                          final name = row['name']?.toString() ?? '';
                          final halaqah = row['halaqah_name']?.toString() ?? 'Umum';
                          final amount = (row['total_collected'] as num?) ?? 0;
                          final photo = row['profile_photo_url']?.toString();
                          return Padding(
                            padding: const EdgeInsets.symmetric(vertical: 6),
                            child: Row(
                              children: [
                                SizedBox(
                                  width: 24,
                                  child: Text(
                                    '#$rank',
                                    style: TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.w800,
                                      color: rank == 1 ? DsrpColors.orange : Colors.grey.shade600,
                                    ),
                                  ),
                                ),
                                CircleAvatar(
                                  radius: 17,
                                  backgroundColor: DsrpColors.bgLight,
                                  backgroundImage: (photo != null && photo.isNotEmpty) ? NetworkImage(photo) : null,
                                  child: (photo == null || photo.isEmpty)
                                      ? Text(
                                          name.isNotEmpty ? name[0].toUpperCase() : 'R',
                                          style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: DsrpColors.forest),
                                        )
                                      : null,
                                ),
                                const SizedBox(width: 10),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(name, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                                      Text(halaqah, maxLines: 1, overflow: TextOverflow.ellipsis, style: TextStyle(fontSize: 11, color: Colors.grey.shade500)),
                                    ],
                                  ),
                                ),
                                Text(
                                  DsrpFormat.rupiah(amount),
                                  style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: DsrpColors.forest),
                                ),
                              ],
                            ),
                          );
                        }),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 16),
              ],

              // 4c. Setoran Terbaru Saya (Matching Web Portal Dashboard)
              if ((_dashboard?['recent_donations'] as List<dynamic>? ?? []).isNotEmpty) ...[
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 16),
                  child: Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(18),
                      border: Border.all(color: const Color(0xFFDCE8D8)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            const Text('Setoran Terbaru Saya', style: TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: DsrpColors.forest)),
                            TextButton(
                              onPressed: widget.onViewHistory,
                              child: const Text('Riwayat →', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12)),
                            ),
                          ],
                        ),
                        const Divider(height: 14),
                        ...(_dashboard!['recent_donations'] as List<dynamic>).take(4).map((raw) {
                          final rd = Map<String, dynamic>.from(raw as Map);
                          return Padding(
                            padding: const EdgeInsets.symmetric(vertical: 6),
                            child: Row(
                              children: [
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(rd['donor_name']?.toString() ?? '-', maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                                      Text('${rd['donation_date'] ?? '-'} • ${rd['payment_channel_name'] ?? ''}', style: TextStyle(fontSize: 11, color: Colors.grey.shade500)),
                                    ],
                                  ),
                                ),
                                Text(
                                  DsrpFormat.rupiah((rd['total_amount'] as num?) ?? 0),
                                  style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: DsrpColors.forest),
                                ),
                              ],
                            ),
                          );
                        }),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 16),
              ],

              // 5. Informasi Terkini — 2-Column 4:5 Poster Grid (matching Web Portal)
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Informasi Terkini',
                      style: TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800, color: Color(0xFF1F2937)),
                    ),
                    const SizedBox(height: 12),
                    for (var i = 0; i < _infoCards.length; i += 2) ...[
                      if (i > 0) const SizedBox(height: 12),
                      IntrinsicHeight(
                        child: Row(
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: [
                            Expanded(
                              child: _NewsPosterCard(
                                item: _infoCards[i],
                                onTap: () => _showFlyerDialog(
                                  title: _infoCards[i].title,
                                  detail: _infoCards[i].detail,
                                  imageUrl: _infoCards[i].imageUrl,
                                  fallbackAsset: _infoCards[i].fallbackAsset,
                                ),
                              ),
                            ),
                            const SizedBox(width: 12),
                            if (i + 1 < _infoCards.length)
                              Expanded(
                                child: _NewsPosterCard(
                                  item: _infoCards[i + 1],
                                  onTap: () => _showFlyerDialog(
                                    title: _infoCards[i + 1].title,
                                    detail: _infoCards[i + 1].detail,
                                    imageUrl: _infoCards[i + 1].imageUrl,
                                    fallbackAsset: _infoCards[i + 1].fallbackAsset,
                                  ),
                                ),
                              )
                            else
                              const Expanded(child: SizedBox()),
                          ],
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class _DynamicPosterImage extends StatelessWidget {
  final String imageUrl;
  final String fallbackAsset;
  const _DynamicPosterImage({required this.imageUrl, required this.fallbackAsset});

  @override
  Widget build(BuildContext context) {
    if (imageUrl.startsWith('http://') || imageUrl.startsWith('https://')) {
      return Image.network(
        imageUrl,
        fit: BoxFit.contain,
        width: double.infinity,
        errorBuilder: (_, _, _) => Image.asset(fallbackAsset, fit: BoxFit.contain, width: double.infinity),
      );
    }
    return Image.asset(
      imageUrl,
      fit: BoxFit.contain,
      width: double.infinity,
      errorBuilder: (_, _, _) => Image.asset(fallbackAsset, fit: BoxFit.contain, width: double.infinity),
    );
  }
}

class _NewsPosterCard extends StatelessWidget {
  final InfoCardItem item;
  final VoidCallback onTap;
  const _NewsPosterCard({required this.item, required this.onTap});

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(18),
      child: Container(
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(18),
          border: Border.all(color: const Color(0xFFE6EFE3)),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.04),
              blurRadius: 10,
              offset: const Offset(0, 3),
            ),
          ],
        ),
        clipBehavior: Clip.antiAlias,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              color: const Color(0xFFF8FAF8),
              padding: const EdgeInsets.all(6),
              child: AspectRatio(
                aspectRatio: 4 / 5,
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(12),
                  child: _DynamicPosterImage(
                    imageUrl: item.imageUrl,
                    fallbackAsset: item.fallbackAsset,
                  ),
                ),
              ),
            ),
            Expanded(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(10, 8, 10, 10),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      item.title,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w800,
                        color: Color(0xFF1E293B),
                        height: 1.25,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      item.subtitle,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(fontSize: 11, color: Colors.grey.shade600, height: 1.3),
                    ),
                    const Spacer(),
                    const SizedBox(height: 8),
                    const Row(
                      children: [
                        Text(
                          'Info Detail',
                          style: TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.w800,
                            color: DsrpColors.orange,
                          ),
                        ),
                        SizedBox(width: 3),
                        Icon(Icons.arrow_forward_rounded, size: 12, color: DsrpColors.orange),
                      ],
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

class _MenuTile extends StatelessWidget {
  final IconData icon;
  final String label;
  final VoidCallback onTap;
  const _MenuTile({required this.icon, required this.label, required this.onTap});

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(14),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 4, horizontal: 2),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              width: 44,
              height: 44,
              decoration: BoxDecoration(
                color: DsrpColors.bgLight,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: DsrpColors.leafBright, width: 1.5),
              ),
              child: Icon(icon, color: DsrpColors.forest, size: 21),
            ),
            const SizedBox(height: 6),
            Flexible(
              child: Text(
                label,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                textAlign: TextAlign.center,
                style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: Color(0xFF1F2937)),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
