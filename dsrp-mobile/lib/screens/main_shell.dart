import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';
import '../config/app_config.dart';
import '../models/dsrp_models.dart';
import '../services/api_service.dart';
import '../services/app_updater_service.dart';
import '../widgets/mobile_frame.dart';
import '../widgets/update_patch_banner.dart';
import 'donate_tab.dart';
import 'faq_screen.dart';
import 'history_tab.dart';
import 'home_tab.dart';
import 'leaderboard_tab.dart';
import 'pembina_tab.dart';
import 'profile_tab.dart';
import 'zakat_screen.dart';

class MainShell extends StatefulWidget {
  final UserModel user;
  final ValueChanged<UserModel> onUserUpdated;
  final VoidCallback onLoggedOut;

  const MainShell({
    super.key,
    required this.user,
    required this.onUserUpdated,
    required this.onLoggedOut,
  });

  @override
  State<MainShell> createState() => _MainShellState();
}

class _MainShellState extends State<MainShell> {
  int _currentIndex = 0;
  int _refreshNonce = 0;
  Map<String, dynamic> _userStats = {};
  DonationModel? _editingDonation;

  @override
  void initState() {
    super.initState();
    AppUpdaterService.instance.checkForUpdates(interactive: false);
  }

  void _navigateTo(int idx) {
    setState(() => _currentIndex = idx);
  }

  void _triggerRefresh() {
    setState(() {
      _refreshNonce++;
      _editingDonation = null;
    });
  }

  Future<void> _handleLogout() async {
    await ApiService.instance.logout();
    widget.onLoggedOut();
  }

  void _openPortalMenuDrawer(bool showPembina) {
    final pembinaIdx = showPembina ? 4 : null;
    final zakatIdx = showPembina ? 5 : 4;
    final faqIdx = showPembina ? null : 5;
    const profileIdx = 6;

    showModalBottomSheet<void>(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (ctx) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 16),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  margin: const EdgeInsets.only(bottom: 12),
                  decoration: BoxDecoration(color: Colors.grey.shade300, borderRadius: BorderRadius.circular(4)),
                ),
              ),
              const Text(
                'Menu Portal Relawan DSRP',
                style: TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: DsrpColors.forest),
              ),
              const SizedBox(height: 8),
              Flexible(
                child: ListView(
                  shrinkWrap: true,
                  children: [
                    _DrawerTile(
                      icon: Icons.home_rounded,
                      label: 'Beranda Relawan',
                      active: _currentIndex == 0,
                      onTap: () {
                        Navigator.pop(ctx);
                        _navigateTo(0);
                      },
                    ),
                    _DrawerTile(
                      icon: Icons.send_rounded,
                      label: 'Input Data Donasi',
                      active: _currentIndex == 3,
                      onTap: () {
                        Navigator.pop(ctx);
                        setState(() {
                          _editingDonation = null;
                          _currentIndex = 3;
                        });
                      },
                    ),
                    _DrawerTile(
                      icon: Icons.history_rounded,
                      label: 'Riwayat Laporan',
                      active: _currentIndex == 1,
                      onTap: () {
                        Navigator.pop(ctx);
                        _navigateTo(1);
                      },
                    ),
                    _DrawerTile(
                      icon: Icons.emoji_events_outlined,
                      label: 'Papan Peringkat',
                      active: _currentIndex == 2,
                      onTap: () {
                        Navigator.pop(ctx);
                        _navigateTo(2);
                      },
                    ),
                    if (showPembina && pembinaIdx != null)
                      _DrawerTile(
                        icon: Icons.groups_rounded,
                        label: 'Monitor Kelompok Relawan',
                        active: _currentIndex == pembinaIdx,
                        onTap: () {
                          Navigator.pop(ctx);
                          _navigateTo(pembinaIdx);
                        },
                      ),
                    _DrawerTile(
                      icon: Icons.calculate_outlined,
                      label: 'Kalkulator Zakat',
                      active: _currentIndex == zakatIdx,
                      onTap: () {
                        Navigator.pop(ctx);
                        _navigateTo(zakatIdx);
                      },
                    ),
                    _DrawerTile(
                      icon: Icons.help_outline_rounded,
                      label: 'Panduan & FAQ',
                      active: faqIdx != null && _currentIndex == faqIdx,
                      onTap: () {
                        Navigator.pop(ctx);
                        if (faqIdx != null) {
                          _navigateTo(faqIdx);
                        } else {
                          Navigator.of(context).push(MaterialPageRoute(builder: (_) => const FaqScreen()));
                        }
                      },
                    ),
                    _DrawerTile(
                      icon: Icons.account_circle_outlined,
                      label: 'Profil Akun',
                      active: _currentIndex == profileIdx,
                      onTap: () {
                        Navigator.pop(ctx);
                        _navigateTo(profileIdx);
                      },
                    ),
                    _DrawerTile(
                      icon: Icons.badge_outlined,
                      label: 'Galeri Relawan DSRP',
                      onTap: () async {
                        Navigator.pop(ctx);
                        final web = await AppConfig.getWebBaseUrl();
                        await launchUrl(Uri.parse('$web/relawan'), mode: LaunchMode.externalApplication);
                      },
                    ),
                    _DrawerTile(
                      icon: Icons.public_rounded,
                      label: 'Lihat Web Utama',
                      onTap: () async {
                        Navigator.pop(ctx);
                        final web = await AppConfig.getWebBaseUrl();
                        await launchUrl(Uri.parse(web), mode: LaunchMode.externalApplication);
                      },
                    ),
                    _DrawerTile(
                      icon: Icons.system_update_alt_rounded,
                      label: 'Pembaruan Aplikasi',
                      onTap: () {
                        Navigator.pop(ctx);
                        showAppUpdaterDialog(context);
                      },
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 8),
              FilledButton.icon(
                style: FilledButton.styleFrom(
                  backgroundColor: DsrpColors.orange,
                  padding: const EdgeInsets.symmetric(vertical: 12),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
                onPressed: () {
                  Navigator.pop(ctx);
                  _handleLogout();
                },
                icon: const Icon(Icons.logout_rounded, size: 18),
                label: const Text('Keluar', style: TextStyle(fontWeight: FontWeight.w800)),
              ),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final showPembina = widget.user.isPembina || widget.user.role.toLowerCase() == 'admin';

    // Symmetrical 7-tab order: [0:Beranda, 1:Riwayat, 2:Ranking] + [3:INPUT DATA] + [4:Kelompok/Zakat, 5:Zakat/Panduan, 6:Profil]
    final pages = <Widget>[
      HomeTab(
        key: ValueKey('home-$_refreshNonce'),
        user: widget.user,
        onQuickInput: () => setState(() {
          _editingDonation = null;
          _currentIndex = 3;
        }),
        onViewHistory: () => _navigateTo(1),
        onViewRanking: () => _navigateTo(2),
        onViewProfile: () => _navigateTo(6),
        onViewPembina: showPembina ? () => _navigateTo(4) : null,
        onLogout: _handleLogout,
        onUserStatsLoaded: (stats) => setState(() => _userStats = stats),
      ),
      HistoryTab(
        key: ValueKey('history-$_refreshNonce'),
        isAdmin: widget.user.role.toLowerCase() == 'admin',
        onChanged: _triggerRefresh,
        onEdit: (donation) => setState(() {
          _editingDonation = donation;
          _currentIndex = 3;
        }),
      ),
      LeaderboardTab(key: ValueKey('rank-$_refreshNonce'), currentUserId: widget.user.id),
      DonateTab(
        key: ValueKey('donate-${_editingDonation?.id ?? 0}-$_refreshNonce'),
        existing: _editingDonation,
        onCancelEdit: _editingDonation != null
            ? () => setState(() {
                  _editingDonation = null;
                  _currentIndex = 1;
                })
            : null,
        onSaved: () {
          _triggerRefresh();
          _navigateTo(1);
        },
      ),
      if (showPembina)
        PembinaTab(
          key: ValueKey('pembina-$_refreshNonce'),
          isAdmin: widget.user.role.toLowerCase() == 'admin',
        )
      else
        ZakatScreen(
          embedded: true,
          onPayDonation: () => setState(() {
            _editingDonation = null;
            _currentIndex = 3;
          }),
        ),
      if (showPembina)
        ZakatScreen(
          embedded: true,
          onPayDonation: () => setState(() {
            _editingDonation = null;
            _currentIndex = 3;
          }),
        )
      else
        const FaqScreen(embedded: true),
      ProfileTab(
        user: widget.user,
        userStats: _userStats,
        onUserUpdated: (u) {
          widget.onUserUpdated(u);
          _triggerRefresh();
        },
        onQuickInput: () => setState(() {
          _editingDonation = null;
          _currentIndex = 3;
        }),
        onLoggedOut: widget.onLoggedOut,
      ),
    ];

    final leftItems = <_SymNavItem>[
      const _SymNavItem(index: 0, icon: Icons.home_rounded, label: 'Beranda'),
      const _SymNavItem(index: 1, icon: Icons.receipt_long, label: 'Riwayat'),
      const _SymNavItem(index: 2, icon: Icons.leaderboard, label: 'Ranking'),
    ];

    final rightItems = <_SymNavItem>[
      if (showPembina) ...[
        const _SymNavItem(index: 4, icon: Icons.groups, label: 'Kelompok'),
        const _SymNavItem(index: 5, icon: Icons.calculate_rounded, label: 'Zakat'),
      ] else ...[
        const _SymNavItem(index: 4, icon: Icons.calculate_rounded, label: 'Zakat'),
        const _SymNavItem(index: 5, icon: Icons.help_outline_rounded, label: 'Panduan'),
      ],
      const _SymNavItem(index: 6, icon: Icons.person_outline, label: 'Profil'),
    ];

    void handleNavSelect(int idx) {
      if (idx != 3 && _editingDonation != null) {
        setState(() {
          _editingDonation = null;
          _currentIndex = idx;
        });
      } else {
        _navigateTo(idx);
      }
    }

    return Scaffold(
      backgroundColor: DsrpColors.bg,
      appBar: PreferredSize(
        preferredSize: const Size.fromHeight(62),
        child: Container(
          decoration: const BoxDecoration(
            color: Colors.white,
            border: Border(bottom: BorderSide(color: Color(0xFFE2E8F0))),
          ),
          child: SafeArea(
            bottom: false,
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Image.asset('assets/images/dsrp_logo.png', height: 38, fit: BoxFit.contain),
                  InkWell(
                    onTap: () => _openPortalMenuDrawer(showPembina),
                    borderRadius: BorderRadius.circular(10),
                    child: Container(
                      width: 40,
                      height: 40,
                      decoration: BoxDecoration(
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(color: const Color(0xFF5EB81D), width: 1.8),
                      ),
                      child: const Icon(Icons.menu_rounded, color: Color(0xFF5EB81D), size: 22),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
      body: IndexedStack(
        index: _currentIndex.clamp(0, pages.length - 1),
        children: pages,
      ),
      bottomNavigationBar: _DsrpSymmetricalBottomBar(
        currentIndex: _currentIndex,
        leftItems: leftItems,
        rightItems: rightItems,
        onSelect: handleNavSelect,
        onCenterTap: () => setState(() {
          _editingDonation = null;
          _currentIndex = 3;
        }),
      ),
    );
  }
}

class _SymNavItem {
  final int index;
  final IconData icon;
  final String label;

  const _SymNavItem({
    required this.index,
    required this.icon,
    required this.label,
  });
}

class _DsrpSymmetricalBottomBar extends StatelessWidget {
  final int currentIndex;
  final List<_SymNavItem> leftItems;
  final List<_SymNavItem> rightItems;
  final ValueChanged<int> onSelect;
  final VoidCallback onCenterTap;

  const _DsrpSymmetricalBottomBar({
    required this.currentIndex,
    required this.leftItems,
    required this.rightItems,
    required this.onSelect,
    required this.onCenterTap,
  });

  @override
  Widget build(BuildContext context) {
    final centerActive = currentIndex == 3;

    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        border: const Border(top: BorderSide(color: Color(0xFFE2EBE0))),
        boxShadow: [
          BoxShadow(
            color: DsrpColors.forest.withValues(alpha: 0.08),
            blurRadius: 18,
            offset: const Offset(0, -4),
          ),
        ],
      ),
      child: SafeArea(
        top: false,
        child: SizedBox(
          height: 64,
          child: Stack(
            clipBehavior: Clip.none,
            alignment: Alignment.center,
            children: [
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 4),
                child: Row(
                  children: [
                    ...leftItems.map(
                      (item) => Expanded(
                        child: _SymNavSlot(
                          item: item,
                          active: currentIndex == item.index,
                          onTap: () => onSelect(item.index),
                        ),
                      ),
                    ),
                    SizedBox(
                      width: 68,
                      child: InkWell(
                        onTap: onCenterTap,
                        borderRadius: BorderRadius.circular(14),
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.end,
                          children: [
                            Padding(
                              padding: const EdgeInsets.only(bottom: 6),
                              child: FittedBox(
                                fit: BoxFit.scaleDown,
                                child: Text(
                                  'Input Data',
                                  style: TextStyle(
                                    fontSize: 10,
                                    fontWeight: FontWeight.w800,
                                    color: centerActive ? DsrpColors.orange : DsrpColors.forest,
                                  ),
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                    ...rightItems.map(
                      (item) => Expanded(
                        child: _SymNavSlot(
                          item: item,
                          active: currentIndex == item.index,
                          onTap: () => onSelect(item.index),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              Positioned(
                top: -20,
                child: GestureDetector(
                  onTap: onCenterTap,
                  child: Container(
                    width: 60,
                    height: 60,
                    padding: const EdgeInsets.all(4.5),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      shape: BoxShape.circle,
                      boxShadow: [
                        BoxShadow(
                          color: (centerActive ? DsrpColors.orange : DsrpColors.forest).withValues(alpha: 0.28),
                          blurRadius: 14,
                          offset: const Offset(0, 4),
                        ),
                      ],
                    ),
                    child: DecoratedBox(
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        gradient: LinearGradient(
                          colors: centerActive
                              ? const [Color(0xFFE65100), DsrpColors.orange]
                              : const [DsrpColors.forest, DsrpColors.green],
                          begin: Alignment.topLeft,
                          end: Alignment.bottomRight,
                        ),
                      ),
                      child: const Center(
                        child: Icon(
                          Icons.send_rounded,
                          color: Colors.white,
                          size: 23,
                        ),
                      ),
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _SymNavSlot extends StatelessWidget {
  final _SymNavItem item;
  final bool active;
  final VoidCallback onTap;

  const _SymNavSlot({
    required this.item,
    required this.active,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final fg = active ? DsrpColors.forest : const Color(0xFF7B8794);
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(12),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 2, vertical: 4),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            AnimatedContainer(
              duration: const Duration(milliseconds: 180),
              width: active ? 16 : 0,
              height: 2.5,
              margin: const EdgeInsets.only(bottom: 3),
              decoration: BoxDecoration(
                color: active ? DsrpColors.orange : Colors.transparent,
                borderRadius: BorderRadius.circular(4),
              ),
            ),
            Icon(
              item.icon,
              size: 20.5,
              color: active ? DsrpColors.green : fg,
            ),
            const SizedBox(height: 2),
            FittedBox(
              fit: BoxFit.scaleDown,
              child: Text(
                item.label,
                maxLines: 1,
                style: TextStyle(
                  fontSize: 9.8,
                  fontWeight: active ? FontWeight.w800 : FontWeight.w600,
                  color: fg,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _DrawerTile extends StatelessWidget {
  final IconData icon;
  final String label;
  final bool active;
  final VoidCallback onTap;

  const _DrawerTile({
    required this.icon,
    required this.label,
    this.active = false,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return ListTile(
      dense: true,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      tileColor: active ? DsrpColors.bgLight : null,
      leading: Icon(icon, size: 20, color: active ? DsrpColors.forest : const Color(0xFF64748B)),
      title: Text(
        label,
        style: TextStyle(
          fontSize: 13.5,
          fontWeight: active ? FontWeight.w800 : FontWeight.w600,
          color: active ? DsrpColors.forest : const Color(0xFF334155),
        ),
      ),
      onTap: onTap,
    );
  }
}
