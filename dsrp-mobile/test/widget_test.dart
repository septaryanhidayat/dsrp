import 'package:dsrp_mobile/config/app_config.dart';
import 'package:dsrp_mobile/main.dart';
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

  testWidgets('DSRP app displays login screen when unauthenticated', (WidgetTester tester) async {
    SharedPreferences.setMockInitialValues({});
    await tester.pumpWidget(const DsrpApp());
    await tester.pumpAndSettle();

    expect(find.text('LOGIN RELAWAN'), findsOneWidget);
    expect(find.text('MASUK SEKARANG'), findsOneWidget);
    expect(find.text('Server API'), findsOneWidget);
  });
}
