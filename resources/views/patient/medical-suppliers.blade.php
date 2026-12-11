@extends('layouts.patient.layout')
@section('title')<title>{{ $selectedCategory ? $selectedCategory->name.' – ' : '' }}{{ __('Medical Suppliers') }} – {{ $setting->app_name }}</title>@endsection
@section('meta')<meta name="description" content="{{ __('Discover companies supplying medical equipment, medical supplies and healthcare products in Kenya. Compare supplier profiles, explore products and request quotations directly from suppliers.') }}">@endsection

@section('patient-content')
@php
    $logoUrl = fn ($path) => asset(str_starts_with($path, 'partner-logos/') ? 'uploads/store/'.$path : $path);
    $filterUrl = fn (array $changes) => route('website.medical-suppliers', array_filter(array_merge(
        ['q' => $term, 'category' => $category, 'location' => $location, 'supplier_type' => $supplierType, 'brand' => $brand, 'verification' => $verifiedOnly ? 'verified' : null],
        $changes
    ), fn ($v) => $v !== null && $v !== ''));
@endphp
<div class="mf-public-page mf-suppliers">

    {{-- ── Hero ── --}}
    <header class="mf-page-hero mf-page-hero--suppliers">
        <div class="container text-center">
            <span class="mf-page-hero__eyebrow">{{ __('Medical Suppliers') }}</span>
            <h1>{{ __('Find Medical Suppliers') }}</h1>
            <p class="mx-auto">{{ __('Discover companies supplying medical equipment, medical supplies and healthcare products. Compare supplier profiles, explore products and request quotations directly from suppliers.') }}</p>

            <form method="GET" action="{{ route('website.medical-suppliers') }}" class="mf-supplier-search mt-4" role="search">
                @foreach(['category' => $category, 'location' => $location, 'supplier_type' => $supplierType, 'brand' => $brand, 'verification' => $verifiedOnly ? 'verified' : ''] as $key => $value)
                    @if($value !== '')<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
                @endforeach
                <label class="visually-hidden" for="supplier-q">{{ __('Search suppliers or products') }}</label>
                <i class="fas fa-search" aria-hidden="true"></i>
                <input id="supplier-q" type="search" name="q" value="{{ $term }}" placeholder="{{ __('Search a product, brand or supplier, e.g. hospital beds') }}">
                <button type="submit">{{ __('Search') }}</button>
            </form>
            <p class="mf-supplier-search__examples">
                {{ __('Popular:') }}
                @foreach(['Hospital beds', 'Ultrasound machines', 'Colostomy bags', 'Laboratory analysers', 'Wheelchairs', 'Surgical instruments', 'Dental equipment', 'Dialysis equipment'] as $example)
                    <a href="{{ route('website.medical-suppliers', ['q' => $example]) }}">{{ __($example) }}</a>
                @endforeach
            </p>
        </div>
    </header>

    {{-- ── Filters ── --}}
    <div class="container">
        <form method="GET" action="{{ route('website.medical-suppliers') }}" class="mf-filter-bar" id="supplier-filters" aria-label="{{ __('Filter suppliers') }}">
            @if($term !== '')<input type="hidden" name="q" value="{{ $term }}">@endif
            <div class="mf-filter-bar__field">
                <label for="f-category">{{ __('Category') }}</label>
                <select id="f-category" name="category" data-autosubmit>
                    <option value="">{{ __('All categories') }}</option>
                    @foreach($mainCategories as $main)
                        <optgroup label="{{ $main->name }}">
                            <option value="{{ $main->slug }}" @selected($category === $main->slug)>{{ __('All in :category', ['category' => $main->name]) }}</option>
                            @foreach($categories->where('parent_id', $main->id) as $sub)
                                <option value="{{ $sub->slug }}" @selected($category === $sub->slug)>{{ $sub->name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>
            <div class="mf-filter-bar__field">
                <label for="f-location">{{ __('Location') }}</label>
                <select id="f-location" name="location" data-autosubmit>
                    <option value="">{{ __('All locations') }}</option>
                    @foreach($locations as $item)<option value="{{ $item }}" @selected($location === $item)>{{ __($item) }}</option>@endforeach
                </select>
            </div>
            <div class="mf-filter-bar__field">
                <label for="f-type">{{ __('Supplier type') }}</label>
                <select id="f-type" name="supplier_type" data-autosubmit>
                    <option value="">{{ __('All supplier types') }}</option>
                    @foreach($supplierTypes as $item)<option value="{{ $item }}" @selected($supplierType === $item)>{{ __($item) }}</option>@endforeach
                </select>
            </div>
            <div class="mf-filter-bar__field">
                <label for="f-verification">{{ __('Verification') }}</label>
                <select id="f-verification" name="verification" data-autosubmit>
                    <option value="">{{ __('All Suppliers') }}</option>
                    <option value="verified" @selected($verifiedOnly)>✓ {{ __('MedFind Verified') }}</option>
                </select>
            </div>
            @if($brands->isNotEmpty())
                <div class="mf-filter-bar__field">
                    <label for="f-brand">{{ __('Brand') }}</label>
                    <select id="f-brand" name="brand" data-autosubmit>
                        <option value="">{{ __('All brands') }}</option>
                        @foreach($brands as $item)<option value="{{ $item }}" @selected($brand === $item)>{{ $item }}</option>@endforeach
                    </select>
                </div>
            @endif
            <noscript><button class="btn btn-primary rounded-pill px-4" type="submit">{{ __('Apply') }}</button></noscript>
        </form>

        @if($hasFilters)
            <div class="mf-active-filters" aria-label="{{ __('Active filters') }}">
                @if($term !== '')<a href="{{ $filterUrl(['q' => null]) }}">“{{ $term }}” <i class="fas fa-times" aria-hidden="true"></i><span class="visually-hidden">{{ __('Remove') }}</span></a>@endif
                @if($selectedCategory)<a href="{{ $filterUrl(['category' => null]) }}">{{ $selectedCategory->name }} <i class="fas fa-times" aria-hidden="true"></i></a>@endif
                @if($location !== '')<a href="{{ $filterUrl(['location' => null]) }}">{{ __($location) }} <i class="fas fa-times" aria-hidden="true"></i></a>@endif
                @if($supplierType !== '')<a href="{{ $filterUrl(['supplier_type' => null]) }}">{{ __($supplierType) }} <i class="fas fa-times" aria-hidden="true"></i></a>@endif
                @if($verifiedOnly)<a href="{{ $filterUrl(['verification' => null]) }}">{{ __('MedFind Verified') }} <i class="fas fa-times" aria-hidden="true"></i></a>@endif
                @if($brand !== '')<a href="{{ $filterUrl(['brand' => null]) }}">{{ $brand }} <i class="fas fa-times" aria-hidden="true"></i></a>@endif
                <a class="mf-active-filters__clear" href="{{ route('website.medical-suppliers') }}">{{ __('Clear all') }}</a>
            </div>
        @endif
    </div>

    <div class="container pb-5">

        {{-- ── Browse by category ── --}}
        @if(! $hasFilters)
            <section class="mf-cat-browse" aria-labelledby="browse-cat-title">
                <h2 id="browse-cat-title" class="mf-section-title">{{ __('Browse Suppliers by Category') }}</h2>
                <div class="mf-cat-grid">
                    @foreach($mainCategories as $main)
                        <a class="mf-cat-tile" href="{{ route('website.medical-suppliers', ['category' => $main->slug]) }}">
                            <span class="mf-cat-tile__icon"><i class="fas {{ $main->icon }}" aria-hidden="true"></i></span>
                            <span class="mf-cat-tile__name">{{ $main->name }}</span>
                            <span class="mf-cat-tile__meta">
                                @if($main->supplier_count > 0){{ trans_choice(':count supplier|:count suppliers', $main->supplier_count, ['count' => $main->supplier_count]) }}@else{{ trans_choice(':count product type|:count product types', $main->subcategory_count, ['count' => $main->subcategory_count]) }}@endif
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @elseif($selectedCategory)
            @php($mainOfSelected = $selectedCategory->parent_id ? $categories->firstWhere('id', $selectedCategory->parent_id) : $selectedCategory)
            <section class="mf-subcat-strip" aria-label="{{ __('Subcategories') }}">
                <a href="{{ $filterUrl(['category' => $mainOfSelected->slug]) }}" class="{{ $selectedCategory->id === $mainOfSelected->id ? 'is-active' : '' }}">{{ __('All :category', ['category' => $mainOfSelected->name]) }}</a>
                @foreach($categories->where('parent_id', $mainOfSelected->id) as $sub)
                    <a href="{{ $filterUrl(['category' => $sub->slug]) }}" class="{{ $selectedCategory->id === $sub->id ? 'is-active' : '' }}">{{ $sub->name }}</a>
                @endforeach
            </section>
        @endif

        {{-- ── Supplier results ── --}}
        <section class="mb-5" aria-labelledby="supplier-results-title">
            <div class="mf-results-head">
                <div>
                    <h2 id="supplier-results-title" class="mf-section-title mb-0">
                        {{ $hasFilters ? __('Matching suppliers') : __('Medical suppliers') }}
                        <span class="mf-results-count">{{ $suppliers->total() }}</span>
                    </h2>
                    <p class="text-muted small mb-0">{{ __('Every supplier is reviewed by MedFind before it is listed.') }}</p>
                </div>
                <a class="btn btn-outline-primary rounded-pill px-4" href="{{ route('website.partner.register', ['type' => 'supplier']) }}">
                    <i class="fas fa-plus me-2" aria-hidden="true"></i>{{ __('List your company') }}
                </a>
            </div>

            <div class="row g-4">
                @forelse($suppliers as $supplier)
                    <div class="col-lg-6">
                        <article class="mf-supplier-card h-100 position-relative">
                            @include('patient.partials.featured-badge', ['item' => $supplier])
                            <div class="mf-supplier-card__body">
                                <div class="d-flex gap-3 align-items-start">
                                    <div class="mf-supplier-card__logo flex-shrink-0">
                                        @if($supplier->logo)<img src="{{ $logoUrl($supplier->logo) }}" alt="{{ $supplier->name }} {{ __('logo') }}" loading="lazy">@else<i class="fas fa-building" aria-hidden="true"></i>@endif
                                    </div>
                                    <div class="flex-grow-1 min-width-0">
                                        <h3 class="mf-supplier-card__name"><a href="{{ route('website.medical-supplier', ['slug' => $supplier->slug]) }}">{{ $supplier->name }}</a></h3>
                                        @include('patient.partials.partner-verified-badge', ['profile' => $supplier->providerProfile])
                                        @if($supplier->supplier_types)<p class="mf-supplier-card__sub mt-1">{{ implode(' · ', $supplier->supplier_types) }}</p>@endif
                                    </div>
                                </div>

                                @if($supplier->description)
                                    <p class="mf-supplier-card__desc mt-3 mb-2">{{ Str::limit(strip_tags($supplier->description), 150) }}</p>
                                @endif

                                <dl class="mf-supplier-card__facts">
                                    @if($supplier->main_categories->isNotEmpty())
                                        <div><dt><i class="fas fa-layer-group" aria-hidden="true"></i><span class="visually-hidden">{{ __('Categories') }}</span></dt>
                                            <dd>@foreach($supplier->main_categories->take(3) as $cat)<a class="mf-badge" href="{{ $filterUrl(['category' => $cat->slug]) }}">{{ $cat->name }}</a>@endforeach @if($supplier->main_categories->count() > 3)<span class="mf-badge">+{{ $supplier->main_categories->count() - 3 }}</span>@endif</dd></div>
                                    @endif
                                    @if($supplier->product_categories->isNotEmpty())
                                        <div><dt><i class="fas fa-tags" aria-hidden="true"></i><span class="visually-hidden">{{ __('Products') }}</span></dt>
                                            <dd class="text-muted">{{ $supplier->product_categories->take(4)->pluck('name')->implode(' · ') }}@if($supplier->product_categories->count() > 4) · {{ __('and more') }}@endif</dd></div>
                                    @endif
                                    @if($supplier->address || $supplier->counties_served)
                                        <div><dt><i class="fas fa-map-marker-alt" aria-hidden="true"></i><span class="visually-hidden">{{ __('Location') }}</span></dt>
                                            <dd class="text-muted">{{ $supplier->address }}@if($supplier->counties_served)<span> · {{ __('Serves') }} {{ collect($supplier->counties_served)->take(3)->implode(', ') }}@if(count($supplier->counties_served) > 3) +{{ count($supplier->counties_served) - 3 }}@endif</span>@endif</dd></div>
                                    @endif
                                </dl>

                                @if($supplier->promotional_banner)
                                    <img src="{{ asset('uploads/store/'.$supplier->promotional_banner) }}" alt="{{ __('Promotion from :name', ['name' => $supplier->name]) }}" class="img-fluid rounded-3 mb-3" loading="lazy">
                                @endif

                                <div class="mf-supplier-card__actions">
                                    <a href="{{ route('website.medical-supplier', ['slug' => $supplier->slug]) }}" class="btn btn-outline-primary btn-sm rounded-pill px-3">{{ __('View Profile') }}</a>
                                    @if(!empty($supplier->public_entitlements['inquiries']))
                                        <a href="{{ route('website.medical-supplier', ['slug' => $supplier->slug]) }}#quote" class="btn btn-primary btn-sm rounded-pill px-3"><i class="fas fa-file-invoice me-1" aria-hidden="true"></i>{{ __('Request Quotation') }}</a>
                                    @endif
                                    @if($supplier->website)
                                        <a href="{{ $supplier->website }}" target="_blank" rel="noopener nofollow" class="btn btn-link btn-sm px-2">{{ __('Visit Website') }} <i class="fas fa-external-link-alt ms-1" aria-hidden="true"></i></a>
                                    @endif
                                </div>
                            </div>
                        </article>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="mf-empty">
                            <i class="fas fa-boxes d-block mb-3" aria-hidden="true"></i>
                            <h3>{{ __('No suppliers found') }}</h3>
                            <p class="mb-3">{{ $hasFilters ? __('Try another product name or remove a filter.') : __('Suppliers will appear here once MedFind has reviewed and approved them.') }}</p>
                            @if($hasFilters)<a href="{{ route('website.medical-suppliers') }}" class="btn btn-outline-primary rounded-pill px-4">{{ __('Clear all filters') }}</a>@endif
                        </div>
                    </div>
                @endforelse
            </div>
            @if($suppliers->hasPages())<div class="mt-4">{{ $suppliers->links() }}</div>@endif
        </section>

        {{-- ── Product results ── --}}
        @if($products->isNotEmpty())
            <section class="mb-5" aria-labelledby="product-results-title">
                <div class="mf-results-head">
                    <div>
                        <h2 id="product-results-title" class="mf-section-title mb-0">{{ $hasFilters ? __('Matching products') : __('Products from suppliers') }} <span class="mf-results-count">{{ $products->total() }}</span></h2>
                        <p class="text-muted small mb-0">{{ __('Prices are not shown. Request a quotation and the supplier will contact you.') }}</p>
                    </div>
                </div>
                <div class="row g-3">
                    @foreach($products as $product)
                        @php($productUrl = route('website.medical-supplier.product', ['slug' => $product->supplier->slug, 'productSlug' => $product->slug]))
                        <div class="col-6 col-md-4 col-lg-3">
                            <article class="mf-product-card h-100">
                                <a href="{{ $productUrl }}" class="mf-product-card__img" tabindex="-1" aria-hidden="true">
                                    @if($product->image)<img src="{{ asset('uploads/store/'.$product->image) }}" alt="" loading="lazy">@else<i class="fas {{ \App\Support\HealthcareDirectoryCatalog::categoryIcon($product->category?->parent?->name ?? $product->category?->name) }}"></i>@endif
                                </a>
                                <div class="mf-product-card__body">
                                    @if($product->category)<div class="mf-product-card__cat">{{ $product->category->name }}</div>@endif
                                    <h3 class="mf-product-card__name"><a href="{{ $productUrl }}">{{ $product->name }}</a></h3>
                                    @if($product->brand)<p class="small mb-1"><span class="text-muted">{{ __('Brand') }}:</span> {{ $product->brand }}</p>@endif
                                    @if($product->description)<p class="small text-muted mb-2 mf-clamp-2">{{ Str::limit(strip_tags($product->description), 90) }}</p>@endif
                                    <p class="small mb-2"><i class="fas fa-building me-1 text-muted" aria-hidden="true"></i>{{ $product->supplier->name }}</p>
                                    @if(!empty($product->public_entitlements['inquiries']))
                                        <a class="btn btn-sm btn-primary rounded-pill w-100 mt-auto" href="{{ route('website.medical-supplier', ['slug' => $product->supplier->slug, 'product' => $product->id]) }}#quote">{{ __('Request Quotation') }}</a>
                                    @else
                                        <a class="btn btn-sm btn-outline-primary rounded-pill w-100 mt-auto" href="{{ $productUrl }}">{{ __('View product') }}</a>
                                    @endif
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
                @if($products->hasPages())<div class="mt-4">{{ $products->links() }}</div>@endif
            </section>
        @endif

        @include('patient.partials.supplier-positioning')

        {{-- ── Pricing plans ── --}}
        <section class="mt-5">
            <div class="text-center mb-4">
                <span class="mf-page-hero__eyebrow" style="color:var(--mf-blue)">{{ __('For suppliers') }}</span>
                <h2 class="mt-2" style="font-weight:800;color:var(--mf-ink)">{{ __('Get your company in front of healthcare buyers') }}</h2>
                <p class="text-muted">{{ __('Choose the plan that fits your business.') }}</p>
            </div>
            <div class="row g-4 justify-content-center">
                @foreach($plans as $index => $plan)
                    <div class="col-md-4">
                        <div class="mf-plan-card {{ $index === 1 ? 'mf-plan-card--featured' : '' }} h-100">
                            @if($index === 1)<div class="mb-3"><span class="mf-plan-card__badge">{{ __('Most popular') }}</span></div>@endif
                            <h3>{{ $plan['name'] }}</h3>
                            <p>{{ $plan['tagline'] ?? '' }}</p>
                            <div class="mf-plan-card__price">KSh {{ number_format($plan['price']) }}<span>/{{ $plan['duration'] }}</span></div>
                            <ul class="mt-3">@foreach($plan['features'] as $feature)<li>{{ $feature }}</li>@endforeach</ul>
                            <a class="btn {{ $index === 1 ? 'btn-primary' : 'btn-outline-primary' }} rounded-pill w-100" href="{{ route('website.partner.register', ['type' => 'supplier']) }}">{{ __('Get started') }} <i class="fas fa-arrow-right ms-2" aria-hidden="true"></i></a>
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="text-muted text-center small mt-3"><i class="fas fa-info-circle me-1" aria-hidden="true"></i>{{ __('Your profile goes live only after MedFind approves it. Payment does not automatically mean approval or the MedFind Verified badge.') }}</p>
        </section>

        <div class="mf-cta-strip mt-5 row align-items-center g-3">
            <div class="col-md-8">
                <h2 class="mb-1">{{ __('Are you a medical supplier?') }}</h2>
                <p>{{ __('Register your company, list your products and receive quotation requests from hospitals, clinics, laboratories and buyers across Kenya.') }}</p>
            </div>
            <div class="col-md-4 text-md-end">
                <a href="{{ route('website.partner.register', ['type' => 'supplier']) }}" class="btn btn-danger rounded-pill px-5 fw-semibold">{{ __('Register your company') }} <i class="fas fa-arrow-right ms-2" aria-hidden="true"></i></a>
            </div>
        </div>
    </div>
</div>
<script>
document.querySelectorAll('#supplier-filters [data-autosubmit]').forEach(function (field) {
    field.addEventListener('change', function () { field.form.submit(); });
});
</script>
@include('seo.browse-links', ['browseType' => 'supplier'])
@endsection
