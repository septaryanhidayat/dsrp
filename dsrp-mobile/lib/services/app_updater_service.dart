import 'dart:async';
import 'package:flutter/foundation.dart';
import 'package:shorebird_code_push/shorebird_code_push.dart';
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
      }
    } finally {
      _checking = false;
    }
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
