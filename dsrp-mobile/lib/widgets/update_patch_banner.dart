import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:url_launcher/url_launcher.dart';
import '../services/app_updater_service.dart';
import 'mobile_frame.dart';

/// Compact game-style in-app patch banner shown automatically whenever
/// Shorebird downloads an OTA patch or detects an update.
class AppUpdateFloatingBanner extends StatelessWidget {
  const AppUpdateFloatingBanner({super.key});

  @override
  Widget build(BuildContext context) {
    return ValueListenableBuilder<AppUpdateState>(
      valueListenable: AppUpdaterService.instance.state,
      builder: (context, s, _) {
        if (s.dismissed) return const SizedBox.shrink();
        final show = s.phase == PatchPhase.downloading ||
            s.phase == PatchPhase.restartRequired ||
            s.phase == PatchPhase.nativeApkAvailable;
        if (!show) return const SizedBox.shrink();

        final isDownloading = s.phase == PatchPhase.downloading;
        final isRestart = s.phase == PatchPhase.restartRequired;
        final bgGradient = isRestart
            ? const LinearGradient(colors: [DsrpColors.forest, DsrpColors.green])
            : isDownloading
                ? const LinearGradient(colors: [Color(0xFF0E4B16), DsrpColors.primaryDark])
                : const LinearGradient(colors: [Color(0xFFE65100), DsrpColors.orange]);

        return Container(
          margin: const EdgeInsets.fromLTRB(16, 12, 16, 0),
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            gradient: bgGradient,
            borderRadius: BorderRadius.circular(18),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.12),
                blurRadius: 12,
                offset: const Offset(0, 4),
              ),
            ],
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Container(
                    width: 34,
                    height: 34,
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.18),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Icon(
                      isRestart
                          ? Icons.restart_alt_rounded
                          : isDownloading
                              ? Icons.downloading_rounded
                              : Icons.system_update_rounded,
                      color: Colors.white,
                      size: 20,
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          isRestart
                              ? 'Pembaruan Siap Digunakan'
                              : isDownloading
                                  ? 'Mengunduh Pembaruan Fitur...'
                                  : 'Versi Baru v${s.latestNativeVersion ?? ''} Tersedia',
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 13,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          s.message,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(color: Colors.white70, fontSize: 11.5),
                        ),
                      ],
                    ),
                  ),
                  if (!isDownloading)
                    IconButton(
                      onPressed: AppUpdaterService.instance.dismissBanner,
                      icon: const Icon(Icons.close, color: Colors.white70, size: 18),
                      visualDensity: VisualDensity.compact,
                      tooltip: 'Tutup sementara',
                    ),
                ],
              ),
              if (isDownloading) ...[
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: ClipRRect(
                        borderRadius: BorderRadius.circular(8),
                        child: LinearProgressIndicator(
                          value: s.progress.clamp(0.05, 1.0),
                          minHeight: 7,
                          backgroundColor: Colors.white24,
                          valueColor: const AlwaysStoppedAnimation<Color>(DsrpColors.leafBright),
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Text(
                      '${(s.progress * 100).round()}%',
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 11.5,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                  ],
                ),
              ] else ...[
                const SizedBox(height: 10),
                Align(
                  alignment: Alignment.centerRight,
                  child: FilledButton.tonal(
                    style: FilledButton.styleFrom(
                      backgroundColor: Colors.white,
                      foregroundColor: DsrpColors.forest,
                      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
                      minimumSize: const Size(0, 32),
                    ),
                    onPressed: () => showAppUpdaterDialog(context),
                    child: Text(
                      isRestart ? 'Cara Aktifkan' : 'Lihat Pembaruan',
                      style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800),
                    ),
                  ),
                ),
              ],
            ],
          ),
        );
      },
    );
  }
}

Future<void> showAppUpdaterDialog(BuildContext context) async {
  return showDialog<void>(
    context: context,
    builder: (ctx) => const _AppUpdaterDialog(),
  );
}

class _AppUpdaterDialog extends StatelessWidget {
  const _AppUpdaterDialog();

  @override
  Widget build(BuildContext context) {
    return ValueListenableBuilder<AppUpdateState>(
      valueListenable: AppUpdaterService.instance.state,
      builder: (context, s, _) {
        final busy = s.phase == PatchPhase.checking || s.phase == PatchPhase.downloading;
        final patchLabel = s.currentPatchNumber != null ? 'Pembaruan #${s.currentPatchNumber}' : 'Versi Utama';
        final engineLabel = kIsWeb
            ? 'Versi Web (Otomatis)'
            : s.shorebirdAvailable
                ? 'Pembaruan Otomatis Aktif'
                : 'Mode Standar';

        return AlertDialog(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(22)),
          titlePadding: const EdgeInsets.fromLTRB(20, 20, 20, 8),
          contentPadding: const EdgeInsets.fromLTRB(20, 8, 20, 12),
          title: Row(
            children: [
              Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(
                  color: DsrpColors.bgLight,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: DsrpColors.leafBright, width: 1.5),
                ),
                child: const Icon(Icons.system_update_alt_rounded, color: DsrpColors.forest, size: 22),
              ),
              const SizedBox(width: 12),
              const Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Pembaruan Aplikasi',
                      style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: DsrpColors.forest),
                    ),
                    Text(
                      'Unduh fitur baru langsung di aplikasi',
                      style: TextStyle(fontSize: 11.5, color: Colors.black54, fontWeight: FontWeight.w500),
                    ),
                  ],
                ),
              ),
            ],
          ),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: const Color(0xFFF8FAF8),
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: const Color(0xFFE1ECE0)),
                ),
                child: Column(
                  children: [
                    _MetaRow('Versi Terpasang', 'v${AppUpdaterService.appVersion}'),
                    const Divider(height: 14),
                    _MetaRow('Status Pembaruan', patchLabel),
                    const Divider(height: 14),
                    _MetaRow('Layanan Pembaruan', engineLabel),
                  ],
                ),
              ),
              if (busy) ...[
                const SizedBox(height: 14),
                ClipRRect(
                  borderRadius: BorderRadius.circular(8),
                  child: LinearProgressIndicator(
                    value: s.progress > 0 ? s.progress : null,
                    minHeight: 8,
                    backgroundColor: const Color(0xFFE7F2E4),
                    valueColor: const AlwaysStoppedAnimation<Color>(DsrpColors.green),
                  ),
                ),
              ],
              if (s.message.isNotEmpty) ...[
                const SizedBox(height: 12),
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: s.phase == PatchPhase.error
                        ? Colors.red.shade50
                        : s.phase == PatchPhase.restartRequired
                            ? DsrpColors.bgLight
                            : const Color(0xFFFFF8ED),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Text(
                    s.message,
                    style: TextStyle(
                      fontSize: 12.5,
                      color: s.phase == PatchPhase.error ? Colors.red.shade800 : const Color(0xFF334155),
                      height: 1.4,
                    ),
                  ),
                ),
              ],
              if (s.phase == PatchPhase.nativeApkAvailable && (s.apkDownloadUrl ?? '').isNotEmpty) ...[
                const SizedBox(height: 12),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton.icon(
                        style: OutlinedButton.styleFrom(
                          foregroundColor: DsrpColors.forest,
                          side: const BorderSide(color: Color(0xFFCDE6BE)),
                          padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 10),
                        ),
                        onPressed: () => launchUrl(
                          Uri.parse(s.apkDownloadUrl!),
                          mode: LaunchMode.externalApplication,
                        ),
                        icon: const Icon(Icons.public_rounded, size: 16),
                        label: const Text('Buka di Browser', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700)),
                      ),
                    ),
                    const SizedBox(width: 8),
                    OutlinedButton.icon(
                      style: OutlinedButton.styleFrom(
                        foregroundColor: DsrpColors.orange,
                        side: const BorderSide(color: Color(0xFFFFCC80)),
                        padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 10),
                      ),
                      onPressed: () async {
                        await Clipboard.setData(ClipboardData(text: s.apkDownloadUrl!));
                        if (context.mounted) {
                          ScaffoldMessenger.of(context).showSnackBar(
                            const SnackBar(content: Text('Tautan unduhan APK disalin ke papan klip.')),
                          );
                        }
                      },
                      icon: const Icon(Icons.link_rounded, size: 16),
                      label: const Text('Salin Link', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700)),
                    ),
                  ],
                ),
              ],
            ],
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: const Text('Tutup'),
            ),
            if (s.phase == PatchPhase.nativeApkAvailable && (s.apkDownloadUrl ?? '').isNotEmpty)
              FilledButton.icon(
                style: FilledButton.styleFrom(backgroundColor: DsrpColors.orange),
                onPressed: busy
                    ? null
                    : () => (s.savedApkPath != null && s.savedApkPath!.isNotEmpty)
                        ? AppUpdaterService.instance.shareSavedApk()
                        : AppUpdaterService.instance.downloadAndSaveApk(),
                icon: const Icon(Icons.download_rounded, size: 17),
                label: Text(
                  (s.savedApkPath != null && s.savedApkPath!.isNotEmpty)
                      ? 'Simpan / Instal APK'
                      : 'Unduh & Simpan APK',
                ),
              )
            else
              FilledButton.icon(
                style: FilledButton.styleFrom(backgroundColor: DsrpColors.forest),
                onPressed: busy
                    ? null
                    : () => AppUpdaterService.instance.checkForUpdates(interactive: true),
                icon: busy
                    ? const SizedBox(
                        width: 14,
                        height: 14,
                        child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                      )
                    : const Icon(Icons.sync_rounded, size: 17),
                label: Text(busy ? 'Memeriksa...' : 'Cek Pembaruan'),
              ),
          ],
        );
      },
    );
  }
}

class _MetaRow extends StatelessWidget {
  final String label;
  final String value;
  const _MetaRow(this.label, this.value);

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(label, style: const TextStyle(fontSize: 12, color: Colors.black54, fontWeight: FontWeight.w600)),
        Flexible(
          child: Text(
            value,
            textAlign: TextAlign.right,
            style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: DsrpColors.forest),
          ),
        ),
      ],
    );
  }
}
