<?php

namespace App\Http\Controllers;

use App\Models\ProviderProfile;
use App\Services\PartnerPortalService;
use App\Support\HealthcareDirectoryCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Modules\MedicalSupplier\app\Models\MedicalSupplier;
use Modules\MedicalSupplier\app\Models\QuotationRequest;
use Modules\MedicalSupplier\app\Models\SupplierAnalyticsEvent;
use Modules\MedicalSupplier\app\Models\SupplierCategory;
use Modules\MedicalSupplier\app\Models\SupplierProduct;

class SupplierDirectoryController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));
        $category = trim((string) $request->query('category', ''));
        $location = trim((string) $request->query('location', $request->query('county', '')));
        $brand = trim((string) $request->query('brand', ''));
        $supplierType = trim((string) $request->query('supplier_type', ''));
        $verifiedOnly = $request->query('verification') === 'verified';
        $portal = app(PartnerPortalService::class);

        $profileIds = $this->visibleProfileIds();
        $brandProfileIds = ($brand !== '' || $term !== '') ? $this->visibleProfileIds('brands') : collect();
        $typeProfileIds = $supplierType !== '' ? $this->visibleProfileIds('supplier_types') : collect();
        $verifiedProfileIds = ProviderProfile::query()->whereIn('id', $profileIds)->verified()->pluck('id');

        $activeCategories = SupplierCategory::orderedTree();
        $selectedCategory = $category !== '' ? $activeCategories->firstWhere('slug', $category) : null;
        $categoryIds = $selectedCategory ? $this->withChildren($activeCategories, collect([$selectedCategory->id])) : collect();
        $termCategoryIds = $term !== '' ? $this->withChildren($activeCategories, $activeCategories->filter(fn ($c) => $this->matchesTerm($c->name, $term))->pluck('id')) : collect();
        $locationSupplierIds = $location !== '' ? $this->supplierIdsServing($location, $profileIds) : collect();
        $published = fn ($q) => $q->where('approval_status', 'approved')->where('is_published', true);

        $suppliers = MedicalSupplier::query()->whereIn('provider_profile_id', $profileIds)
            ->when($term !== '', fn ($q) => $q->where(fn ($s) => $s->where('name', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%")
                ->orWhere(fn ($b) => $b->whereIn('provider_profile_id', $brandProfileIds)->whereJsonContains('brands', $term))
                ->orWhereHas('categories', fn ($c) => $c->whereIn('medical_supplier_categories.id', $termCategoryIds))
                ->orWhereHas('products', fn ($p) => $published($p)->where(fn ($p) => $p->where('name', 'like', "%{$term}%")
                    ->orWhereIn('medical_supplier_category_id', $termCategoryIds)
                    ->orWhere(fn ($b) => $b->where('brand', 'like', "%{$term}%")->whereHas('supplier', fn ($s) => $s->whereIn('provider_profile_id', $brandProfileIds)))))))
            ->when($selectedCategory, fn ($q) => $q->where(fn ($w) => $w->whereHas('categories', fn ($c) => $c->whereIn('medical_supplier_categories.id', $categoryIds))
                ->orWhereHas('products', fn ($p) => $published($p)->whereIn('medical_supplier_category_id', $categoryIds))))
            ->when($location !== '', fn ($q) => $q->whereIn('id', $locationSupplierIds))
            ->when($brand !== '', fn ($q) => $q->whereIn('provider_profile_id', $brandProfileIds)->where(fn ($w) => $w->whereJsonContains('brands', $brand)->orWhereHas('products', fn ($p) => $published($p)->where('brand', $brand))))
            ->when($supplierType !== '', fn ($q) => $q->whereIn('provider_profile_id', $typeProfileIds)->whereJsonContains('supplier_types', $supplierType)
                ->when(in_array($supplierType, HealthcareDirectoryCatalog::TYPES_NEEDING_VERIFICATION, true), fn ($v) => $v->whereIn('provider_profile_id', $verifiedProfileIds)))
            ->when($verifiedOnly, fn ($q) => $q->whereIn('provider_profile_id', $verifiedProfileIds))
            ->with(['providerProfile.subscriptions', 'categories.parent', 'products' => fn ($q) => $published($q)->with('category.parent')->latest()]);
        $suppliers = \App\Support\PlanRanking::apply($suppliers, 'supplier')->paginate(12)->withQueryString();

        $products = SupplierProduct::query()->where('approval_status', 'approved')->where('is_published', true)
            ->whereHas('supplier', fn ($q) => $q->whereIn('provider_profile_id', $profileIds))
            ->when($term !== '', fn ($q) => $q->where(fn ($p) => $p->where('name', 'like', "%{$term}%")
                ->orWhereIn('medical_supplier_category_id', $termCategoryIds)
                ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$term}%"))
                ->orWhere(fn ($b) => $b->where('brand', 'like', "%{$term}%")->whereHas('supplier', fn ($s) => $s->whereIn('provider_profile_id', $brandProfileIds)))))
            ->when($selectedCategory, fn ($q) => $q->whereIn('medical_supplier_category_id', $categoryIds))
            ->when($brand !== '', fn ($q) => $q->whereHas('supplier', fn ($s) => $s->whereIn('provider_profile_id', $brandProfileIds))->where('brand', $brand))
            ->when($location !== '', fn ($q) => $q->whereIn('medical_supplier_id', $locationSupplierIds))
            ->when($supplierType !== '', fn ($q) => $q->whereHas('supplier', fn ($s) => $s->whereIn('provider_profile_id', $typeProfileIds)->whereJsonContains('supplier_types', $supplierType)))
            ->when($verifiedOnly, fn ($q) => $q->whereHas('supplier', fn ($s) => $s->whereIn('provider_profile_id', $verifiedProfileIds)))
            ->with(['supplier.providerProfile.subscriptions', 'category.parent'])->latest()->paginate(12, ['*'], 'products_page')->withQueryString();

        $suppliers->getCollection()->transform(fn ($supplier) => $this->applyPublicEntitlements($supplier, $portal));
        $products->getCollection()->transform(function ($product) use ($portal) {
            $product->public_entitlements = $product->supplier?->providerProfile ? $portal->entitlements($product->supplier->providerProfile) : [];
            if (empty($product->public_entitlements['product_images'])) { $product->image = null; $product->additional_images = []; }
            else $product->additional_images = array_slice($product->additional_images ?? [], 0, max(0, (int) ($product->public_entitlements['additional_images_limit'] ?? 0)));
            if (empty($product->public_entitlements['brands'])) $product->brand = null;
            return $product;
        });
        $products->setCollection($products->getCollection()->sortByDesc(fn ($product) => $product->is_featured && ! empty($product->public_entitlements['featured_products']))->values());

        $plans = app(\Modules\Doctor\app\Services\SubscriptionPlanService::class)->for('supplier');
        $supplierData = MedicalSupplier::with('providerProfile.subscriptions')->whereIn('provider_profile_id', $profileIds)->get();
        $brands = $supplierData->filter(fn ($s) => $portal->allows($s->providerProfile, 'brands'))->flatMap(fn ($s) => $s->brands ?? [])->filter()->unique()->sort()->values();
        $mainCategories = $this->mainCategoriesWithCounts($activeCategories, $profileIds);
        $categories = $activeCategories;
        $supplierTypes = HealthcareDirectoryCatalog::SUPPLIER_TYPES;
        $locations = HealthcareDirectoryCatalog::LOCATION_FILTERS;
        $hasFilters = $term !== '' || $category !== '' || $location !== '' || $brand !== '' || $supplierType !== '' || $verifiedOnly;
        return view('patient.medical-suppliers', compact('term', 'category', 'selectedCategory', 'location', 'brand', 'supplierType', 'verifiedOnly', 'suppliers', 'products', 'categories', 'mainCategories', 'plans', 'brands', 'supplierTypes', 'locations', 'hasFilters'));
    }

    public function supplier(string $slug): View
    {
        $supplier = MedicalSupplier::query()->where('slug', $slug)->whereIn('provider_profile_id', $this->visibleProfileIds())
            ->with(['providerProfile.subscriptions', 'categories.parent', 'products' => fn ($q) => $q->where('approval_status', 'approved')->where('is_published', true)->with('category.parent')->latest()])
            ->firstOrFail();
        $this->applyPublicEntitlements($supplier, app(PartnerPortalService::class));
        $this->record($supplier, null, 'supplier_view');
        return view('patient.medical-supplier-show', compact('supplier'));
    }

    public function product(string $supplierSlug, string $productSlug): View
    {
        $supplier = MedicalSupplier::query()->where('slug', $supplierSlug)->whereIn('provider_profile_id', $this->visibleProfileIds())->firstOrFail();
        $product = $supplier->products()->where('slug', $productSlug)->where('approval_status', 'approved')->where('is_published', true)->with('category.parent')->firstOrFail();
        $entitlements = app(PartnerPortalService::class)->entitlements($supplier->providerProfile);
        if (empty($entitlements['brands'])) $product->brand = null;
        if (empty($entitlements['product_images'])) { $product->image = null; $product->additional_images = []; }
        else $product->additional_images = array_slice($product->additional_images ?? [], 0, max(0, (int) ($entitlements['additional_images_limit'] ?? 0)));
        $supplier->load(['providerProfile.subscriptions', 'categories.parent', 'products' => fn ($q) => $q->where('approval_status', 'approved')->where('is_published', true)->with('category.parent')->latest()]);
        $this->applyPublicEntitlements($supplier, app(PartnerPortalService::class));
        $related = $supplier->public_products->where('id', '!=', $product->id)->take(4)->values();
        $this->record($supplier, $product, 'product_view');
        return view('patient.medical-supplier-product-show', compact('supplier', 'product', 'entitlements', 'related'));
    }

    public function quotation(Request $request, string $supplierSlug): RedirectResponse
    {
        $supplier = MedicalSupplier::query()->where('slug', $supplierSlug)->whereIn('provider_profile_id', $this->visibleProfileIds())->firstOrFail();
        abort_unless(app(PartnerPortalService::class)->allows($supplier->providerProfile, 'inquiries'), 404);
        $data = $request->validate([
            'medical_supplier_product_id' => ['nullable', 'integer', 'exists:medical_supplier_products,id'],
            'name' => ['required', 'string', 'max:255'], 'organisation' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'], 'email' => ['nullable', 'email', 'max:255'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:1000000'], 'message' => ['nullable', 'string', 'max:4000'],
        ]);
        $data['message'] = trim((string) ($data['message'] ?? '')) ?: __('Please send a quotation.');
        if (empty($data['phone']) && empty($data['email'])) return back()->withInput()->withErrors(['phone' => __('Give at least a phone number or an email so the supplier can reach you.')]);
        if (! empty($data['medical_supplier_product_id'])) abort_unless($supplier->products()->whereKey($data['medical_supplier_product_id'])->where('approval_status', 'approved')->where('is_published', true)->exists(), 422);
        $quote = DB::transaction(function () use ($supplier, $data) {
            $quote = $supplier->quotationRequests()->create($data + ['status' => 'new']);
            $quote->statusHistory()->create(['status' => 'new', 'actor_type' => 'requester']);
            return $quote;
        });
        $this->record($supplier, $quote->product, 'quotation');
        try {
            Mail::raw(__('A new quotation request was received from :name (:organisation). Contact: :phone :email. Product: :product. Quantity: :quantity. Message: :message', [
                'name' => $quote->name, 'organisation' => $quote->organisation ?: __('Not provided'), 'phone' => $quote->phone ?: __('Not provided'),
                'email' => $quote->email ?: __('Not provided'), 'product' => $quote->product?->name ?? __('General enquiry'),
                'quantity' => $quote->quantity ?? __('Not specified'), 'message' => $quote->message,
            ]), fn ($mail) => $mail->to($supplier->official_email)->replyTo($quote->email ?: $supplier->official_email, $quote->name)->subject(__('New MedFind quotation request')));
        } catch (\Throwable $exception) { report($exception); }
        return redirect()->route('website.medical-supplier', ['slug' => $supplier->slug])->with('quote_sent', __('Your quotation request was sent to :supplier. They will contact you directly.', ['supplier' => $supplier->name]));
    }

    public function catalogue(string $supplierSlug, int $productId)
    {
        $supplier = MedicalSupplier::query()->where('slug', $supplierSlug)->whereIn('provider_profile_id', $this->visibleProfileIds())->firstOrFail();
        abort_unless(app(PartnerPortalService::class)->allows($supplier->providerProfile, 'catalogue'), 404);
        $product = $supplier->products()->whereKey($productId)->where('approval_status', 'approved')->where('is_published', true)->where('catalogue_is_public', true)->firstOrFail();
        abort_unless($product->catalogue_path && Storage::disk('local')->exists($product->catalogue_path), 404);
        return Storage::disk('local')->download($product->catalogue_path, Str::slug($product->name).'-catalogue.pdf');
    }

    /** Hides everything the supplier's plan does not include, and claims that still need admin verification. */
    private function applyPublicEntitlements(MedicalSupplier $supplier, PartnerPortalService $portal): MedicalSupplier
    {
        $e = $supplier->providerProfile ? $portal->entitlements($supplier->providerProfile) : [];
        $supplier->public_entitlements = $e;
        $supplier->is_medfind_verified = (bool) $supplier->providerProfile?->isVerified();
        if (empty($e['categories'])) $supplier->setRelation('categories', collect());
        $types = empty($e['supplier_types']) ? [] : ($supplier->supplier_types ?? []);
        if (! $supplier->is_medfind_verified) $types = array_values(array_diff($types, HealthcareDirectoryCatalog::TYPES_NEEDING_VERIFICATION));
        $supplier->supplier_types = $types;
        $supplier->public_products = $supplier->products->filter(fn ($product) => ! $product->is_featured || ! empty($e['featured_products']))
            ->sortByDesc(fn ($product) => $product->is_featured)->values();
        if (empty($e['brands'])) { $supplier->brands = []; $supplier->public_products->each(fn ($product) => $product->brand = null); }
        if (empty($e['product_images'])) $supplier->public_products->each(fn ($product) => $product->image = null);
        if (empty($e['services'])) $supplier->services = [];
        if (empty($e['areas_served'])) $supplier->counties_served = [];
        if (empty($e['gallery'])) $supplier->gallery_images = [];
        else $supplier->gallery_images = array_slice($supplier->gallery_images ?? [], 0, max(0, (int) ($e['gallery_limit'] ?? 0)) ?: null);
        if (empty($e['social_links'])) $supplier->social_links = [];
        if (empty($e['website'])) $supplier->website = null;
        if (empty($e['whatsapp'])) $supplier->whatsapp = null;
        if (empty($e['promotional_banner']) || ! $supplier->promotional_banner_approved || ($supplier->promotional_banner_ends_at && $supplier->promotional_banner_ends_at->isPast())) $supplier->promotional_banner = null;
        // Main categories for the card, and the subcategories its products are listed under.
        $listed = $supplier->categories->merge($supplier->public_products->pluck('category')->filter());
        $supplier->main_categories = $listed->map(fn ($c) => $c->parent_id ? $c->parent : $c)->filter()->unique('id')->sortBy('sort_order')->values();
        $supplier->product_categories = $listed->whereNotNull('parent_id')->unique('id')->values();
        return $supplier;
    }

    private function withChildren($categories, $ids)
    {
        return $ids->merge($categories->whereIn('parent_id', $ids->all())->pluck('id'))->unique()->values();
    }

    /** "Hospital beds" should find "Hospital Beds", and "hospital bed" too. */
    private function matchesTerm(string $name, string $term): bool
    {
        $name = Str::lower($name);
        $term = Str::lower($term);
        return Str::contains($name, $term) || (Str::length($term) > 3 && Str::contains($name, rtrim($term, 's')));
    }

    /** Suppliers that serve a location; a nationwide supplier serves every county. */
    private function supplierIdsServing(string $location, $profileIds)
    {
        $areaProfiles = $this->visibleProfileIds('areas_served')->flip();
        $main = ['Nairobi', 'Mombasa', 'Kisumu', 'Nakuru'];
        return MedicalSupplier::query()->whereIn('provider_profile_id', $profileIds)->get(['id', 'provider_profile_id', 'counties_served', 'address'])
            ->filter(function ($supplier) use ($location, $areaProfiles, $main) {
                $areas = $areaProfiles->has($supplier->provider_profile_id) ? ($supplier->counties_served ?? []) : [];
                $nationwide = in_array('Nationwide', $areas, true);
                return match ($location) {
                    'Nationwide' => $nationwide,
                    'Other counties' => $nationwide || count(array_diff($areas, array_merge($main, ['East Africa']))) > 0,
                    default => $nationwide || in_array($location, $areas, true) || Str::contains(Str::lower((string) $supplier->address), Str::lower($location)),
                };
            })->pluck('id');
    }

    /** The 19 main categories in the brief's order, with how many listed suppliers cover each. */
    private function mainCategoriesWithCounts($categories, $profileIds)
    {
        $supplierIds = MedicalSupplier::query()->whereIn('provider_profile_id', $profileIds)->pluck('id');
        $links = DB::table('medical_supplier_category_supplier')->whereIn('medical_supplier_id', $supplierIds)->get(['medical_supplier_id', 'medical_supplier_category_id'])
            ->map(fn ($r) => [(int) $r->medical_supplier_category_id, (int) $r->medical_supplier_id])
            ->merge(SupplierProduct::query()->whereIn('medical_supplier_id', $supplierIds)->where('approval_status', 'approved')->where('is_published', true)
                ->whereNotNull('medical_supplier_category_id')->get(['medical_supplier_category_id', 'medical_supplier_id'])
                ->map(fn ($r) => [(int) $r->medical_supplier_category_id, (int) $r->medical_supplier_id]));
        $parentOf = $categories->mapWithKeys(fn ($c) => [$c->id => $c->parent_id ?: $c->id]);
        $counts = $links->groupBy(fn ($link) => $parentOf[$link[0]] ?? 0)->map(fn ($group) => $group->pluck(1)->unique()->count());
        return $categories->whereNull('parent_id')->values()->map(function ($category) use ($counts, $categories) {
            $category->supplier_count = $counts[$category->id] ?? 0;
            $category->icon = HealthcareDirectoryCatalog::categoryIcon($category->name);
            $category->subcategory_count = $categories->where('parent_id', $category->id)->count();
            return $category;
        });
    }

    private function visibleProfileIds(?string $feature = null)
    {
        $profiles = ProviderProfile::query()->where('provider_type', ProviderProfile::TYPE_SUPPLIER)
            ->where('status', ProviderProfile::STATUS_PUBLISHED)->whereNotNull('published_at')
            ->whereHas('subscriptions', fn ($q) => $q->where('status', 'approved')->where(fn ($s) => $s->whereNull('starts_at')->orWhere('starts_at', '<=', now()))->where(fn ($s) => $s->whereNull('expires_at')->orWhere('expires_at', '>', now())))
            ->with('subscriptions')->get();
        $portal = app(PartnerPortalService::class);
        return $profiles->filter(fn ($profile) => $portal->allows($profile, 'search_visibility') && $portal->allows($profile, 'supplier_profile') && (! $feature || $portal->allows($profile, $feature)))->pluck('id');
    }

    private function record(MedicalSupplier $supplier, ?SupplierProduct $product, string $type): void
    {
        $profile = $supplier->providerProfile;
        if (! $profile || ! app(PartnerPortalService::class)->allows($profile, 'analytics')) return;
        $hash = hash_hmac('sha256', request()->ip().'|'.request()->userAgent(), (string) config('app.key'));
        if ($type !== 'quotation' && ! Cache::add('supplier-analytics:'.$type.':'.$supplier->id.':'.($product?->id ?? 0).':'.$hash, true, now()->addMinutes(15))) return;
        SupplierAnalyticsEvent::create(['medical_supplier_id' => $supplier->id, 'medical_supplier_product_id' => $product?->id, 'event_type' => $type, 'visitor_hash' => $hash]);
    }
}
