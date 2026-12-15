class UserModel {
  final int id;
  final String name;
  final String? volunteerCode;
  final String email;
  final String role;
  final bool isPembina;
  final String? phone;
  final int personalTarget;
  final int? halaqahId;
  final String? halaqahName;
  final String? profilePhotoUrl;

  UserModel({
    required this.id,
    required this.name,
    this.volunteerCode,
    required this.email,
    required this.role,
    required this.isPembina,
    this.phone,
    required this.personalTarget,
    this.halaqahId,
    this.halaqahName,
    this.profilePhotoUrl,
  });

  factory UserModel.fromJson(Map<String, dynamic> json) => UserModel(
        id: (json['id'] as num).toInt(),
        name: json['name']?.toString() ?? '',
        volunteerCode: json['volunteer_code']?.toString(),
        email: json['email']?.toString() ?? '',
        role: json['role']?.toString() ?? 'relawan',
        isPembina: json['is_pembina'] == true,
        phone: json['phone']?.toString(),
        personalTarget: (json['personal_target'] as num?)?.toInt() ?? 2500000,
        halaqahId: (json['halaqah_id'] as num?)?.toInt(),
        halaqahName: json['halaqah_name']?.toString(),
        profilePhotoUrl: json['profile_photo_url']?.toString(),
      );

  Map<String, dynamic> toJson() => {
        'id': id,
        'name': name,
        'volunteer_code': volunteerCode,
        'email': email,
        'role': role,
        'is_pembina': isPembina,
        'phone': phone,
        'personal_target': personalTarget,
        'halaqah_id': halaqahId,
        'halaqah_name': halaqahName,
        'profile_photo_url': profilePhotoUrl,
      };
}

class DonationPackage {
  final int id;
  final String name;
  final int defaultPrice;
  final String category;

  DonationPackage({
    required this.id,
    required this.name,
    required this.defaultPrice,
    required this.category,
  });

  factory DonationPackage.fromJson(Map<String, dynamic> json) => DonationPackage(
        id: (json['id'] as num).toInt(),
        name: json['name']?.toString() ?? '',
        defaultPrice: (json['default_price'] as num?)?.toInt() ?? 0,
        category: json['category']?.toString() ?? 'ziswaf',
      );
}

class PaymentChannel {
  final int id;
  final String name;
  final String code;
  final String? accountNumber;
  final String? accountName;
  final bool isPendingStatus;

  PaymentChannel({
    required this.id,
    required this.name,
    required this.code,
    this.accountNumber,
    this.accountName,
    required this.isPendingStatus,
  });

  factory PaymentChannel.fromJson(Map<String, dynamic> json) => PaymentChannel(
        id: (json['id'] as num).toInt(),
        name: json['name']?.toString() ?? '',
        code: json['code']?.toString() ?? '',
        accountNumber: json['account_number']?.toString(),
        accountName: json['account_name']?.toString(),
        isPendingStatus: json['is_pending_status'] == true,
      );
}

class DonationItemModel {
  final int? donationPackageId;
  final String itemName;
  final int unitPrice;
  final int qty;
  final int subtotal;

  DonationItemModel({
    this.donationPackageId,
    required this.itemName,
    required this.unitPrice,
    required this.qty,
    required this.subtotal,
  });

  factory DonationItemModel.fromJson(Map<String, dynamic> json) => DonationItemModel(
        donationPackageId: (json['donation_package_id'] as num?)?.toInt(),
        itemName: json['item_name']?.toString() ?? '',
        unitPrice: (json['unit_price'] as num?)?.toInt() ?? 0,
        qty: (json['qty'] as num?)?.toInt() ?? 1,
        subtotal: (json['subtotal'] as num?)?.toInt() ?? 0,
      );
}

class DonationModel {
  final int id;
  final String invoiceNumber;
  final String donationDate;
  final String? sumberDonasi;
  final String paymentChannelName;
  final int totalAmount;
  final String donorName;
  final String? donorPhone;
  final String? notes;
  final String verificationStatus;
  final String? proofImageUrl;
  final bool isLocked;
  final List<DonationItemModel> items;

  DonationModel({
    required this.id,
    required this.invoiceNumber,
    required this.donationDate,
    this.sumberDonasi,
    required this.paymentChannelName,
    required this.totalAmount,
    required this.donorName,
    this.donorPhone,
    this.notes,
    required this.verificationStatus,
    this.proofImageUrl,
    this.isLocked = false,
    required this.items,
  });

  factory DonationModel.fromJson(Map<String, dynamic> json) {
    final rawDate = json['donation_date']?.toString() ?? '';
    return DonationModel(
      id: (json['id'] as num).toInt(),
      invoiceNumber: json['invoice_number']?.toString() ?? '',
      donationDate: rawDate.length >= 10 ? rawDate.substring(0, 10) : rawDate,
      sumberDonasi: json['sumber_donasi']?.toString(),
      paymentChannelName: json['payment_channel_name']?.toString() ?? '',
      totalAmount: (json['total_amount'] as num?)?.toInt() ?? 0,
      donorName: json['donor_name']?.toString() ?? '',
      donorPhone: json['donor_phone']?.toString(),
      notes: json['notes']?.toString(),
      verificationStatus: json['verification_status']?.toString() ?? 'verified',
      proofImageUrl: json['proof_image_url']?.toString(),
      isLocked: json['is_locked'] == true,
      items: (json['items'] as List<dynamic>? ?? [])
          .whereType<Map>()
          .map((e) => DonationItemModel.fromJson(Map<String, dynamic>.from(e)))
          .toList(),
    );
  }
}

class LeaderboardRow {
  final int rank;
  final int userId;
  final String name;
  final String? volunteerCode;
  final String? halaqahName;
  final String? profilePhotoUrl;
  final int totalCollected;
  final int transactionCount;
  final int target;
  final double percentage;

  LeaderboardRow({
    required this.rank,
    required this.userId,
    required this.name,
    this.volunteerCode,
    this.halaqahName,
    this.profilePhotoUrl,
    required this.totalCollected,
    this.transactionCount = 0,
    required this.target,
    required this.percentage,
  });

  factory LeaderboardRow.fromJson(Map<String, dynamic> json) => LeaderboardRow(
        rank: (json['rank'] as num?)?.toInt() ?? 0,
        userId: (json['user_id'] as num).toInt(),
        name: json['name']?.toString() ?? '',
        volunteerCode: json['volunteer_code']?.toString(),
        halaqahName: json['halaqah_name']?.toString(),
        profilePhotoUrl: json['profile_photo_url']?.toString(),
        totalCollected: (json['total_collected'] as num?)?.toInt() ?? 0,
        transactionCount: (json['transaction_count'] as num?)?.toInt() ?? 0,
        target: (json['target'] as num?)?.toInt() ?? 2500000,
        percentage: (json['percentage'] as num?)?.toDouble() ?? 0.0,
      );
}

class HalaqahMemberStat {
  final String name;
  final String? profilePhotoUrl;
  final bool isPembina;
  final int transactionCount;
  final int totalCollected;
  final double percentage;

  HalaqahMemberStat({
    required this.name,
    this.profilePhotoUrl,
    required this.isPembina,
    required this.transactionCount,
    required this.totalCollected,
    required this.percentage,
  });

  factory HalaqahMemberStat.fromJson(Map<String, dynamic> json) => HalaqahMemberStat(
        name: json['name']?.toString() ?? '',
        profilePhotoUrl: json['profile_photo_url']?.toString(),
        isPembina: json['is_pembina'] == true,
        transactionCount: (json['transaction_count'] as num?)?.toInt() ?? 0,
        totalCollected: (json['total_collected'] as num?)?.toInt() ?? 0,
        percentage: (json['percentage'] as num?)?.toDouble() ?? 0.0,
      );
}

class HalaqahGroup {
  final int id;
  final String name;
  final String pembinaName;
  final String? pembinaPhotoUrl;
  final int memberCount;
  final int totalCollected;
  final int targetAmount;
  final double percentage;
  final List<HalaqahMemberStat> members;

  HalaqahGroup({
    required this.id,
    required this.name,
    required this.pembinaName,
    this.pembinaPhotoUrl,
    required this.memberCount,
    required this.totalCollected,
    required this.targetAmount,
    required this.percentage,
    required this.members,
  });

  factory HalaqahGroup.fromJson(Map<String, dynamic> json) => HalaqahGroup(
        id: (json['id'] as num).toInt(),
        name: json['name']?.toString() ?? '',
        pembinaName: json['pembina_name']?.toString() ?? '-',
        pembinaPhotoUrl: json['pembina_photo_url']?.toString(),
        memberCount: (json['member_count'] as num?)?.toInt() ?? 0,
        totalCollected: (json['total_collected'] as num?)?.toInt() ?? 0,
        targetAmount: (json['target_amount'] as num?)?.toInt() ?? 0,
        percentage: (json['percentage'] as num?)?.toDouble() ?? 0.0,
        members: (json['members'] as List<dynamic>? ?? [])
            .map((e) => HalaqahMemberStat.fromJson(e as Map<String, dynamic>))
            .toList(),
      );
}

class InfoCardItem {
  final String title;
  final String subtitle;
  final String detail;
  final String imageUrl;
  final String fallbackAsset;

  const InfoCardItem({
    required this.title,
    required this.subtitle,
    required this.detail,
    required this.imageUrl,
    this.fallbackAsset = 'assets/images/programs/info_grafis.png',
  });

  factory InfoCardItem.fromJson(Map<String, dynamic> json) {
    final title = json['title']?.toString() ?? '';
    final subtitle = json['subtitle']?.toString() ?? '';
    return InfoCardItem(
      title: title,
      subtitle: subtitle,
      detail: json['detail']?.toString() ?? subtitle,
      imageUrl: json['image_url']?.toString() ?? 'assets/images/programs/info_grafis.png',
    );
  }
}

class FaqItem {
  final String question;
  final String answer;

  const FaqItem({required this.question, required this.answer});

  factory FaqItem.fromJson(Map<String, dynamic> json) => FaqItem(
        question: json['q']?.toString() ?? json['question']?.toString() ?? '',
        answer: json['a']?.toString() ?? json['answer']?.toString() ?? '',
      );
}

class AppMetaInfo {
  final String latestVersion;
  final String minVersion;
  final String apkDownloadUrl;
  final String releaseNotes;

  const AppMetaInfo({
    required this.latestVersion,
    required this.minVersion,
    required this.apkDownloadUrl,
    required this.releaseNotes,
  });

  factory AppMetaInfo.fromJson(Map<String, dynamic> json) => AppMetaInfo(
        latestVersion: json['latest_version']?.toString() ?? '2.0.3',
        minVersion: json['min_version']?.toString() ?? '2.0.0',
        apkDownloadUrl: json['apk_download_url']?.toString() ??
            'https://github.com/septaryanhidayat/dsrp/releases/latest/download/dsrp-relawan.apk',
        releaseNotes: json['release_notes']?.toString() ?? '',
      );
}
