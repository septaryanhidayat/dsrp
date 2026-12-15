import 'dart:convert';
import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:image_picker/image_picker.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../config/app_config.dart';
import '../models/dsrp_models.dart';

class ApiException implements Exception {
  final String message;
  final int? statusCode;

  ApiException(this.message, {this.statusCode});

  bool get isUnauthorized => statusCode == 401 || statusCode == 403;

  @override
  String toString() => message;
}

class ApiService {
  ApiService._();
  static final ApiService instance = ApiService._();

  static const String _prefToken = 'dsrp_auth_token';
  static const String _prefCachedUser = 'dsrp_cached_user_json';
  static const int _maxUploadBytes = 5 * 1024 * 1024;

  String? _token;
  Dio? _dio;
  String? _dioBaseUrl;
  VoidCallback? onUnauthorized;

  Future<Dio> _client() async {
    final baseUrl = await AppConfig.getApiBaseUrl();
    _token ??= (await SharedPreferences.getInstance()).getString(_prefToken);

    if (_dio == null || _dioBaseUrl != baseUrl) {
      _dioBaseUrl = baseUrl;
      _dio = Dio(
        BaseOptions(
          baseUrl: baseUrl,
          connectTimeout: const Duration(seconds: 20),
          receiveTimeout: const Duration(seconds: 45),
          sendTimeout: kIsWeb ? null : const Duration(seconds: 45),
          headers: {'Accept': 'application/json'},
        ),
      );
    }

    if (_token != null && _token!.isNotEmpty) {
      _dio!.options.headers['Authorization'] = 'Bearer $_token';
    } else {
      _dio!.options.headers.remove('Authorization');
    }

    return _dio!;
  }

  Map<String, dynamic> _asMap(dynamic data) {
    if (data is Map<String, dynamic>) return data;
    if (data is Map) return Map<String, dynamic>.from(data);
    throw ApiException('Respons server tidak sesuai format. Silakan coba lagi.');
  }

  DioMediaType _imageMediaType(String filename) {
    final lower = filename.toLowerCase();
    if (lower.endsWith('.png')) return DioMediaType('image', 'png');
    if (lower.endsWith('.webp')) return DioMediaType('image', 'webp');
    return DioMediaType('image', 'jpeg');
  }

  String _safeImageFilename(String rawName) {
    final trimmed = rawName.trim();
    if (trimmed.isEmpty) return 'upload.jpg';
    final lower = trimmed.toLowerCase();
    if (lower.endsWith('.jpg') ||
        lower.endsWith('.jpeg') ||
        lower.endsWith('.png') ||
        lower.endsWith('.webp')) {
      return trimmed;
    }
    return '$trimmed.jpg';
  }

  Future<MultipartFile> _buildValidatedImagePart(XFile file, {int maxBytes = _maxUploadBytes}) async {
    final bytes = await file.readAsBytes();
    if (bytes.isEmpty) {
      throw ApiException('File gambar tidak valid atau kosong.');
    }
    if (bytes.length > maxBytes) {
      final mb = (maxBytes / (1024 * 1024)).toStringAsFixed(0);
      throw ApiException('Ukuran foto melebihi batas maksimal $mb MB. Pilih foto yang lebih kecil.');
    }
    final filename = _safeImageFilename(file.name);
    return MultipartFile.fromBytes(
      bytes,
      filename: filename,
      contentType: _imageMediaType(filename),
    );
  }

  Future<bool> hasToken() async {
    if (_token != null && _token!.isNotEmpty) return true;
    final prefs = await SharedPreferences.getInstance();
    _token = prefs.getString(_prefToken);
    return _token != null && _token!.isNotEmpty;
  }

  Future<UserModel?> getCachedUser() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final raw = prefs.getString(_prefCachedUser);
      if (raw == null || raw.isEmpty) return null;
      final decoded = jsonDecode(raw);
      if (decoded is Map) {
        return UserModel.fromJson(Map<String, dynamic>.from(decoded));
      }
    } catch (_) {}
    return null;
  }

  Future<void> _saveCachedUser(UserModel user, {bool persist = true}) async {
    if (!persist) return;
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString(_prefCachedUser, jsonEncode(user.toJson()));
    } catch (_) {}
  }

  Future<void> clearLocalSession() async {
    _token = null;
    _dio?.options.headers.remove('Authorization');
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_prefToken);
    await prefs.remove(_prefCachedUser);
  }

  Future<String> testConnection(String baseUrl) async {
    final clean = AppConfig.normalizeApiUrl(baseUrl);
    try {
      final dio = Dio(
        BaseOptions(
          baseUrl: clean,
          connectTimeout: const Duration(seconds: 10),
          receiveTimeout: const Duration(seconds: 10),
          validateStatus: (status) => status != null && status < 600,
          headers: {'Accept': 'application/json'},
        ),
      );
      final res = await dio.get('/health');
      if (res.statusCode == 200 && res.data is Map && res.data['ok'] == true) {
        return 'Terhubung ke server resmi DSRP!';
      }
      if (res.statusCode != null && res.statusCode! >= 500) {
        throw ApiException(
          'Server DSRP sedang dalam pemeliharaan sementara (kode ${res.statusCode}). Silakan coba beberapa saat lagi.',
          statusCode: res.statusCode,
        );
      }
      throw ApiException(
        'Alamat server belum tepat atau tidak merespons layanan DSRP (kode ${res.statusCode ?? '-'}).',
        statusCode: res.statusCode,
      );
    } catch (e) {
      throw _toApiException(e, triggerAuthCallback: false);
    }
  }

  ApiException _toApiException(Object e, {bool triggerAuthCallback = true}) {
    if (e is ApiException) return e;
    if (e is DioException) {
      final data = e.response?.data;
      final status = e.response?.statusCode;
      final host = e.requestOptions.uri.host;

      if (triggerAuthCallback && status == 401) {
        clearLocalSession();
        onUnauthorized?.call();
        return ApiException('Sesi masuk Anda telah berakhir. Silakan login kembali.', statusCode: 401);
      }

      if (data is Map) {
        if (data['errors'] is Map && (data['errors'] as Map).isNotEmpty) {
          final firstField = (data['errors'] as Map).values.first;
          if (firstField is List && firstField.isNotEmpty) {
            return ApiException(firstField.first.toString(), statusCode: status);
          }
        }
        if (data['message'] != null) {
          final msg = data['message'].toString();
          if (triggerAuthCallback && status == 403 && msg.toLowerCase().contains('dinonaktifkan')) {
            clearLocalSession();
            onUnauthorized?.call();
          }
          return ApiException(msg, statusCode: status);
        }
      }

      if (status == 429) {
        return ApiException('Terlalu banyak permintaan dalam waktu singkat. Mohon tunggu sebentar lalu coba lagi.', statusCode: 429);
      }

      if (status != null && status >= 500) {
        return ApiException(
          'Layanan server DSRP sedang sibuk atau dalam pemeliharaan (kode $status). Silakan coba sesaat lagi.',
          statusCode: status,
        );
      }

      if (status != null) {
        return ApiException('Permintaan tidak dapat diproses (kode $status). Periksa kembali data atau alamat server.', statusCode: status);
      }

      if (e.type == DioExceptionType.connectionError ||
          e.type == DioExceptionType.connectionTimeout ||
          e.type == DioExceptionType.receiveTimeout ||
          e.type == DioExceptionType.sendTimeout) {
        final target = host.isNotEmpty ? ' ($host)' : '';
        return ApiException('Tidak dapat terhubung ke server$target. Periksa koneksi internet Anda.');
      }
      return ApiException(e.message ?? 'Terjadi gangguan jaringan. Periksa koneksi internet Anda.');
    }
    return ApiException(e.toString());
  }

  Future<UserModel> login(String identifier, String password, {bool rememberMe = true}) async {
    try {
      final dio = await _client();
      final res = await dio.post('/login', data: {
        'email': identifier,
        'password': password,
        'device_name': kIsWeb ? 'dsrp-web-pwa' : 'dsrp-android',
      });
      final map = _asMap(res.data);
      final token = map['token']?.toString() ?? '';
      if (token.isEmpty) {
        throw ApiException('Respons login tidak lengkap.');
      }
      _token = token;
      final user = UserModel.fromJson(_asMap(map['user']));
      final prefs = await SharedPreferences.getInstance();
      if (rememberMe) {
        await prefs.setString(_prefToken, token);
        await _saveCachedUser(user, persist: true);
      } else {
        await prefs.remove(_prefToken);
        await prefs.remove(_prefCachedUser);
      }
      return user;
    } catch (e) {
      throw _toApiException(e, triggerAuthCallback: false);
    }
  }

  Future<UserModel> me() async {
    try {
      final dio = await _client();
      final res = await dio.get('/me');
      final map = _asMap(res.data);
      final user = UserModel.fromJson(_asMap(map['user']));
      final prefs = await SharedPreferences.getInstance();
      if (prefs.containsKey(_prefToken)) {
        await _saveCachedUser(user, persist: true);
      }
      return user;
    } catch (e) {
      throw _toApiException(e, triggerAuthCallback: false);
    }
  }

  Future<void> logout() async {
    try {
      if (_token != null && _token!.isNotEmpty) {
        final dio = await _client();
        await dio.post('/logout');
      }
    } catch (_) {
      // Ignore network failure during logout
    } finally {
      await clearLocalSession();
    }
  }

  Future<UserModel> updateProfile({
    required String name,
    required String email,
    String? phone,
    String? currentPassword,
    String? password,
  }) async {
    try {
      final dio = await _client();
      final res = await dio.post('/profile', data: {
        'name': name,
        'email': email,
        'phone': phone,
        if (password != null && password.isNotEmpty) ...{
          'current_password': currentPassword ?? '',
          'password': password,
          'password_confirmation': password,
        },
      });
      final map = _asMap(res.data);
      final user = UserModel.fromJson(_asMap(map['user']));
      await _saveCachedUser(user);
      return user;
    } catch (e) {
      throw _toApiException(e);
    }
  }

  Future<UserModel> uploadProfilePhoto(XFile file) async {
    try {
      final dio = await _client();
      final part = await _buildValidatedImagePart(file, maxBytes: 3 * 1024 * 1024);
      final form = FormData.fromMap({'photo': part});
      final res = await dio.post('/profile/photo', data: form);
      final map = _asMap(res.data);
      final user = UserModel.fromJson(_asMap(map['user']));
      await _saveCachedUser(user);
      return user;
    } catch (e) {
      throw _toApiException(e);
    }
  }

  Future<UserModel> deleteProfilePhoto() async {
    try {
      final dio = await _client();
      final res = await dio.delete('/profile/photo');
      final map = _asMap(res.data);
      final user = UserModel.fromJson(_asMap(map['user']));
      await _saveCachedUser(user);
      return user;
    } catch (e) {
      throw _toApiException(e);
    }
  }

  Future<Map<String, dynamic>> getDashboard() async {
    try {
      final dio = await _client();
      final res = await dio.get('/dashboard');
      return _asMap(res.data);
    } catch (e) {
      throw _toApiException(e);
    }
  }

  Future<List<LeaderboardRow>> getLeaderboard() async {
    try {
      final dio = await _client();
      final res = await dio.get('/leaderboard');
      final map = _asMap(res.data);
      final list = (map['data'] as List<dynamic>? ?? []);
      return list
          .whereType<Map>()
          .map((e) => LeaderboardRow.fromJson(Map<String, dynamic>.from(e)))
          .toList();
    } catch (e) {
      throw _toApiException(e);
    }
  }

  Future<AppMetaInfo> getAppMeta() async {
    try {
      final dio = await _client();
      final res = await dio.get('/app-meta');
      return AppMetaInfo.fromJson(_asMap(res.data));
    } catch (e) {
      throw _toApiException(e, triggerAuthCallback: false);
    }
  }

  Future<Map<String, dynamic>> getMasterData() async {
    try {
      final dio = await _client();
      final res = await dio.get('/master-data');
      final raw = _asMap(res.data);
      return {
        'packages': (raw['packages'] as List<dynamic>? ?? [])
            .whereType<Map>()
            .map((e) => DonationPackage.fromJson(Map<String, dynamic>.from(e)))
            .toList(),
        'channels': (raw['payment_channels'] as List<dynamic>? ?? [])
            .whereType<Map>()
            .map((e) => PaymentChannel.fromJson(Map<String, dynamic>.from(e)))
            .toList(),
        'sumber_options': raw['sumber_donasi_options'] is List
            ? List<String>.from((raw['sumber_donasi_options'] as List).map((e) => e.toString()))
            : <String>['SDM', 'Wali Siswa', 'Eksternal'],
        'zakat_settings': raw['zakat_settings'] is Map
            ? Map<String, dynamic>.from(raw['zakat_settings'] as Map)
            : <String, dynamic>{},
        'institution': raw['institution'] is Map
            ? Map<String, dynamic>.from(raw['institution'] as Map)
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
      throw _toApiException(e);
    }
  }

  Future<List<DonationModel>> getDonations({String? search, String? status}) async {
    try {
      final dio = await _client();
      final res = await dio.get('/donations', queryParameters: {
        if (search != null && search.isNotEmpty) 'search': search,
        if (status != null && status.isNotEmpty) 'status': status,
        'per_page': 50,
      });
      final map = _asMap(res.data);
      final list = (map['data'] as List<dynamic>? ?? []);
      return list
          .whereType<Map>()
          .map((e) => DonationModel.fromJson(Map<String, dynamic>.from(e)))
          .toList();
    } catch (e) {
      throw _toApiException(e);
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
        map['proof_image'] = await _buildValidatedImagePart(proofFile);
      }

      final path = editId != null ? '/donations/$editId' : '/donations';
      final res = await dio.post(path, data: FormData.fromMap(map));
      final body = _asMap(res.data);
      return DonationModel.fromJson(_asMap(body['data']));
    } catch (e) {
      throw _toApiException(e);
    }
  }

  Future<void> deleteDonation(int donationId) async {
    try {
      final dio = await _client();
      await dio.delete('/donations/$donationId');
    } catch (e) {
      throw _toApiException(e);
    }
  }

  Future<String> getInvoiceSignedUrl(int donationId) async {
    try {
      final dio = await _client();
      final res = await dio.get('/donations/$donationId/invoice-link');
      final map = _asMap(res.data);
      return map['url']?.toString() ?? '';
    } catch (e) {
      throw _toApiException(e);
    }
  }

  Future<Uint8List> downloadInvoicePdfBytes(int donationId) async {
    try {
      final dio = await _client();
      final res = await dio.get<List<int>>(
        '/donations/$donationId/invoice-pdf',
        options: Options(responseType: ResponseType.bytes),
      );
      return Uint8List.fromList(res.data ?? const <int>[]);
    } catch (e) {
      throw _toApiException(e);
    }
  }

  Future<Map<String, dynamic>> getPembinaHalaqahs() async {
    try {
      final dio = await _client();
      final res = await dio.get('/pembina/halaqahs');
      final map = _asMap(res.data);
      final list = (map['data'] as List<dynamic>? ?? [])
          .whereType<Map>()
          .map((e) => HalaqahGroup.fromJson(Map<String, dynamic>.from(e)))
          .toList();
      return {
        'groups': list,
        'report_pdf_link': map['report_pdf_link']?.toString(),
      };
    } catch (e) {
      throw _toApiException(e);
    }
  }

  Future<bool> isAiEnabled() async {
    try {
      final dio = await _client();
      final res = await dio.get('/ai/status');
      final map = _asMap(res.data);
      return map['enabled'] == true;
    } catch (_) {
      return false;
    }
  }

  Future<Map<String, dynamic>> analyzeProofWithAi(XFile proofFile, {int? expectedAmount}) async {
    try {
      final dio = await _client();
      final part = await _buildValidatedImagePart(proofFile);
      final form = FormData.fromMap({
        'proof_image': part,
        'expected_amount': ?expectedAmount,
      });
      final res = await dio.post('/ai/analyze-proof', data: form);
      final map = _asMap(res.data);
      return _asMap(map['data']);
    } catch (e) {
      throw _toApiException(e);
    }
  }

  Future<Map<String, dynamic>> getVolunteerCoaching({bool refresh = false}) async {
    try {
      final dio = await _client();
      final res = await dio.get('/ai/volunteer-coaching', queryParameters: {
        if (refresh) 'refresh': 1,
      });
      return _asMap(res.data);
    } catch (e) {
      throw _toApiException(e);
    }
  }

  Future<Map<String, dynamic>> getHalaqahInsight({int? halaqahId, bool refresh = false}) async {
    try {
      final dio = await _client();
      final res = await dio.post('/ai/halaqah-insight', data: {
        'halaqah_id': ?halaqahId,
        'refresh': refresh,
      });
      return _asMap(res.data);
    } catch (e) {
      throw _toApiException(e);
    }
  }
}
