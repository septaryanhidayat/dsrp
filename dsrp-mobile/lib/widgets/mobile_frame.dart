import 'package:flutter/material.dart';
import '../models/dsrp_models.dart';
import '../utils/formatters.dart';

class DsrpColors {
  static const green = Color(0xFF4CAF50);
  static const greenDark = Color(0xFF1A5D1A);
  static const primaryDark = Color(0xFF1A5D1A);
  static const forest = Color(0xFF144D17);
  static const leafBright = Color(0xFF7ED321);
  static const textMain = Color(0xFF1A5D1A);
  static const orange = Color(0xFFFF8A00);
  static const bgLight = Color(0xFFF1F8E9);
  static const bg = Color(0xFFF8FAF8);

  static const gradient = LinearGradient(
    colors: [forest, green],
    begin: Alignment.topLeft,
    end: Alignment.bottomRight,
  );
}

/// Constrains wide desktop browsers into a crisp centered container so the Web PWA
/// maintains an identical 1:1 mobile app look across Android and iOS Safari.
class MobileViewportShell extends StatelessWidget {
  final Widget child;
  const MobileViewportShell({super.key, required this.child});

  @override
  Widget build(BuildContext context) {
    return Container(
      color: DsrpColors.bg,
      alignment: Alignment.topCenter,
      child: ConstrainedBox(
        constraints: const BoxConstraints(maxWidth: 480),
        child: Container(
          decoration: BoxDecoration(
            color: const Color(0xFFF8FAF8),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.06),
                blurRadius: 24,
                offset: const Offset(0, 6),
              ),
            ],
          ),
          child: child,
        ),
      ),
    );
  }
}

/// Rounded green-gradient portal header matching 2. Home User (Mobile).png
/// and 3. Input Donasi (Mobile).png.
class DsrpPortalHeader extends StatelessWidget {
  final UserModel user;
  final Map<String, dynamic> userStats;
  final VoidCallback onHomeTap;
  final VoidCallback? onPembinaTap;
  final VoidCallback onLogoutTap;
  final bool bottomRounded;

  const DsrpPortalHeader({
    super.key,
    required this.user,
    required this.userStats,
    required this.onHomeTap,
    this.onPembinaTap,
    required this.onLogoutTap,
    this.bottomRounded = true,
  });

  @override
  Widget build(BuildContext context) {
    final total = (userStats['total_collected'] as num?) ?? 0;
    final pct = userStats['percentage'] ?? 0;
    final rank = userStats['rank'] ?? '-';

    return Container(
      padding: const EdgeInsets.fromLTRB(16, 14, 16, 28),
      decoration: BoxDecoration(
        gradient: DsrpColors.gradient,
        borderRadius: bottomRounded
            ? const BorderRadius.vertical(bottom: Radius.circular(28))
            : null,
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.10),
            blurRadius: 12,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        children: [
          Row(
            children: [
              Container(
                width: 54,
                height: 54,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: Colors.white,
                  border: Border.all(color: Colors.white.withValues(alpha: 0.7), width: 2.5),
                ),
                clipBehavior: Clip.antiAlias,
                child: user.profilePhotoUrl != null
                    ? Image.network(
                        user.profilePhotoUrl!,
                        fit: BoxFit.cover,
                        errorBuilder: (_, _, _) => Padding(
                          padding: const EdgeInsets.all(6),
                          child: Image.asset('assets/images/dsrp_logo.png', fit: BoxFit.contain),
                        ),
                      )
                    : Padding(
                        padding: const EdgeInsets.all(6),
                        child: Image.asset('assets/images/dsrp_logo.png', fit: BoxFit.contain),
                      ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      "Assalamu'alaikum,",
                      style: TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.w500),
                    ),
                    Text(
                      user.name,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(color: Colors.white, fontSize: 17, fontWeight: FontWeight.w800),
                    ),
                    const SizedBox(height: 4),
                    Wrap(
                      spacing: 6,
                      runSpacing: 4,
                      children: [
                        if (user.volunteerCode != null && user.volunteerCode!.isNotEmpty)
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                            decoration: BoxDecoration(
                              color: Colors.white,
                              borderRadius: BorderRadius.circular(10),
                            ),
                            child: Text(
                              'ID ${user.volunteerCode}',
                              style: const TextStyle(color: DsrpColors.forest, fontSize: 10.5, fontWeight: FontWeight.w800),
                            ),
                          ),
                        if (user.halaqahName != null)
                          Text(
                            user.halaqahName!,
                            style: const TextStyle(color: Colors.white70, fontSize: 11, fontWeight: FontWeight.w600),
                          ),
                      ],
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Wrap(
            spacing: 8,
            runSpacing: 6,
            alignment: WrapAlignment.center,
            children: [
              _HeaderPill(icon: Icons.home_rounded, label: 'Beranda', active: true, onTap: onHomeTap),
              if (onPembinaTap != null)
                _HeaderPill(icon: Icons.groups_rounded, label: 'Kelompok', onTap: onPembinaTap!),
              _HeaderPill(icon: Icons.logout_rounded, label: 'Keluar', isLogout: true, onTap: onLogoutTap),
            ],
          ),
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 8),
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.16),
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: Colors.white.withValues(alpha: 0.25)),
            ),
            child: Row(
              children: [
                _StatCol(label: 'CAPAIAN', value: DsrpFormat.rupiah(total)),
                Container(width: 1, height: 28, color: Colors.white24),
                _StatCol(label: 'TARGET', value: '$pct%'),
                Container(width: 1, height: 28, color: Colors.white24),
                _StatCol(label: 'RANKING', value: '#$rank'),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _HeaderPill extends StatelessWidget {
  final IconData icon;
  final String label;
  final bool active;
  final bool isLogout;
  final VoidCallback onTap;

  const _HeaderPill({
    required this.icon,
    required this.label,
    this.active = false,
    this.isLogout = false,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final bg = isLogout
        ? DsrpColors.orange
        : (active ? Colors.white : Colors.white.withValues(alpha: 0.22));
    final fg = isLogout ? Colors.white : (active ? DsrpColors.primaryDark : Colors.white);
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(20),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
        decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(20)),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(icon, size: 14, color: fg),
            const SizedBox(width: 5),
            Text(label, style: TextStyle(color: fg, fontSize: 12, fontWeight: FontWeight.w700)),
          ],
        ),
      ),
    );
  }
}

class _StatCol extends StatelessWidget {
  final String label;
  final String value;
  const _StatCol({required this.label, required this.value});

  @override
  Widget build(BuildContext context) {
    return Expanded(
      child: Column(
        children: [
          Text(label, style: const TextStyle(color: Colors.white70, fontSize: 10, fontWeight: FontWeight.w600)),
          const SizedBox(height: 2),
          Text(
            value,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(color: Colors.white, fontSize: 12.5, fontWeight: FontWeight.w800),
          ),
        ],
      ),
    );
  }
}
