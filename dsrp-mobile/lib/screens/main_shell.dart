import 'package:flutter/material.dart';
import '../models/dsrp_models.dart';
import '../services/api_service.dart';
import '../widgets/mobile_frame.dart';
import 'donate_tab.dart';
import 'history_tab.dart';
import 'home_tab.dart';
import 'leaderboard_tab.dart';
import 'pembina_tab.dart';
import 'profile_tab.dart';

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
        onEdit: (donation) => setState(() {
          _editingDonation = donation;
          _currentIndex = 1;
        }),
      ),
      LeaderboardTab(key: ValueKey('rank-$_refreshNonce'), currentUserId: widget.user.id),
      if (showPembina) PembinaTab(key: ValueKey('pembina-$_refreshNonce')),
      ProfileTab(
        user: widget.user,
        userStats: _userStats,
        onUserUpdated: widget.onUserUpdated,
        onLoggedOut: widget.onLoggedOut,
      ),
    ];

    final navItems = <BottomNavigationBarItem>[
      const BottomNavigationBarItem(icon: Icon(Icons.home_rounded), label: 'Beranda'),
      const BottomNavigationBarItem(icon: Icon(Icons.add_circle_outline), label: 'Input'),
      const BottomNavigationBarItem(icon: Icon(Icons.receipt_long), label: 'Riwayat'),
      const BottomNavigationBarItem(icon: Icon(Icons.leaderboard), label: 'Ranking'),
      if (showPembina) const BottomNavigationBarItem(icon: Icon(Icons.groups), label: 'Halaqah'),
      const BottomNavigationBarItem(icon: Icon(Icons.person_outline), label: 'Profil'),
    ];

    return Scaffold(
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
