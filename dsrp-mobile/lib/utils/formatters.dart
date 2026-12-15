import 'dart:io';
import 'package:flutter/foundation.dart';
import 'package:intl/intl.dart';
import 'package:path_provider/path_provider.dart';
import 'package:share_plus/share_plus.dart';
import 'package:url_launcher/url_launcher.dart';
import '../models/dsrp_models.dart';
import '../services/api_service.dart';

class DsrpFormat {
  static final _idr = NumberFormat.currency(locale: 'id_ID', symbol: 'Rp ', decimalDigits: 0);

  static String rupiah(num amount) => _idr.format(amount);

  static Future<void> openExternalUrl(String url) async {
    final uri = Uri.parse(url);
    await launchUrl(uri, mode: LaunchMode.externalApplication);
  }

  static Future<void> shareOrOpenInvoicePdf(DonationModel donation) async {
    if (kIsWeb) {
      final signedUrl = await ApiService.instance.getInvoiceSignedUrl(donation.id);
      await openExternalUrl(signedUrl);
      return;
    }

    final bytes = await ApiService.instance.downloadInvoicePdfBytes(donation.id);
    if (bytes.isEmpty) {
      throw ApiException('File kuitansi PDF gagal diunduh dari server.');
    }
    final safeInvoice = donation.invoiceNumber.replaceAll(RegExp(r'[^a-zA-Z0-9._-]'), '_');
    final dir = await getTemporaryDirectory();
    final file = File('${dir.path}/Invoice_$safeInvoice.pdf');
    await file.writeAsBytes(bytes, flush: true);
    await SharePlus.instance.share(
      ShareParams(
        files: [XFile(file.path, mimeType: 'application/pdf')],
        text: 'Tanda Terima Donasi DSRP - ${donation.invoiceNumber} (${rupiah(donation.totalAmount)})',
      ),
    );
  }

  static Future<void> sendWhatsAppReceipt(DonationModel donation) async {
    final signedUrl = await ApiService.instance.getInvoiceSignedUrl(donation.id);
    var phone = (donation.donorPhone ?? '').replaceAll(RegExp(r'[^0-9]'), '');
    if (phone.startsWith('0')) {
      phone = '62${phone.substring(1)}';
    }
    final itemsText = donation.items.map((i) => '- ${i.itemName} (x${i.qty}): ${rupiah(i.subtotal)}').join('\n');
    final message = 'Assalamualaikum Bapak/Ibu ${donation.donorName},\n'
        'Terima kasih atas donasi Anda melalui Dompet Sosial Robbani Peduli (DSRP).\n\n'
        'No. Invoice: ${donation.invoiceNumber}\n'
        'Tanggal: ${donation.donationDate}\n'
        '$itemsText\n'
        'Total: ${rupiah(donation.totalAmount)}\n\n'
        'Unduh Invoice PDF: $signedUrl\n'
        'Jazakumullahu khairan.';

    final url = phone.isNotEmpty
        ? 'https://wa.me/$phone?text=${Uri.encodeComponent(message)}'
        : 'https://wa.me/?text=${Uri.encodeComponent(message)}';
    await openExternalUrl(url);
  }
}
