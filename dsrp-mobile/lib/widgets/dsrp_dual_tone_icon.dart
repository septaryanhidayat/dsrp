import 'package:flutter/material.dart';
import 'mobile_frame.dart';

/// Jenis ikon menu cepat Portal Relawan DSRP dengan ilustrasi tebal hijau + oranye.
enum DsrpMenuIconKind {
  inputDonasi,
  riwayat,
  peringkat,
  kelompok,
  profil,
  zakat,
  relawan,
  info,
  faq,
}

/// Ikon vektor tebal dua-warna (hijau & oranye seimbang) senada ikon web utama DSRP.
class DsrpMenuIcon extends StatelessWidget {
  final DsrpMenuIconKind kind;
  final double boxSize;

  const DsrpMenuIcon({
    super.key,
    required this.kind,
    this.boxSize = 54,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      width: boxSize,
      height: boxSize,
      padding: const EdgeInsets.all(7),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(15),
        border: Border.all(color: DsrpColors.leafBright, width: 2.0),
        boxShadow: [
          BoxShadow(
            color: DsrpColors.forest.withValues(alpha: 0.08),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: CustomPaint(
        painter: _DsrpBoldMenuPainter(kind),
      ),
    );
  }
}

class _DsrpBoldMenuPainter extends CustomPainter {
  final DsrpMenuIconKind kind;
  const _DsrpBoldMenuPainter(this.kind);

  static const Color _greenDeep = Color(0xFF1A5D1A);
  static const Color _greenBold = Color(0xFF2E7D32);
  static const Color _greenLeaf = Color(0xFF66C21A);
  static const Color _greenMint = Color(0xFFA5D67A);
  static const Color _orange = Color(0xFFFF8A00);
  static const Color _orangeWarm = Color(0xFFFFB74D);

  @override
  void paint(Canvas canvas, Size size) {
    final s = size.width / 40.0;
    canvas.save();
    canvas.scale(s, s);

    switch (kind) {
      case DsrpMenuIconKind.inputDonasi:
        canvas.drawRRect(
          RRect.fromRectAndRadius(const Rect.fromLTWH(4, 6, 23, 27), const Radius.circular(5)),
          Paint()..color = _greenBold,
        );
        canvas.drawRRect(
          RRect.fromRectAndRadius(const Rect.fromLTWH(8, 11, 15, 3.2), const Radius.circular(1.6)),
          Paint()..color = Colors.white,
        );
        canvas.drawRRect(
          RRect.fromRectAndRadius(const Rect.fromLTWH(8, 17, 10, 3.2), const Radius.circular(1.6)),
          Paint()..color = _greenMint,
        );
        canvas.drawRRect(
          RRect.fromRectAndRadius(const Rect.fromLTWH(8, 23, 8, 3.2), const Radius.circular(1.6)),
          Paint()..color = _greenMint,
        );
        canvas.drawCircle(const Offset(28, 26), 9.5, Paint()..color = Colors.white);
        canvas.drawCircle(const Offset(28, 26), 8.2, Paint()..color = _orange);
        final check = Path()
          ..moveTo(24.0, 26.2)
          ..lineTo(26.6, 28.8)
          ..lineTo(31.8, 23.4);
        canvas.drawPath(
          check,
          Paint()
            ..color = Colors.white
            ..style = PaintingStyle.stroke
            ..strokeWidth = 2.8
            ..strokeCap = StrokeCap.round
            ..strokeJoin = StrokeJoin.round,
        );
        break;

      case DsrpMenuIconKind.riwayat:
        canvas.drawCircle(const Offset(21, 20), 13.5, Paint()..color = _greenBold);
        canvas.drawCircle(const Offset(21, 20), 9.2, Paint()..color = Colors.white);
        canvas.drawPath(
          Path()
            ..moveTo(21, 13.2)
            ..lineTo(21, 20.3)
            ..lineTo(26.2, 23.3),
          Paint()
            ..color = _greenDeep
            ..style = PaintingStyle.stroke
            ..strokeWidth = 3.0
            ..strokeCap = StrokeCap.round
            ..strokeJoin = StrokeJoin.round,
        );
        canvas.drawArc(
          const Rect.fromLTWH(6, 8, 14, 22),
          2.2,
          1.7,
          false,
          Paint()
            ..color = _orange
            ..style = PaintingStyle.stroke
            ..strokeWidth = 3.6
            ..strokeCap = StrokeCap.round,
        );
        final arrowHead = Path()
          ..moveTo(5.0, 10.5)
          ..lineTo(10.8, 9.5)
          ..lineTo(11.8, 15.1)
          ..close();
        canvas.drawPath(arrowHead, Paint()..color = _orange);
        canvas.drawCircle(const Offset(29, 29), 7.2, Paint()..color = Colors.white);
        canvas.drawCircle(const Offset(29, 29), 6.0, Paint()..color = _orange);
        canvas.drawRRect(
          RRect.fromRectAndRadius(const Rect.fromLTWH(26.3, 27.8, 5.4, 2.4), const Radius.circular(1.2)),
          Paint()..color = Colors.white,
        );
        break;

      case DsrpMenuIconKind.peringkat:
        canvas.drawRRect(
          RRect.fromRectAndRadius(const Rect.fromLTWH(6, 9, 6.5, 11), const Radius.circular(3)),
          Paint()..color = _greenDeep,
        );
        canvas.drawRRect(
          RRect.fromRectAndRadius(const Rect.fromLTWH(27.5, 9, 6.5, 11), const Radius.circular(3)),
          Paint()..color = _greenDeep,
        );
        final cup = Path()
          ..moveTo(11, 6)
          ..lineTo(29, 6)
          ..lineTo(29, 16)
          ..arcToPoint(const Offset(11, 16), radius: const Radius.circular(9), clockwise: true)
          ..close();
        canvas.drawPath(cup, Paint()..color = _orange);
        canvas.drawRect(const Rect.fromLTWH(17, 24, 6, 8.5), Paint()..color = _greenBold);
        canvas.drawRRect(
          RRect.fromRectAndRadius(const Rect.fromLTWH(11, 32, 18, 4.2), const Radius.circular(2)),
          Paint()..color = _greenDeep,
        );
        final star = Path()
          ..moveTo(20, 9.5)
          ..lineTo(21.6, 12.7)
          ..lineTo(25.1, 13.2)
          ..lineTo(22.6, 15.6)
          ..lineTo(23.2, 19.1)
          ..lineTo(20.0, 17.4)
          ..lineTo(16.8, 19.1)
          ..lineTo(17.4, 15.6)
          ..lineTo(14.9, 13.2)
          ..lineTo(18.4, 12.7)
          ..close();
        canvas.drawPath(star, Paint()..color = Colors.white);
        break;

      case DsrpMenuIconKind.kelompok:
        // Left & right members (green)
        canvas.drawCircle(const Offset(10.5, 14), 4.4, Paint()..color = _greenLeaf);
        canvas.drawPath(
          Path()
            ..moveTo(3, 31)
            ..quadraticBezierTo(3, 22, 10.5, 22)
            ..quadraticBezierTo(18, 22, 18, 31)
            ..close(),
          Paint()..color = _greenDeep,
        );
        canvas.drawCircle(const Offset(29.5, 14), 4.4, Paint()..color = _greenLeaf);
        canvas.drawPath(
          Path()
            ..moveTo(22, 31)
            ..quadraticBezierTo(22, 22, 29.5, 22)
            ..quadraticBezierTo(37, 22, 37, 31)
            ..close(),
          Paint()..color = _greenDeep,
        );
        // Center leader (bold orange with white halo)
        canvas.drawCircle(const Offset(20, 12), 6.2, Paint()..color = Colors.white);
        canvas.drawCircle(const Offset(20, 12), 5.0, Paint()..color = _orange);
        canvas.drawPath(
          Path()
            ..moveTo(10, 34)
            ..quadraticBezierTo(10, 23, 20, 23)
            ..quadraticBezierTo(30, 23, 30, 34)
            ..close(),
          Paint()..color = Colors.white,
        );
        canvas.drawPath(
          Path()
            ..moveTo(11.3, 33.5)
            ..quadraticBezierTo(11.3, 24.3, 20, 24.3)
            ..quadraticBezierTo(28.7, 24.3, 28.7, 33.5)
            ..close(),
          Paint()..color = _orange,
        );
        break;

      case DsrpMenuIconKind.profil:
        canvas.drawRRect(
          RRect.fromRectAndRadius(const Rect.fromLTWH(3, 7, 34, 26), const Radius.circular(5)),
          Paint()..color = _greenBold,
        );
        canvas.drawCircle(const Offset(13.5, 16.5), 4.2, Paint()..color = _orange);
        canvas.drawPath(
          Path()
            ..moveTo(7.5, 28)
            ..quadraticBezierTo(7.5, 22.2, 13.5, 22.2)
            ..quadraticBezierTo(19.5, 22.2, 19.5, 28)
            ..close(),
          Paint()..color = _orange,
        );
        canvas.drawRRect(
          RRect.fromRectAndRadius(const Rect.fromLTWH(22, 14, 11, 3.2), const Radius.circular(1.6)),
          Paint()..color = Colors.white,
        );
        canvas.drawRRect(
          RRect.fromRectAndRadius(const Rect.fromLTWH(22, 20, 9, 3), const Radius.circular(1.5)),
          Paint()..color = _greenMint,
        );
        canvas.drawRRect(
          RRect.fromRectAndRadius(const Rect.fromLTWH(22, 25.5, 7, 3), const Radius.circular(1.5)),
          Paint()..color = _orangeWarm,
        );
        break;

      case DsrpMenuIconKind.zakat:
        canvas.drawRRect(
          RRect.fromRectAndRadius(const Rect.fromLTWH(7, 4, 26, 32), const Radius.circular(5)),
          Paint()..color = _greenDeep,
        );
        canvas.drawRRect(
          RRect.fromRectAndRadius(const Rect.fromLTWH(11, 8, 18, 7), const Radius.circular(2)),
          Paint()..color = _orange,
        );
        canvas.drawRRect(
          RRect.fromRectAndRadius(const Rect.fromLTWH(11, 18, 4.8, 4.5), const Radius.circular(1.2)),
          Paint()..color = _greenLeaf,
        );
        canvas.drawRRect(
          RRect.fromRectAndRadius(const Rect.fromLTWH(17.6, 18, 4.8, 4.5), const Radius.circular(1.2)),
          Paint()..color = _greenLeaf,
        );
        canvas.drawRRect(
          RRect.fromRectAndRadius(const Rect.fromLTWH(24.2, 18, 4.8, 4.5), const Radius.circular(1.2)),
          Paint()..color = _orangeWarm,
        );
        canvas.drawRRect(
          RRect.fromRectAndRadius(const Rect.fromLTWH(11, 24.5, 4.8, 4.5), const Radius.circular(1.2)),
          Paint()..color = Colors.white,
        );
        canvas.drawRRect(
          RRect.fromRectAndRadius(const Rect.fromLTWH(17.6, 24.5, 4.8, 4.5), const Radius.circular(1.2)),
          Paint()..color = Colors.white,
        );
        canvas.drawRRect(
          RRect.fromRectAndRadius(const Rect.fromLTWH(24.2, 24.5, 4.8, 8), const Radius.circular(1.2)),
          Paint()..color = _orange,
        );
        break;

      case DsrpMenuIconKind.relawan:
        final ribbon = Path()
          ..moveTo(12, 24)
          ..lineTo(10, 36)
          ..lineTo(20, 31.5)
          ..lineTo(30, 36)
          ..lineTo(28, 24)
          ..close();
        canvas.drawPath(ribbon, Paint()..color = _orange);
        canvas.drawCircle(const Offset(20, 16), 13.0, Paint()..color = Colors.white);
        canvas.drawCircle(const Offset(20, 16), 11.5, Paint()..color = _greenBold);
        canvas.drawCircle(const Offset(20, 13.5), 3.8, Paint()..color = Colors.white);
        canvas.drawPath(
          Path()
            ..moveTo(13.5, 22.8)
            ..quadraticBezierTo(13.5, 18.0, 20, 18.0)
            ..quadraticBezierTo(26.5, 18.0, 26.5, 22.8)
            ..close(),
          Paint()..color = _orangeWarm,
        );
        break;

      case DsrpMenuIconKind.info:
        canvas.drawCircle(const Offset(20, 20), 15, Paint()..color = _greenBold);
        canvas.drawCircle(const Offset(20, 12.5), 2.8, Paint()..color = _orange);
        canvas.drawRRect(
          RRect.fromRectAndRadius(const Rect.fromLTWH(17.5, 17.5, 5, 12), const Radius.circular(2.5)),
          Paint()..color = Colors.white,
        );
        canvas.drawCircle(const Offset(31, 9), 6.2, Paint()..color = Colors.white);
        canvas.drawCircle(const Offset(31, 9), 4.8, Paint()..color = _orange);
        break;

      case DsrpMenuIconKind.faq:
        final bubble = Path()
          ..addRRect(RRect.fromRectAndRadius(const Rect.fromLTWH(6, 5, 28, 24), const Radius.circular(5)))
          ..moveTo(11, 28)
          ..lineTo(9, 35)
          ..lineTo(17.5, 28.5)
          ..close();
        canvas.drawPath(bubble, Paint()..color = _greenBold);
        final qStroke = Paint()
          ..color = _orange
          ..style = PaintingStyle.stroke
          ..strokeWidth = 3.4
          ..strokeCap = StrokeCap.round;
        final qPath = Path()
          ..moveTo(15.8, 13.6)
          ..quadraticBezierTo(16.2, 9.6, 20.2, 9.8)
          ..quadraticBezierTo(24.2, 10.0, 24.0, 13.5)
          ..quadraticBezierTo(23.8, 16.2, 20.0, 17.4)
          ..lineTo(20.0, 20.2);
        canvas.drawPath(qPath, qStroke);
        canvas.drawCircle(const Offset(20, 24.6), 2.1, Paint()..color = _orangeWarm);
        break;
    }

    canvas.restore();
  }

  @override
  bool shouldRepaint(covariant _DsrpBoldMenuPainter oldDelegate) => oldDelegate.kind != kind;
}

/// Komponen lama dipertahankan agar referensi silang tetap aman.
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
      width: 52,
      height: 52,
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(15),
        border: Border.all(color: DsrpColors.leafBright, width: 2.0),
      ),
      child: Stack(
        alignment: Alignment.center,
        clipBehavior: Clip.none,
        children: [
          Icon(primaryIcon, color: mainColor, size: 26),
          Positioned(
            right: 4,
            bottom: 4,
            child: Container(
              width: 18,
              height: 18,
              decoration: BoxDecoration(
                color: badgeColor,
                shape: BoxShape.circle,
                border: Border.all(color: Colors.white, width: 1.5),
              ),
              child: Icon(accentIcon, color: Colors.white, size: 10),
            ),
          ),
        ],
      ),
    );
  }
}
