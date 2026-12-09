import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:url_launcher/url_launcher.dart';
import '../config/app_config.dart';
import '../models/dsrp_models.dart';
import '../services/api_service.dart';
import '../services/app_updater_service.dart';
import '../utils/formatters.dart';
import '../widgets/mobile_frame.dart';
import '../widgets/update_patch_banner.dart';
import 'faq_screen.dart';
import 'zakat_screen.dart';

class ProfileTab extends StatefulWidget {
  final UserModel user;
  final Map<String, dynamic> userStats;
  final ValueChanged<UserModel> onUserUpdated;
  final VoidCallback onLoggedOut;

  const ProfileTab({
    super.key,
    required this.user,
    required this.userStats,
    required this.onUserUpdated,
    required this.onLoggedOut,
  });

  @override
  State<ProfileTab> createState() => _ProfileTabState();
}

class _ProfileTabState extends State<ProfileTab> {
  late final TextEditingController _nameCtrl;
  late final TextEditingController _emailCtrl;
  late final TextEditingController _phoneCtrl;
  final _passCtrl = TextEditingController();
  final _passConfirmCtrl = TextEditingController();
  bool _saving = false;
  bool _obscurePass = true;
  bool _obscureConfirm = true;

  @override
  void initState() {
    super.initState();
    _nameCtrl = TextEditingController(text: widget.user.name);
    _emailCtrl = TextEditingController(text: widget.user.email);
    _phoneCtrl = TextEditingController(text: widget.user.phone ?? '');
  }

  @override
  void didUpdateWidget(covariant ProfileTab oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.user.name != widget.user.name) {
      _nameCtrl.text = widget.user.name;
    }
    if (oldWidget.user.email != widget.user.email) {
      _emailCtrl.text = widget.user.email;
    }
    if ((oldWidget.user.phone ?? '') != (widget.user.phone ?? '')) {
      _phoneCtrl.text = widget.user.phone ?? '';
    }
  }

  @override
  void dispose() {
    _nameCtrl.dispose();
    _emailCtrl.dispose();
    _phoneCtrl.dispose();
    _passCtrl.dispose();
    _passConfirmCtrl.dispose();
    super.dispose();
  }

  Future<void> _saveProfile() async {
    if (_passCtrl.text.isNotEmpty && _passCtrl.text != _passConfirmCtrl.text) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Konfirmasi password tidak cocok.')),
      );
      return;
    }

    setState(() => _saving = true);
    try {
      final updated = await ApiService.instance.updateProfile(
        name: _nameCtrl.text.trim(),
        email: _emailCtrl.text.trim(),
        phone: _phoneCtrl.text.trim(),
        password: _passCtrl.text,
      );
      _passCtrl.clear();
      _passConfirmCtrl.clear();
      widget.onUserUpdated(updated);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Perubahan profil berhasil disimpan.')),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Future<void> _changePhoto() async {
    final file = await ImagePicker().pickImage(
      source: ImageSource.gallery,
      maxWidth: 800,
      imageQuality: 80,
    );
    if (file == null) return;
    setState(() => _saving = true);
    try {
      final updated = await ApiService.instance.uploadProfilePhoto(file);
      widget.onUserUpdated(updated);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Foto profil berhasil diperbarui.')),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Future<void> _deletePhoto() async {
    setState(() => _saving = true);
    try {
      final updated = await ApiService.instance.deleteProfilePhoto();
      widget.onUserUpdated(updated);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Foto profil dihapus.')),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Future<void> _showServerConfigDialog() async {
    final currentUrl = await AppConfig.getApiBaseUrl();
    if (!mounted) return;
    final ctrl = TextEditingController(text: currentUrl);
    String? statusMsg;
    bool checking = false;

    await showDialog<void>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) => AlertDialog(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
          title: const Text(
            'Pengaturan Server API',
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: DsrpColors.forest),
          ),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const Text(
                'Pastikan mengarah ke API Laravel DSRP aktif (default: https://dsrp.or.id/api).',
                style: TextStyle(fontSize: 12, color: Colors.black54),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: ctrl,
                decoration: InputDecoration(
                  labelText: 'URL API Laravel',
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
              if (statusMsg != null) ...[
                const SizedBox(height: 10),
                Text(
                  statusMsg!,
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                    color: statusMsg!.startsWith('Terhubung') ? DsrpColors.forest : Colors.red.shade700,
                  ),
                ),
              ],
            ],
          ),
          actions: [
            TextButton(
              onPressed: checking
                  ? null
                  : () async {
                      setModalState(() {
                        checking = true;
                        statusMsg = 'Menguji koneksi...';
                      });
                      try {
                        final msg = await ApiService.instance.testConnection(ctrl.text);
                        setModalState(() => statusMsg = msg);
                      } catch (e) {
                        setModalState(() => statusMsg = e.toString());
                      } finally {
                        setModalState(() => checking = false);
                      }
                    },
              child: const Text('Test Koneksi'),
            ),
            FilledButton(
              style: FilledButton.styleFrom(backgroundColor: DsrpColors.forest),
              onPressed: () async {
                final saved = await AppConfig.setApiBaseUrl(ctrl.text);
                if (!ctx.mounted) return;
                Navigator.pop(ctx);
                if (mounted) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(content: Text('Server API disimpan: $saved')),
                  );
                }
              },
              child: const Text('Simpan'),
            ),
          ],
        ),
      ),
    );
    ctrl.dispose();
  }

  InputDecoration _inputDec({
    required String label,
    required IconData icon,
    String? hint,
    Widget? suffix,
  }) {
    return InputDecoration(
      labelText: label,
      hintText: hint,
      prefixIcon: Icon(icon, color: DsrpColors.forest, size: 19),
      suffixIcon: suffix,
      filled: true,
      fillColor: const Color(0xFFF8FAF8),
      border: OutlineInputBorder(borderRadius: BorderRadius.circular(14)),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(14),
        borderSide: const BorderSide(color: Color(0xFFDCE8D8)),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(14),
        borderSide: const BorderSide(color: DsrpColors.green, width: 1.6),
      ),
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
    );
  }

  @override
  Widget build(BuildContext context) {
    final total = (widget.userStats['total_collected'] as num?) ?? 0;
    final pctNum = (widget.userStats['percentage'] as num?)?.toDouble() ?? 0.0;
    final rank = widget.userStats['rank'] ?? '-';
    final target = widget.user.personalTarget > 0 ? widget.user.personalTarget : 2500000;

    return SafeArea(
      top: false,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          // 1. Digital Volunteer ID Card Header
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              gradient: const LinearGradient(
                colors: [Color(0xFF144D17), Color(0xFF1A5D1A), Color(0xFF4CAF50)],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              borderRadius: BorderRadius.circular(24),
              boxShadow: [
                BoxShadow(
                  color: DsrpColors.forest.withValues(alpha: 0.24),
                  blurRadius: 18,
                  offset: const Offset(0, 8),
                ),
              ],
            ),
            child: Column(
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                      decoration: BoxDecoration(
                        color: DsrpColors.orange,
                        borderRadius: BorderRadius.circular(16),
                      ),
                      child: Text(
                        widget.user.role.toUpperCase(),
                        style: const TextStyle(color: Colors.white, fontSize: 10.5, fontWeight: FontWeight.w800),
                      ),
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: Image.asset('assets/images/dsrp_logo.png', height: 22, fit: BoxFit.contain),
                    ),
                  ],
                ),
                const SizedBox(height: 16),
                Stack(
                  alignment: Alignment.bottomRight,
                  children: [
                    Container(
                      width: 96,
                      height: 96,
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        color: Colors.white,
                        border: Border.all(color: Colors.white, width: 3),
                      ),
                      clipBehavior: Clip.antiAlias,
                      child: widget.user.profilePhotoUrl != null
                          ? Image.network(
                              widget.user.profilePhotoUrl!,
                              fit: BoxFit.cover,
                              errorBuilder: (_, _, _) => _avatarFallback(),
                            )
                          : _avatarFallback(),
                    ),
                    Material(
                      color: DsrpColors.orange,
                      shape: const CircleBorder(),
                      elevation: 3,
                      child: InkWell(
                        onTap: _saving ? null : _changePhoto,
                        customBorder: const CircleBorder(),
                        child: const Padding(
                          padding: EdgeInsets.all(7),
                          child: Icon(Icons.camera_alt_rounded, size: 15, color: Colors.white),
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                Text(
                  widget.user.name,
                  textAlign: TextAlign.center,
                  style: const TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: 2),
                Text(
                  widget.user.email,
                  style: TextStyle(color: Colors.white.withValues(alpha: 0.85), fontSize: 12),
                ),
                const SizedBox(height: 10),
                Wrap(
                  spacing: 6,
                  runSpacing: 6,
                  alignment: WrapAlignment.center,
                  children: [
                    if (widget.user.volunteerCode != null && widget.user.volunteerCode!.isNotEmpty)
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                        decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(14)),
                        child: Text(
                          'ID ${widget.user.volunteerCode}',
                          style: const TextStyle(color: DsrpColors.forest, fontSize: 11.5, fontWeight: FontWeight.w800),
                        ),
                      ),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.16),
                        borderRadius: BorderRadius.circular(14),
                        border: Border.all(color: Colors.white.withValues(alpha: 0.25)),
                      ),
                      child: Text(
                        widget.user.halaqahName ?? 'Relawan Umum',
                        style: const TextStyle(color: Colors.white, fontSize: 11.5, fontWeight: FontWeight.w700),
                      ),
                    ),
                    if (widget.user.profilePhotoUrl != null)
                      InkWell(
                        onTap: _saving ? null : _deletePhoto,
                        borderRadius: BorderRadius.circular(14),
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                          decoration: BoxDecoration(
                            color: Colors.red.withValues(alpha: 0.22),
                            borderRadius: BorderRadius.circular(14),
                            border: Border.all(color: Colors.white.withValues(alpha: 0.3)),
                          ),
                          child: const Text(
                            'Hapus Foto',
                            style: TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.w700),
                          ),
                        ),
                      ),
                  ],
                ),
                const SizedBox(height: 16),
                // Progress Target inside Digital Card
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.14),
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: Colors.white.withValues(alpha: 0.2)),
                  ),
                  child: Column(
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          const Text('Progress Target', style: TextStyle(color: Colors.white, fontSize: 11.5, fontWeight: FontWeight.w700)),
                          Text('${pctNum.toStringAsFixed(1)}%', style: const TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.w800)),
                        ],
                      ),
                      const SizedBox(height: 6),
                      ClipRRect(
                        borderRadius: BorderRadius.circular(8),
                        child: LinearProgressIndicator(
                          minHeight: 8,
                          value: (pctNum / 100).clamp(0.0, 1.0),
                          backgroundColor: Colors.white.withValues(alpha: 0.24),
                          color: DsrpColors.leafBright,
                        ),
                      ),
                      const SizedBox(height: 6),
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(DsrpFormat.rupiah(total), style: const TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.w700)),
                          Text('Target ${DsrpFormat.rupiah(target)}', style: TextStyle(color: Colors.white.withValues(alpha: 0.8), fontSize: 11)),
                        ],
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),

          const SizedBox(height: 14),

          // 2. Three KPI Stat Tiles
          Row(
            children: [
              Expanded(
                child: _ProfileStatBox(
                  icon: Icons.payments_rounded,
                  label: 'TOTAL',
                  value: DsrpFormat.rupiah(total),
                  bg: const Color(0xFFF1F8E9),
                  border: const Color(0xFFCDE6BE),
                  accent: DsrpColors.forest,
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: _ProfileStatBox(
                  icon: Icons.track_changes_rounded,
                  label: 'CAPAIAN',
                  value: '${pctNum.toStringAsFixed(1)}%',
                  bg: const Color(0xFFEEFAE6),
                  border: const Color(0xFFA5D67A),
                  accent: const Color(0xFF2E7D32),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: _ProfileStatBox(
                  icon: Icons.emoji_events_rounded,
                  label: 'RANKING',
                  value: '#$rank',
                  bg: const Color(0xFFFFF8ED),
                  border: const Color(0xFFFFCC80),
                  accent: const Color(0xFFE65100),
                ),
              ),
            ],
          ),

          const SizedBox(height: 16),

          // 3. Edit Profile Form Card
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(22),
              border: Border.all(color: const Color(0xFFDCE8D8)),
              boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.03), blurRadius: 14)],
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Row(
                  children: [
                    Icon(Icons.manage_accounts_rounded, color: DsrpColors.forest, size: 20),
                    SizedBox(width: 8),
                    Text(
                      'Ubah Data Akun Relawan',
                      style: TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: DsrpColors.forest),
                    ),
                  ],
                ),
                const SizedBox(height: 14),
                TextField(
                  controller: _nameCtrl,
                  decoration: _inputDec(label: 'Nama Tampilan', icon: Icons.person_outline_rounded),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: _emailCtrl,
                  keyboardType: TextInputType.emailAddress,
                  decoration: _inputDec(label: 'Email Akun', icon: Icons.alternate_email_rounded),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: _phoneCtrl,
                  keyboardType: TextInputType.phone,
                  decoration: _inputDec(label: 'Nomor HP / WhatsApp', icon: Icons.phone_outlined),
                ),
                const SizedBox(height: 16),
                const Text(
                  'Keamanan Kata Sandi (Opsional)',
                  style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: DsrpColors.orange),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: _passCtrl,
                  obscureText: _obscurePass,
                  decoration: _inputDec(
                    label: 'Password Baru',
                    hint: 'Biarkan kosong jika tidak diubah',
                    icon: Icons.lock_outline_rounded,
                    suffix: IconButton(
                      icon: Icon(_obscurePass ? Icons.visibility_off_outlined : Icons.visibility_outlined, size: 19),
                      onPressed: () => setState(() => _obscurePass = !_obscurePass),
                    ),
                  ),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: _passConfirmCtrl,
                  obscureText: _obscureConfirm,
                  decoration: _inputDec(
                    label: 'Ulangi Password Baru',
                    hint: 'Konfirmasi password baru',
                    icon: Icons.verified_user_outlined,
                    suffix: IconButton(
                      icon: Icon(_obscureConfirm ? Icons.visibility_off_outlined : Icons.visibility_outlined, size: 19),
                      onPressed: () => setState(() => _obscureConfirm = !_obscureConfirm),
                    ),
                  ),
                ),
                const SizedBox(height: 18),
                DecoratedBox(
                  decoration: BoxDecoration(
                    gradient: DsrpColors.gradient,
                    borderRadius: BorderRadius.circular(14),
                    boxShadow: [BoxShadow(color: DsrpColors.forest.withValues(alpha: 0.25), blurRadius: 10, offset: const Offset(0, 4))],
                  ),
                  child: FilledButton(
                    onPressed: _saving ? null : _saveProfile,
                    style: FilledButton.styleFrom(
                      backgroundColor: Colors.transparent,
                      shadowColor: Colors.transparent,
                      padding: const EdgeInsets.symmetric(vertical: 15),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                    ),
                    child: Text(
                      _saving ? 'MENYIMPAN...' : 'SIMPAN PERUBAHAN',
                      style: const TextStyle(fontWeight: FontWeight.w800, color: Colors.white),
                    ),
                  ),
                ),
              ],
            ),
          ),

          const SizedBox(height: 14),

          // 4. App Quick Links & Server Config
          Container(
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(20),
              border: Border.all(color: const Color(0xFFDCE8D8)),
            ),
            child: Column(
              children: [
                ListTile(
                  leading: const CircleAvatar(
                    backgroundColor: DsrpColors.bgLight,
                    child: Icon(Icons.calculate_rounded, color: DsrpColors.forest, size: 20),
                  ),
                  title: const Text('Kalkulator Zakat', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 14)),
                  subtitle: const Text('Hitung zakat penghasilan & maal', style: TextStyle(fontSize: 12)),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () => Navigator.of(context).push(
                    MaterialPageRoute(builder: (_) => const ZakatScreen()),
                  ),
                ),
                const Divider(height: 1),
                ListTile(
                  leading: const CircleAvatar(
                    backgroundColor: DsrpColors.bgLight,
                    child: Icon(Icons.help_outline_rounded, color: DsrpColors.forest, size: 20),
                  ),
                  title: const Text('Panduan & FAQ Relawan', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 14)),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () => Navigator.of(context).push(
                    MaterialPageRoute(builder: (_) => const FaqScreen()),
                  ),
                ),
                const Divider(height: 1),
                ListTile(
                  leading: const CircleAvatar(
                    backgroundColor: DsrpColors.bgLight,
                    child: Icon(Icons.badge_outlined, color: DsrpColors.forest, size: 20),
                  ),
                  title: const Text('Web & Direktori Relawan DSRP', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 14)),
                  trailing: const Icon(Icons.open_in_new, size: 18),
                  onTap: () => launchUrl(Uri.parse('https://dsrp.or.id/relawan'), mode: LaunchMode.externalApplication),
                ),
                const Divider(height: 1),
                ListTile(
                  leading: const CircleAvatar(
                    backgroundColor: Color(0xFFFFF8ED),
                    child: Icon(Icons.settings_ethernet, color: Color(0xFFE65100), size: 20),
                  ),
                  title: const Text('Pengaturan Server API', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 14)),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: _showServerConfigDialog,
                ),
                const Divider(height: 1),
                ValueListenableBuilder<AppUpdateState>(
                  valueListenable: AppUpdaterService.instance.state,
                  builder: (context, s, _) {
                    final patchDesc = s.currentPatchNumber != null
                        ? 'v${AppUpdaterService.appVersion} • Patch #${s.currentPatchNumber}'
                        : 'v${AppUpdaterService.appVersion} • Cek patch fitur otomatis';
                    return ListTile(
                      leading: const CircleAvatar(
                        backgroundColor: DsrpColors.bgLight,
                        child: Icon(Icons.system_update_alt_rounded, color: DsrpColors.forest, size: 20),
                      ),
                      title: const Text('Cek Pembaruan Aplikasi (OTA)', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 14)),
                      subtitle: Text(patchDesc, style: const TextStyle(fontSize: 12)),
                      trailing: const Icon(Icons.chevron_right),
                      onTap: () => showAppUpdaterDialog(context),
                    );
                  },
                ),
              ],
            ),
          ),

          const SizedBox(height: 14),
          OutlinedButton.icon(
            onPressed: () async {
              await ApiService.instance.logout();
              widget.onLoggedOut();
            },
            style: OutlinedButton.styleFrom(
              foregroundColor: Colors.red.shade700,
              side: BorderSide(color: Colors.red.shade300),
              padding: const EdgeInsets.symmetric(vertical: 14),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
            ),
            icon: const Icon(Icons.logout),
            label: const Text('Keluar Akun', style: TextStyle(fontWeight: FontWeight.w800)),
          ),
        ],
      ),
    );
  }

  Widget _avatarFallback() {
    return Container(
      decoration: const BoxDecoration(gradient: DsrpColors.gradient),
      child: Center(
        child: Text(
          widget.user.name.isNotEmpty ? widget.user.name[0].toUpperCase() : 'R',
          style: const TextStyle(color: Colors.white, fontSize: 34, fontWeight: FontWeight.w800),
        ),
      ),
    );
  }
}

class _ProfileStatBox extends StatelessWidget {
  final IconData icon;
  final String label;
  final String value;
  final Color bg;
  final Color border;
  final Color accent;

  const _ProfileStatBox({
    required this.icon,
    required this.label,
    required this.value,
    required this.bg,
    required this.border,
    required this.accent,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 8),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: border),
      ),
      child: Column(
        children: [
          Icon(icon, size: 17, color: accent),
          const SizedBox(height: 4),
          Text(label, style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: accent)),
          const SizedBox(height: 2),
          FittedBox(
            fit: BoxFit.scaleDown,
            child: Text(value, style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: accent)),
          ),
        ],
      ),
    );
  }
}
