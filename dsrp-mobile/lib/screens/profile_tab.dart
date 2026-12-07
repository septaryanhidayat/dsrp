import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import '../models/dsrp_models.dart';
import '../services/api_service.dart';
import '../utils/formatters.dart';
import '../widgets/mobile_frame.dart';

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
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Konfirmasi password tidak cocok.')));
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
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Perubahan profil disimpan.')));
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Future<void> _changePhoto() async {
    final file = await ImagePicker().pickImage(source: ImageSource.gallery, maxWidth: 800, imageQuality: 80);
    if (file == null) return;
    setState(() => _saving = true);
    try {
      final updated = await ApiService.instance.uploadProfilePhoto(file);
      widget.onUserUpdated(updated);
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Foto profil diperbarui.')));
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    } finally {
      if (mounted) setState(() => _saving = false);
    }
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
              boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.05), blurRadius: 16)],
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Center(
                  child: Column(
                    children: [
                      Container(
                        width: 108,
                        height: 108,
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
                      InkWell(
                        onTap: _saving ? null : _changePhoto,
                        borderRadius: BorderRadius.circular(20),
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                          decoration: BoxDecoration(color: const Color(0xFFF0F4F0), borderRadius: BorderRadius.circular(20)),
                          child: const Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Icon(Icons.camera_alt, size: 15, color: Color(0xFF555555)),
                              SizedBox(width: 6),
                              Text('Ganti Foto', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Color(0xFF555555))),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                ),

                const SizedBox(height: 20),

                // 3 Stat Boxes matching 6. Profile Relawan (Mobile).png
                _ProfileStatBox(
                  label: 'TOTAL',
                  value: DsrpFormat.rupiah(total),
                  bg: const Color(0xFFF0FDF4),
                  border: const Color(0xFFBBF7D0),
                  labelColor: const Color(0xFF15803D),
                  valColor: const Color(0xFF166534),
                ),
                const SizedBox(height: 10),
                _ProfileStatBox(
                  label: 'CAPAIAN',
                  value: '$pct%',
                  bg: const Color(0xFFECFDF5),
                  border: const Color(0xFFA7F3D0),
                  labelColor: const Color(0xFF047857),
                  valColor: const Color(0xFF065F46),
                ),
                const SizedBox(height: 10),
                _ProfileStatBox(
                  label: 'RANKING',
                  value: '#$rank',
                  bg: const Color(0xFFFFF7ED),
                  border: const Color(0xFFFED7AA),
                  labelColor: const Color(0xFFC2410C),
                  valColor: const Color(0xFF9A3412),
                ),

                const Divider(height: 32, color: Color(0xFFF0F0F0)),

                const Text('Nama Tampilan', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Color(0xFF555555))),
                const SizedBox(height: 6),
                TextField(
                  controller: _nameCtrl,
                  decoration: InputDecoration(border: OutlineInputBorder(borderRadius: BorderRadius.circular(12))),
                ),
                const SizedBox(height: 14),

                const Text('Email', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Color(0xFF555555))),
                const SizedBox(height: 6),
                TextField(
                  controller: _emailCtrl,
                  decoration: InputDecoration(border: OutlineInputBorder(borderRadius: BorderRadius.circular(12))),
                ),
                const SizedBox(height: 14),

                const Text('No. HP / WhatsApp', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Color(0xFF555555))),
                const SizedBox(height: 6),
                TextField(
                  controller: _phoneCtrl,
                  decoration: InputDecoration(border: OutlineInputBorder(borderRadius: BorderRadius.circular(12))),
                ),
                const SizedBox(height: 14),

                const Text('Password Baru (Opsional)', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Color(0xFF555555))),
                const SizedBox(height: 6),
                TextField(
                  controller: _passCtrl,
                  obscureText: true,
                  decoration: InputDecoration(
                    hintText: 'Biarkan kosong jika tidak diubah',
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                ),
                const SizedBox(height: 14),

                const Text('Ulangi Password', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Color(0xFF555555))),
                const SizedBox(height: 6),
                TextField(
                  controller: _passConfirmCtrl,
                  obscureText: true,
                  decoration: InputDecoration(
                    hintText: 'Konfirmasi password baru',
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                ),

                const SizedBox(height: 20),
                FilledButton(
                  onPressed: _saving ? null : _saveProfile,
                  style: FilledButton.styleFrom(
                    backgroundColor: const Color(0xFF333333),
                    padding: const EdgeInsets.symmetric(vertical: 16),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                  ),
                  child: const Text('SIMPAN PERUBAHAN', style: TextStyle(fontWeight: FontWeight.w800)),
                ),
                const SizedBox(height: 12),
                OutlinedButton.icon(
                  onPressed: () async {
                    await ApiService.instance.logout();
                    widget.onLoggedOut();
                  },
                  style: OutlinedButton.styleFrom(foregroundColor: Colors.red, side: const BorderSide(color: Colors.red)),
                  icon: const Icon(Icons.logout),
                  label: const Text('Keluar Akun'),
                ),
              ],
            ),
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
      padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 12),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: border),
      ),
      child: Column(
        children: [
          Text(label, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: labelColor)),
          const SizedBox(height: 4),
          Text(value, style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: valColor)),
        ],
      ),
    );
  }
}
