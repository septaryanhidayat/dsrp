import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

class AppConfig {
  static const String productionApiBaseUrl = 'https://dsrp.or.id/api';
  static const String _prefApiUrl = 'dsrp_api_base_url';
  static const String _envApiUrl = String.fromEnvironment('API_BASE_URL');

  static String get defaultApiBaseUrl {
    if (_envApiUrl.isNotEmpty) return normalizeApiUrl(_envApiUrl);
    if (kReleaseMode) return productionApiBaseUrl;
    if (kIsWeb) return 'http://localhost:8000/api';
    return 'http://10.0.2.2:8000/api';
  }

  /// Ensures domain/path always resolves to a clean Laravel `/api` endpoint.
  static String normalizeApiUrl(String raw) {
    var clean = raw.trim().replaceAll(RegExp(r'/+$'), '');
    if (clean.isEmpty) return defaultApiBaseUrl;

    if (!clean.startsWith('http://') && !clean.startsWith('https://')) {
      final isLocal = clean.startsWith('localhost') ||
          clean.startsWith('127.0.0.1') ||
          clean.startsWith('10.0.2.2') ||
          clean.startsWith('192.168.') ||
          clean.startsWith('10.');
      clean = '${isLocal ? 'http' : 'https'}://$clean';
    } else if (kReleaseMode && clean.startsWith('http://')) {
      final host = Uri.tryParse(clean)?.host ?? '';
      final isLocal = host == 'localhost' ||
          host == '127.0.0.1' ||
          host == '10.0.2.2' ||
          host.startsWith('192.168.') ||
          host.startsWith('10.');
      if (!isLocal) {
        clean = 'https://${clean.substring('http://'.length)}';
      }
    }

    if (clean.endsWith('/health')) {
      clean = clean.substring(0, clean.length - '/health'.length);
    } else if (clean.endsWith('/login')) {
      clean = clean.substring(0, clean.length - '/login'.length);
    }

    final uri = Uri.tryParse(clean);
    if (uri != null && (uri.path.isEmpty || uri.path == '/')) {
      clean = '$clean/api';
    }
    return clean;
  }

  static Future<String> getApiBaseUrl() async {
    final prefs = await SharedPreferences.getInstance();
    final saved = prefs.getString(_prefApiUrl)?.trim();
    if (saved == null || saved.isEmpty) return defaultApiBaseUrl;

    final normalized = normalizeApiUrl(saved);
    if (kReleaseMode &&
        (normalized.contains('://10.0.2.2') ||
            normalized.contains('://localhost') ||
            normalized.contains('://127.0.0.1'))) {
      return productionApiBaseUrl;
    }
    return normalized;
  }

  static Future<String> setApiBaseUrl(String url) async {
    final normalized = normalizeApiUrl(url);
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_prefApiUrl, normalized);
    return normalized;
  }

  static Future<String> resetApiBaseUrl() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_prefApiUrl);
    return defaultApiBaseUrl;
  }

  static Future<String> getWebBaseUrl() async {
    final api = await getApiBaseUrl();
    if (api.endsWith('/api')) {
      return api.substring(0, api.length - 4);
    }
    return api;
  }
}
