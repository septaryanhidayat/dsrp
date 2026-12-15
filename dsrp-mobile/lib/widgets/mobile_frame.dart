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
              DsrpAvatarCircle(
                photoUrl: user.profilePhotoUrl,
                size: 58,
                fallbackLetter: user.name.isNotEmpty ? user.name[0].toUpperCase() : 'D',
                borderWidth: 2.5,
                borderColor: Colors.white.withValues(alpha: 0.9),
                backgroundColor: DsrpColors.forest,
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
                            user.role.toLowerCase() == 'admin'
                                ? 'ADMIN'
                                : (user.isPembina ? 'PEMBINA' : 'RELAWAN'),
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

/// Foto profil bulat full-bleed tanpa jarak putih di tepi bingkai.
class DsrpAvatarCircle extends StatelessWidget {
  final String? photoUrl;
  final double size;
  final String fallbackLetter;
  final double borderWidth;
  final Color borderColor;
  final Color backgroundColor;
  final Color textColor;

  const DsrpAvatarCircle({
    super.key,
    required this.photoUrl,
    required this.size,
    this.fallbackLetter = 'R',
    this.borderWidth = 2.0,
    this.borderColor = DsrpColors.leafBright,
    this.backgroundColor = DsrpColors.bgLight,
    this.textColor = DsrpColors.forest,
  });

  @override
  Widget build(BuildContext context) {
    final innerBg = backgroundColor;
    final letterColor = innerBg == DsrpColors.forest || innerBg == DsrpColors.primaryDark
        ? Colors.white
        : textColor;

    Widget buildFallback() {
      return Container(
        color: innerBg,
        alignment: Alignment.center,
        child: Text(
          fallbackLetter.isNotEmpty ? fallbackLetter : 'D',
          style: TextStyle(
            fontSize: size * 0.36,
            fontWeight: FontWeight.w800,
            color: letterColor,
          ),
        ),
      );
    }

    final url = photoUrl?.trim();
    return Container(
      width: size,
      height: size,
      padding: borderWidth > 0 ? EdgeInsets.all(borderWidth) : EdgeInsets.zero,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: borderWidth > 0 ? borderColor : innerBg,
      ),
      child: ClipOval(
        child: Container(
          color: innerBg,
          child: (url != null && url.isNotEmpty)
              ? SizedBox.expand(
                  child: Image.network(
                    url,
                    fit: BoxFit.cover,
                    alignment: Alignment.topCenter,
                    width: double.infinity,
                    height: double.infinity,
                    errorBuilder: (_, _, _) => buildFallback(),
                  ),
                )
              : buildFallback(),
        ),
      ),
    );
  }
}
