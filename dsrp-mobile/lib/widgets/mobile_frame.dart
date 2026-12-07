import 'package:flutter/material.dart';

class DsrpColors {
  static const green = Color(0xFF009640);
  static const greenDark = Color(0xFF007230);
  static const orange = Color(0xFFF7941D);
  static const bg = Color(0xFFF4F7F5);
}

/// Constrains wide desktop browsers into a crisp mobile viewport so the Web PWA
/// maintains an identical 1:1 mobile app look across Android and iOS Safari.
class MobileViewportShell extends StatelessWidget {
  final Widget child;
  const MobileViewportShell({super.key, required this.child});

  @override
  Widget build(BuildContext context) {
    return Container(
      color: const Color(0xFFE2E8F0),
      alignment: Alignment.topCenter,
      child: ConstrainedBox(
        constraints: const BoxConstraints(maxWidth: 480),
        child: Container(
          color: DsrpColors.bg,
          child: child,
        ),
      ),
    );
  }
}
