<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\Campaign;
use App\Models\DonationPackage;
use App\Models\PaymentChannel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MasterContentController extends Controller
{
    public function index(): View
    {
        return view('admin.master.index', [
            'packages' => DonationPackage::query()->orderBy('sort_order')->get(),
            'channels' => PaymentChannel::query()->orderBy('sort_order')->get(),
            'campaigns' => Campaign::query()->with('donationPackage:id,name')->latest('id')->get(),
            'articles' => Article::query()->latest('id')->get(),
        ]);
    }

    public function storePackage(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:donation_packages,name'],
            'default_price' => ['required', 'integer', 'min:0'],
            'category' => ['required', 'string', 'max:50'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        DonationPackage::query()->create([
            'name' => $v['name'],
            'slug' => Str::slug($v['name']),
            'default_price' => $v['default_price'],
            'category' => $v['category'],
            'is_active' => true,
            'sort_order' => $v['sort_order'] ?? (DonationPackage::query()->count() + 1),
        ]);

        ActivityLog::record($request->user(), 'admin_create_package', "Tambah paket donasi {$v['name']}");

        return back()->with('success', "Program {$v['name']} ditambahkan.");
    }

    public function togglePackage(DonationPackage $package): RedirectResponse
    {
        $package->update(['is_active' => ! $package->is_active]);

        return back()->with('success', "Status paket {$package->name} diperbarui.");
    }

    public function storeChannel(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:payment_channels,name'],
            'code' => ['required', 'string', 'max:50', 'unique:payment_channels,code'],
            'account_number' => ['nullable', 'string', 'max:100'],
            'account_name' => ['nullable', 'string', 'max:150'],
        ]);

        PaymentChannel::query()->create([
            ...$v,
            'is_pending_status' => false,
            'is_active' => true,
            'sort_order' => PaymentChannel::query()->count() + 1,
        ]);

        ActivityLog::record($request->user(), 'admin_create_channel', "Tambah kanal pembayaran {$v['name']}");

        return back()->with('success', "Kanal pembayaran {$v['name']} ditambahkan.");
    }

    public function storeCampaign(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'donation_package_id' => ['nullable', 'exists:donation_packages,id'],
            'target_amount' => ['required', 'integer', 'min:0'],
            'summary' => ['nullable', 'string', 'max:500'],
            'content' => ['nullable', 'string'],
            'cover_image' => ['nullable', 'image', 'max:4096'],
            'is_featured' => ['nullable', 'boolean'],
        ]);

        $cover = $request->hasFile('cover_image')
            ? $request->file('cover_image')->store('campaigns', 'public')
            : null;

        Campaign::query()->create([
            'title' => $v['title'],
            'slug' => Str::slug($v['title']) . '-' . Str::lower(Str::random(4)),
            'donation_package_id' => $v['donation_package_id'] ?? null,
            'summary' => $v['summary'] ?? null,
            'content' => $v['content'] ?? $v['summary'] ?? null,
            'cover_image' => $cover,
            'target_amount' => $v['target_amount'],
            'start_date' => now()->toDateString(),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => true,
            'created_by' => $request->user()->id,
        ]);

        ActivityLog::record($request->user(), 'admin_create_campaign', "Tambah campaign {$v['title']}");

        return back()->with('success', "Campaign {$v['title']} dipublikasikan.");
    }

    public function storeArticle(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:80'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'cover_image' => ['nullable', 'image', 'max:4096'],
        ]);

        $cover = $request->hasFile('cover_image')
            ? $request->file('cover_image')->store('articles', 'public')
            : null;

        Article::query()->create([
            'title' => $v['title'],
            'slug' => Str::slug($v['title']) . '-' . Str::lower(Str::random(4)),
            'category' => $v['category'],
            'excerpt' => $v['excerpt'] ?? Str::limit(strip_tags($v['content']), 160),
            'content' => $v['content'],
            'cover_image' => $cover,
            'status' => 'published',
            'published_at' => now(),
            'author_id' => $request->user()->id,
        ]);

        ActivityLog::record($request->user(), 'admin_create_article', "Terbitkan artikel {$v['title']}");

        return back()->with('success', "Artikel {$v['title']} diterbitkan.");
    }
}
