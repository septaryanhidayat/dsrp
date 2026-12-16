<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\Campaign;
use App\Models\DonationPackage;
use App\Models\HeroBanner;
use App\Models\PaymentChannel;
use App\Models\Setting;
use App\Models\VolunteerCard;
use App\Support\MediaUrl;
use App\Support\RichText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MasterContentController extends Controller
{
    public function index(Request $request): View
    {
        $editBanner = $request->integer('edit_banner') > 0
            ? HeroBanner::query()->find($request->integer('edit_banner'))
            : null;
        $editPackage = $request->integer('edit_package') > 0
            ? DonationPackage::query()->find($request->integer('edit_package'))
            : null;
        $editChannel = $request->integer('edit_channel') > 0
            ? PaymentChannel::query()->find($request->integer('edit_channel'))
            : null;
        $editCampaign = $request->integer('edit_campaign') > 0
            ? Campaign::query()->find($request->integer('edit_campaign'))
            : null;
        $editArticle = $request->integer('edit_article') > 0
            ? Article::query()->find($request->integer('edit_article'))
            : null;
        $editVolunteer = $request->integer('edit_volunteer') > 0
            ? VolunteerCard::query()->find($request->integer('edit_volunteer'))
            : null;

        $activeTab = $request->string('tab')->toString();
        if ($activeTab === '') {
            if ($editBanner) {
                $activeTab = 'banners';
            } elseif ($editPackage) {
                $activeTab = 'packages';
            } elseif ($editChannel) {
                $activeTab = 'channels';
            } elseif ($editCampaign) {
                $activeTab = 'campaigns';
            } elseif ($editArticle) {
                $activeTab = 'articles';
            } elseif ($editVolunteer) {
                $activeTab = 'volunteers';
            } else {
                $activeTab = 'campaigns';
            }
        }

        return view('admin.master.index', [
            'activeTab' => $activeTab,
            'banners' => HeroBanner::query()->orderBy('sort_order')->orderBy('id')->get(),
            'packages' => DonationPackage::query()->orderBy('sort_order')->orderBy('id')->get(),
            'channels' => PaymentChannel::query()->orderBy('sort_order')->orderBy('id')->get(),
            'campaigns' => Campaign::query()->with('donationPackage:id,name')->latest('id')->get(),
            'articles' => Article::query()->latest('id')->get(),
            'volunteers' => VolunteerCard::query()->orderBy('sort_order')->orderBy('id')->get(),
            'aboutSettings' => [
                'institution_name' => Setting::getValue('institution_name', 'Dompet Sosial Robbani Peduli'),
                'about_headline' => Setting::getValue('about_headline', 'Menyalurkan Amanah Kebaikan untuk Umat'),
                'about_description' => Setting::getValue('about_description', ''),
                'institution_address' => Setting::getValue('institution_address', ''),
                'institution_whatsapp' => Setting::getValue('institution_whatsapp', ''),
                'institution_bank_info' => Setting::getValue('institution_bank_info', ''),
                'about_program_card_enabled' => Setting::getValue('about_program_card_enabled', '1'),
                'about_program_card_title' => Setting::getValue('about_program_card_title', 'Daftar Program ZISWAF DSRP 1447 H'),
                'about_program_card_description' => Setting::getValue('about_program_card_description', ''),
                'about_program_card_image_url' => MediaUrl::resolve(Setting::getValue('about_program_card_image', 'images/program-ziswaf-1447h.jpeg')) ?: asset('images/program-ziswaf-1447h.jpeg'),
                'about_strategy_card_enabled' => Setting::getValue('about_strategy_card_enabled', '1'),
                'about_strategy_card_title' => Setting::getValue('about_strategy_card_title', 'Strategi Pemenangan ZISWAF'),
                'about_strategy_card_description' => Setting::getValue('about_strategy_card_description', ''),
                'about_strategy_card_image_url' => MediaUrl::resolve(Setting::getValue('about_strategy_card_image', 'images/info-grafis-2026.png')) ?: asset('images/info-grafis-2026.png'),
            ],
            'editBanner' => $editBanner,
            'editPackage' => $editPackage,
            'editChannel' => $editChannel,
            'editCampaign' => $editCampaign,
            'editArticle' => $editArticle,
            'editVolunteer' => $editVolunteer,
        ]);
    }

    // =========================================================================
    // HERO BANNERS
    // =========================================================================
    public function storeBanner(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'link_url' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $path = $request->file('image')->store('banners', 'public');

        HeroBanner::query()->create([
            'title' => $v['title'],
            'link_url' => $v['link_url'] ?? null,
            'image_path' => $path,
            'sort_order' => $v['sort_order'] ?? (HeroBanner::query()->count() + 1),
            'is_active' => true,
        ]);

        ActivityLog::record($request->user(), 'admin_create_banner', "Menambah banner hero {$v['title']}");

        return redirect()->route('admin.master.index', ['tab' => 'banners'])->with('success', "Banner {$v['title']} ditambahkan.");
    }

    public function updateBanner(Request $request, HeroBanner $banner): RedirectResponse
    {
        $v = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'link_url' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $imagePath = $banner->image_path;
        if ($request->hasFile('image')) {
            $this->deleteCustomPublicFile($imagePath);
            $imagePath = $request->file('image')->store('banners', 'public');
        }

        $banner->update([
            'title' => $v['title'],
            'link_url' => $v['link_url'] ?? null,
            'image_path' => $imagePath,
            'sort_order' => $v['sort_order'] ?? $banner->sort_order,
            'is_active' => $request->boolean('is_active'),
        ]);

        ActivityLog::record($request->user(), 'admin_update_banner', "Mengubah banner hero {$banner->title}");

        return redirect()->route('admin.master.index', ['tab' => 'banners'])->with('success', "Banner {$banner->title} diperbarui.");
    }

    public function toggleBanner(HeroBanner $banner): RedirectResponse
    {
        $banner->update(['is_active' => ! $banner->is_active]);

        return redirect()->route('admin.master.index', ['tab' => 'banners'])->with('success', "Status banner {$banner->title} diperbarui.");
    }

    public function destroyBanner(Request $request, HeroBanner $banner): RedirectResponse
    {
        $title = $banner->title;
        $this->deleteCustomPublicFile($banner->image_path);
        $banner->delete();

        ActivityLog::record($request->user(), 'admin_delete_banner', "Menghapus banner hero {$title}");

        return redirect()->route('admin.master.index', ['tab' => 'banners'])->with('success', "Banner {$title} dihapus.");
    }

    // =========================================================================
    // DONATION PACKAGES
    // =========================================================================
    public function storePackage(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:donation_packages,name'],
            'default_price' => ['required', 'integer', 'min:0'],
            'category' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        DonationPackage::query()->create([
            'name' => $v['name'],
            'slug' => $this->uniquePackageSlug($v['name']),
            'default_price' => $v['default_price'],
            'category' => $v['category'],
            'description' => RichText::sanitizeHtml($v['description'] ?? '') ?: null,
            'is_active' => true,
            'sort_order' => $v['sort_order'] ?? (DonationPackage::query()->count() + 1),
        ]);

        ActivityLog::record($request->user(), 'admin_create_package', "Tambah paket donasi {$v['name']}");

        return redirect()->route('admin.master.index', ['tab' => 'packages'])->with('success', "Program {$v['name']} ditambahkan.");
    }

    public function updatePackage(Request $request, DonationPackage $package): RedirectResponse
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('donation_packages', 'name')->ignore($package->id)],
            'default_price' => ['required', 'integer', 'min:0'],
            'category' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $package->update([
            'name' => $v['name'],
            'slug' => $this->uniquePackageSlug($v['name'], $package->id),
            'default_price' => $v['default_price'],
            'category' => $v['category'],
            'description' => RichText::sanitizeHtml($v['description'] ?? '') ?: null,
            'sort_order' => $v['sort_order'] ?? $package->sort_order,
            'is_active' => $request->boolean('is_active'),
        ]);

        ActivityLog::record($request->user(), 'admin_update_package', "Mengubah paket donasi {$package->name}");

        return redirect()->route('admin.master.index', ['tab' => 'packages'])->with('success', "Paket {$package->name} diperbarui.");
    }

    public function togglePackage(DonationPackage $package): RedirectResponse
    {
        $package->update(['is_active' => ! $package->is_active]);

        return redirect()->route('admin.master.index', ['tab' => 'packages'])->with('success', "Status paket {$package->name} diperbarui.");
    }

    public function destroyPackage(Request $request, DonationPackage $package): RedirectResponse
    {
        $name = $package->name;
        $package->delete();
        ActivityLog::record($request->user(), 'admin_delete_package', "Menghapus paket donasi {$name}");

        return redirect()->route('admin.master.index', ['tab' => 'packages'])->with('success', "Paket {$name} dihapus.");
    }

    // =========================================================================
    // PAYMENT CHANNELS
    // =========================================================================
    public function storeChannel(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:payment_channels,name'],
            'code' => ['required', 'string', 'max:50', 'unique:payment_channels,code'],
            'account_number' => ['nullable', 'string', 'max:100'],
            'account_name' => ['nullable', 'string', 'max:150'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        PaymentChannel::query()->create([
            'name' => $v['name'],
            'code' => $v['code'],
            'account_number' => $v['account_number'] ?? null,
            'account_name' => $v['account_name'] ?? null,
            'is_pending_status' => $request->boolean('is_pending_status'),
            'is_active' => true,
            'sort_order' => $v['sort_order'] ?? (PaymentChannel::query()->count() + 1),
        ]);

        ActivityLog::record($request->user(), 'admin_create_channel', "Tambah kanal pembayaran {$v['name']}");

        return redirect()->route('admin.master.index', ['tab' => 'channels'])->with('success', "Kanal pembayaran {$v['name']} ditambahkan.");
    }

    public function updateChannel(Request $request, PaymentChannel $channel): RedirectResponse
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('payment_channels', 'name')->ignore($channel->id)],
            'code' => ['required', 'string', 'max:50', Rule::unique('payment_channels', 'code')->ignore($channel->id)],
            'account_number' => ['nullable', 'string', 'max:100'],
            'account_name' => ['nullable', 'string', 'max:150'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'is_pending_status' => ['nullable', 'boolean'],
        ]);

        $channel->update([
            'name' => $v['name'],
            'code' => $v['code'],
            'account_number' => $v['account_number'] ?? null,
            'account_name' => $v['account_name'] ?? null,
            'sort_order' => $v['sort_order'] ?? $channel->sort_order,
            'is_active' => $request->boolean('is_active'),
            'is_pending_status' => $request->boolean('is_pending_status'),
        ]);

        ActivityLog::record($request->user(), 'admin_update_channel', "Mengubah kanal pembayaran {$channel->name}");

        return redirect()->route('admin.master.index', ['tab' => 'channels'])->with('success', "Kanal {$channel->name} diperbarui.");
    }

    public function toggleChannel(PaymentChannel $channel): RedirectResponse
    {
        $channel->update(['is_active' => ! $channel->is_active]);

        return redirect()->route('admin.master.index', ['tab' => 'channels'])->with('success', "Status kanal {$channel->name} diperbarui.");
    }

    public function destroyChannel(Request $request, PaymentChannel $channel): RedirectResponse
    {
        $name = $channel->name;
        $channel->delete();
        ActivityLog::record($request->user(), 'admin_delete_channel', "Menghapus kanal pembayaran {$name}");

        return redirect()->route('admin.master.index', ['tab' => 'channels'])->with('success', "Kanal {$name} dihapus.");
    }

    // =========================================================================
    // CAMPAIGNS
    // =========================================================================
    public function storeCampaign(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'donation_package_id' => ['nullable', 'exists:donation_packages,id'],
            'target_amount' => ['required', 'integer', 'min:0'],
            'collected_amount' => ['nullable', 'integer', 'min:0'],
            'summary' => ['nullable', 'string', 'max:500'],
            'content' => ['nullable', 'string'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'is_featured' => ['nullable', 'boolean'],
        ]);

        $cover = $request->hasFile('cover_image')
            ? $request->file('cover_image')->store('campaigns', 'public')
            : null;

        $cleanSummary = RichText::sanitizeHtml($v['summary'] ?? '') ?: null;
        $cleanContent = RichText::sanitizeHtml($v['content'] ?? $v['summary'] ?? '') ?: null;

        Campaign::query()->create([
            'title' => $v['title'],
            'slug' => Str::slug($v['title']) . '-' . Str::lower(Str::random(4)),
            'donation_package_id' => $v['donation_package_id'] ?? null,
            'summary' => $cleanSummary ? RichText::plainSummary($cleanSummary, 300) : null,
            'content' => $cleanContent,
            'cover_image' => $cover,
            'target_amount' => $v['target_amount'],
            'collected_amount' => $v['collected_amount'] ?? 0,
            'start_date' => now()->toDateString(),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => true,
            'created_by' => $request->user()->id,
        ]);

        ActivityLog::record($request->user(), 'admin_create_campaign', "Tambah campaign {$v['title']}");

        return redirect()->route('admin.master.index', ['tab' => 'campaigns'])->with('success', "Campaign {$v['title']} dipublikasikan.");
    }

    public function updateCampaign(Request $request, Campaign $campaign): RedirectResponse
    {
        $v = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'donation_package_id' => ['nullable', 'exists:donation_packages,id'],
            'target_amount' => ['required', 'integer', 'min:0'],
            'collected_amount' => ['nullable', 'integer', 'min:0'],
            'summary' => ['nullable', 'string', 'max:500'],
            'content' => ['nullable', 'string'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $cover = $campaign->cover_image;
        if ($request->hasFile('cover_image')) {
            $this->deleteCustomPublicFile($cover);
            $cover = $request->file('cover_image')->store('campaigns', 'public');
        }

        $cleanSummary = RichText::sanitizeHtml($v['summary'] ?? '') ?: null;
        $cleanContent = RichText::sanitizeHtml($v['content'] ?? $v['summary'] ?? '') ?: null;

        $campaign->update([
            'title' => $v['title'],
            'donation_package_id' => $v['donation_package_id'] ?? null,
            'summary' => $cleanSummary ? RichText::plainSummary($cleanSummary, 300) : null,
            'content' => $cleanContent,
            'cover_image' => $cover,
            'target_amount' => $v['target_amount'],
            'collected_amount' => $v['collected_amount'] ?? $campaign->collected_amount,
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
        ]);

        ActivityLog::record($request->user(), 'admin_update_campaign', "Mengubah campaign {$campaign->title}");

        return redirect()->route('admin.master.index', ['tab' => 'campaigns'])->with('success', "Campaign {$campaign->title} diperbarui.");
    }

    public function toggleCampaign(Campaign $campaign): RedirectResponse
    {
        $campaign->update(['is_active' => ! $campaign->is_active]);

        return redirect()->route('admin.master.index', ['tab' => 'campaigns'])->with('success', "Status campaign {$campaign->title} diperbarui.");
    }

    public function destroyCampaign(Request $request, Campaign $campaign): RedirectResponse
    {
        $title = $campaign->title;
        $this->deleteCustomPublicFile($campaign->cover_image);
        $campaign->delete();

        ActivityLog::record($request->user(), 'admin_delete_campaign', "Menghapus campaign {$title}");

        return redirect()->route('admin.master.index', ['tab' => 'campaigns'])->with('success', "Campaign {$title} dihapus.");
    }

    // =========================================================================
    // ARTICLES
    // =========================================================================
    public function storeArticle(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:80'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'status' => ['nullable', 'in:published,draft'],
        ]);

        $cover = $request->hasFile('cover_image')
            ? $request->file('cover_image')->store('articles', 'public')
            : null;

        $cleanContent = RichText::sanitizeHtml($v['content']);

        Article::query()->create([
            'title' => $v['title'],
            'slug' => Str::slug($v['title']) . '-' . Str::lower(Str::random(4)),
            'category' => $v['category'],
            'excerpt' => ! empty($v['excerpt']) ? $v['excerpt'] : RichText::plainSummary($cleanContent, 160),
            'content' => $cleanContent,
            'cover_image' => $cover,
            'status' => $v['status'] ?? 'published',
            'published_at' => now(),
            'author_id' => $request->user()->id,
        ]);

        ActivityLog::record($request->user(), 'admin_create_article', "Terbitkan artikel {$v['title']}");

        return redirect()->route('admin.master.index', ['tab' => 'articles'])->with('success', "Artikel {$v['title']} diterbitkan.");
    }

    public function updateArticle(Request $request, Article $article): RedirectResponse
    {
        $v = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:80'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'status' => ['required', 'in:published,draft'],
        ]);

        $cover = $article->cover_image;
        if ($request->hasFile('cover_image')) {
            $this->deleteCustomPublicFile($cover);
            $cover = $request->file('cover_image')->store('articles', 'public');
        }

        $cleanContent = RichText::sanitizeHtml($v['content']);

        $article->update([
            'title' => $v['title'],
            'category' => $v['category'],
            'excerpt' => ! empty($v['excerpt']) ? $v['excerpt'] : RichText::plainSummary($cleanContent, 160),
            'content' => $cleanContent,
            'cover_image' => $cover,
            'status' => $v['status'],
            'published_at' => $article->published_at ?? now(),
        ]);

        ActivityLog::record($request->user(), 'admin_update_article', "Mengubah artikel {$article->title}");

        return redirect()->route('admin.master.index', ['tab' => 'articles'])->with('success', "Artikel {$article->title} diperbarui.");
    }

    public function toggleArticle(Article $article): RedirectResponse
    {
        $article->update([
            'status' => $article->status === 'published' ? 'draft' : 'published',
            'published_at' => $article->published_at ?? now(),
        ]);

        return redirect()->route('admin.master.index', ['tab' => 'articles'])->with('success', "Status artikel {$article->title} diperbarui.");
    }

    public function destroyArticle(Request $request, Article $article): RedirectResponse
    {
        $title = $article->title;
        $this->deleteCustomPublicFile($article->cover_image);
        $article->delete();

        ActivityLog::record($request->user(), 'admin_delete_article', "Menghapus artikel {$title}");

        return redirect()->route('admin.master.index', ['tab' => 'articles'])->with('success', "Artikel {$title} dihapus.");
    }

    // =========================================================================
    // VOLUNTEER CARDS GALLERY
    // =========================================================================
    public function storeVolunteerCard(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'volunteer_code' => ['required', 'string', 'max:50'],
            'role_label' => ['nullable', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'card_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'avatar_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $cardPath = $request->file('card_image')->store('relawan/cards', 'public');
        $avatarPath = $request->hasFile('avatar_image')
            ? $request->file('avatar_image')->store('relawan/avatars', 'public')
            : $cardPath;

        VolunteerCard::query()->create([
            'name' => $v['name'],
            'slug' => Str::slug($v['name']) . '-' . Str::lower(Str::random(3)),
            'volunteer_code' => strtoupper(trim($v['volunteer_code'])),
            'role_label' => $v['role_label'] ?: 'Relawan Robbani Peduli',
            'card_image_path' => $cardPath,
            'avatar_image_path' => $avatarPath,
            'sort_order' => $v['sort_order'] ?? (VolunteerCard::query()->count() + 1),
            'is_active' => true,
        ]);

        ActivityLog::record($request->user(), 'admin_create_volunteer_card', "Menambah kartu relawan {$v['name']} ({$v['volunteer_code']})");

        return redirect()->route('admin.master.index', ['tab' => 'volunteers'])->with('success', "Kartu relawan {$v['name']} ditambahkan.");
    }

    public function updateVolunteerCard(Request $request, VolunteerCard $volunteerCard): RedirectResponse
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'volunteer_code' => ['required', 'string', 'max:50'],
            'role_label' => ['nullable', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'card_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'avatar_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $cardPath = $volunteerCard->card_image_path;
        if ($request->hasFile('card_image')) {
            $this->deleteCustomPublicFile($cardPath);
            $cardPath = $request->file('card_image')->store('relawan/cards', 'public');
        }

        $avatarPath = $volunteerCard->avatar_image_path;
        if ($request->hasFile('avatar_image')) {
            $this->deleteCustomPublicFile($avatarPath);
            $avatarPath = $request->file('avatar_image')->store('relawan/avatars', 'public');
        }

        $volunteerCard->update([
            'name' => $v['name'],
            'volunteer_code' => strtoupper(trim($v['volunteer_code'])),
            'role_label' => $v['role_label'] ?: 'Relawan Robbani Peduli',
            'card_image_path' => $cardPath,
            'avatar_image_path' => $avatarPath ?: $cardPath,
            'sort_order' => $v['sort_order'] ?? $volunteerCard->sort_order,
            'is_active' => $request->boolean('is_active'),
        ]);

        ActivityLog::record($request->user(), 'admin_update_volunteer_card', "Mengubah kartu relawan {$volunteerCard->name}");

        return redirect()->route('admin.master.index', ['tab' => 'volunteers'])->with('success', "Kartu relawan {$volunteerCard->name} diperbarui.");
    }

    public function toggleVolunteerCard(VolunteerCard $volunteerCard): RedirectResponse
    {
        $volunteerCard->update(['is_active' => ! $volunteerCard->is_active]);

        return redirect()->route('admin.master.index', ['tab' => 'volunteers'])->with('success', "Status kartu {$volunteerCard->name} diperbarui.");
    }

    public function destroyVolunteerCard(Request $request, VolunteerCard $volunteerCard): RedirectResponse
    {
        $name = $volunteerCard->name;
        $this->deleteCustomPublicFile($volunteerCard->card_image_path);
        $this->deleteCustomPublicFile($volunteerCard->avatar_image_path);
        $volunteerCard->delete();

        ActivityLog::record($request->user(), 'admin_delete_volunteer_card', "Menghapus kartu relawan {$name}");

        return redirect()->route('admin.master.index', ['tab' => 'volunteers'])->with('success', "Kartu relawan {$name} dihapus.");
    }

    // =========================================================================
    // ABOUT / TENTANG KAMI COPY & FEATURED INFOGRAPHIC CARDS
    // =========================================================================
    public function updateAbout(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'institution_name' => ['required', 'string', 'max:180'],
            'about_headline' => ['required', 'string', 'max:255'],
            'about_description' => ['required', 'string', 'max:5000'],
            'institution_address' => ['required', 'string', 'max:500'],
            'institution_whatsapp' => ['required', 'string', 'max:40'],
            'institution_bank_info' => ['required', 'string', 'max:255'],
            'about_program_card_title' => ['nullable', 'string', 'max:180'],
            'about_program_card_description' => ['nullable', 'string', 'max:5000'],
            'about_program_card_image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'about_strategy_card_title' => ['nullable', 'string', 'max:180'],
            'about_strategy_card_description' => ['nullable', 'string', 'max:5000'],
            'about_strategy_card_image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $coreSettings = [
            'institution_name' => $v['institution_name'],
            'about_headline' => $v['about_headline'],
            'about_description' => RichText::sanitizeHtml($v['about_description']),
            'institution_address' => $v['institution_address'],
            'institution_whatsapp' => $v['institution_whatsapp'],
            'institution_bank_info' => $v['institution_bank_info'],
        ];

        foreach ($coreSettings as $key => $val) {
            Setting::setValue($key, $val, 'general', false);
        }

        if ($request->boolean('about_cards_present') || $request->hasAny([
            'about_program_card_title',
            'about_strategy_card_title',
            'about_program_card_image_file',
            'about_strategy_card_image_file',
        ])) {
            if ($request->boolean('about_cards_present')) {
                Setting::setValue('about_program_card_enabled', $request->boolean('about_program_card_enabled') ? '1' : '0', 'general', false);
                Setting::setValue('about_strategy_card_enabled', $request->boolean('about_strategy_card_enabled') ? '1' : '0', 'general', false);
            }

            if (array_key_exists('about_program_card_title', $v) && trim((string) $v['about_program_card_title']) !== '') {
                Setting::setValue('about_program_card_title', trim((string) $v['about_program_card_title']), 'general', false);
            }
            if ($request->has('about_program_card_description')) {
                Setting::setValue('about_program_card_description', RichText::sanitizeHtml((string) ($v['about_program_card_description'] ?? '')), 'general', false);
            }

            if ($request->boolean('reset_program_card_image')) {
                $this->deleteCustomPublicFile(Setting::getValue('about_program_card_image'));
                Setting::setValue('about_program_card_image', 'images/program-ziswaf-1447h.jpeg', 'general', false);
            } elseif ($request->hasFile('about_program_card_image_file')) {
                $this->deleteCustomPublicFile(Setting::getValue('about_program_card_image'));
                $progImg = $request->file('about_program_card_image_file')->store('about', 'public');
                Setting::setValue('about_program_card_image', $progImg, 'general', false);
            }

            if (array_key_exists('about_strategy_card_title', $v) && trim((string) $v['about_strategy_card_title']) !== '') {
                Setting::setValue('about_strategy_card_title', trim((string) $v['about_strategy_card_title']), 'general', false);
            }
            if ($request->has('about_strategy_card_description')) {
                Setting::setValue('about_strategy_card_description', RichText::sanitizeHtml((string) ($v['about_strategy_card_description'] ?? '')), 'general', false);
            }

            if ($request->boolean('reset_strategy_card_image')) {
                $this->deleteCustomPublicFile(Setting::getValue('about_strategy_card_image'));
                Setting::setValue('about_strategy_card_image', 'images/info-grafis-2026.png', 'general', false);
            } elseif ($request->hasFile('about_strategy_card_image_file')) {
                $this->deleteCustomPublicFile(Setting::getValue('about_strategy_card_image'));
                $stratImg = $request->file('about_strategy_card_image_file')->store('about', 'public');
                Setting::setValue('about_strategy_card_image', $stratImg, 'general', false);
            }
        }

        ActivityLog::record($request->user(), 'admin_update_about', 'Memperbarui konten halaman Tentang Kami & profil lembaga');

        return redirect()->route('admin.master.index', ['tab' => 'about'])->with('success', 'Konten Tentang Kami & profil lembaga diperbarui.');
    }

    private function uniquePackageSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'program-donasi';
        $candidate = $base;
        $suffix = 2;

        while (
            DonationPackage::query()
                ->where('slug', $candidate)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $candidate = "{$base}-{$suffix}";
            $suffix++;
        }

        return $candidate;
    }

    private function deleteCustomPublicFile(?string $path): void
    {
        if (! $path || str_starts_with($path, 'images/') || str_starts_with($path, 'http')) {
            return;
        }

        Storage::disk('public')->delete($path);
    }
}
