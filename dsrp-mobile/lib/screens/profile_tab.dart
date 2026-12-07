import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import '../models/dsrp_models.dart';
import '../services/api_service.dart';
import '../widgets/mobile_frame.dart';

class ProfileTab extends StatefulWidget {
  final UserModel user;
  final ValueChanged<UserModel> onUserUpdated;
  final VoidCallback onLoggedOut;

  const ProfileTab({
    super.key,
    required this.user,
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
    super.dispose();
  }

  Future<void> _saveProfile() async {
    setState(() => _saving = true);
    try {
      final updated = await ApiService.instance.updateProfile(
        name: _nameCtrl.text.trim(),
        email: _emailCtrl.text.trim(),
        phone: _phoneCtrl.text.trim(),
        password: _passCtrl.text,
      );
      _passCtrl.clear();
      widget.onUserUpdated(updated);
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Profil diperbarui.')));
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
    return SafeArea(
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Center(
            child: Column(
              children: [
                CircleAvatar(
                  radius: 42,
                  backgroundColor: Colors.green.shade100,
                  backgroundImage: widget.user.profilePhotoUrl != null
                      ? NetworkImage(widget.user.profilePhotoUrl!)
                      : null,
                  child: widget.user.profilePhotoUrl == null
                      ? const Icon(Icons.person, size: 42, color: DsrpColors.green)
                      : null,
                ),
                TextButton.icon(
                  onPressed: _saving ? null : _changePhoto,
                  icon: const Icon(Icons.camera_alt_outlined, size: 16),
                  label: const Text('Ganti Foto Profil'),
                ),
                Text(widget.user.role.toUpperCase(), style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: DsrpColors.green)),
                if (widget.user.halaqahName != null)
                  Text('Halaqah: ${widget.user.halaqahName}', style: TextStyle(fontSize: 12, color: Colors.grey.shade600)),
              ],
            ),
          ),
          const SizedBox(height: 16),
          TextField(controller: _nameCtrl, decoration: const InputDecoration(labelText: 'Nama Tampilan', border: OutlineInputBorder())),
          const SizedBox(height: 12),
          TextField(controller: _emailCtrl, decoration: const InputDecoration(labelText: 'Email', border: OutlineInputBorder())),
          const SizedBox(height: 12),
          TextField(controller: _phoneCtrl, decoration: const InputDecoration(labelText: 'No. HP / WhatsApp', border: OutlineInputBorder())),
          const SizedBox(height: 12),
          TextField(
            controller: _passCtrl,
            obscureText: true,
            decoration: const InputDecoration(labelText: 'Password Baru (Kosongkan jika tidak diubah)', border: OutlineInputBorder()),
          ),
          const SizedBox(height: 18),
          FilledButton(
            onPressed: _saving ? null : _saveProfile,
            style: FilledButton.styleFrom(backgroundColor: DsrpColors.green, padding: const EdgeInsets.symmetric(vertical: 14)),
            child: const Text('Simpan Perubahan', style: TextStyle(fontWeight: FontWeight.bold)),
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
    );
  }
}
