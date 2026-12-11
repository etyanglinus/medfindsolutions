<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Modules\HealthcareInstitution\app\Models\HealthcareCourse;
use Modules\HealthcareInstitution\app\Models\HealthcareInstitution;
use Modules\HealthcareInstitution\app\Models\HealthcareInstitutionEnquiry;
use App\Services\PartnerPortalService;
use App\Support\HealthcareDirectoryCatalog;

class SchoolDirectoryController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));
        $course = trim((string) $request->query('course', ''));
        $location = trim((string) $request->query('location', ''));
        $portal = app(PartnerPortalService::class);
        $approvedCourse = fn ($q, string $name) => $q->where('approval_status', 'approved')->where('name', 'like', "%{$name}%");
        $institutions = HealthcareInstitution::published()
            ->when($term !== '', fn ($q) => $q->where(fn ($s) => $s->where('name', 'like', "%{$term}%")
                ->orWhere('location', 'like', "%{$term}%")
                ->orWhereHas('courses', fn ($c) => $approvedCourse($c, $term))))
            ->when($course !== '', fn ($q) => $q->whereHas('courses', fn ($c) => $approvedCourse($c, $course)))
            ->when($location !== '', fn ($q) => $q->where('location', 'like', "%{$location}%"))
            ->with(['providerProfile.subscriptions', 'courses' => fn ($q) => $q->where('approval_status', 'approved')->orderByDesc('is_featured')->orderBy('name')]);
        $institutions = \App\Support\PlanRanking::apply($institutions, 'school')->paginate(12)->withQueryString();

        // Every course in the client's list is browsable, with how many published institutions offer it.
        $approvedNames = HealthcareCourse::query()->where('approval_status', 'approved')
            ->whereHas('institution', fn ($q) => $q->published())->get(['name', 'healthcare_institution_id']);
        $courseCatalog = collect(HealthcareDirectoryCatalog::COURSES)->map(fn ($name) => [
            'name' => $name,
            'count' => $approvedNames->filter(fn ($row) => Str::contains(Str::lower($row->name), Str::lower($name)))->pluck('healthcare_institution_id')->unique()->count(),
        ]);
        $otherCourses = $approvedNames->pluck('name')->map(fn ($name) => Str::squish($name))->unique()
            ->reject(fn ($name) => collect(HealthcareDirectoryCatalog::COURSES)->contains(fn ($c) => Str::contains(Str::lower($name), Str::lower($c))))->sort()->values();

        $plans = app(\Modules\Doctor\app\Services\SubscriptionPlanService::class)->for('school');
        $institutions->getCollection()->transform(function ($institution) use ($portal, $course) {
            $institution->public_entitlements = $institution->providerProfile ? $portal->entitlements($institution->providerProfile) : [];
            $institution->public_courses = $institution->courses->filter(fn ($item) => ! $item->is_featured || ! empty($institution->public_entitlements['featured_courses']));
            if ($course !== '') $institution->public_courses = $institution->public_courses->sortByDesc(fn ($item) => Str::contains(Str::lower($item->name), Str::lower($course)))->values();
            if (empty($institution->public_entitlements['campus_facilities'])) $institution->facilities = null;
            if (empty($institution->public_entitlements['practical_training'])) $institution->practical_training = null;
            if (empty($institution->public_entitlements['accommodation'])) $institution->accommodation = null;
            if (empty($institution->public_entitlements['international_pathways'])) $institution->international_pathways = null;
            if (empty($institution->public_entitlements['intake_promotion'])) { $institution->intake_campaign_title = null; $institution->intake_campaign_ends_at = null; }
            return $institution;
        });
        $locations = HealthcareInstitution::published()->whereNotNull('location')->pluck('location')->map(fn ($l) => Str::squish($l))->filter()->unique()->sort()->values();
        return view('patient.healthcare-courses', compact('institutions', 'courseCatalog', 'otherCourses', 'term', 'course', 'location', 'locations', 'plans'));
    }

    public function course(string $slug): View
    {
        $courseName = str_replace('-', ' ', $slug);
        $institutions = HealthcareInstitution::published()
            ->whereHas('courses', fn ($q) => $q->where('approval_status', 'approved')->where('slug', $slug))
            ->with(['providerProfile.subscriptions', 'courses' => fn ($q) => $q->where('approval_status', 'approved')->where('slug', $slug)])
            ->orderBy('name')->paginate(12);
        abort_if($institutions->isEmpty(), 404);
        $title = $institutions->first()->courses->first()?->name ?? Str::headline($courseName);
        return view('patient.healthcare-course-show', compact('slug', 'title', 'institutions'));
    }

    public function institution(string $slug): View
    {
        $institution = HealthcareInstitution::published()
            ->where('slug', $slug)
            ->with(['providerProfile.subscriptions', 'courses' => fn ($q) => $q->where('approval_status', 'approved')->orderBy('name')])
            ->firstOrFail();
        $institution->public_entitlements = $institution->providerProfile ? app(PartnerPortalService::class)->entitlements($institution->providerProfile) : [];
        $institution->public_courses = $institution->courses->filter(fn ($course) => ! $course->is_featured || ! empty($institution->public_entitlements['featured_courses']));
        $institution->public_courses = $institution->public_courses->map(function ($course) use ($institution) {
            if (empty($institution->public_entitlements['application_information'])) $course->application_information = null;
            return $course;
        });
        if (empty($institution->public_entitlements['campus_facilities'])) $institution->facilities = null;
        if (empty($institution->public_entitlements['practical_training'])) $institution->practical_training = null;
        if (empty($institution->public_entitlements['accommodation'])) $institution->accommodation = null;
        if (empty($institution->public_entitlements['international_pathways'])) $institution->international_pathways = null;
        if (empty($institution->public_entitlements['intake_promotion'])) { $institution->intake_campaign_title = null; $institution->intake_campaign_ends_at = null; }
        return view('patient.healthcare-institution-show', compact('institution'));
    }

    public function enquire(Request $request, string $slug): RedirectResponse
    {
        $institution = HealthcareInstitution::published()->where('slug', $slug)->firstOrFail();
        $data = $request->validate([
            'healthcare_course_id' => ['nullable', 'integer', 'exists:healthcare_courses,id'],
            'name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'], 'organisation' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:3000'],
        ]);
        if (! empty($data['healthcare_course_id'])) {
            abort_unless($institution->courses()->where('id', $data['healthcare_course_id'])->where('approval_status', 'approved')->exists(), 422);
        }
        $enquiry = $institution->enquiries()->create($data);
        try { Mail::raw($data['message'], fn ($mail) => $mail->to($institution->official_email)->replyTo($data['email'], $data['name'])->subject(__('New healthcare course enquiry'))); }
        catch (\Throwable $exception) { report($exception); }
        return back()->with('message', __('Your enquiry has been sent to the institution.'))->with('enquiry_id', $enquiry->id);
    }
}
