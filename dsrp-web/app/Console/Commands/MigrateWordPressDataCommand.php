<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Donation;
use App\Models\DonationItem;
use App\Models\DonationPackage;
use App\Models\Halaqah;
use App\Models\PaymentChannel;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

class MigrateWordPressDataCommand extends Command
{
    protected $signature = 'dsrp:migrate-wordpress
        {--host=127.0.0.1 : Host database WordPress lama}
        {--port=3306 : Port database WordPress lama}
        {--database= : Nama database WordPress lama}
        {--username=root : Username database WordPress lama}
        {--password= : Password database WordPress lama}
        {--prefix=wpao_ : Prefix tabel WordPress}
        {--dry-run : Simulasi migrasi tanpa menulis ke database baru}';

    protected $description = 'Migrasi idempoten data user, halaqah, transaksi donasi multi-item, dan log aktivitas dari WordPress DSRP ke Laravel MySQL';

    public function handle(): int
    {
        $database = $this->option('database');
        if (! $database) {
            $this->error('Parameter --database wajib diisi (nama database WordPress lama yang sudah di-restore di MySQL).');

            return self::FAILURE;
        }

        $prefix = (string) $this->option('prefix');
        $dryRun = (bool) $this->option('dry-run');

        Config::set('database.connections.wp_legacy', [
            'driver' => 'mysql',
            'host' => $this->option('host'),
            'port' => $this->option('port'),
            'database' => $database,
            'username' => $this->option('username'),
            'password' => $this->option('password') ?? '',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
        ]);

        try {
            $wp = DB::connection('wp_legacy');
            $wp->getPdo();
        } catch (Throwable $e) {
            $this->error('Gagal terhubung ke database WordPress: ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->info(($dryRun ? '[DRY RUN] ' : '') . "Memulai migrasi dari database '{$database}' (prefix '{$prefix}')...");

        $wpUsers = $wp->table("{$prefix}users")->get();
        $wpUserMeta = $wp->table("{$prefix}usermeta")
            ->whereIn('meta_key', [$prefix . 'capabilities', 'dsrp_group_id', 'dsrp_profile_pic'])
            ->get()
            ->groupBy('user_id');

        $wpGroups = $wp->table("{$prefix}rekap_kelompok")->get();
        $wpDonations = $wp->table("{$prefix}rekap_relawan")->orderBy('id')->get();
        $wpLogs = $wp->table("{$prefix}rekap_logs")->orderBy('id')->get();

        $this->line("Ditemukan: {$wpUsers->count()} user, {$wpGroups->count()} kelompok halaqah, {$wpDonations->count()} donasi, {$wpLogs->count()} log.");

        if ($dryRun) {
            $this->info('Dry run selesai tanpa menulis perubahan ke database.');

            return self::SUCCESS;
        }

        $userMap = [];
        $groupMap = [];

        DB::transaction(function () use ($wpUsers, $wpUserMeta, $wpGroups, $wpDonations, $wpLogs, $prefix, &$userMap, &$groupMap) {
            // 1. Migrate Users
            foreach ($wpUsers as $wu) {
                $metas = ($wpUserMeta->get($wu->ID) ?? collect())->keyBy('meta_key');
                $caps = (string) ($metas->get($prefix . 'capabilities')?->meta_value ?? '');
                $profilePic = $metas->get('dsrp_profile_pic')?->meta_value;

                $role = str_contains($caps, 'administrator') ? User::ROLE_ADMIN : User::ROLE_RELAWAN;
                $email = $wu->user_email ?: "{$wu->user_login}@dsrp.local";

                $user = User::query()
                    ->where('wp_user_id', $wu->ID)
                    ->orWhere('email', $email)
                    ->first();

                if (! $user) {
                    $user = User::query()->create([
                        'name' => $wu->display_name ?: $wu->user_login,
                        'email' => $email,
                        'password' => Hash::make(Str::random(16)),
                        'role' => $role,
                        'profile_photo_path' => $profilePic,
                        'wp_user_id' => $wu->ID,
                        'is_active' => true,
                    ]);
                } else {
                    $user->update([
                        'wp_user_id' => $wu->ID,
                        'profile_photo_path' => $user->profile_photo_path ?: $profilePic,
                    ]);
                }

                $userMap[$wu->ID] = $user;
            }

            // 2. Migrate Halaqah Groups & promote Pembina role when appropriate
            foreach ($wpGroups as $wg) {
                $pembina = $userMap[$wg->pembina_id] ?? null;
                if ($pembina && $pembina->role === User::ROLE_RELAWAN) {
                    $pembina->update(['role' => User::ROLE_PEMBINA]);
                }

                $halaqah = Halaqah::query()->updateOrCreate(
                    ['wp_group_id' => $wg->id],
                    [
                        'name' => $wg->nama_kelompok,
                        'pembina_id' => $pembina?->id,
                    ]
                );

                $groupMap[$wg->id] = $halaqah;
            }

            // 3. Assign Relawan to Halaqah via dsrp_group_id usermeta
            foreach ($wpUsers as $wu) {
                $metas = ($wpUserMeta->get($wu->ID) ?? collect())->keyBy('meta_key');
                $wpGroupId = $metas->get('dsrp_group_id')?->meta_value;
                if ($wpGroupId && isset($groupMap[$wpGroupId], $userMap[$wu->ID])) {
                    $userMap[$wu->ID]->update(['halaqah_id' => $groupMap[$wpGroupId]->id]);
                }
            }

            // 4. Migrate Donations & normalize detail_donasi JSON into donation_items
            $packagesByName = DonationPackage::query()->get()->keyBy('name');
            $channelsByName = PaymentChannel::query()->get()->keyBy('name');

            foreach ($wpDonations as $wd) {
                if (Donation::query()->where('wp_donation_id', $wd->id)->exists()) {
                    continue;
                }

                $relawan = $userMap[(int) $wd->id_relawan] ?? null;
                $channelName = $wd->tujuan_transfer ?: 'Tunai';
                $channel = $channelsByName->get($channelName);
                $isPending = strcasecmp($channelName, 'Pending') === 0;

                $invoice = $wd->invoice ?: ('DSRP-WP-' . $wd->id);
                if (Donation::query()->where('invoice_number', $invoice)->exists()) {
                    $invoice .= '-WP' . $wd->id;
                }

                $donation = Donation::query()->create([
                    'invoice_number' => $invoice,
                    'source_channel' => Donation::SOURCE_RELAWAN,
                    'user_id' => $relawan?->id,
                    'relawan_name_snapshot' => $wd->nama_relawan,
                    'donation_date' => $wd->tanggal_donasi,
                    'input_at' => $wd->tanggal_input ?? $wd->tanggal_donasi,
                    'sumber_donasi' => $wd->sumber_donasi ?: 'Eksternal',
                    'payment_channel_id' => $channel?->id,
                    'payment_channel_name' => $channelName,
                    'total_amount' => (int) $wd->jumlah_donasi,
                    'donor_name' => $wd->nama_donatur ?: 'Hamba Allah',
                    'donor_phone' => $wd->nomor_hp,
                    'notes' => $wd->keterangan,
                    'proof_image_path' => $wd->bukti_transfer,
                    'verification_status' => $isPending ? Donation::STATUS_PENDING : Donation::STATUS_VERIFIED,
                    'wp_donation_id' => $wd->id,
                ]);

                $details = json_decode((string) $wd->detail_donasi, true);
                if (is_array($details) && count($details) > 0) {
                    foreach ($details as $item) {
                        $itemName = (string) ($item['jenis'] ?? 'Lainnya');
                        $qty = max(1, (int) ($item['qty'] ?? 1));
                        $subtotal = (int) ($item['subtotal'] ?? 0);
                        $unitPrice = (int) ($item['harga_satuan'] ?? ($subtotal > 0 ? intdiv($subtotal, $qty) : 0));

                        DonationItem::query()->create([
                            'donation_id' => $donation->id,
                            'donation_package_id' => $packagesByName->get($itemName)?->id,
                            'item_name' => $itemName,
                            'unit_price' => $unitPrice,
                            'qty' => $qty,
                            'subtotal' => $subtotal,
                        ]);
                    }
                } else {
                    $itemName = (string) ($wd->jenis_donasi ?: 'Infaq / Shodaqoh');
                    DonationItem::query()->create([
                        'donation_id' => $donation->id,
                        'donation_package_id' => $packagesByName->get($itemName)?->id,
                        'item_name' => $itemName,
                        'unit_price' => (int) $wd->jumlah_donasi,
                        'qty' => 1,
                        'subtotal' => (int) $wd->jumlah_donasi,
                    ]);
                }
            }

            // 5. Migrate Activity Logs (only when logs table is currently empty or matching count check)
            if (ActivityLog::query()->count() === 0) {
                foreach ($wpLogs as $wl) {
                    ActivityLog::query()->create([
                        'user_id' => $userMap[$wl->user_id]->id ?? null,
                        'username' => $wl->username,
                        'action' => 'wp_migrated',
                        'description' => (string) $wl->aktivitas,
                        'logged_at' => $wl->waktu ?? now(),
                    ]);
                }
            }
        });

        $this->info('Migrasi data WordPress ke Laravel MySQL selesai.');

        return self::SUCCESS;
    }
}
