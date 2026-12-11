{{-- Request Quotation form in a modal (Suppliers brief, section 8). Opens from any "Request Quotation" link that ends in #quote;
     ?product=ID preselects the product. Usage: @include('patient.partials.supplier-quote-modal', ['supplier' => $supplier, 'products' => $supplier->public_products]) --}}
@php($preselect = (string) old('medical_supplier_product_id', request('product', $selectedProductId ?? '')))
<div class="modal fade mf-quote-modal" id="quote" tabindex="-1" aria-labelledby="quote-title" aria-hidden="true" data-open-on-error="{{ $errors->any() ? '1' : '0' }}">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" method="POST" action="{{ route('website.medical-supplier.quotations', ['slug' => $supplier->slug]) }}">
            @csrf
            <div class="modal-header">
                <div>
                    <h2 class="modal-title h5" id="quote-title">{{ __('Request Quotation') }}</h2>
                    <p class="small text-muted mb-0">{{ __('Sent directly to :supplier', ['supplier' => $supplier->name]) }}</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                @if($errors->any())
                    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                @endif
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="quote-product">{{ __('Product required') }}</label>
                        <select class="form-select" id="quote-product" name="medical_supplier_product_id">
                            <option value="">{{ __('General enquiry (describe below)') }}</option>
                            @foreach($products as $option)
                                <option value="{{ $option->id }}" @selected($preselect === (string) $option->id)>{{ $option->name }}{{ $option->brand ? ' – '.$option->brand : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="quote-name">{{ __('Name') }} <span class="text-danger" aria-hidden="true">*</span></label>
                        <input class="form-control" id="quote-name" name="name" required maxlength="255" autocomplete="name" value="{{ old('name') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="quote-org">{{ __('Organisation / Facility') }}</label>
                        <input class="form-control" id="quote-org" name="organisation" maxlength="255" autocomplete="organization" value="{{ old('organisation') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="quote-phone">{{ __('Phone number') }}</label>
                        <input class="form-control" id="quote-phone" name="phone" type="tel" maxlength="40" autocomplete="tel" placeholder="07XX XXX XXX" value="{{ old('phone') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="quote-email">{{ __('Email') }}</label>
                        <input class="form-control" id="quote-email" name="email" type="email" maxlength="255" autocomplete="email" value="{{ old('email') }}">
                    </div>
                    <div class="col-12"><p class="form-text mt-n2 mb-0">{{ __('Give at least a phone number or an email so the supplier can reach you.') }}</p></div>
                    <div class="col-md-4">
                        <label class="form-label" for="quote-qty">{{ __('Quantity required') }}</label>
                        <input class="form-control" id="quote-qty" name="quantity" type="number" min="1" max="1000000" inputmode="numeric" value="{{ old('quantity') }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="quote-message">{{ __('Additional requirements / message') }}</label>
                        <textarea class="form-control" id="quote-message" name="message" maxlength="4000" rows="4" placeholder="{{ __('Specifications, delivery location, timeline…') }}">{{ old('message') }}</textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <small class="text-muted"><i class="fas fa-lock me-1" aria-hidden="true"></i>{{ __('MedFind does not process orders or payments.') }}</small>
                <button type="submit" class="btn btn-primary rounded-pill px-4">{{ __('Send request') }}</button>
            </div>
        </form>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var el = document.getElementById('quote');
    if (!el || !window.bootstrap) return;
    var modal = bootstrap.Modal.getOrCreateInstance(el);
    var product = document.getElementById('quote-product');
    function open(productId) {
        if (productId && product) product.value = productId;
        modal.show();
    }
    document.querySelectorAll('[data-quote]').forEach(function (button) {
        button.addEventListener('click', function (event) { event.preventDefault(); open(button.dataset.quote); });
    });
    if (location.hash === '#quote' || el.dataset.openOnError === '1') open(new URLSearchParams(location.search).get('product'));
    el.addEventListener('hidden.bs.modal', function () {
        if (location.hash === '#quote') history.replaceState(null, '', location.pathname + location.search);
    });
});
</script>
