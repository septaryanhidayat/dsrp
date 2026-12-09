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
      margin: const EdgeInsets.fromLTRB(16, 12, 16, 0),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xFF0E4B16), DsrpColors.primaryDark, DsrpColors.green],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(22),
        boxShadow: [
          BoxShadow(
            color: DsrpColors.forest.withValues(alpha: 0.22),
            blurRadius: 16,
            offset: const Offset(0, 6),
          ),
        ],
      ),
      child: Column(
        children: [
          Row(
            children: [
              Container(
                width: 56,
                height: 56,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: Colors.white,
                  border: Border.all(color: Colors.white.withValues(alpha: 0.85), width: 2.5),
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
                    Row(
                      children: [
                        const Text(
                          "Assalamu'alaikum,",
                          style: TextStyle(color: Colors.white70, fontSize: 11.5, fontWeight: FontWeight.w600),
                        ),
                        const SizedBox(width: 6),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                          decoration: BoxDecoration(
                            color: DsrpColors.orange,
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: Text(
                            user.isPembina ? 'PEMBINA' : 'RELAWAN',
                            style: const TextStyle(color: Colors.white, fontSize: 9.5, fontWeight: FontWeight.w800, letterSpacing: 0.3),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 2),
                    Text(
                      user.name,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(color: Colors.white, fontSize: 17, fontWeight: FontWeight.w800),
                    ),
                    const SizedBox(height: 6),
                    Wrap(
                      spacing: 6,
                      runSpacing: 4,
                      children: [
                        if (user.volunteerCode != null && user.volunteerCode!.isNotEmpty)
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                            decoration: BoxDecoration(
                              color: Colors.white,
                              borderRadius: BorderRadius.circular(10),
                            ),
                            child: Text(
                              'ID ${user.volunteerCode}',
                              style: const TextStyle(color: DsrpColors.forest, fontSize: 10.5, fontWeight: FontWeight.w800),
                            ),
                          ),
                        if (user.halaqahName != null && user.halaqahName!.isNotEmpty)
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                            decoration: BoxDecoration(
                              color: Colors.white.withValues(alpha: 0.16),
                              borderRadius: BorderRadius.circular(10),
                              border: Border.all(color: Colors.white.withValues(alpha: 0.24)),
                            ),
                            child: Text(
                              user.halaqahName!,
                              style: const TextStyle(color: Colors.white, fontSize: 10.5, fontWeight: FontWeight.w600),
                            ),
                          ),
                      ],
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              _StatCol(label: 'CAPAIAN SAYA', value: DsrpFormat.rupiah(total)),
              const SizedBox(width: 8),
              _StatCol(label: 'TARGET', value: '$pct%'),
              const SizedBox(width: 8),
              _StatCol(label: 'RANKING', value: '#$rank'),
            ],
          ),
        ],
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
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 6),
        decoration: BoxDecoration(
          color: Colors.white.withValues(alpha: 0.14),
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: Colors.white.withValues(alpha: 0.22)),
        ),
        child: Column(
          children: [
            Text(
              label,
              style: const TextStyle(
                color: Colors.white70,
                fontSize: 9.5,
                fontWeight: FontWeight.w700,
                letterSpacing: 0.5,
              ),
            ),
            const SizedBox(height: 3),
            FittedBox(
              fit: BoxFit.scaleDown,
              child: Text(
                value,
                maxLines: 1,
                style: const TextStyle(color: Colors.white, fontSize: 13.5, fontWeight: FontWeight.w800),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
