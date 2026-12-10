@extends('layouts.patient.layout')
@section('title')<title>{{ $product->name }} – {{ $supplier->name }} – {{ $setting->app_name }}</title>@endsection
@section('meta')<meta name="description" content="{{ \Illuminate\Support\Str::limit($product->description ?: __('Request a quotation for this medical product from :supplier.', ['supplier' => $supplier->name]), 155) }}">@endsection
@section('patient-content')
@php
    $canQuote = !empty($entitlements['inquiries']);
    $whatsApp = $supplier->whatsapp ? 'https://wa.me/'.preg_replace('/\D+/', '', $supplier->whatsapp) : null;
    $icon = \App\Support\HealthcareDirectoryCatalog::categoryIcon($product->category?->parent?->name ?? $product->category?->name);
@endphp
<div class="mf-public-page mf-product-page">
    <div class="container py-4 py-lg-5">
        <nav aria-label="{{ __('Breadcrumb') }}" class="mf-crumbs">
            <a href="{{ route('website.medical-suppliers') }}">{{ __('Medical suppliers') }}</a>
            @if($product->category?->parent)<span aria-hidden="true">/</span><a href="{{ route('website.medical-suppliers', ['category' => $product->category->parent->slug]) }}">{{ $product->category->parent->name }}</a>@endif
            <span aria-hidden="true">/</span><a href="{{ route('website.medical-supplier', ['slug' => $supplier->slug]) }}">{{ $supplier->name }}</a>
        </nav>

        <div class="row g-4 g-lg-5 mt-1">
            <div class="col-lg-6">
                <div class="mf-product-gallery">
                    <div class="mf-product-gallery__main">
                        @if($product->image)<img id="mf-product-main" src="{{ asset('uploads/store/'.$product->image) }}" alt="{{ $product->name }}">@else<i class="fas {{ $icon }}" aria-hidden="true"></i>@endif
                    </div>
                    @if($product->image && !empty($product->additional_images))
                        <div class="mf-product-gallery__thumbs">
                            @foreach(array_merge([$product->image], $product->additional_images) as $image)
                                <button type="button" data-src="{{ asset('uploads/store/'.$image) }}" aria-label="{{ __('Show image :n', ['n' => $loop->iteration]) }}"><img src="{{ asset('uploads/store/'.$image) }}" alt=""></button>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
            <div class="col-lg-6">
                @if($product->category)<a class="mf-product-card__cat d-inline-block mb-2" href="{{ route('website.medical-suppliers', ['category' => $product->category->slug]) }}">{{ $product->category->name }}</a>@endif
                <h1 class="mf-product-title">{{ $product->name }}</h1>
                <p class="mb-3">{{ __('Supplied by') }} <a href="{{ route('website.medical-supplier', ['slug' => $supplier->slug]) }}" class="fw-semibold">{{ $supplier->name }}</a> @include('patient.partials.partner-verified-badge', ['profile' => $supplier->providerProfile])</p>

                <dl class="mf-spec-table">
                    @if($product->brand)<div><dt>{{ __('Brand / manufacturer') }}</dt><dd>{{ $product->brand }}</dd></div>@endif
                    @if($product->model)<div><dt>{{ __('Model') }}</dt><dd>{{ $product->model }}</dd></div>@endif
                    @if($product->availability)<div><dt>{{ __('Availability') }}</dt><dd>{{ $product->availability }}</dd></div>@endif
                    <div><dt>{{ __('Price') }}</dt><dd>{{ __('On quotation') }}</dd></div>
                </dl>

                <div class="d-flex flex-wrap gap-2 my-4">
                    @if($canQuote)<a href="#quote" data-quote="{{ $product->id }}" class="btn btn-primary btn-lg rounded-pill px-4"><i class="fas fa-file-invoice me-2" aria-hidden="true"></i>{{ __('Request Quotation') }}</a>@endif
                    @if($whatsApp)<a href="{{ $whatsApp }}?text={{ rawurlencode(__('Hello, I found :product on MedFind and would like a quotation.', ['product' => $product->name])) }}" target="_blank" rel="noopener" class="btn btn-outline-success btn-lg rounded-pill px-4"><i class="fab fa-whatsapp me-1" aria-hidden="true"></i>{{ __('WhatsApp') }}</a>@endif
                    @if(!empty($entitlements['catalogue']) && $product->catalogue_is_public)<a class="btn btn-outline-secondary btn-lg rounded-pill px-4" href="{{ route('website.medical-supplier.catalogue', ['slug' => $supplier->slug, 'product' => $product->id]) }}"><i class="fas fa-file-pdf me-1" aria-hidden="true"></i>{{ __('Brochure') }}</a>@endif
                </div>

                @if($product->description)<h2 class="h6 text-uppercase text-muted">{{ __('Description') }}</h2><div class="mf-prose mb-4">{!! nl2br(e($product->description)) !!}</div>@endif
                @if($product->specifications)<h2 class="h6 text-uppercase text-muted">{{ __('Key specifications') }}</h2><div class="mf-prose mb-4">{!! nl2br(e($product->specifications)) !!}</div>@endif
                <p class="small text-muted"><i class="fas fa-info-circle me-1" aria-hidden="true"></i>{{ __('Prices and availability are confirmed by the supplier. MedFind does not process purchases or payments.') }}</p>
            </div>
        </div>

        @if($related->isNotEmpty())
            <section class="mt-5">
                <h2 class="mf-section-title">{{ __('More from :supplier', ['supplier' => $supplier->name]) }}</h2>
                <div class="row g-3">
                    @foreach($related as $item)
                        @php($itemUrl = route('website.medical-supplier.product', ['slug' => $supplier->slug, 'productSlug' => $item->slug]))
                        <div class="col-6 col-lg-3">
                            <article class="mf-product-card h-100">
                                <a href="{{ $itemUrl }}" class="mf-product-card__img" tabindex="-1" aria-hidden="true">@if($item->image)<img src="{{ asset('uploads/store/'.$item->image) }}" alt="" loading="lazy">@else<i class="fas {{ \App\Support\HealthcareDirectoryCatalog::categoryIcon($item->category?->parent?->name ?? $item->category?->name) }}"></i>@endif</a>
                                <div class="mf-product-card__body">
                                    @if($item->category)<div class="mf-product-card__cat">{{ $item->category->name }}</div>@endif
                                    <h3 class="mf-product-card__name"><a href="{{ $itemUrl }}">{{ $item->name }}</a></h3>
                                    @if($canQuote)<a href="#quote" data-quote="{{ $item->id }}" class="btn btn-sm btn-outline-primary rounded-pill w-100 mt-auto">{{ __('Request Quotation') }}</a>@endif
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
    @if($canQuote)
        <div class="mf-mobile-cta d-lg-none">
            <a href="#quote" data-quote="{{ $product->id }}" class="btn btn-primary rounded-pill flex-grow-1">{{ __('Request Quotation') }}</a>
            @if($whatsApp)<a href="{{ $whatsApp }}" target="_blank" rel="noopener" class="btn btn-success rounded-pill" aria-label="{{ __('WhatsApp') }}"><i class="fab fa-whatsapp" aria-hidden="true"></i></a>@endif
        </div>
    @endif
</div>
@if($canQuote)@include('patient.partials.supplier-quote-modal', ['supplier' => $supplier, 'products' => $supplier->public_products, 'selectedProductId' => $product->id])@endif
<script>
document.querySelectorAll('.mf-product-gallery__thumbs button').forEach(function (thumb) {
    thumb.addEventListener('click', function () { var main = document.getElementById('mf-product-main'); if (main) main.src = thumb.dataset.src; });
});
</script>
@endsection
