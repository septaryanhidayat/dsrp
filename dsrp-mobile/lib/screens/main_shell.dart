import 'package:flutter/material.dart';
import '../models/dsrp_models.dart';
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

  void _navigateTo(int idx) {
    setState(() => _currentIndex = idx);
  }

  void _triggerRefresh() {
    setState(() => _refreshNonce++);
  }

  @override
  Widget build(BuildContext context) {
    final showPembina = widget.user.isPembina || widget.user.role == 'admin';

    final pages = <Widget>[
      HomeTab(
        key: ValueKey('home-$_refreshNonce'),
        user: widget.user,
        onQuickInput: () => _navigateTo(1),
        onViewHistory: () => _navigateTo(2),
        onViewRanking: () => _navigateTo(3),
      ),
      DonateTab(
        onSaved: () {
          _triggerRefresh();
          _navigateTo(2);
        },
      ),
      HistoryTab(key: ValueKey('history-$_refreshNonce')),
      LeaderboardTab(key: ValueKey('rank-$_refreshNonce'), currentUserId: widget.user.id),
      if (showPembina) PembinaTab(key: ValueKey('pembina-$_refreshNonce')),
      ProfileTab(
        user: widget.user,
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
        onTap: _navigateTo,
        type: BottomNavigationBarType.fixed,
        selectedItemColor: DsrpColors.green,
        unselectedItemColor: Colors.grey.shade500,
        selectedFontSize: 11,
        unselectedFontSize: 11,
        items: navItems,
      ),
    );
  }
}
