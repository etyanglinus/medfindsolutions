{{-- "MedFind Verified" badge for schools and suppliers. Shown only when a MedFind admin has verified the profile;
     paying for a plan never grants it. Usage: @include('patient.partials.partner-verified-badge', ['profile' => $supplier->providerProfile, 'label' => __('MedFind Verified')]) --}}
@if(!empty($profile) && $profile->isVerified())
    <span class="mf-badge mf-badge--verified" title="{{ __('MedFind has reviewed this listing\'s registration documents.') }}"><i class="fas fa-check-circle" aria-hidden="true"></i>{{ $label ?? __('MedFind Verified') }}</span>
@endif
