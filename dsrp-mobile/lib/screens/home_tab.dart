import 'dart:async';
import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';
import '../config/app_config.dart';
import '../models/dsrp_models.dart';
import '../services/api_service.dart';
import '../utils/formatters.dart';
import '../widgets/dsrp_dual_tone_icon.dart';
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
        final activeCount = remoteBanners.isNotEmpty ? remoteBanners.length : _banners.length;
        if (_bannerIndex >= activeCount) {
          _bannerIndex = 0;
        }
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
    final gPct = ((gStats['percentage'] as num?)?.toDouble() ?? 0).clamp(0.0, 100.0);
    final uTotal = (uStats['total_collected'] as num?) ?? 0;
    final uTx = (uStats['transaction_count'] as num?) ?? 0;
    final uPct = uStats['percentage'] ?? 0;
    final recentDonations = (_dashboard?['recent_donations'] as List<dynamic>? ?? []);
    final topLeaderboard = (_dashboard?['top_leaderboard'] as List<dynamic>? ?? []);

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

            // 1c. Horizontal Sub-Navigation Pill Strip (matching Web Portal)
            Container(
              margin: const EdgeInsets.fromLTRB(16, 12, 16, 0),
              padding: const EdgeInsets.all(6),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: const Color(0xFFDCE8D8)),
              ),
              child: SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: Row(
                  children: [
                    _SubNavPill(icon: Icons.home_rounded, label: 'Beranda', active: true, onTap: _loadData),
                    _SubNavPill(icon: Icons.send_rounded, label: 'Input Donasi', onTap: widget.onQuickInput),
                    _SubNavPill(icon: Icons.history_rounded, label: 'Riwayat', onTap: widget.onViewHistory),
                    _SubNavPill(icon: Icons.emoji_events_rounded, label: 'Peringkat', onTap: widget.onViewRanking),
                    if (widget.onViewPembina != null)
                      _SubNavPill(icon: Icons.groups_rounded, label: 'Kelompok', onTap: widget.onViewPembina!),
                    _SubNavPill(icon: Icons.account_circle_rounded, label: 'Profil', onTap: widget.onViewProfile),
                  ],
                ),
              ),
            ),

            const SizedBox(height: 12),

            // 2. Full-Bleed Rounded Banner Carousel Slider with Chevrons & Dots
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16),
              child: Column(
                children: [
                  Container(
                    decoration: BoxDecoration(
                      borderRadius: BorderRadius.circular(18),
                      boxShadow: [
                        BoxShadow(
                          color: DsrpColors.primaryDark.withValues(alpha: 0.12),
                          blurRadius: 16,
                          offset: const Offset(0, 6),
                        ),
                      ],
                    ),
                    child: ClipRRect(
                      borderRadius: BorderRadius.circular(18),
                      child: AspectRatio(
                        aspectRatio: 1280 / 669,
                        child: Stack(
                          fit: StackFit.expand,
                          children: [
                            PageView.builder(
                              controller: _bannerCtrl,
                              itemCount: _bannerUrls.isNotEmpty ? _bannerUrls.length : _banners.length,
                              onPageChanged: (idx) => setState(() => _bannerIndex = idx),
                              itemBuilder: (_, idx) {
                                final assetFallback = Image.asset(
                                  _banners[idx % _banners.length],
                                  fit: BoxFit.cover,
                                  width: double.infinity,
                                  height: double.infinity,
                                );
                                if (_bannerUrls.isNotEmpty) {
                                  return Image.network(
                                    _bannerUrls[idx],
                                    fit: BoxFit.cover,
                                    width: double.infinity,
                                    height: double.infinity,
                                    errorBuilder: (_, _, _) => assetFallback,
                                  );
                                }
                                return assetFallback;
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
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
                  child: Padding(
                    padding: const EdgeInsets.all(14),
                    child: Column(
                      children: [
                        Text(_error!, textAlign: TextAlign.center, style: TextStyle(color: Colors.red.shade800, fontSize: 12.5)),
                        const SizedBox(height: 10),
                        FilledButton.icon(
                          style: FilledButton.styleFrom(backgroundColor: DsrpColors.forest),
                          onPressed: _loadData,
                          icon: const Icon(Icons.refresh, size: 16),
                          label: const Text('Coba Lagi'),
                        ),
                      ],
                    ),
                  ),
                ),
              )
            else ...[
              // 3. Unified White Quick-Menu Card (Dual-Tone Green + Orange icons matching Main Web)
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 16),
                child: Container(
                  padding: const EdgeInsets.fromLTRB(10, 14, 10, 14),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(color: const Color(0xFFDCE8D8)),
                    boxShadow: [
                      BoxShadow(
                        color: DsrpColors.primaryDark.withValues(alpha: 0.05),
                        blurRadius: 16,
                        offset: const Offset(0, 4),
                      ),
                    ],
                  ),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      GridView.count(
                        crossAxisCount: widget.onViewPembina != null ? 3 : 4,
                        mainAxisSpacing: 12,
                        crossAxisSpacing: 6,
                        shrinkWrap: true,
                        physics: const NeverScrollableScrollPhysics(),
                        childAspectRatio: widget.onViewPembina != null ? 0.98 : 0.85,
                        children: [
                          _MenuTile(
                            kind: DsrpMenuIconKind.inputDonasi,
                            label: 'Input Donasi',
                            onTap: widget.onQuickInput,
                          ),
                          _MenuTile(
                            kind: DsrpMenuIconKind.riwayat,
                            label: 'Riwayat',
                            onTap: widget.onViewHistory,
                          ),
                          _MenuTile(
                            kind: DsrpMenuIconKind.peringkat,
                            label: 'Peringkat',
                            onTap: widget.onViewRanking,
                          ),
                          if (widget.onViewPembina != null)
                            _MenuTile(
                              kind: DsrpMenuIconKind.kelompok,
                              label: 'Kelompok',
                              onTap: widget.onViewPembina!,
                            ),
                          _MenuTile(
                            kind: DsrpMenuIconKind.profil,
                            label: 'Profil Saya',
                            onTap: widget.onViewProfile,
                          ),
                          _MenuTile(
                            kind: DsrpMenuIconKind.zakat,
                            label: 'Hitung Zakat',
                            onTap: () => Navigator.of(context).push(
                              MaterialPageRoute(
                                builder: (_) => ZakatScreen(onPayDonation: widget.onQuickInput),
                              ),
                            ),
                          ),
                          _MenuTile(
                            kind: DsrpMenuIconKind.relawan,
                            label: 'Relawan',
                            onTap: () async {
                              final web = await AppConfig.getWebBaseUrl();
                              await launchUrl(Uri.parse('$web/relawan'), mode: LaunchMode.externalApplication);
                            },
                          ),
                          _MenuTile(
                            kind: DsrpMenuIconKind.info,
                            label: 'Info',
                            onTap: () => _showFlyerDialog(
                              title: 'Tentang Aplikasi DSRP',
                              detail: 'Aplikasi Resmi Penghimpunan & Pelaporan ZISWAF Dompet Sosial Robbani Peduli.',
                              imageUrl: 'assets/images/programs/info_grafis.png',
                              fallbackAsset: 'assets/images/programs/info_grafis.png',
                            ),
                          ),
                          _MenuTile(
                            kind: DsrpMenuIconKind.faq,
                            label: 'Panduan',
                            onTap: () => Navigator.of(context).push(
                              MaterialPageRoute(builder: (_) => const FaqScreen()),
                            ),
                          ),
                        ],
                      ),
                      // Pertahankan glyph font MaterialIcons agar patch aplikasi identik dengan rilis dasar.
                      const Offstage(
                        offstage: true,
                        child: Wrap(
                          children: [
                            Icon(Icons.send_rounded, size: 0),
                            Icon(Icons.check_circle_rounded, size: 0),
                            Icon(Icons.history_rounded, size: 0),
                            Icon(Icons.receipt_long, size: 0),
                            Icon(Icons.emoji_events_rounded, size: 0),
                            Icon(Icons.trending_up_rounded, size: 0),
                            Icon(Icons.groups_rounded, size: 0),
                            Icon(Icons.verified_user_rounded, size: 0),
                            Icon(Icons.account_circle_rounded, size: 0),
                            Icon(Icons.manage_accounts_rounded, size: 0),
                            Icon(Icons.calculate_rounded, size: 0),
                            Icon(Icons.payments_rounded, size: 0),
                            Icon(Icons.badge_rounded, size: 0),
                            Icon(Icons.info_rounded, size: 0),
                            Icon(Icons.auto_awesome_rounded, size: 0),
                            Icon(Icons.help_rounded, size: 0),
                            Icon(Icons.public_rounded, size: 0),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              ),

              const SizedBox(height: 16),

              // 4. Progress Global DSRP Card (Matching Web Portal 1:1)
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 16),
                child: Container(
                  padding: const EdgeInsets.all(18),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(color: const Color(0xFFDCE8D8)),
                    boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.03), blurRadius: 12)],
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          const Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  'PENGHIMPUNAN BERSAMA',
                                  style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: DsrpColors.green, letterSpacing: 0.5),
                                ),
                                Text(
                                  'Progress Global DSRP',
                                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: DsrpColors.primaryDark),
                                ),
                              ],
                            ),
                          ),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                            decoration: BoxDecoration(
                              color: DsrpColors.bgLight,
                              borderRadius: BorderRadius.circular(20),
                              border: Border.all(color: const Color(0xFFA5D67A)),
                            ),
                            child: Text(
                              '${gStats['percentage'] ?? 0}% Tercapai',
                              style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: DsrpColors.primaryDark),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 12),
                      Wrap(
                        spacing: 8,
                        runSpacing: 4,
                        crossAxisAlignment: WrapCrossAlignment.center,
                        alignment: WrapAlignment.spaceBetween,
                        children: [
                          Text(
                            DsrpFormat.rupiah(gTotal),
                            style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800, color: DsrpColors.primaryDark),
                          ),
                          Text(
                            'Target ${DsrpFormat.rupiah(gTarget)}',
                            style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600, color: Colors.grey.shade600),
                          ),
                        ],
                      ),
                      const SizedBox(height: 12),
                      ClipRRect(
                        borderRadius: BorderRadius.circular(10),
                        child: Container(
                          height: 12,
                          color: const Color(0xFFEEF5EC),
                          child: FractionallySizedBox(
                            alignment: Alignment.centerLeft,
                            widthFactor: (gPct / 100).clamp(0.0, 1.0),
                            child: Container(
                              decoration: const BoxDecoration(
                                gradient: LinearGradient(
                                  colors: [DsrpColors.primaryDark, DsrpColors.green, DsrpColors.leafBright],
                                ),
                              ),
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(height: 12),
                      const Divider(height: 1, color: Color(0xFFF1F5F9)),
                      const SizedBox(height: 10),
                      Text.rich(
                        TextSpan(
                          text: 'Capaian Pribadi: ',
                          style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
                          children: [
                            TextSpan(
                              text: DsrpFormat.rupiah(uTotal),
                              style: const TextStyle(fontWeight: FontWeight.w800, color: DsrpColors.primaryDark),
                            ),
                            TextSpan(text: ' ($uTx transaksi • $uPct%)'),
                          ],
                        ),
                      ),
                      const SizedBox(height: 10),
                      DecoratedBox(
                        decoration: BoxDecoration(
                          gradient: const LinearGradient(colors: [DsrpColors.primaryDark, DsrpColors.green]),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: ElevatedButton.icon(
                          style: ElevatedButton.styleFrom(
                            backgroundColor: Colors.transparent,
                            shadowColor: Colors.transparent,
                            foregroundColor: Colors.white,
                            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 9),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                          ),
                          onPressed: widget.onQuickInput,
                          icon: const Icon(Icons.add_circle_outline, size: 17),
                          label: const Text('Input Donasi', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800)),
                        ),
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
                                child: Text('Analisa & Saran Cerdas', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
                              ),
                              TextButton(
                                onPressed: _loadingAi ? null : () => _fetchAiCoaching(refresh: _aiCoachingText != null),
                                child: Text(_loadingAi ? 'Menganalisa...' : (_aiCoachingText == null ? 'Analisa' : 'Perbarui')),
                              ),
                            ],
                          ),
                          if (_loadingAi) ...[
                            const SizedBox(height: 10),
                            const DsrpAiLoadingCard(
                              title: 'Menyusun Analisa & Saran Strategi...',
                              subtitle: 'Mohon tunggu sebentar, sedang menganalisa capaian pribadi dan rekomendasi program Anda.',
                              estimatedSeconds: 15,
                            ),
                          ] else if (_aiCoachingText != null) ...[
                            const Divider(),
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

              // 4b. Setoran Terbaru Saya (Order matches Web Portal Dashboard)
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 16),
                child: Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(color: const Color(0xFFDCE8D8)),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          const Text('Setoran Terbaru Saya', style: TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: DsrpColors.primaryDark)),
                          TextButton(
                            onPressed: widget.onViewHistory,
                            child: const Text('Lihat Semua →', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12, color: DsrpColors.green)),
                          ),
                        ],
                      ),
                      const Divider(height: 12, color: Color(0xFFF1F5F9)),
                      if (recentDonations.isEmpty)
                        Padding(
                          padding: const EdgeInsets.symmetric(vertical: 16),
                          child: Center(
                            child: Text('Belum ada transaksi pribadi tercatat.', style: TextStyle(fontSize: 12, color: Colors.grey.shade500)),
                          ),
                        )
                      else
                        ...recentDonations.take(5).map((raw) {
                          final rd = Map<String, dynamic>.from(raw as Map);
                          final status = rd['verification_status']?.toString() ?? 'verified';
                          final isPending = status == 'pending';
                          final isRejected = status == 'rejected';
                          final badgeBg = isRejected
                              ? const Color(0xFFFEF2F2)
                              : (isPending ? const Color(0xFFFFF3E0) : DsrpColors.bgLight);
                          final badgeFg = isRejected
                              ? const Color(0xFFDC2626)
                              : (isPending ? const Color(0xFFE65100) : DsrpColors.primaryDark);
                          final badgeLabel = isRejected ? 'Ditolak' : (isPending ? 'Pending' : 'Verified');
                          return Padding(
                            padding: const EdgeInsets.symmetric(vertical: 7),
                            child: Row(
                              children: [
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(rd['donor_name']?.toString() ?? '-', maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, color: Color(0xFF1E293B))),
                                      Text('${(rd['donation_date']?.toString() ?? '-').split('T').first} • ${rd['payment_channel_name'] ?? ''}', style: TextStyle(fontSize: 11, color: Colors.grey.shade500)),
                                    ],
                                  ),
                                ),
                                Column(
                                  crossAxisAlignment: CrossAxisAlignment.end,
                                  children: [
                                    Text(
                                      DsrpFormat.rupiah((rd['total_amount'] as num?) ?? 0),
                                      style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: DsrpColors.primaryDark),
                                    ),
                                    const SizedBox(height: 2),
                                    Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                                      decoration: BoxDecoration(
                                        color: badgeBg,
                                        borderRadius: BorderRadius.circular(10),
                                      ),
                                      child: Text(
                                        badgeLabel,
                                        style: TextStyle(
                                          fontSize: 10,
                                          fontWeight: FontWeight.w800,
                                          color: badgeFg,
                                        ),
                                      ),
                                    ),
                                  ],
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

              // 4c. Top 10 Relawan DSRP (Matching Web Portal Dashboard)
              if (topLeaderboard.isNotEmpty) ...[
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 16),
                  child: Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(20),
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
                                Text('Top 10 Relawan DSRP', style: TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: DsrpColors.primaryDark)),
                              ],
                            ),
                            TextButton(
                              onPressed: widget.onViewRanking,
                              child: const Text('Lengkap →', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12, color: DsrpColors.green)),
                            ),
                          ],
                        ),
                        const Divider(height: 12, color: Color(0xFFF1F5F9)),
                        ...topLeaderboard.take(10).map((raw) {
                          final row = Map<String, dynamic>.from(raw as Map);
                          final rank = row['rank'] ?? '-';
                          final name = row['name']?.toString() ?? '';
                          final vCode = row['volunteer_code']?.toString() ?? '';
                          final txCount = row['transaction_count'] ?? 0;
                          final amount = (row['total_collected'] as num?) ?? 0;
                          final pct = row['percentage'] ?? 0;
                          final photo = row['profile_photo_url']?.toString();
                          return Padding(
                            padding: const EdgeInsets.symmetric(vertical: 6),
                            child: Row(
                              children: [
                                SizedBox(
                                  width: 26,
                                  child: Text(
                                    '#$rank',
                                    style: TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.w800,
                                      color: rank == 1 ? DsrpColors.orange : Colors.grey.shade600,
                                    ),
                                  ),
                                ),
                                DsrpAvatarCircle(
                                  photoUrl: photo,
                                  size: 38,
                                  fallbackLetter: name.isNotEmpty ? name[0].toUpperCase() : 'R',
                                  borderWidth: 1.5,
                                  borderColor: DsrpColors.leafBright,
                                ),
                                const SizedBox(width: 10),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(name, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, color: Color(0xFF1E293B))),
                                      Text(
                                        '${vCode.isNotEmpty ? 'ID $vCode • ' : ''}$txCount transaksi',
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: TextStyle(fontSize: 11, color: Colors.grey.shade500),
                                      ),
                                    ],
                                  ),
                                ),
                                Column(
                                  crossAxisAlignment: CrossAxisAlignment.end,
                                  children: [
                                    Text(
                                      DsrpFormat.rupiah(amount),
                                      style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: DsrpColors.primaryDark),
                                    ),
                                    Text('$pct%', style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: DsrpColors.green)),
                                  ],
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
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        const Text(
                          'Informasi Terkini',
                          style: TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800, color: Color(0xFF1F2937)),
                        ),
                        TextButton(
                          onPressed: () async {
                            final web = await AppConfig.getWebBaseUrl();
                            await launchUrl(Uri.parse('$web/program'), mode: LaunchMode.externalApplication);
                          },
                          child: const Text('Semua Program →', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12, color: DsrpColors.green)),
                        ),
                      ],
                    ),
                    const SizedBox(height: 8),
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
  const _DynamicPosterImage({
    required this.imageUrl,
    required this.fallbackAsset,
  });

  @override
  Widget build(BuildContext context) {
    final fallback = Image.asset(
      fallbackAsset,
      fit: BoxFit.contain,
      width: double.infinity,
    );
    if (imageUrl.startsWith('http://') || imageUrl.startsWith('https://')) {
      return Image.network(
        imageUrl,
        fit: BoxFit.contain,
        width: double.infinity,
        errorBuilder: (_, _, _) => fallback,
      );
    }
    return Image.asset(
      imageUrl,
      fit: BoxFit.contain,
      width: double.infinity,
      errorBuilder: (_, _, _) => fallback,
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
              color: Colors.white,
              child: AspectRatio(
                aspectRatio: 4 / 5,
                child: _DynamicPosterImage(
                  imageUrl: item.imageUrl,
                  fallbackAsset: item.fallbackAsset,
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
                          'Lihat Flyer',
                          style: TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.w800,
                            color: DsrpColors.green,
                          ),
                        ),
                        SizedBox(width: 3),
                        Icon(Icons.arrow_forward_rounded, size: 12, color: DsrpColors.green),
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

class _SubNavPill extends StatelessWidget {
  final IconData icon;
  final String label;
  final bool active;
  final VoidCallback onTap;

  const _SubNavPill({
    required this.icon,
    required this.label,
    this.active = false,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(right: 6),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(12),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
          decoration: BoxDecoration(
            color: active ? DsrpColors.primaryDark : Colors.transparent,
            borderRadius: BorderRadius.circular(12),
          ),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(icon, size: 15, color: active ? DsrpColors.leafBright : DsrpColors.green),
              const SizedBox(width: 6),
              Text(
                label,
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w800,
                  color: active ? Colors.white : const Color(0xFF475569),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _MenuTile extends StatelessWidget {
  final DsrpMenuIconKind kind;
  final String label;
  final VoidCallback onTap;

  const _MenuTile({
    required this.kind,
    required this.label,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(14),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 2, horizontal: 2),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            DsrpMenuIcon(kind: kind),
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
