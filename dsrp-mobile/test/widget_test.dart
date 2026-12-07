import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:dsrp_mobile/main.dart';

void main() {
  testWidgets('DSRP app displays login screen when unauthenticated', (WidgetTester tester) async {
    SharedPreferences.setMockInitialValues({});
    await tester.pumpWidget(const DsrpApp());
    await tester.pumpAndSettle();

    expect(find.text('LOGIN RELAWAN'), findsOneWidget);
    expect(find.text('MASUK SEKARANG'), findsOneWidget);
  });
}
