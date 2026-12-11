<?php

namespace Tests\Feature;

use App\Http\Middleware\DemoModeMiddleware;
use App\Models\ProviderProfile;
use App\Models\ProviderSubscription;
use App\Support\HealthcareDirectoryCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Modules\Doctor\app\Services\SubscriptionPlanService;
use Modules\HealthcareInstitution\app\Models\HealthcareInstitution;
use Modules\Installer\app\Models\Configuration;
use Modules\MedicalSupplier\app\Models\MedicalSupplier;
use Modules\MedicalSupplier\app\Models\SupplierCategory;
use Tests\TestCase;

/** Checks the Healthcare Courses and Medical Suppliers pages against the client's briefs. */
class CoursesSuppliersBriefTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.app_mode' => 'LIVE', 'app.url' => 'http://localhost']);
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');
        $this->withoutMiddleware(DemoModeMiddleware::class);
        Configuration::create(['config' => 'setup_complete', 'value' => 1]);
        Cache::put('setup_complete_status', true);
        // The public layout reads many settings; unknown ones read as empty here.
        Cache::put('setting', new class extends \stdClass {
            public $maintenance_mode = false; public $timezone = 'Africa/Nairobi'; public $app_name = 'MedFind'; public $version = '1';
            public function __get($key) { return null; }
            public function __isset($key) { return false; }
        });
    }

    public function test_supplier_categories_follow_the_brief_order_and_exclude_pharmaceuticals(): void
    {
        $main = SupplierCategory::whereNull('parent_id')->where('is_active', true)->orderBy('sort_order')->pluck('name')->all();
        $this->assertSame(array_keys(HealthcareDirectoryCatalog::SUPPLIER_CATEGORIES), array_slice($main, 0, 19));
        $this->assertTrue(SupplierCategory::where('name', 'Hospital Beds')->whereNotNull('parent_id')->exists());
        $this->assertFalse(SupplierCategory::where('is_active', true)->where('name', 'like', '%Pharmac%')->exists());
    }

    public function test_school_plans_use_the_brief_prices(): void
    {
        $plans = collect(app(SubscriptionPlanService::class)->defaults('school'))->keyBy('id');
        $this->assertSame([5000, 3], [$plans['standard']['price'], $plans['standard']['duration_months']]);
        $this->assertSame([10000, 3], [$plans['premium']['price'], $plans['premium']['duration_months']]);
        $this->assertSame([15000, 6], [$plans['executive']['price'], $plans['executive']['duration_months']]);
    }

    public function test_courses_page_lists_every_course_and_filters_by_course(): void
    {
        $nursing = $this->createSchool('Nairobi Nursing College', 'Nairobi', ['Nursing']);
        $this->createSchool('Mombasa Pharmacy School', 'Mombasa', ['Pharmacy']);

        $page = $this->get(route('website.healthcare-courses'))->assertOk()->assertSee('Healthcare Courses');
        foreach (HealthcareDirectoryCatalog::COURSES as $course) $page->assertSee(e($course), false);

        $this->get(route('website.healthcare-courses', ['course' => 'Nursing']))->assertOk()
            ->assertSee('Nairobi Nursing College')->assertDontSee('Mombasa Pharmacy School');
        $this->get(route('website.healthcare-courses', ['location' => 'Mombasa']))->assertOk()
            ->assertSee('Mombasa Pharmacy School')->assertDontSee('Nairobi Nursing College');
        $this->get(route('website.healthcare-institution', ['slug' => $nursing->slug]))->assertOk()->assertSee('Courses offered');
    }

    public function test_product_search_finds_a_supplier_by_subcategory_without_knowing_its_name(): void
    {
        $beds = SupplierCategory::where('name', 'Hospital Beds')->firstOrFail();
        [$supplier] = $this->createSupplier('Acme Medical Ltd', 'acme-medical');
        $supplier->categories()->attach($beds->id);
        $this->createSupplier('Unrelated Lab Co', 'unrelated-lab');

        $this->get(route('website.medical-suppliers', ['q' => 'hospital beds']))->assertOk()
            ->assertSee('Acme Medical Ltd')->assertDontSee('Unrelated Lab Co');
        $furniture = SupplierCategory::where('name', 'Hospital Furniture & Infrastructure')->firstOrFail();
        $this->get(route('website.medical-suppliers', ['category' => $furniture->slug]))->assertOk()
            ->assertSee('Acme Medical Ltd')->assertDontSee('Unrelated Lab Co');
    }

    public function test_supplier_page_has_brief_heading_filters_and_category_grid(): void
    {
        $this->createSupplier('Acme Medical Ltd', 'acme-medical');
        $page = $this->get(route('website.medical-suppliers'))->assertOk()
            ->assertSee('Find Medical Suppliers')->assertSee('Browse Suppliers by Category')
            ->assertSee('MedFind Verified')->assertSee('Request Quotation')->assertSee('Other counties');
        foreach (array_keys(HealthcareDirectoryCatalog::SUPPLIER_CATEGORIES) as $category) $page->assertSee(e($category), false);
        $page->assertDontSee('Buy Now')->assertDontSee('Add to Cart');
    }

    public function test_verification_filter_and_authorised_distributor_claim_need_admin_verification(): void
    {
        [$verified, $verifiedProfile] = $this->createSupplier('Verified Supplies', 'verified-supplies');
        $verifiedProfile->update(['verification_status' => ProviderProfile::VERIFICATION_VERIFIED, 'verified_at' => now()]);
        [$unverified] = $this->createSupplier('Claimed Distributor', 'claimed-distributor');
        $unverified->update(['supplier_types' => ['Authorised Distributor', 'Importer']]);

        $this->get(route('website.medical-suppliers', ['verification' => 'verified']))->assertOk()
            ->assertSee('Verified Supplies')->assertDontSee('Claimed Distributor');
        $this->get(route('website.medical-supplier', ['slug' => 'claimed-distributor']))->assertOk()
            ->assertSee('Importer')->assertDontSee('Authorised Distributor');
    }

    public function test_nationwide_supplier_appears_for_any_location(): void
    {
        [$supplier] = $this->createSupplier('Countrywide Supplies', 'countrywide');
        $supplier->update(['counties_served' => ['Nationwide']]);
        [$local] = $this->createSupplier('Kisumu Only', 'kisumu-only');
        $local->update(['counties_served' => ['Kisumu'], 'address' => 'Kisumu']);

        $this->get(route('website.medical-suppliers', ['location' => 'Nairobi']))->assertOk()
            ->assertSee('Countrywide Supplies')->assertDontSee('Kisumu Only');
    }

    public function test_quote_without_contact_details_returns_to_the_form_instead_of_an_error_page(): void
    {
        [$supplier] = $this->createSupplier('Acme Medical Ltd', 'acme-medical');
        $this->from(route('website.medical-supplier', ['slug' => $supplier->slug]))
            ->post(route('website.medical-supplier.quotations', ['slug' => $supplier->slug]), ['name' => 'Jane'])
            ->assertRedirect()->assertSessionHasErrors('phone');

        $this->post(route('website.medical-supplier.quotations', ['slug' => $supplier->slug]), ['name' => 'Jane', 'phone' => '0700000000'])
            ->assertRedirect(route('website.medical-supplier', ['slug' => $supplier->slug]))->assertSessionHas('quote_sent');
        $this->assertDatabaseHas('medical_supplier_quotation_requests', ['medical_supplier_id' => $supplier->id, 'name' => 'Jane']);
    }

    public function test_portal_rejects_pharmaceutical_supplier_type(): void
    {
        [$supplier] = $this->createSupplier('Acme Medical Ltd', 'acme-medical');
        $this->actingAs($supplier, 'supplier')
            ->put(route('website.partner.profile.update', ['type' => 'supplier']), ['name' => 'Acme Medical Ltd', 'supplier_types' => ['Pharmaceuticals']])
            ->assertSessionHasErrors('supplier_types.0');
    }

    private function createSupplier(string $name, string $slug): array
    {
        $profile = ProviderProfile::create(['provider_type' => ProviderProfile::TYPE_SUPPLIER, 'provider_id' => random_int(1000000000, 2000000000), 'status' => ProviderProfile::STATUS_PUBLISHED, 'published_at' => now()]);
        $supplier = MedicalSupplier::create(['provider_profile_id' => $profile->id, 'name' => $name, 'slug' => $slug, 'official_email' => $slug.'@example.test', 'phone' => '0700000000', 'address' => 'Nairobi', 'password' => bcrypt('password'), 'email_verified_at' => now()]);
        $profile->update(['provider_id' => $supplier->id]);
        ProviderSubscription::create([
            'provider_profile_id' => $profile->id, 'plan_code' => 'premium', 'package_name' => 'Premium', 'amount' => 5000,
            'currency' => 'KES', 'duration_months' => 3, 'status' => ProviderSubscription::STATUS_APPROVED,
            'starts_at' => now()->subMinute(), 'expires_at' => now()->addMonths(3), 'approved_at' => now()->subMinute(),
            'metadata' => ['entitlements' => collect(app(SubscriptionPlanService::class)->defaults('supplier'))->firstWhere('id', 'premium')['entitlements']],
        ]);
        return [$supplier, $profile];
    }

    private function createSchool(string $name, string $location, array $courses): HealthcareInstitution
    {
        $profile = ProviderProfile::create(['provider_type' => ProviderProfile::TYPE_SCHOOL, 'provider_id' => random_int(1000000000, 2000000000), 'status' => ProviderProfile::STATUS_PUBLISHED, 'published_at' => now()]);
        $school = HealthcareInstitution::create(['provider_profile_id' => $profile->id, 'name' => $name, 'slug' => \Illuminate\Support\Str::slug($name), 'location' => $location, 'official_email' => \Illuminate\Support\Str::slug($name).'@example.test', 'password' => bcrypt('password')]);
        $profile->update(['provider_id' => $school->id]);
        ProviderSubscription::create([
            'provider_profile_id' => $profile->id, 'plan_code' => 'standard', 'package_name' => 'Standard', 'amount' => 5000,
            'currency' => 'KES', 'duration_months' => 3, 'status' => ProviderSubscription::STATUS_APPROVED,
            'starts_at' => now()->subMinute(), 'expires_at' => now()->addMonths(3), 'approved_at' => now()->subMinute(),
            'metadata' => ['entitlements' => collect(app(SubscriptionPlanService::class)->defaults('school'))->firstWhere('id', 'standard')['entitlements']],
        ]);
        foreach ($courses as $course) $school->courses()->create(['name' => $course, 'slug' => \Illuminate\Support\Str::slug($course), 'approval_status' => 'approved']);
        return $school;
    }
}
