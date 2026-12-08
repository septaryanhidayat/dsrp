import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

class AppConfig {
  static const String _prefApiUrl = 'dsrp_api_base_url';
  static const String _envApiUrl = String.fromEnvironment('API_BASE_URL');

  static String get defaultApiBaseUrl {
    if (_envApiUrl.isNotEmpty) return _envApiUrl;
    if (kReleaseMode) return 'https://dsrp.or.id/api';
    if (kIsWeb) return 'http://localhost:8000/api';
    return 'http://10.0.2.2:8000/api';
  }

  static Future<String> getApiBaseUrl() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(_prefApiUrl) ?? defaultApiBaseUrl;
  }

  static Future<void> setApiBaseUrl(String url) async {
    final clean = url.trim().replaceAll(RegExp(r'/+$'), '');
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_prefApiUrl, clean);
  }
}
