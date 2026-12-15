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

  void _openPortalMenuDrawer(bool showPembina, int? pembinaIdx, int profileIdx) {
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
                      label: 'Input Donasi',
                      active: _currentIndex == 1,
                      onTap: () {
                        Navigator.pop(ctx);
                        _navigateTo(1);
                      },
                    ),
                    _DrawerTile(
                      icon: Icons.history_rounded,
                      label: 'Riwayat Laporan',
                      active: _currentIndex == 2,
                      onTap: () {
                        Navigator.pop(ctx);
                        _navigateTo(2);
                      },
                    ),
                    _DrawerTile(
                      icon: Icons.emoji_events_outlined,
                      label: 'Papan Peringkat',
                      active: _currentIndex == 3,
                      onTap: () {
                        Navigator.pop(ctx);
                        _navigateTo(3);
                      },
                    ),
                    if (showPembina && pembinaIdx != null)
                      _DrawerTile(
                        icon: Icons.groups_rounded,
                        label: 'Monitor Kelompok',
                        active: _currentIndex == pembinaIdx,
                        onTap: () {
                          Navigator.pop(ctx);
                          _navigateTo(pembinaIdx);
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
                      icon: Icons.calculate_outlined,
                      label: 'Kalkulator Zakat',
                      onTap: () {
                        Navigator.pop(ctx);
                        Navigator.of(context).push(
                          MaterialPageRoute(
                            builder: (_) => ZakatScreen(
                              onPayDonation: () => setState(() {
                                _editingDonation = null;
                                _currentIndex = 1;
                              }),
                            ),
                          ),
                        );
                      },
                    ),
                    _DrawerTile(
                      icon: Icons.help_outline_rounded,
                      label: 'Panduan FAQ',
                      onTap: () {
                        Navigator.pop(ctx);
                        Navigator.of(context).push(MaterialPageRoute(builder: (_) => const FaqScreen()));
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
    final showPembina = widget.user.isPembina || widget.user.role == 'admin';
    final pembinaIdx = showPembina ? 4 : null;
    final profileIdx = showPembina ? 5 : 4;

    final pages = <Widget>[
      HomeTab(
        key: ValueKey('home-$_refreshNonce'),
        user: widget.user,
        onQuickInput: () => setState(() {
          _editingDonation = null;
          _currentIndex = 1;
        }),
        onViewHistory: () => _navigateTo(2),
        onViewRanking: () => _navigateTo(3),
        onViewProfile: () => _navigateTo(profileIdx),
        onViewPembina: pembinaIdx != null ? () => _navigateTo(pembinaIdx) : null,
        onLogout: _handleLogout,
        onUserStatsLoaded: (stats) => setState(() => _userStats = stats),
      ),
      DonateTab(
        key: ValueKey('donate-${_editingDonation?.id ?? 0}-$_refreshNonce'),
        existing: _editingDonation,
        onCancelEdit: _editingDonation != null
            ? () => setState(() {
                  _editingDonation = null;
                  _currentIndex = 2;
                })
            : null,
        onSaved: () {
          _triggerRefresh();
          _navigateTo(2);
        },
      ),
      HistoryTab(
        key: ValueKey('history-$_refreshNonce'),
        isAdmin: widget.user.role.toLowerCase() == 'admin',
        onChanged: _triggerRefresh,
        onEdit: (donation) => setState(() {
          _editingDonation = donation;
          _currentIndex = 1;
        }),
      ),
      LeaderboardTab(key: ValueKey('rank-$_refreshNonce'), currentUserId: widget.user.id),
      if (showPembina)
        PembinaTab(
          key: ValueKey('pembina-$_refreshNonce'),
          isAdmin: widget.user.role.toLowerCase() == 'admin',
        ),
      ProfileTab(
        user: widget.user,
        userStats: _userStats,
        onUserUpdated: (u) {
          widget.onUserUpdated(u);
          _triggerRefresh();
        },
        onQuickInput: () => setState(() {
          _editingDonation = null;
          _currentIndex = 1;
        }),
        onLoggedOut: widget.onLoggedOut,
      ),
    ];

    final navItems = <BottomNavigationBarItem>[
      const BottomNavigationBarItem(icon: Icon(Icons.home_rounded), label: 'Beranda'),
      const BottomNavigationBarItem(icon: Icon(Icons.add_circle_outline), label: 'Input'),
      const BottomNavigationBarItem(icon: Icon(Icons.receipt_long), label: 'Riwayat'),
      const BottomNavigationBarItem(icon: Icon(Icons.leaderboard), label: 'Ranking'),
      if (showPembina) const BottomNavigationBarItem(icon: Icon(Icons.groups), label: 'Kelompok'),
      const BottomNavigationBarItem(icon: Icon(Icons.person_outline), label: 'Profil'),
    ];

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
                    onTap: () => _openPortalMenuDrawer(showPembina, pembinaIdx, profileIdx),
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
      bottomNavigationBar: BottomNavigationBar(
        currentIndex: _currentIndex.clamp(0, navItems.length - 1),
        onTap: (idx) {
          if (idx != 1 && _editingDonation != null) {
            setState(() {
              _editingDonation = null;
              _currentIndex = idx;
            });
          } else {
            _navigateTo(idx);
          }
        },
        type: BottomNavigationBarType.fixed,
        backgroundColor: Colors.white,
        elevation: 8,
        selectedItemColor: DsrpColors.green,
        unselectedItemColor: const Color(0xFF9E9E9E),
        selectedFontSize: 11,
        unselectedFontSize: 11,
        items: navItems,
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
