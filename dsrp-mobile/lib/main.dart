import 'package:flutter/material.dart';
import 'models/dsrp_models.dart';
import 'screens/login_screen.dart';
import 'screens/main_shell.dart';
import 'services/api_service.dart';
import 'services/app_updater_service.dart';
import 'widgets/mobile_frame.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  AppUpdaterService.instance.initialize();
  runApp(const DsrpApp());
}

class DsrpApp extends StatelessWidget {
  const DsrpApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'DSRP Relawan',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        useMaterial3: true,
        colorScheme: ColorScheme.fromSeed(seedColor: DsrpColors.green),
        scaffoldBackgroundColor: DsrpColors.bg,
      ),
      builder: (context, child) => MobileViewportShell(child: child ?? const SizedBox.shrink()),
      home: const _AuthGate(),
    );
  }
}

class _AuthGate extends StatefulWidget {
  const _AuthGate();

  @override
  State<_AuthGate> createState() => _AuthGateState();
}

class _AuthGateState extends State<_AuthGate> {
  UserModel? _user;
  bool _checking = true;

  @override
  void initState() {
    super.initState();
    ApiService.instance.onUnauthorized = () {
      if (mounted) {
        setState(() => _user = null);
      }
    };
    _restoreSession();
  }

  @override
  void dispose() {
    ApiService.instance.onUnauthorized = null;
    super.dispose();
  }

  Future<void> _restoreSession() async {
    try {
      if (await ApiService.instance.hasToken()) {
        final me = await ApiService.instance.me();
        if (mounted) setState(() => _user = me);
      }
    } on ApiException catch (e) {
      if (e.isUnauthorized) {
        await ApiService.instance.clearLocalSession();
      } else {
        final cached = await ApiService.instance.getCachedUser();
        if (mounted && cached != null) {
          setState(() => _user = cached);
        }
      }
    } catch (_) {
      final cached = await ApiService.instance.getCachedUser();
      if (mounted && cached != null) {
        setState(() => _user = cached);
      }
    } finally {
      if (mounted) setState(() => _checking = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_checking) {
      return const Scaffold(
        body: Center(child: CircularProgressIndicator()),
      );
    }

    if (_user == null) {
      return LoginScreen(
        onLoggedIn: (u) => setState(() => _user = u),
      );
    }

    return MainShell(
      user: _user!,
      onUserUpdated: (u) => setState(() => _user = u),
      onLoggedOut: () => setState(() => _user = null),
    );
  }
}
