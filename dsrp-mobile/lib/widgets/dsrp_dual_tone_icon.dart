import 'package:flutter/material.dart';
import 'mobile_frame.dart';

/// Dual-tone green + orange rounded icon tile matching the DSRP Main Website
/// and Portal Relawan quick menu styling.
class DsrpDualToneIcon extends StatelessWidget {
  final IconData primaryIcon;
  final IconData accentIcon;
  final bool swapColors;

  const DsrpDualToneIcon({
    super.key,
    required this.primaryIcon,
    required this.accentIcon,
    this.swapColors = false,
  });

  @override
  Widget build(BuildContext context) {
    final mainColor = swapColors ? DsrpColors.orange : DsrpColors.forest;
    final badgeColor = swapColors ? DsrpColors.forest : DsrpColors.orange;

    return Container(
      width: 48,
      height: 48,
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [
            Color(0xFFFFFDF7),
            Color(0xFFF4FBE9),
            Color(0xFFE8F5E9),
          ],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(15),
        border: Border.all(color: DsrpColors.leafBright, width: 1.6),
        boxShadow: [
          BoxShadow(
            color: DsrpColors.forest.withValues(alpha: 0.08),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Stack(
        alignment: Alignment.center,
        clipBehavior: Clip.none,
        children: [
          Icon(primaryIcon, color: mainColor, size: 23),
          Positioned(
            right: 4,
            bottom: 4,
            child: Container(
              width: 17,
              height: 17,
              decoration: BoxDecoration(
                color: badgeColor,
                shape: BoxShape.circle,
                border: Border.all(color: Colors.white, width: 1.5),
              ),
              child: Icon(accentIcon, color: Colors.white, size: 9.5),
            ),
          ),
        ],
      ),
    );
  }
}
