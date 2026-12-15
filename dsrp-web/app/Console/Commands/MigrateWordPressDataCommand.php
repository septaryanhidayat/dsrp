<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\DonationItem;
use App\Models\DonationPackage;
use App\Models\Halaqah;
use App\Models\PaymentChannel;
use App\Models\User;
use App\Services\DonationService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class MigrateWordPressDataCommand extends Command
{
    protected $signature = 'dsrp:migrate-wordpress
        {--sql-file= : Path ke file dump SQL WordPress (mis. ../Database/berandad_wp848.sql)}
        {--uploads-dir= : Path ke folder wp-content/uploads lama untuk menarik foto relawan & bukti}
        {--host= : Host database MySQL WordPress lama}
        {--port= : Port database MySQL WordPress lama}
        {--database= : Nama database MySQL WordPress lama (opsional jika memakai --sql-file)}
        {--username= : Username database MySQL WordPress lama}
        {--password= : Password database MySQL WordPress lama}
        {--prefix=wpao_ : Prefix tabel WordPress}
        {--default-password= : Password awal opsional untuk akun baru hasil migrasi}
        {--keep-demo : Pertahankan data contoh MasterDataSeeder}
        {--dry-run : Simulasi migrasi tanpa menulis ke database baru}';

    protected $description = 'Migrasi idempoten data relawan, foto profil, kelompok halaqah, transaksi historis, dan log dari berandad_wp848 (.sql / MySQL)';

    public function handle(DonationService $donationService): int
    {
        $prefix = (string) $this->option('prefix');
        $dryRun = (bool) $this->option('dry-run');
        $database = $this->option('database');
        $sqlFile = $this->resolveSqlFilePath($this->option('sql-file'));
        $uploadsDir = $this->resolveUploadsDir($this->option('uploads-dir'));

        if ($database) {
            $loaded = $this->loadFromMysql((string) $database, $prefix);
        } elseif ($sqlFile !== null) {
            $this->info(($dryRun ? '[DRY RUN] ' : '') . "Membaca dump SQL WordPress dari: {$sqlFile} ...");
            $loaded = $this->loadFromSqlFile($sqlFile, $prefix);
        } else {
            $this->error('Sumber tidak ditemukan. Berikan --sql-file=../Database/berandad_wp848.sql atau --database=berandad_wp848.');

            return self::FAILURE;
        }

        if ($loaded === null) {
            return self::FAILURE;
        }

        /** @var Collection<int, object> $wpUsers */
        $wpUsers = $loaded['users'];
        /** @var Collection<int, Collection<int, object>> $wpUserMeta */
        $wpUserMeta = $loaded['usermeta'];
        /** @var Collection<int, object> $wpGroups */
        $wpGroups = $loaded['groups'];
        /** @var Collection<int, object> $wpDonations */
        $wpDonations = $loaded['donations'];
        /** @var Collection<int, object> $wpLogs */
        $wpLogs = $loaded['logs'];

        $this->line("Ditemukan: {$wpUsers->count()} user, {$wpGroups->count()} kelompok halaqah, {$wpDonations->count()} transaksi, {$wpLogs->count()} log.");
        $this->line('Folder uploads WordPress: ' . ($uploadsDir ?? '(tidak ditemukan, path foto dipertahankan apa adanya)'));

        if ($dryRun) {
            $this->info('Dry run selesai tanpa menulis perubahan ke database.');

            return self::SUCCESS;
        }

        $defaultPassword = (string) ($this->option('default-password') ?? '');
        $prehashedDefault = $defaultPassword !== '' ? Hash::make($defaultPassword) : null;
        if (function_exists('ini_set')) {
            @ini_set('memory_limit', '512M');
        }
        $userMap = [];
        $groupMap = [];
        $photosCopied = 0;
        $donationsCreated = 0;
        $galleryMaps = $this->loadRelawanGalleryMaps();
        $donationUserIds = $wpDonations->pluck('id_relawan')->map(fn ($id) => (int) $id)->flip()->all();

        DB::transaction(function () use (
            $wpUsers,
            $wpUserMeta,
            $wpGroups,
            $wpDonations,
            $wpLogs,
            $prefix,
            $uploadsDir,
            $prehashedDefault,
            $galleryMaps,
            $donationUserIds,
            &$userMap,
            &$groupMap,
            &$photosCopied,
            &$donationsCreated
        ) {
            // 1. Migrate Users & Profile Photos
            foreach ($wpUsers as $wu) {
                $metas = ($wpUserMeta->get((int) $wu->ID) ?? collect())->keyBy('meta_key');
                $caps = (string) ($metas->get($prefix . 'capabilities')?->meta_value ?? '');
                $wpGroupId = (int) ($metas->get('dsrp_group_id')?->meta_value ?? 0);
                $hasDonations = isset($donationUserIds[(int) $wu->ID]);

                if ($this->isLikelySpamUser($wu, $wpGroupId, $hasDonations)) {
                    User::query()
                        ->where('wp_user_id', (int) $wu->ID)
                        ->whereDoesntHave('donations')
                        ->update(['is_active' => false]);

                    continue;
                }

                $displayName = trim((string) ($wu->display_name ?: $wu->user_login));
                $dsrpPic = $metas->get('dsrp_profile_pic')?->meta_value;
                $umPhoto = $metas->get('profile_photo')?->meta_value;
                $syncedAvatar = $this->syncLegacyProfilePhoto((int) $wu->ID, $displayName, $dsrpPic, $umPhoto, $uploadsDir, $galleryMaps);
                if ($syncedAvatar && ! str_starts_with($syncedAvatar, 'http')) {
                    $photosCopied++;
                }

                $phone = $metas->get('billing_phone')?->meta_value
                    ?: $metas->get('phone_number')?->meta_value
                    ?: $metas->get('mobile_number')?->meta_value;

                $role = str_contains($caps, 'administrator') ? User::ROLE_ADMIN : User::ROLE_RELAWAN;
                $email = $wu->user_email ?: "{$wu->user_login}@dsrp.local";

                $cleanName = preg_replace('/[^a-z ]/', '', strtolower($displayName));
                $firstTwo = implode(' ', array_slice(array_values(array_filter(explode(' ', trim((string) $cleanName)))), 0, 2));
                $galleryCode = $galleryMaps['code_by_wp_id'][(int) $wu->ID]
                    ?? ($firstTwo !== '' ? ($galleryMaps['code_by_name'][$firstTwo] ?? null) : null);
                $fallbackCode = 'DS-' . (int) $wu->ID;
                $resolvedCode = $galleryCode ?: $fallbackCode;

                $user = User::query()
                    ->where('wp_user_id', (int) $wu->ID)
                    ->orWhere('email', $email)
                    ->first();

                if (! $user) {
                    $user = User::query()->create([
                        'name' => $displayName,
                        'email' => $email,
                        'password' => $prehashedDefault ?: Hash::make(Str::random(16)),
                        'role' => $role,
                        'phone' => $phone ? mb_substr((string) $phone, 0, 30) : null,
                        'profile_photo_path' => $syncedAvatar,
                        'wp_user_id' => (int) $wu->ID,
                        'volunteer_code' => $resolvedCode,
                        'is_active' => true,
                    ]);
                } else {
                    $curPhoto = $user->profile_photo_path;
                    $hasCustomUploadedPhoto = $curPhoto
                        && (str_starts_with($curPhoto, 'profile-photos/')
                            || (str_starts_with($curPhoto, 'avatars/') && ! str_starts_with($curPhoto, 'avatars/wp-')));
                    $curIsDeadWpUrl = $curPhoto && str_contains($curPhoto, 'wp-content/uploads');
                    $resolvedPhoto = (! $hasCustomUploadedPhoto && $syncedAvatar && (! $curPhoto || $curIsDeadWpUrl))
                        ? $syncedAvatar
                        : $curPhoto;

                    $curCode = trim((string) $user->volunteer_code);
                    $finalCode = $curCode !== '' && (! str_starts_with($curCode, 'DS-') || ! $galleryCode)
                        ? $curCode
                        : $resolvedCode;

                    $user->update([
                        'name' => $user->name ?: $displayName,
                        'wp_user_id' => (int) $wu->ID,
                        'volunteer_code' => $finalCode,
                        'phone' => $user->phone ?: ($phone ? mb_substr((string) $phone, 0, 30) : null),
                        'profile_photo_path' => $resolvedPhoto,
                    ]);
                }

                $userMap[(int) $wu->ID] = $user;
            }

            // 2. Migrate Halaqah Groups & promote Pembina role when appropriate
            foreach ($wpGroups as $wg) {
                $pembina = $userMap[(int) $wg->pembina_id] ?? null;
                if ($pembina && $pembina->role === User::ROLE_RELAWAN) {
                    $pembina->update(['role' => User::ROLE_PEMBINA]);
                }

                $halaqah = Halaqah::query()
                    ->where('wp_group_id', (int) $wg->id)
                    ->first()
                    ?? Halaqah::query()
                        ->whereNull('wp_group_id')
                        ->where('name', (string) $wg->nama_kelompok)
                        ->first();

                if ($halaqah) {
                    $halaqah->update([
                        'wp_group_id' => (int) $wg->id,
                        'name' => (string) $wg->nama_kelompok,
                        'pembina_id' => $pembina?->id,
                    ]);
                } else {
                    $halaqah = Halaqah::query()->create([
                        'wp_group_id' => (int) $wg->id,
                        'name' => (string) $wg->nama_kelompok,
                        'pembina_id' => $pembina?->id,
                    ]);
                }

                $groupMap[(int) $wg->id] = $halaqah;
            }

            // 3. Assign Relawan & Pembina to Halaqah via dsrp_group_id usermeta
            foreach ($wpUsers as $wu) {
                $metas = ($wpUserMeta->get((int) $wu->ID) ?? collect())->keyBy('meta_key');
                $wpGroupId = (int) ($metas->get('dsrp_group_id')?->meta_value ?? 0);
                if ($wpGroupId > 0 && isset($groupMap[$wpGroupId], $userMap[(int) $wu->ID]) && ! $userMap[(int) $wu->ID]->halaqah_id) {
                    $userMap[(int) $wu->ID]->update(['halaqah_id' => $groupMap[$wpGroupId]->id]);
                }
            }

            // Ensure every pembina who has no halaqah_id still appears under their managed group if desired
            foreach ($wpGroups as $wg) {
                $pembina = $userMap[(int) $wg->pembina_id] ?? null;
                if ($pembina && ! $pembina->halaqah_id && isset($groupMap[(int) $wg->id])) {
                    $pembina->update(['halaqah_id' => $groupMap[(int) $wg->id]->id]);
                }
            }

            // 4. Prune sample demo donations if real legacy donations are being imported
            if (! $this->option('keep-demo') && $wpDonations->isNotEmpty()) {
                Donation::query()->where('invoice_number', 'like', 'DSRP-26120%-DEMO-%')->delete();
            }

            // 5. Migrate Donations & normalize detail_donasi JSON into donation_items
            $packagesByName = DonationPackage::query()->get()->keyBy(fn (DonationPackage $p) => mb_strtolower(trim($p->name)));
            $channelsByName = PaymentChannel::query()->get()->keyBy(fn (PaymentChannel $c) => mb_strtolower(trim($c->name)));

            foreach ($wpDonations as $wd) {
                $existingDonation = Donation::query()->where('wp_donation_id', (int) $wd->id)->first();
                if ($existingDonation) {
                    if ($uploadsDir && $existingDonation->proof_image_path && str_starts_with($existingDonation->proof_image_path, 'http')) {
                        $syncedProof = $this->syncLegacyProofImage($wd->bukti_transfer ?? $existingDonation->proof_image_path, (int) $wd->id, $uploadsDir);
                        if ($syncedProof && ! str_starts_with($syncedProof, 'http')) {
                            $existingDonation->update(['proof_image_path' => $syncedProof]);
                        }
                    }

                    continue;
                }

                $relawan = $userMap[(int) $wd->id_relawan] ?? null;
                $channelName = trim((string) ($wd->tujuan_transfer ?: 'Tunai'));
                $channel = $channelsByName->get(mb_strtolower($channelName));
                $isPending = strcasecmp($channelName, 'Pending') === 0;

                $invoice = trim((string) ($wd->invoice ?: ('DSRP-WP-' . $wd->id)));
                if (Donation::query()->where('invoice_number', $invoice)->exists()) {
                    $invoice .= '-WP' . $wd->id;
                }

                $proofPath = $this->syncLegacyProofImage($wd->bukti_transfer ?? null, (int) $wd->id, $uploadsDir);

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
                    'proof_image_path' => $proofPath,
                    'verification_status' => $isPending ? Donation::STATUS_PENDING : Donation::STATUS_VERIFIED,
                    'wp_donation_id' => (int) $wd->id,
                ]);
                $donationsCreated++;

                $details = json_decode((string) $wd->detail_donasi, true);
                if (is_array($details) && count($details) > 0) {
                    foreach ($details as $item) {
                        $itemName = trim((string) ($item['jenis'] ?? 'Lainnya'));
                        $qty = max(1, (int) ($item['qty'] ?? 1));
                        $subtotal = (int) ($item['subtotal'] ?? 0);
                        $unitPrice = (int) ($item['harga_satuan'] ?? ($subtotal > 0 ? intdiv($subtotal, $qty) : 0));

                        DonationItem::query()->create([
                            'donation_id' => $donation->id,
                            'donation_package_id' => $packagesByName->get(mb_strtolower($itemName))?->id,
                            'item_name' => $itemName,
                            'unit_price' => $unitPrice,
                            'qty' => $qty,
                            'subtotal' => $subtotal,
                        ]);
                    }
                } else {
                    $itemName = trim((string) ($wd->jenis_donasi ?: 'Infaq / Shodaqoh'));
                    DonationItem::query()->create([
                        'donation_id' => $donation->id,
                        'donation_package_id' => $packagesByName->get(mb_strtolower($itemName))?->id,
                        'item_name' => $itemName,
                        'unit_price' => (int) $wd->jumlah_donasi,
                        'qty' => 1,
                        'subtotal' => (int) $wd->jumlah_donasi,
                    ]);
                }
            }

            // 6. Migrate recent Activity Logs cleanly
            if (! ActivityLog::query()->where('action', 'wp_migrated')->exists()) {
                $now = now();
                $batch = [];
                foreach ($wpLogs->take(-1000) as $wl) {
                    $batch[] = [
                        'user_id' => $userMap[(int) ($wl->user_id ?? 0)]->id ?? null,
                        'username' => mb_substr((string) ($wl->username ?? 'System'), 0, 100),
                        'action' => 'wp_migrated',
                        'description' => (string) ($wl->aktivitas ?? ''),
                        'logged_at' => $wl->waktu ?? $now,
                    ];
                }
                foreach (array_chunk($batch, 250) as $chunk) {
                    ActivityLog::query()->insert($chunk);
                }
            }

            // 7. Recalculate Campaign collected_amount from linked DonationItems & web donations
            $packageSums = DonationItem::query()
                ->join('donations', 'donations.id', '=', 'donation_items.donation_id')
                ->whereNotNull('donation_items.donation_package_id')
                ->where('donations.verification_status', '!=', Donation::STATUS_REJECTED)
                ->groupBy('donation_items.donation_package_id')
                ->selectRaw('donation_items.donation_package_id as pkg_id, SUM(donation_items.subtotal) as total')
                ->pluck('total', 'pkg_id');

            $directCampaignSums = Donation::query()
                ->whereNotNull('campaign_id')
                ->where('verification_status', '!=', Donation::STATUS_REJECTED)
                ->groupBy('campaign_id')
                ->selectRaw('campaign_id, SUM(total_amount) as total')
                ->pluck('total', 'campaign_id');

            foreach (Campaign::query()->get() as $campaign) {
                $pkgTotal = $campaign->donation_package_id ? (int) ($packageSums[$campaign->donation_package_id] ?? 0) : 0;
                $directTotal = (int) ($directCampaignSums[$campaign->id] ?? 0);
                $syncedAmount = max($pkgTotal, $directTotal);
                if ($syncedAmount > 0) {
                    $campaign->update(['collected_amount' => $syncedAmount]);
                }
            }
        });

        $donationService->clearAggregateCache();

        $this->info("Migrasi selesai! Foto relawan tersinkron: {$photosCopied}, transaksi baru diimpor: {$donationsCreated}.");

        return self::SUCCESS;
    }

    private function resolveSqlFilePath(?string $explicit): ?string
    {
        if ($explicit) {
            return is_file($explicit) ? $explicit : null;
        }

        foreach ([
            base_path('../Database/berandad_wp848.sql'),
            storage_path('app/berandad_wp848.sql'),
        ] as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function resolveUploadsDir(?string $explicit): ?string
    {
        if ($explicit && is_dir($explicit)) {
            return rtrim($explicit, "/\\");
        }

        $home = $_SERVER['HOME'] ?? getenv('HOME') ?: '';
        $candidates = array_filter([
            base_path('../wp-content/uploads'),
            $home ? "{$home}/wp-content/uploads" : null,
            $home ? "{$home}/dsrp.or.id/wp-content/uploads" : null,
            $home ? "{$home}/public_html/wp-content/uploads" : null,
            $home ? "{$home}/public_html/dsrp.or.id/wp-content/uploads" : null,
            '/home/berandad/wp-content/uploads',
            '/home/berandad/dsrp.or.id/wp-content/uploads',
            '/home/berandad/public_html/wp-content/uploads',
        ]);

        foreach ($candidates as $candidate) {
            if (is_dir($candidate)) {
                return rtrim($candidate, "/\\");
            }
        }

        return null;
    }

    /**
     * @return array<string, Collection>|null
     */
    private function loadFromMysql(string $database, string $prefix): ?array
    {
        $mysqlCfg = config('database.connections.mysql', []);
        Config::set('database.connections.wp_legacy', [
            'driver' => 'mysql',
            'host' => $this->option('host') ?: ($mysqlCfg['host'] ?? '127.0.0.1'),
            'port' => $this->option('port') ?: ($mysqlCfg['port'] ?? '3306'),
            'database' => $database,
            'username' => $this->option('username') ?: ($mysqlCfg['username'] ?? 'root'),
            'password' => $this->option('password') ?? ($mysqlCfg['password'] ?? ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
        ]);

        try {
            $wp = DB::connection('wp_legacy');
            $wp->getPdo();
        } catch (Throwable $e) {
            $this->error('Gagal terhubung ke MySQL WordPress: ' . $e->getMessage());

            return null;
        }

        return [
            'users' => $wp->table("{$prefix}users")->get(),
            'usermeta' => $wp->table("{$prefix}usermeta")
                ->whereIn('meta_key', [
                    $prefix . 'capabilities',
                    'dsrp_group_id',
                    'dsrp_profile_pic',
                    'profile_photo',
                    'billing_phone',
                    'phone_number',
                    'mobile_number',
                ])
                ->get()
                ->groupBy('user_id'),
            'groups' => $wp->table("{$prefix}rekap_kelompok")->get(),
            'donations' => $wp->table("{$prefix}rekap_relawan")->orderBy('id')->get(),
            'logs' => $wp->table("{$prefix}rekap_logs")->orderBy('id')->get(),
        ];
    }

    /**
     * Stream-parses the target WordPress tables directly from berandad_wp848.sql without external MySQL.
     *
     * @return array<string, Collection>|null
     */
    private function loadFromSqlFile(string $sqlPath, string $prefix): ?array
    {
        $fh = fopen($sqlPath, 'r');
        if (! $fh) {
            $this->error("Tidak dapat membuka file SQL: {$sqlPath}");

            return null;
        }

        $targetTables = [
            "{$prefix}users" => 'users',
            "{$prefix}usermeta" => 'usermeta',
            "{$prefix}rekap_kelompok" => 'groups',
            "{$prefix}rekap_relawan" => 'donations',
            "{$prefix}rekap_logs" => 'logs',
        ];

        $metaKeep = [
            $prefix . 'capabilities',
            'dsrp_group_id',
            'dsrp_profile_pic',
            'profile_photo',
            'billing_phone',
            'phone_number',
            'mobile_number',
        ];

        $parsed = [
            'users' => [],
            'usermeta' => [],
            'groups' => [],
            'donations' => [],
            'logs' => [],
        ];

        while (($line = fgets($fh)) !== false) {
            $trim = trim($line);
            foreach ($targetTables as $sqlTable => $bucket) {
                if (str_starts_with($trim, "INSERT INTO `{$sqlTable}`")) {
                    $buf = $trim;
                    while (! str_ends_with(trim($buf), ';') && ($nxt = fgets($fh)) !== false) {
                        $buf .= "\n" . trim($nxt);
                    }

                    $tuples = $this->parseSqlTuples($buf);
                    foreach ($tuples as $row) {
                        if ($bucket === 'users' && count($row) >= 10) {
                            $parsed['users'][] = (object) [
                                'ID' => (int) $row[0],
                                'user_login' => (string) $row[1],
                                'user_email' => (string) $row[4],
                                'display_name' => (string) $row[9],
                            ];
                        } elseif ($bucket === 'usermeta' && count($row) >= 4) {
                            $metaKey = (string) $row[2];
                            if (in_array($metaKey, $metaKeep, true)) {
                                $parsed['usermeta'][] = (object) [
                                    'umeta_id' => (int) $row[0],
                                    'user_id' => (int) $row[1],
                                    'meta_key' => $metaKey,
                                    'meta_value' => $row[3],
                                ];
                            }
                        } elseif ($bucket === 'groups' && count($row) >= 4) {
                            $parsed['groups'][] = (object) [
                                'id' => (int) $row[0],
                                'nama_kelompok' => (string) $row[1],
                                'pembina_id' => (int) $row[2],
                                'nama_pembina' => $row[3],
                            ];
                        } elseif ($bucket === 'donations' && count($row) >= 15) {
                            $parsed['donations'][] = (object) [
                                'id' => (int) $row[0],
                                'tanggal_donasi' => $row[1],
                                'id_relawan' => $row[2],
                                'nama_relawan' => $row[3],
                                'jenis_donasi' => $row[4],
                                'jumlah_donasi' => (int) $row[5],
                                'invoice' => $row[6],
                                'nama_donatur' => $row[7],
                                'nomor_hp' => $row[8],
                                'keterangan' => $row[9],
                                'bukti_transfer' => $row[10],
                                'sumber_donasi' => $row[11],
                                'tanggal_input' => $row[12],
                                'tujuan_transfer' => $row[13],
                                'detail_donasi' => $row[14],
                            ];
                        } elseif ($bucket === 'logs' && count($row) >= 5) {
                            $parsed['logs'][] = (object) [
                                'id' => (int) $row[0],
                                'user_id' => $row[1] !== null ? (int) $row[1] : null,
                                'username' => $row[2],
                                'aktivitas' => $row[3],
                                'waktu' => $row[4],
                            ];
                        }
                    }

                    break;
                }
            }
        }

        fclose($fh);

        return [
            'users' => collect($parsed['users']),
            'usermeta' => collect($parsed['usermeta'])->groupBy('user_id'),
            'groups' => collect($parsed['groups']),
            'donations' => collect($parsed['donations'])->sortBy('id')->values(),
            'logs' => collect($parsed['logs'])->sortBy('id')->values(),
        ];
    }

    /**
     * @return array<int, array<int, string|null>>
     */
    private function parseSqlTuples(string $insertSql): array
    {
        $pos = stripos($insertSql, 'VALUES');
        if ($pos === false) {
            return [];
        }

        $s = substr($insertSql, $pos + 6);
        $len = strlen($s);
        $rows = [];
        $i = 0;

        while ($i < $len) {
            while ($i < $len && $s[$i] !== '(') {
                $i++;
            }
            if ($i >= $len) {
                break;
            }
            $i++;
            $row = [];

            while ($i < $len) {
                while ($i < $len && ($s[$i] === ' ' || $s[$i] === "\n" || $s[$i] === "\r" || $s[$i] === "\t")) {
                    $i++;
                }
                if ($i >= $len) {
                    break;
                }
                if ($s[$i] === ')') {
                    $i++;
                    break;
                }

                if ($s[$i] === '\'') {
                    $i++;
                    $val = '';
                    while ($i < $len) {
                        $ch = $s[$i];
                        if ($ch === '\\' && $i + 1 < $len) {
                            $next = $s[$i + 1];
                            $map = ['n' => "\n", 'r' => "\r", 't' => "\t", '\\' => '\\', '\'' => '\'', '"' => '"', '0' => "\0"];
                            $val .= $map[$next] ?? $next;
                            $i += 2;
                        } elseif ($ch === '\'' && $i + 1 < $len && $s[$i + 1] === '\'') {
                            $val .= '\'';
                            $i += 2;
                        } elseif ($ch === '\'') {
                            $i++;
                            break;
                        } else {
                            $val .= $ch;
                            $i++;
                        }
                    }
                    $row[] = $val;
                } else {
                    $start = $i;
                    while ($i < $len && $s[$i] !== ',' && $s[$i] !== ')') {
                        $i++;
                    }
                    $raw = trim(substr($s, $start, $i - $start));
                    $row[] = strtoupper($raw) === 'NULL' ? null : $raw;
                }

                while ($i < $len && ($s[$i] === ' ' || $s[$i] === "\n" || $s[$i] === "\r")) {
                    $i++;
                }
                if ($i < $len && $s[$i] === ',') {
                    $i++;
                } elseif ($i < $len && $s[$i] === ')') {
                    $i++;
                    break;
                }
            }

            if ($row !== []) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    private function isLikelySpamUser(object $wu, int $wpGroupId, bool $hasDonations): bool
    {
        if ($wpGroupId > 0 || $hasDonations) {
            return false;
        }

        $login = strtolower((string) ($wu->user_login ?? ''));
        $email = strtolower((string) ($wu->user_email ?? ''));
        $name = trim((string) ($wu->display_name ?? ''));

        if (str_starts_with($login, 'nxum_')) {
            return true;
        }

        foreach (['@kaaner.com', '@oactli.com', '@sorok4.fun', '@blog.net.gr'] as $spamDomain) {
            if (str_ends_with($email, $spamDomain)) {
                return true;
            }
        }

        // Catch duplicated single-word CamelCase bot handles (e.g. "GeorgeLenly GeorgeLenly")
        $parts = preg_split('/\s+/', $name) ?: [];
        if (count($parts) === 2 && $parts[0] === $parts[1] && preg_match('/^[A-Z][a-z]+[A-Z][a-z]+$/', $parts[0])) {
            return true;
        }

        // Known WP spam domains/usernames from 2026 registration spam wave
        if (in_array($login, ['devinfullerton', 'gabriel2574', 'yanella3ul', 'marcykirton99', 'oloevonne334471'], true)) {
            return true;
        }

        return false;
    }

    /**
     * @return array{by_wp_id: array<int, string>, by_name: array<string, string>, code_by_wp_id: array<int, string>, code_by_name: array<string, string>}
     */
    private function loadRelawanGalleryMaps(): array
    {
        $jsonPath = database_path('data/relawan-gallery.json');
        if (! is_file($jsonPath)) {
            return ['by_wp_id' => [], 'by_name' => [], 'code_by_wp_id' => [], 'code_by_name' => []];
        }

        $items = json_decode((string) file_get_contents($jsonPath), true);
        if (! is_array($items)) {
            return ['by_wp_id' => [], 'by_name' => [], 'code_by_wp_id' => [], 'code_by_name' => []];
        }

        $byWpId = [];
        $byName = [];
        $codeByWpId = [];
        $codeByName = [];

        foreach ($items as $item) {
            $avatar = $item['avatar_image'] ?? null;
            $code = $item['volunteer_code'] ?? null;

            $clean = preg_replace('/[^a-z ]/', '', strtolower((string) ($item['name'] ?? '')));
            $firstTwo = implode(' ', array_slice(array_values(array_filter(explode(' ', trim((string) $clean)))), 0, 2));

            foreach ($item['wp_user_ids'] ?? [] as $uid) {
                if ($avatar) {
                    $byWpId[(int) $uid] = $avatar;
                }
                if ($code) {
                    $codeByWpId[(int) $uid] = $code;
                }
            }

            if ($firstTwo !== '') {
                if ($avatar) {
                    $byName[$firstTwo] = $avatar;
                }
                if ($code) {
                    $codeByName[$firstTwo] = $code;
                }
            }
        }

        return [
            'by_wp_id' => $byWpId,
            'by_name' => $byName,
            'code_by_wp_id' => $codeByWpId,
            'code_by_name' => $codeByName,
        ];
    }

    private function resolveSafeLegacyImagePath(string $baseUploadsDir, string $relativeCandidate): ?string
    {
        $realBase = realpath($baseUploadsDir);
        if (! $realBase) {
            return null;
        }
        $cleanRel = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativeCandidate), DIRECTORY_SEPARATOR);
        $realCand = realpath($realBase . DIRECTORY_SEPARATOR . $cleanRel);
        if (! $realCand || ! is_file($realCand)) {
            return null;
        }
        if (! str_starts_with($realCand, $realBase . DIRECTORY_SEPARATOR)) {
            return null;
        }
        $ext = strtolower(pathinfo($realCand, PATHINFO_EXTENSION));
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            return null;
        }

        return $realCand;
    }

    /**
     * @param  array{by_wp_id: array<int, string>, by_name: array<string, string>, code_by_wp_id?: array<int, string>, code_by_name?: array<string, string>}  $galleryMaps
     */
    private function syncLegacyProfilePhoto(int $wpUserId, string $displayName, ?string $dsrpPic, ?string $umPhoto, ?string $uploadsDir, array $galleryMaps): ?string
    {
        $sourcePath = null;

        if ($uploadsDir) {
            $umThumb = null;
            foreach (['profile_photo-190x190.jpg', $umPhoto, 'profile_photo.jpg', 'profile_photo.png'] as $candFile) {
                if (! $candFile) {
                    continue;
                }
                $safeUm = $this->resolveSafeLegacyImagePath($uploadsDir, "ultimatemember/{$wpUserId}/" . basename((string) $candFile));
                if ($safeUm) {
                    $umThumb = $safeUm;
                    break;
                }
            }

            if ($dsrpPic && preg_match('#wp-content/uploads/(.+)$#i', $dsrpPic, $m)) {
                $cand = $this->resolveSafeLegacyImagePath($uploadsDir, $m[1]);
                if ($cand) {
                    // Use cropped UM avatar when raw upload is huge DSLR > 4 MB
                    $sourcePath = (filesize($cand) > 4 * 1024 * 1024 && $umThumb) ? $umThumb : $cand;
                }
            }

            $sourcePath ??= $umThumb;
        }

        if ($sourcePath) {
            $ext = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION) ?: 'jpg');
            $targetRel = "avatars/wp-{$wpUserId}.jpg";
            $optimized = $this->resizeImageToJpeg($sourcePath, 420);
            if ($optimized !== null) {
                Storage::disk('public')->put($targetRel, $optimized);

                return $targetRel;
            }

            $rawRel = "avatars/wp-{$wpUserId}.{$ext}";
            Storage::disk('public')->put($rawRel, (string) file_get_contents($sourcePath));

            return $rawRel;
        }

        // Fall back to curated public Relawan portrait avatars when WP upload is absent
        if (isset($galleryMaps['by_wp_id'][$wpUserId])) {
            return $galleryMaps['by_wp_id'][$wpUserId];
        }

        $cleanName = preg_replace('/[^a-z ]/', '', strtolower($displayName));
        $firstTwo = implode(' ', array_slice(array_values(array_filter(explode(' ', trim((string) $cleanName)))), 0, 2));
        if ($firstTwo !== '' && isset($galleryMaps['by_name'][$firstTwo])) {
            return $galleryMaps['by_name'][$firstTwo];
        }

        return $dsrpPic ?: null;
    }

    private function syncLegacyProofImage(?string $rawProof, int $wpDonationId, ?string $uploadsDir): ?string
    {
        if (! $rawProof) {
            return null;
        }

        if ($uploadsDir && preg_match('#wp-content/uploads/(.+)$#i', $rawProof, $m)) {
            $cand = $this->resolveSafeLegacyImagePath($uploadsDir, $m[1]);
            if ($cand) {
                $ext = strtolower(pathinfo($cand, PATHINFO_EXTENSION));
                $base = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($cand, PATHINFO_FILENAME));
                $targetRel = "proofs/wp/{$wpDonationId}-{$base}.{$ext}";
                if (! Storage::disk('public')->exists($targetRel)) {
                    Storage::disk('public')->put($targetRel, (string) file_get_contents($cand));
                }

                return $targetRel;
            }
        }

        return $rawProof;
    }

    private function resizeImageToJpeg(string $filePath, int $maxDim): ?string
    {
        if (! extension_loaded('gd')) {
            return null;
        }

        $info = @getimagesize($filePath);
        if (! is_array($info)) {
            return null;
        }

        [$w, $h, $type] = $info;
        if (($w * $h) > 16000000) {
            return null;
        }
        $src = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($filePath),
            IMAGETYPE_PNG => @imagecreatefrompng($filePath),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($filePath) : null,
            default => null,
        };

        if (! $src) {
            return null;
        }

        $scale = ($w > $maxDim || $h > $maxDim) ? min($maxDim / $w, $maxDim / $h) : 1.0;
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));

        $dst = imagecreatetruecolor($nw, $nh);
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefill($dst, 0, 0, $white);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        imagejpeg($dst, null, 85);
        $bytes = ob_get_clean();

        imagedestroy($src);
        imagedestroy($dst);

        return is_string($bytes) && $bytes !== '' ? $bytes : null;
    }
}
