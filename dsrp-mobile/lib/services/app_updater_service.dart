import 'dart:async';
import 'dart:io';
import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:path_provider/path_provider.dart';
import 'package:share_plus/share_plus.dart';
import 'package:shorebird_code_push/shorebird_code_push.dart';
import 'package:url_launcher/url_launcher.dart';
import '../models/dsrp_models.dart';
import 'api_service.dart';

enum PatchPhase {
  idle,
  checking,
  downloading,
  restartRequired,
  upToDate,
  nativeApkAvailable,
  error,
}

class AppUpdateState {
  final PatchPhase phase;
  final bool shorebirdAvailable;
  final int? currentPatchNumber;
  final double progress;
  final String message;
  final String? latestNativeVersion;
  final String? apkDownloadUrl;
  final String? releaseNotes;
  final String? savedApkPath;
  final bool dismissed;

  const AppUpdateState({
    this.phase = PatchPhase.idle,
    this.shorebirdAvailable = false,
    this.currentPatchNumber,
    this.progress = 0.0,
    this.message = '',
    this.latestNativeVersion,
    this.apkDownloadUrl,
    this.releaseNotes,
    this.savedApkPath,
    this.dismissed = false,
  });

  AppUpdateState copyWith({
    PatchPhase? phase,
    bool? shorebirdAvailable,
    int? currentPatchNumber,
    bool clearPatchNumber = false,
    double? progress,
    String? message,
    String? latestNativeVersion,
    String? apkDownloadUrl,
    String? releaseNotes,
    String? savedApkPath,
    bool clearSavedApkPath = false,
    bool? dismissed,
  }) {
    return AppUpdateState(
      phase: phase ?? this.phase,
      shorebirdAvailable: shorebirdAvailable ?? this.shorebirdAvailable,
      currentPatchNumber: clearPatchNumber ? null : (currentPatchNumber ?? this.currentPatchNumber),
      progress: progress ?? this.progress,
      message: message ?? this.message,
      latestNativeVersion: latestNativeVersion ?? this.latestNativeVersion,
      apkDownloadUrl: apkDownloadUrl ?? this.apkDownloadUrl,
      releaseNotes: releaseNotes ?? this.releaseNotes,
      savedApkPath: clearSavedApkPath ? null : (savedApkPath ?? this.savedApkPath),
      dismissed: dismissed ?? this.dismissed,
    );
  }
}

class AppUpdaterService {
  AppUpdaterService._();
  static final AppUpdaterService instance = AppUpdaterService._();

  static const String appVersion = '2.0.3';
  static const int buildNumber = 5;

  final ShorebirdUpdater _updater = ShorebirdUpdater();
  final ValueNotifier<AppUpdateState> state = ValueNotifier<AppUpdateState>(const AppUpdateState());

  bool _initialized = false;
  bool _checking = false;

  Future<void> initialize() async {
    if (_initialized) return;
    _initialized = true;

    bool available = false;
    Patch? current;
    if (!kIsWeb) {
      try {
        available = _updater.isAvailable;
        if (available) {
          current = await _updater.readCurrentPatch();
        }
      } catch (_) {
        available = false;
      }
    }

    state.value = state.value.copyWith(
      shorebirdAvailable: available,
      currentPatchNumber: current?.number,
    );

    if (available) {
      unawaited(checkForUpdates(interactive: false));
    }
  }

  void dismissBanner() {
    state.value = state.value.copyWith(dismissed: true);
  }

  Future<void> checkForUpdates({bool interactive = false}) async {
    if (_checking) return;
    _checking = true;

    if (interactive) {
      state.value = state.value.copyWith(
        phase: PatchPhase.checking,
        progress: 0.15,
        message: 'Memeriksa pembaruan dari server...',
        dismissed: false,
      );
    }

    try {
      final isOtaReady = !kIsWeb && state.value.shorebirdAvailable;
      if (isOtaReady) {
        final status = await _updater.checkForUpdate();
        switch (status) {
          case UpdateStatus.outdated:
            await _downloadPatch();
            return;
          case UpdateStatus.restartRequired:
            final current = await _safeReadPatch();
            state.value = state.value.copyWith(
              phase: PatchPhase.restartRequired,
              currentPatchNumber: current?.number,
              progress: 1.0,
              message: 'Pembaruan aplikasi siap digunakan. Tutup lalu buka ulang aplikasi.',
              dismissed: false,
            );
            return;
          case UpdateStatus.upToDate:
            await _checkServerMetaFallback(interactive: interactive, otaWasChecked: true);
            return;
          case UpdateStatus.unavailable:
            await _checkServerMetaFallback(interactive: interactive, otaWasChecked: false);
            return;
        }
      } else {
        await _checkServerMetaFallback(interactive: interactive, otaWasChecked: false);
      }
    } catch (e) {
      if (interactive) {
        state.value = state.value.copyWith(
          phase: PatchPhase.error,
          progress: 0.0,
          message: 'Gagal memeriksa pembaruan: $e',
        );
      } else if (state.value.phase == PatchPhase.downloading || state.value.phase == PatchPhase.checking) {
        state.value = state.value.copyWith(
          phase: PatchPhase.idle,
          progress: 0.0,
        );
      }
    } finally {
      _checking = false;
    }
  }

  Future<void> downloadAndSaveApk() async {
    final url = state.value.apkDownloadUrl;
    if (url == null || url.isEmpty) return;

    if (kIsWeb) {
      await launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication);
      return;
    }

    if (_checking) return;
    _checking = true;

    final ver = (state.value.latestNativeVersion ?? 'terbaru').replaceAll(RegExp(r'[^0-9A-Za-z._-]'), '');
    state.value = state.value.copyWith(
      phase: PatchPhase.downloading,
      progress: 0.03,
      clearSavedApkPath: true,
      message: 'Menyiapkan unduhan paket APK v$ver...',
      dismissed: false,
    );

    try {
      final baseDir = (await getExternalStorageDirectory()) ?? await getTemporaryDirectory();
      final partPath = '${baseDir.path}/dsrp-relawan-v$ver.apk.part';
      final finalPath = '${baseDir.path}/dsrp-relawan-v$ver.apk';

      final partFile = File(partPath);
      if (await partFile.exists()) {
        await partFile.delete();
      }

      final dio = Dio(
        BaseOptions(
          connectTimeout: const Duration(seconds: 25),
          receiveTimeout: const Duration(minutes: 6),
          followRedirects: true,
          maxRedirects: 6,
        ),
      );

      await dio.download(
        url,
        partPath,
        onReceiveProgress: (received, total) {
          final recMb = (received / (1024 * 1024)).toStringAsFixed(1);
          if (total > 0) {
            final totMb = (total / (1024 * 1024)).toStringAsFixed(1);
            final ratio = (received / total).clamp(0.03, 0.98);
            final pct = (ratio * 100).round();
            state.value = state.value.copyWith(
              progress: ratio,
              message: 'Mengunduh APK: $recMb MB / $totMb MB ($pct%)...',
            );
          } else {
            state.value = state.value.copyWith(
              progress: 0.5,
              message: 'Mengunduh APK: $recMb MB...',
            );
          }
        },
      );

      if (!await partFile.exists()) {
        throw Exception('File unduhan tidak ditemukan di penyimpanan.');
      }
      final sizeBytes = await partFile.length();
      if (sizeBytes < 1000000) {
        await partFile.delete();
        throw Exception('Unduhan belum lengkap (${(sizeBytes / 1024).toStringAsFixed(0)} KB). Silakan coba lagi atau gunakan tombol Buka di Browser.');
      }

      final finalFile = File(finalPath);
      if (await finalFile.exists()) {
        await finalFile.delete();
      }
      await partFile.rename(finalPath);

      final sizeMb = (sizeBytes / (1024 * 1024)).toStringAsFixed(1);
      state.value = state.value.copyWith(
        phase: PatchPhase.nativeApkAvailable,
        progress: 1.0,
        savedApkPath: finalPath,
        message: 'APK v$ver ($sizeMb MB) berhasil tersimpan! Pilih Simpan ke Perangkat atau buka Penginstal Paket.',
      );

      await shareSavedApk();
    } catch (e) {
      state.value = state.value.copyWith(
        phase: PatchPhase.nativeApkAvailable,
        progress: 0.0,
        message: 'Unduhan langsung terhenti ($e). Silakan ketuk tombol Buka di Browser di bawah.',
      );
    } finally {
      _checking = false;
    }
  }

  Future<void> shareSavedApk() async {
    final path = state.value.savedApkPath;
    if (path == null || path.isEmpty || kIsWeb) return;
    final file = File(path);
    if (!await file.exists()) return;
    await SharePlus.instance.share(
      ShareParams(
        files: [XFile(file.path, mimeType: 'application/vnd.android.package-archive')],
        text: 'Paket Aplikasi DSRP Relawan v${state.value.latestNativeVersion ?? ''}',
      ),
    );
  }

  Future<void> _downloadPatch() async {
    state.value = state.value.copyWith(
      phase: PatchPhase.downloading,
      progress: 0.2,
      message: 'Mengunduh pembaruan terbaru di dalam aplikasi...',
      dismissed: false,
    );

    final timer = Timer.periodic(const Duration(milliseconds: 280), (_) {
      final cur = state.value.progress;
      if (cur < 0.88) {
        state.value = state.value.copyWith(progress: (cur + 0.07).clamp(0.0, 0.88));
      }
    });

    try {
      await _updater.update();
      final next = await _safeReadNextOrCurrentPatch();
      state.value = state.value.copyWith(
        phase: PatchPhase.restartRequired,
        currentPatchNumber: next?.number ?? state.value.currentPatchNumber,
        progress: 1.0,
        message: 'Pembaruan selesai diunduh! Tutup dan buka ulang aplikasi untuk mulai menggunakan fitur baru.',
        dismissed: false,
      );
    } finally {
      timer.cancel();
    }
  }

  Future<void> _checkServerMetaFallback({
    required bool interactive,
    required bool otaWasChecked,
  }) async {
    AppMetaInfo? meta;
    Object? metaErr;
    try {
      meta = await ApiService.instance.getAppMeta();
    } catch (e) {
      meta = null;
      metaErr = e;
    }

    if (meta != null && compareVersions(meta.latestVersion, appVersion) > 0) {
      state.value = state.value.copyWith(
        phase: PatchPhase.nativeApkAvailable,
        progress: 1.0,
        latestNativeVersion: meta.latestVersion,
        apkDownloadUrl: meta.apkDownloadUrl,
        releaseNotes: meta.releaseNotes,
        message: 'Tersedia versi aplikasi terbaru v${meta.latestVersion} (${meta.releaseNotes}).',
        dismissed: false,
      );
      return;
    }

    if (meta == null && !otaWasChecked) {
      if (interactive) {
        state.value = state.value.copyWith(
          phase: PatchPhase.error,
          progress: 0.0,
          message: metaErr?.toString() ?? 'Tidak dapat memeriksa pembaruan. Periksa koneksi internet Anda.',
        );
      } else if (state.value.phase == PatchPhase.checking) {
        state.value = state.value.copyWith(phase: PatchPhase.idle, progress: 0.0);
      }
      return;
    }

    if (interactive) {
      final patchText = state.value.currentPatchNumber != null
          ? ' (Pembaruan #${state.value.currentPatchNumber})'
          : '';
      state.value = state.value.copyWith(
        phase: PatchPhase.upToDate,
        progress: 1.0,
        message: otaWasChecked
            ? 'Aplikasi sudah memakai versi terbaru v$appVersion$patchText.'
            : 'Aplikasi sudah memakai versi terbaru v$appVersion.',
      );
    } else if (state.value.phase == PatchPhase.checking) {
      state.value = state.value.copyWith(phase: PatchPhase.idle, progress: 0.0);
    }
  }

  Future<Patch?> _safeReadPatch() async {
    try {
      return await _updater.readCurrentPatch();
    } catch (_) {
      return null;
    }
  }

  Future<Patch?> _safeReadNextOrCurrentPatch() async {
    try {
      return await _updater.readNextPatch() ?? await _updater.readCurrentPatch();
    } catch (_) {
      return _safeReadPatch();
    }
  }

  static int compareVersions(String a, String b) {
    List<int> parse(String v) => v
        .split('+')
        .first
        .split('.')
        .map((s) => int.tryParse(s.replaceAll(RegExp(r'[^0-9]'), '')) ?? 0)
        .toList();

    final pa = parse(a);
    final pb = parse(b);
    final len = pa.length > pb.length ? pa.length : pb.length;
    for (var i = 0; i < len; i++) {
      final va = i < pa.length ? pa[i] : 0;
      final vb = i < pb.length ? pb[i] : 0;
      if (va != vb) return va.compareTo(vb);
    }
    return 0;
  }
}
