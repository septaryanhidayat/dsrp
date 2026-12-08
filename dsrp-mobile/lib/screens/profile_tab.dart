import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:url_launcher/url_launcher.dart';
import '../config/app_config.dart';
import '../models/dsrp_models.dart';
import '../services/api_service.dart';
import '../utils/formatters.dart';
import '../widgets/mobile_frame.dart';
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

  @override
  Widget build(BuildContext context) {
    final total = (widget.userStats['total_collected'] as num?) ?? 0;
    final pct = widget.userStats['percentage'] ?? 0;
    final rank = widget.userStats['rank'] ?? '-';

    return SafeArea(
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Container(
            padding: const EdgeInsets.all(22),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(24),
              border: Border.all(color: const Color(0xFFDCE8D8)),
              boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.04), blurRadius: 16)],
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Center(
                  child: Column(
                    children: [
                      Container(
                        width: 104,
                        height: 104,
                        decoration: BoxDecoration(
                          shape: BoxShape.circle,
                          border: Border.all(color: DsrpColors.green, width: 4),
                        ),
                        clipBehavior: Clip.antiAlias,
                        child: widget.user.profilePhotoUrl != null
                            ? Image.network(widget.user.profilePhotoUrl!, fit: BoxFit.cover)
                            : Container(
                                decoration: const BoxDecoration(gradient: DsrpColors.gradient),
                                child: const Icon(Icons.person, size: 46, color: Colors.white),
                              ),
                      ),
                      const SizedBox(height: 12),
                      Wrap(
                        spacing: 8,
                        runSpacing: 6,
                        alignment: WrapAlignment.center,
                        children: [
                          InkWell(
                            onTap: _saving ? null : _changePhoto,
                            borderRadius: BorderRadius.circular(20),
                            child: Container(
                              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                              decoration: BoxDecoration(
                                color: DsrpColors.bgLight,
                                borderRadius: BorderRadius.circular(20),
                                border: Border.all(color: const Color(0xFFCDE6BE)),
                              ),
                              child: const Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Icon(Icons.camera_alt, size: 15, color: DsrpColors.forest),
                                  SizedBox(width: 6),
                                  Text(
                                    'Ganti Foto',
                                    style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: DsrpColors.forest),
                                  ),
                                ],
                              ),
                            ),
                          ),
                          if (widget.user.profilePhotoUrl != null)
                            InkWell(
                              onTap: _saving ? null : _deletePhoto,
                              borderRadius: BorderRadius.circular(20),
                              child: Container(
                                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                                decoration: BoxDecoration(
                                  color: Colors.red.shade50,
                                  borderRadius: BorderRadius.circular(20),
                                  border: Border.all(color: Colors.red.shade200),
                                ),
                                child: Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    Icon(Icons.delete_outline, size: 15, color: Colors.red.shade700),
                                    const SizedBox(width: 4),
                                    Text(
                                      'Hapus Foto',
                                      style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Colors.red.shade700),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                        ],
                      ),
                      const SizedBox(height: 12),
                      Wrap(
                        spacing: 6,
                        runSpacing: 6,
                        alignment: WrapAlignment.center,
                        children: [
                          if (widget.user.volunteerCode != null && widget.user.volunteerCode!.isNotEmpty)
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                              decoration: BoxDecoration(
                                color: DsrpColors.forest,
                                borderRadius: BorderRadius.circular(14),
                              ),
                              child: Text(
                                'ID ${widget.user.volunteerCode}',
                                style: const TextStyle(color: Colors.white, fontSize: 11.5, fontWeight: FontWeight.w800),
                              ),
                            ),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                            decoration: BoxDecoration(
                              color: DsrpColors.bgLight,
                              borderRadius: BorderRadius.circular(14),
                              border: Border.all(color: const Color(0xFFC5E1A5)),
                            ),
                            child: Text(
                              widget.user.halaqahName ?? 'Relawan Umum',
                              style: const TextStyle(color: DsrpColors.forest, fontSize: 11.5, fontWeight: FontWeight.w700),
                            ),
                          ),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                            decoration: BoxDecoration(
                              color: const Color(0xFFFFF8ED),
                              borderRadius: BorderRadius.circular(14),
                              border: Border.all(color: const Color(0xFFFFCC80)),
                            ),
                            child: Text(
                              widget.user.role.toUpperCase(),
                              style: const TextStyle(color: Color(0xFFE65100), fontSize: 11, fontWeight: FontWeight.w800),
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),

                const SizedBox(height: 18),

                Row(
                  children: [
                    Expanded(
                      child: _ProfileStatBox(
                        label: 'TOTAL',
                        value: DsrpFormat.rupiah(total),
                        bg: const Color(0xFFF1F8E9),
                        border: const Color(0xFFCDE6BE),
                        labelColor: DsrpColors.forest,
                        valColor: DsrpColors.forest,
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: _ProfileStatBox(
                        label: 'CAPAIAN',
                        value: '$pct%',
                        bg: const Color(0xFFEEFAE6),
                        border: const Color(0xFFA5D67A),
                        labelColor: const Color(0xFF2E7D32),
                        valColor: DsrpColors.forest,
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: _ProfileStatBox(
                        label: 'RANKING',
                        value: '#$rank',
                        bg: const Color(0xFFFFF8ED),
                        border: const Color(0xFFFFCC80),
                        labelColor: const Color(0xFFE65100),
                        valColor: const Color(0xFFE65100),
                      ),
                    ),
                  ],
                ),

                const Divider(height: 30, color: Color(0xFFF0F0F0)),

                const Text('Nama Tampilan', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: DsrpColors.forest)),
                const SizedBox(height: 6),
                TextField(
                  controller: _nameCtrl,
                  decoration: InputDecoration(
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                    focusedBorder: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12),
                      borderSide: const BorderSide(color: DsrpColors.green, width: 1.5),
                    ),
                  ),
                ),
                const SizedBox(height: 14),

                const Text('Email', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: DsrpColors.forest)),
                const SizedBox(height: 6),
                TextField(
                  controller: _emailCtrl,
                  keyboardType: TextInputType.emailAddress,
                  decoration: InputDecoration(
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                    focusedBorder: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12),
                      borderSide: const BorderSide(color: DsrpColors.green, width: 1.5),
                    ),
                  ),
                ),
                const SizedBox(height: 14),

                const Text('No. HP / WhatsApp', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: DsrpColors.forest)),
                const SizedBox(height: 6),
                TextField(
                  controller: _phoneCtrl,
                  keyboardType: TextInputType.phone,
                  decoration: InputDecoration(
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                    focusedBorder: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12),
                      borderSide: const BorderSide(color: DsrpColors.green, width: 1.5),
                    ),
                  ),
                ),
                const SizedBox(height: 14),

                const Text('Password Baru (Opsional)', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: DsrpColors.forest)),
                const SizedBox(height: 6),
                TextField(
                  controller: _passCtrl,
                  obscureText: true,
                  decoration: InputDecoration(
                    hintText: 'Biarkan kosong jika tidak diubah',
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                    focusedBorder: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12),
                      borderSide: const BorderSide(color: DsrpColors.green, width: 1.5),
                    ),
                  ),
                ),
                const SizedBox(height: 14),

                const Text('Ulangi Password', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: DsrpColors.forest)),
                const SizedBox(height: 6),
                TextField(
                  controller: _passConfirmCtrl,
                  obscureText: true,
                  decoration: InputDecoration(
                    hintText: 'Konfirmasi password baru',
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                    focusedBorder: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12),
                      borderSide: const BorderSide(color: DsrpColors.green, width: 1.5),
                    ),
                  ),
                ),

                const SizedBox(height: 20),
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

          const SizedBox(height: 16),

          // Menu & Pengaturan Aplikasi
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
}

class _ProfileStatBox extends StatelessWidget {
  final String label;
  final String value;
  final Color bg;
  final Color border;
  final Color labelColor;
  final Color valColor;

  const _ProfileStatBox({
    required this.label,
    required this.value,
    required this.bg,
    required this.border,
    required this.labelColor,
    required this.valColor,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 8),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: border),
      ),
      child: Column(
        children: [
          Text(label, style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: labelColor)),
          const SizedBox(height: 4),
          FittedBox(
            fit: BoxFit.scaleDown,
            child: Text(value, style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: valColor)),
          ),
        ],
      ),
    );
  }
}
