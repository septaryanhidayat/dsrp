import 'package:dsrp_mobile/config/app_config.dart';
import 'package:dsrp_mobile/main.dart';
import 'package:dsrp_mobile/models/dsrp_models.dart';
import 'package:dsrp_mobile/services/app_updater_service.dart';
import 'package:dsrp_mobile/widgets/formatted_ai_text.dart';
import 'package:dsrp_mobile/widgets/mobile_frame.dart';
import 'package:dsrp_mobile/widgets/update_patch_banner.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  test('AppConfig.normalizeApiUrl handles bare domain, scheme, and trailing paths', () {
    expect(AppConfig.normalizeApiUrl('dsrp.or.id'), 'https://dsrp.or.id/api');
    expect(AppConfig.normalizeApiUrl('https://dsrp.or.id/'), 'https://dsrp.or.id/api');
    expect(AppConfig.normalizeApiUrl('https://dsrp.or.id/api/'), 'https://dsrp.or.id/api');
    expect(AppConfig.normalizeApiUrl('https://dsrp.or.id/api/health'), 'https://dsrp.or.id/api');
    expect(AppConfig.normalizeApiUrl('192.168.1.10:8000'), 'http://192.168.1.10:8000/api');
  });

  test('DonationModel.fromJson safely handles short dates and is_locked flag', () {
    final model = DonationModel.fromJson({
      'id': 9,
      'invoice_number': 'DSRP-TEST-1',
      'donation_date': '2026',
      'payment_channel_name': 'BSI',
      'total_amount': 100000,
      'donor_name': 'Hamba Allah',
      'verification_status': 'verified',
      'is_locked': true,
      'items': [],
    });
    expect(model.donationDate, '2026');
    expect(model.isLocked, isTrue);
  });

  testWidgets('FormattedAiText strips raw markdown hashes and asterisks', (WidgetTester tester) async {
    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(
          body: FormattedAiText(
            text: '## **Ringkasan**\n**Capaian:** Meningkat\n* Fokus pejuang nafkah',
          ),
        ),
      ),
    );
    expect(find.text('Ringkasan'), findsOneWidget);
    expect(find.textContaining('##'), findsNothing);
    expect(find.textContaining('**'), findsNothing);
  });

  testWidgets('DSRP app displays login screen with Email or Volunteer ID support', (WidgetTester tester) async {
    SharedPreferences.setMockInitialValues({});
    await tester.pumpWidget(const DsrpApp());
    await tester.pumpAndSettle();

    expect(find.text('LOGIN RELAWAN'), findsOneWidget);
    expect(find.text('Email atau ID Relawan'), findsOneWidget);
    expect(find.text('Cek ID Relawan'), findsOneWidget);
    expect(find.text('MASUK SEKARANG'), findsOneWidget);
    expect(find.text('Atur Server'), findsOneWidget);
  });

  test('AppUpdaterService.compareVersions compares semantic versions accurately', () {
    expect(AppUpdaterService.compareVersions('2.0.3', '2.0.2'), greaterThan(0));
    expect(AppUpdaterService.compareVersions('2.1.0', '2.0.9'), greaterThan(0));
    expect(AppUpdaterService.compareVersions('2.0.2', '2.0.2'), equals(0));
    expect(AppUpdaterService.compareVersions('2.0.1', '2.0.2'), lessThan(0));
  });

  testWidgets('AppUpdateFloatingBanner displays patch download progress and restart state', (WidgetTester tester) async {
    AppUpdaterService.instance.state.value = const AppUpdateState(
      phase: PatchPhase.downloading,
      progress: 0.65,
      message: 'Mengunduh pembaruan fitur terbaru...',
    );

    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(body: AppUpdateFloatingBanner()),
      ),
    );
    expect(find.text('Mengunduh Pembaruan Fitur...'), findsOneWidget);
    expect(find.text('65%'), findsOneWidget);

    AppUpdaterService.instance.state.value = const AppUpdateState(
      phase: PatchPhase.restartRequired,
      currentPatchNumber: 3,
      progress: 1.0,
      message: 'Buka ulang aplikasi.',
    );
    await tester.pump();
    expect(find.text('Pembaruan Siap Digunakan'), findsOneWidget);

    AppUpdaterService.instance.state.value = const AppUpdateState();
  });

  testWidgets('DsrpPortalHeader hides volunteer group name and shows Volunteer ID', (WidgetTester tester) async {
    final user = UserModel(
      id: 7,
      name: 'Septa Ryan Hidayat',
      volunteerCode: 'DS22-04',
      email: 'ryan@dsrp.or.id',
      role: 'relawan',
      isPembina: false,
      personalTarget: 2500000,
      halaqahName: 'PRATAMA - IKHWAN 2',
    );

    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: DsrpPortalHeader(
            user: user,
            userStats: const {'total_collected': 1500000, 'percentage': 60, 'rank': 1},
            onHomeTap: () {},
            onLogoutTap: () {},
          ),
        ),
      ),
    );

    expect(find.text('Septa Ryan Hidayat'), findsOneWidget);
    expect(find.text('ID DS22-04'), findsOneWidget);
    expect(find.textContaining('PRATAMA'), findsNothing);
  });

  testWidgets('DsrpAiLoadingCard displays live countdown timer while processing AI', (WidgetTester tester) async {
    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(
          body: DsrpAiLoadingCard(
            title: 'Membaca Foto Bukti Transfer...',
            estimatedSeconds: 15,
          ),
        ),
      ),
    );

    expect(find.text('Membaca Foto Bukti Transfer...'), findsOneWidget);
    expect(find.text('Hitung mundur 15 dtk'), findsOneWidget);

    await tester.pump(const Duration(seconds: 1));
    expect(find.text('Hitung mundur 14 dtk'), findsOneWidget);
  });
}
