# Healthcare Courses & Medical Suppliers: review against the client briefs

This compares the site with the two client briefs (*Healthcare Courses* and *Medical Suppliers Developer Brief*).
It lists what was missing, what this branch fixes, what still needs a decision, and UX advice.

Branch: `feature/courses-suppliers-brief-alignment`

---

## 1. Why the client felt it wasn't done

Much of the backend already existed: accounts, plans, admin review, quotations and analytics. But the **parts the client looks at first** didn't match her briefs:

| What the client sees | Before | Brief |
|---|---|---|
| School prices | KSh 3,000/1 mo · 5,000/3 mo · 8,000/6 mo (the supplier prices) | **5,000/3 mo · 10,000/3 mo · 15,000/6 mo** |
| Healthcare Courses dropdown | No dropdown. Only courses already in the database appeared, so with no schools the page showed nothing | All **60 courses** in a dropdown/search |
| 19 supplier categories + subcategories | Not in the code; an admin had to type them in | Exact list, exact order |
| "Browse Suppliers by Category" | Missing (only a dropdown) | Required section |
| Supplier filters | No **Verification** filter; location and type lists were built from whatever suppliers typed | Fixed Location, Supplier type and Verification filters |
| Supplier types in portal | Included **"Pharmaceuticals"**; list didn't match the brief | 9 specific types; pharmaceuticals excluded |
| Supplier page heading | "Find products. Connect with suppliers." | **"Find Medical Suppliers"** + set supporting text |
| Homepage supplier button | "Explore all suppliers" | **"Explore Medical Suppliers →"** |
| Homepage courses | Placeholder ("A focused directory is coming") on every visit: the controller never loaded featured courses | Course search bar + picture banner linking to Courses |
| Badge wording | "Verified" / "Licence verified" / "Verified by MedFind"; two badges could show at once | **"✓ MedFind Verified"** / **"✓ MedFind Verified Institution"** |
| Plan copy | "Features activate immediately on payment" | Listing must **not** go live on payment alone |

## 2. Bugs found while testing

1. **Request Quotation needed two clicks.** The button on supplier-profile products went to the product page `#quote`, which had no form, so the user had to click again.
2. **Quote without phone and email showed a raw error page** (HTTP 422) and lost what the user had typed.
3. **Cookie bar covered the quote form's "Send request" button** for first-time visitors (z-index 1080 vs. 1055 for the modal).
4. **Homepage featured course cards weren't clickable.**
5. On the courses page, the card loop reused the `$course` variable.
6. "Authorised Distributor" showed publicly without verification (the brief requires verification first).

All fixed in this branch.

## 3. What this branch changes

### Shared data, one source of truth: `app/Support/HealthcareDirectoryCatalog.php`
60 courses, 19 categories with 226 subcategories and icons, 9 supplier types, location filters, areas served (including *Nationwide* and *East Africa*), 13 regulators, and services. It also lists the words that mark pharmaceutical items.

### Migrations (both safe to re-run)
- `…_sync_medical_supplier_categories_with_brief`: loads the 19 categories and subcategories in the brief's order. It keeps admin-made categories (listed after these) and switches off any pharmaceutical/medicine category.
- `…_correct_school_subscription_prices`: the live site reads prices from `subscription_packages`, which were seeded with the wrong school prices. This corrects only rows **still at the old seeded values**, so a price an admin set on purpose is left alone. Existing subscribers keep what they paid for.

### Healthcare Courses
- Search bar with a **Course** dropdown (all 60), Location (47 counties) and keyword, on the Courses page and the homepage.
- **Browse by course** grid: all 60 courses, with a count of institutions offering each. "Show all" expands the list.
- Course filter highlights the matching course on each school card.
- Plan cards: correct prices; "Up to 5 / 15 / Unlimited courses"; no free listing; approval wording.
- Institution profile: **verification panel** (body, registration no., accreditation expiry, date verified), shown only after an admin verifies the institution.
- Portal: course name suggests the 60 courses and saves them in the brief's spelling, so "nursing" and "Nursing" group together. Accreditation body is now a regulator dropdown.
- Homepage: Executive schools' courses now actually appear (the plan promised "Homepage exposure").

### Medical Suppliers
- Page heading and copy exactly as the brief, plus "Popular" quick searches taken from its examples.
- Filters: **Category** (19 groups with subcategories), **Location** (Nairobi, Mombasa, Kisumu, Nakuru, Other counties, Nationwide), **Supplier type**, **Verification**, and Brand. Active filters appear as removable chips.
- **Browse Suppliers by Category**: 19 icon tiles in the brief's order.
- Search finds suppliers **by product category/subcategory**: "hospital beds" finds a supplier listed under *Hospital Beds* even if no product or company name says so. Picking a main category includes its subcategories. A **Nationwide** supplier appears for every location.
- **Supplier card** (brief §21): logo, name, ✓ MedFind Verified, short description, main categories, product categories, location, View Profile, **Request Quotation**, Visit Website.
- **Product card** (brief §22): image, name, brand, category, short description, **Request Quotation**. No price. No Buy/Cart wording anywhere.
- **Supplier profile redesigned** as a business page (dark teal header, so it looks different from doctor and facility profiles). Sections: Products (filter by category), About, categories supplied, Brands, Services, Catalogues, Gallery, Areas served. A sticky contact card has "Visit Supplier Website →", and phones get a sticky Request Quotation / WhatsApp / Call bar.
- **Request Quotation opens a form in a pop-up** from any card, the profile or the product page, with the product already selected. Fields follow the brief §8. After sending, the user sees a success banner with "Also message on WhatsApp".
- "MedFind does not sell…" positioning statement (brief §24).
- Portal: supplier types follow the brief exactly (server-side too, so "Pharmaceuticals" is rejected). Categories are listed as group → subcategory. Areas served include Nationwide / East Africa.

### "MedFind Verified" now follows one rule
For schools and suppliers the badge shows only when an admin has verified the profile (`ProviderProfile` verified). Paying never grants it, and the licence-expiry job removes it.

## 4. Testing done

- New `tests/Feature/CoursesSuppliersBriefTest.php` (9 tests) covers: category order and no pharma, school prices, all 60 courses listed and filtering by course and location, subcategory search, heading/filters/grid, the verification filter and the Authorised Distributor rule, Nationwide, the quote error flow, and the portal rejecting "Pharmaceuticals". **All pass.**
- Full suite: the **same 22 tests fail before and after** this branch (pre-existing; see `tests/KNOWN_FAILING.md`). Nothing new broke.
- Ran the site locally with demo data and clicked through it in a real browser at desktop and phone sizes: 8 pages, no JavaScript errors. Quote flow checked end to end.

## 5. Still open: needs a decision or more work

1. **"Below the Ambulance section."** The courses brief places the picture banner below an *Ambulance* section, but **no Ambulance section exists** in the code. For now the banner sits right after Specialists and Facilities. Ask the client whether Ambulance is planned; the banner can move under it later.
2. **Verify individual courses.** Courses can be approved, rejected or sent back for changes, but there is no separate *verified* status per course, and no admin field for a course's approval body. Needs a small schema and admin change.
3. **Supplier company documents** (company profile, service brochures, with a public/private switch). Only *product* catalogues are supported now; company-level public documents need a new upload type.
4. **Product page links / catalogue links** (brief §9, "direct links to relevant product pages"). There is no per-product external URL field yet.
5. **WhatsApp delivery of quotations.** Enquiries go by email and to the supplier dashboard. Sending them automatically on WhatsApp needs the WhatsApp Business API (paid). For now users get a one-tap WhatsApp button after sending.
6. **Admin-entered verification data.** Registration number and accreditation body are typed by the school; the brief says the admin records them. Recommend making them admin-only (or admin-confirmed) in the verification screen.
7. **Existing supplier data.** Suppliers who chose old types (e.g. "Pharmaceuticals") keep them in the database until they re-save. The public filters already use the new list. A quick admin pass is advisable, as the brief asks MedFind to review mixed pharma/non-pharma companies anyway.

## 6. UX advice for the client

1. **Lead with the product, not the company.** Buyers search "oxygen concentrator", not company names. The search now handles this. Ask suppliers to tag every product with a **subcategory**: the category grid, filters and search all depend on it.
2. **Make verification visible and meaningful.** Show the verification body and date on profiles (done for schools; do the same for suppliers once the admin records the data). The badge is the main trust signal for buyers and students.
3. **Keep the quotation form short.** Only Name plus phone *or* email is required. Every extra required field loses buyers; leave the rest optional, as now.
4. **Seed real content before launch.** An empty directory looks broken. Aim for at least 3 verified suppliers in the top categories and 5 schools covering Nursing, Clinical Medicine and KRCHN before promoting the pages.
5. **Images.** Ask suppliers for square product photos on white backgrounds, and schools for a campus/skills-lab cover photo. Cards are designed around them, and an icon is shown when missing.
6. **Measure the funnel** (search → profile → quote) in the supplier dashboard insights, and review the most-searched terms that return nothing every month. They show which categories to recruit suppliers for.
7. **Clear the browser cache after deploy.** New styles are in `public/patient/css/medfind-directory.css`, cache-busted automatically.

## 7. Deploying

```bash
php artisan migrate --force
php artisan optimize:clear
```

Then, in Admin → Subscription Packages, check that the school prices read 5,000 / 10,000 / 15,000. If an admin had changed them by hand, the migration left them alone on purpose.
