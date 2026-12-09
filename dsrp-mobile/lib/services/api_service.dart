import 'dart:convert';
import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:image_picker/image_picker.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../config/app_config.dart';
import '../models/dsrp_models.dart';

class ApiException implements Exception {
  final String message;
  ApiException(this.message);
  @override
  String toString() => message;
}

class ApiService {
  ApiService._();
  static final ApiService instance = ApiService._();

  static const String _prefToken = 'dsrp_auth_token';
  String? _token;

  Future<Dio> _client() async {
    final baseUrl = await AppConfig.getApiBaseUrl();
    _token ??= (await SharedPreferences.getInstance()).getString(_prefToken);

    final dio = Dio(BaseOptions(
      baseUrl: baseUrl,
      connectTimeout: const Duration(seconds: 20),
      receiveTimeout: const Duration(seconds: 45),
      headers: {
        'Accept': 'application/json',
        if (_token != null && _token!.isNotEmpty) 'Authorization': 'Bearer $_token',
      },
    ));
    return dio;
  }

  Future<bool> hasToken() async {
    final prefs = await SharedPreferences.getInstance();
    _token = prefs.getString(_prefToken);
    return _token != null && _token!.isNotEmpty;
  }

  Future<String> testConnection(String baseUrl) async {
    final clean = AppConfig.normalizeApiUrl(baseUrl);
    try {
      final dio = Dio(BaseOptions(
        baseUrl: clean,
        connectTimeout: const Duration(seconds: 10),
        receiveTimeout: const Duration(seconds: 10),
        validateStatus: (status) => status != null && status < 600,
        headers: {'Accept': 'application/json'},
      ));
      final res = await dio.get('/health');
      if (res.statusCode == 200 && res.data is Map && res.data['ok'] == true) {
        return 'Terhubung ke ${res.data['app'] ?? 'DSRP API'}!';
      }
      final bodyText = res.data?.toString() ?? '';
      if (res.statusCode == 500 && bodyText.contains('Composer detected issues')) {
        throw ApiException(
          'Server HTTP 500 ($clean): Versi PHP web di cPanel belum >= 8.4.1. Atur handler PHP 8.4 di .htaccess / cPanel.',
        );
      }
      if (res.data is String && bodyText.contains('<html')) {
        throw ApiException('Server merespons halaman HTML (HTTP ${res.statusCode}), bukan API JSON Laravel.');
      }
      throw ApiException('Server merespons HTTP ${res.statusCode ?? '-'}: bukan endpoint /api/health DSRP.');
    } catch (e) {
      throw ApiException(_extractError(e));
    }
  }

  String _extractError(Object e) {
    if (e is ApiException) return e.message;
    if (e is DioException) {
      final data = e.response?.data;
      final status = e.response?.statusCode;
      final host = e.requestOptions.uri.host;

      if (data is Map) {
        if (data['errors'] is Map && (data['errors'] as Map).isNotEmpty) {
          final firstField = (data['errors'] as Map).values.first;
          if (firstField is List && firstField.isNotEmpty) {
            return firstField.first.toString();
          }
        }
        if (data['message'] != null) {
          return data['message'].toString();
        }
      }

      if (data is String && data.contains('Composer detected issues')) {
        return 'Server $host HTTP 500: PHP web server belum >= 8.4.1 (cek .htaccess / PHP cPanel).';
      }

      if (status != null) {
        return 'Server $host merespons error HTTP $status. Cek endpoint API Laravel.';
      }

      if (e.type == DioExceptionType.connectionError ||
          e.type == DioExceptionType.connectionTimeout ||
          e.type == DioExceptionType.receiveTimeout) {
        final target = host.isNotEmpty ? ' ($host)' : '';
        return 'Tidak dapat terhubung ke server API Laravel$target. Periksa URL API atau koneksi internet.';
      }
      return e.message ?? 'Terjadi kesalahan jaringan.';
    }
    return e.toString();
  }

  Future<UserModel> login(String email, String password) async {
    try {
      final dio = await _client();
      final res = await dio.post('/login', data: {
        'email': email,
        'password': password,
        'device_name': kIsWeb ? 'dsrp-web-pwa' : 'dsrp-android',
      });
      final token = res.data['token'] as String;
      _token = token;
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString(_prefToken, token);
      return UserModel.fromJson(res.data['user'] as Map<String, dynamic>);
    } catch (e) {
      throw ApiException(_extractError(e));
    }
  }

  Future<UserModel> me() async {
    try {
      final dio = await _client();
      final res = await dio.get('/me');
      return UserModel.fromJson(res.data['user'] as Map<String, dynamic>);
    } catch (e) {
      throw ApiException(_extractError(e));
    }
  }

  Future<void> logout() async {
    try {
      final dio = await _client();
      await dio.post('/logout');
    } catch (_) {
      // Ignore network failure during logout
    } finally {
      _token = null;
      final prefs = await SharedPreferences.getInstance();
      await prefs.remove(_prefToken);
    }
  }

  Future<UserModel> updateProfile({
    required String name,
    required String email,
    String? phone,
    String? password,
  }) async {
    try {
      final dio = await _client();
      final res = await dio.post('/profile', data: {
        'name': name,
        'email': email,
        'phone': phone,
        if (password != null && password.isNotEmpty) ...{
          'password': password,
          'password_confirmation': password,
        },
      });
      return UserModel.fromJson(res.data['user'] as Map<String, dynamic>);
    } catch (e) {
      throw ApiException(_extractError(e));
    }
  }

  Future<UserModel> uploadProfilePhoto(XFile file) async {
    try {
      final dio = await _client();
      final bytes = await file.readAsBytes();
      final form = FormData.fromMap({
        'photo': MultipartFile.fromBytes(bytes, filename: file.name),
      });
      final res = await dio.post('/profile/photo', data: form);
      return UserModel.fromJson(res.data['user'] as Map<String, dynamic>);
    } catch (e) {
      throw ApiException(_extractError(e));
    }
  }

  Future<UserModel> deleteProfilePhoto() async {
    try {
      final dio = await _client();
      final res = await dio.delete('/profile/photo');
      return UserModel.fromJson(res.data['user'] as Map<String, dynamic>);
    } catch (e) {
      throw ApiException(_extractError(e));
    }
  }

  Future<Map<String, dynamic>> getDashboard() async {
    try {
      final dio = await _client();
      final res = await dio.get('/dashboard');
      return Map<String, dynamic>.from(res.data as Map);
    } catch (e) {
      throw ApiException(_extractError(e));
    }
  }

  Future<List<LeaderboardRow>> getLeaderboard() async {
    try {
      final dio = await _client();
      final res = await dio.get('/leaderboard');
      final list = res.data['data'] as List<dynamic>;
      return list.map((e) => LeaderboardRow.fromJson(e as Map<String, dynamic>)).toList();
    } catch (e) {
      throw ApiException(_extractError(e));
    }
  }

  Future<AppMetaInfo> getAppMeta() async {
    try {
      final dio = await _client();
      final res = await dio.get('/app-meta');
      if (res.data is Map) {
        return AppMetaInfo.fromJson(Map<String, dynamic>.from(res.data as Map));
      }
      throw ApiException('Format metadata aplikasi tidak valid.');
    } catch (e) {
      throw ApiException(_extractError(e));
    }
  }

  Future<Map<String, dynamic>> getMasterData() async {
    try {
      final dio = await _client();
      final res = await dio.get('/master-data');
      final raw = res.data as Map<String, dynamic>;
      return {
        'packages': (raw['packages'] as List<dynamic>)
            .map((e) => DonationPackage.fromJson(e as Map<String, dynamic>))
            .toList(),
        'channels': (raw['payment_channels'] as List<dynamic>)
            .map((e) => PaymentChannel.fromJson(e as Map<String, dynamic>))
            .toList(),
        'sumber_options': List<String>.from(raw['sumber_donasi_options'] as List<dynamic>),
        'zakat_settings': raw['zakat_settings'] is Map
            ? Map<String, dynamic>.from(raw['zakat_settings'] as Map)
            : <String, dynamic>{},
        'banners': raw['banners'] is List
            ? List<String>.from((raw['banners'] as List).map((e) => e.toString()))
            : <String>[],
        'info_cards': raw['info_cards'] is List
            ? (raw['info_cards'] as List<dynamic>)
                .whereType<Map>()
                .map((e) => InfoCardItem.fromJson(Map<String, dynamic>.from(e)))
                .where((e) => e.title.isNotEmpty)
                .toList()
            : <InfoCardItem>[],
        'faqs': raw['faqs'] is List
            ? (raw['faqs'] as List<dynamic>)
                .whereType<Map>()
                .map((e) => FaqItem.fromJson(Map<String, dynamic>.from(e)))
                .where((e) => e.question.isNotEmpty)
                .toList()
            : <FaqItem>[],
        'app_meta': raw['app_meta'] is Map
            ? AppMetaInfo.fromJson(Map<String, dynamic>.from(raw['app_meta'] as Map))
            : null,
      };
    } catch (e) {
      throw ApiException(_extractError(e));
    }
  }

  Future<List<DonationModel>> getDonations({String? search}) async {
    try {
      final dio = await _client();
      final res = await dio.get('/donations', queryParameters: {
        if (search != null && search.isNotEmpty) 'search': search,
        'per_page': 50,
      });
      final list = res.data['data'] as List<dynamic>;
      return list.map((e) => DonationModel.fromJson(e as Map<String, dynamic>)).toList();
    } catch (e) {
      throw ApiException(_extractError(e));
    }
  }

  Future<DonationModel> submitDonation({
    int? editId,
    required String donationDate,
    required String sumberDonasi,
    required int paymentChannelId,
    required String donorName,
    String? donorPhone,
    String? notes,
    required List<Map<String, dynamic>> items,
    XFile? proofFile,
  }) async {
    try {
      final dio = await _client();
      final map = <String, dynamic>{
        'donation_date': donationDate,
        'sumber_donasi': sumberDonasi,
        'payment_channel_id': paymentChannelId,
        'donor_name': donorName,
        'donor_phone': donorPhone ?? '',
        'notes': notes ?? '',
        'items': jsonEncode(items),
        if (editId != null) '_method': 'PUT',
      };

      if (proofFile != null) {
        final bytes = await proofFile.readAsBytes();
        map['proof_image'] = MultipartFile.fromBytes(bytes, filename: proofFile.name);
      }

      final path = editId != null ? '/donations/$editId' : '/donations';
      final res = await dio.post(path, data: FormData.fromMap(map));
      return DonationModel.fromJson(res.data['data'] as Map<String, dynamic>);
    } catch (e) {
      throw ApiException(_extractError(e));
    }
  }

  Future<void> deleteDonation(int donationId) async {
    try {
      final dio = await _client();
      await dio.delete('/donations/$donationId');
    } catch (e) {
      throw ApiException(_extractError(e));
    }
  }

  Future<String> getInvoiceSignedUrl(int donationId) async {
    try {
      final dio = await _client();
      final res = await dio.get('/donations/$donationId/invoice-link');
      return res.data['url'].toString();
    } catch (e) {
      throw ApiException(_extractError(e));
    }
  }

  Future<Uint8List> downloadInvoicePdfBytes(int donationId) async {
    try {
      final dio = await _client();
      final res = await dio.get<List<int>>(
        '/donations/$donationId/invoice-pdf',
        options: Options(responseType: ResponseType.bytes),
      );
      return Uint8List.fromList(res.data!);
    } catch (e) {
      throw ApiException(_extractError(e));
    }
  }

  Future<Map<String, dynamic>> getPembinaHalaqahs() async {
    try {
      final dio = await _client();
      final res = await dio.get('/pembina/halaqahs');
      final list = (res.data['data'] as List<dynamic>)
          .map((e) => HalaqahGroup.fromJson(e as Map<String, dynamic>))
          .toList();
      return {
        'groups': list,
        'report_pdf_link': res.data['report_pdf_link']?.toString(),
      };
    } catch (e) {
      throw ApiException(_extractError(e));
    }
  }

  Future<bool> isAiEnabled() async {
    try {
      final dio = await _client();
      final res = await dio.get('/ai/status');
      return res.data['enabled'] == true;
    } catch (_) {
      return false;
    }
  }

  Future<Map<String, dynamic>> analyzeProofWithAi(XFile proofFile, {int? expectedAmount}) async {
    try {
      final dio = await _client();
      final bytes = await proofFile.readAsBytes();
      final form = FormData.fromMap({
        'proof_image': MultipartFile.fromBytes(bytes, filename: proofFile.name),
        'expected_amount': ?expectedAmount,
      });
      final res = await dio.post('/ai/analyze-proof', data: form);
      return Map<String, dynamic>.from(res.data['data'] as Map);
    } catch (e) {
      throw ApiException(_extractError(e));
    }
  }

  Future<Map<String, dynamic>> getVolunteerCoaching({bool refresh = false}) async {
    try {
      final dio = await _client();
      final res = await dio.get('/ai/volunteer-coaching', queryParameters: {
        if (refresh) 'refresh': 1,
      });
      return Map<String, dynamic>.from(res.data as Map);
    } catch (e) {
      throw ApiException(_extractError(e));
    }
  }

  Future<Map<String, dynamic>> getHalaqahInsight({int? halaqahId, bool refresh = false}) async {
    try {
      final dio = await _client();
      final res = await dio.post('/ai/halaqah-insight', data: {
        'halaqah_id': ?halaqahId,
        'refresh': refresh,
      });
      return Map<String, dynamic>.from(res.data as Map);
    } catch (e) {
      throw ApiException(_extractError(e));
    }
  }
}
