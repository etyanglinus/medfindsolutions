<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Fixed reference lists from the client's Healthcare Courses and Medical Suppliers briefs.
 * Keep the order exactly as written in the briefs: the public pages show them in this order.
 */
class HealthcareDirectoryCatalog
{
    /** Healthcare Courses dropdown/search list (Courses brief, section 2). */
    public const COURSES = [
        'Bachelor of Medicine and Surgery (MBChB)', 'Clinical Medicine and Surgery', 'Nursing',
        'Kenya Registered Community Health Nursing (KRCHN)', 'Midwifery', 'Perioperative Nursing',
        'Critical Care Nursing', 'Nurse Anaesthesia', 'Emergency and Critical Care for Clinical Officers',
        'Family Health for Clinical Officers', 'Public Health', 'Community Health', 'Nutrition and Dietetics',
        'Medical Laboratory Sciences', 'Pharmacy', 'Pharmaceutical Technology', 'Physiotherapy',
        'Occupational Therapy', 'Radiography', 'Medical Imaging', 'Dental Technology', 'Dental Therapy',
        'Optometry', 'Biomedical Sciences', 'Biomedical Engineering Technology', 'Microbiology',
        'Biochemistry', 'Biotechnology', 'Epidemiology', 'Global Health',
        'Health Records and Information Technology', 'Healthcare Administration', 'Health Support Services',
        'Healthcare Assistant (HCA)', 'Caregiver', 'Certified Nursing Assistant (CNA)', 'Home-Based Care',
        'Phlebotomy', 'Perioperative Theatre Technology', 'Theatre Sterile Assistant',
        'Occupational Health and Safety', 'First Aid', 'Basic Life Support (BLS)', 'HIV Counselling',
        'Infection Prevention and Control', 'Maternal and Child Health', 'Emergency Care', 'Basic Nutrition',
        'Environmental Health', 'Speech and Language Therapy', 'Audiology', 'Prosthetics and Orthotics',
        'Medical Social Work', 'Health Promotion', 'Health Education', 'Health Economics', 'Health Policy',
        'Health Research', 'Mental Health', 'Palliative Care',
    ];

    /** Regulators an admin can record as the verification body (Courses brief, section 6). */
    public const VERIFICATION_BODIES = [
        'CUE – Universities', 'TVETA – TVET institutions', 'KMPDC – Medicine/Dentistry',
        'Nursing Council of Kenya – Nursing/Midwifery', 'Clinical Officers Council – Clinical Medicine',
        'Pharmacy and Poisons Board – Pharmacy', 'KMLTTB – Medical Laboratory Sciences',
        'Physiotherapy Council of Kenya – Physiotherapy', 'Occupational Therapy Council – Occupational Therapy',
        'KNDI – Nutrition & Dietetics', 'Radiographers Board – Radiography/Radiotherapy',
        'PHOTC – Public Health', 'Other relevant professional regulatory body',
    ];

    /** Supplier types (Suppliers brief, section 5). */
    public const SUPPLIER_TYPES = [
        'Manufacturer', 'Importer', 'Distributor', 'Wholesaler', 'Retailer', 'Authorised Distributor',
        'Equipment Service Provider', 'Medical Equipment Supplier', 'Medical Supplies Supplier',
    ];

    /** Shown publicly only after an admin has verified the supplier (Suppliers brief, section 10). */
    public const TYPES_NEEDING_VERIFICATION = ['Authorised Distributor'];

    /** Location filter on the public page (Suppliers brief, section 20). */
    public const LOCATION_FILTERS = ['Nairobi', 'Mombasa', 'Kisumu', 'Nakuru', 'Other counties', 'Nationwide'];

    /** Areas a supplier can serve, listed first in the portal (Suppliers brief, section 14). */
    public const PRIORITY_AREAS = ['Nationwide', 'East Africa', 'Nairobi', 'Kiambu', 'Mombasa', 'Kisumu', 'Machakos', 'Nakuru'];

    public const KENYA_COUNTIES = [
        'Baringo', 'Bomet', 'Bungoma', 'Busia', 'Elgeyo-Marakwet', 'Embu', 'Garissa', 'Homa Bay', 'Isiolo',
        'Kajiado', 'Kakamega', 'Kericho', 'Kiambu', 'Kilifi', 'Kirinyaga', 'Kisii', 'Kisumu', 'Kitui', 'Kwale',
        'Laikipia', 'Lamu', 'Machakos', 'Makueni', 'Mandera', 'Marsabit', 'Meru', 'Migori', 'Mombasa',
        "Murang'a", 'Nairobi', 'Nakuru', 'Nandi', 'Narok', 'Nyamira', 'Nyandarua', 'Nyeri', 'Samburu', 'Siaya',
        'Taita-Taveta', 'Tana River', 'Tharaka-Nithi', 'Trans Nzoia', 'Turkana', 'Uasin Gishu', 'Vihiga',
        'Wajir', 'West Pokot',
    ];

    /**
     * Main supplier categories in the exact order of the brief, each with its icon and subcategories.
     * No pharmaceutical/medicine category, on purpose (Suppliers brief, section 23).
     */
    public const SUPPLIER_CATEGORIES = [
        'Medical Supplies & Consumables' => ['icon' => 'fa-band-aid', 'children' => ['Wound Care & Dressings', 'Gauze, Swabs & Cotton Products', 'Bandages & Tapes', 'Syringes & Needles', 'IV Sets & Infusion Supplies', 'Catheters & Urinary Supplies', 'Urine & Drainage Bags', 'Feeding Tubes & Enteral Supplies', 'Colostomy, Ileostomy & Urostomy Supplies', 'Incontinence & Adult Care Products', 'Disposable Medical Products', 'Examination Gloves', 'Medical Masks & Respiratory Disposables', 'Maternity Consumables', 'Neonatal Consumables', 'Dialysis Consumables', 'Blood Collection & Sample Collection Products', 'Other Medical Supplies']],
        'Medical Equipment' => ['icon' => 'fa-heartbeat', 'children' => ['Patient Monitoring Equipment', 'Vital Signs Monitors', 'ECG & Cardiac Monitoring Equipment', 'Blood Pressure Monitors', 'Glucometers & Diabetes Equipment', 'General Examination Equipment', 'Nebulisers', 'Suction Machines', 'Oxygen Concentrators & Oxygen Equipment', 'Respiratory Equipment', 'Ventilators', 'Infusion Pumps & Syringe Pumps', 'Defibrillators', 'Resuscitation Equipment', 'Anaesthesia Equipment', 'Electrosurgical Equipment', 'Autoclaves & Sterilisation Equipment', 'Other Medical Equipment']],
        'Physiotherapy, Orthopaedic & Rehabilitation' => ['icon' => 'fa-wheelchair', 'children' => ['Physiotherapy Equipment', 'Rehabilitation Equipment', 'Exercise Equipment', 'Electrotherapy Equipment', 'TENS & EMS Equipment', 'Traction Equipment', 'Orthopaedic Supports & Braces', 'Splints', 'Prosthetics', 'Wheelchairs', 'Walking Frames & Crutches', 'Mobility Aids', 'Patient Transfer Equipment']],
        'Laboratory Supplies & Equipment' => ['icon' => 'fa-flask', 'children' => ['Laboratory Analysers', 'Haematology Equipment', 'Biochemistry Equipment', 'Immunoassay Equipment', 'Electrolyte Analysers', 'Microbiology Equipment', 'Molecular Diagnostics', 'Pathology Equipment', 'Histology & Cytology Equipment', 'Microscopes', 'Centrifuges', 'Incubators', 'Laboratory Refrigerators & Freezers', 'Blood Bank Equipment', 'Laboratory Glassware & Plasticware', 'Laboratory Consumables', 'Laboratory Reagents & Chemicals', 'Rapid Diagnostic Tests & Test Kits', 'Pipettes & Laboratory Accessories', 'Laboratory Safety Equipment']],
        'Diagnostic & Imaging' => ['icon' => 'fa-x-ray', 'children' => ['Ultrasound Machines', 'X-Ray Machines', 'Digital & Portable X-Ray', 'Mammography Equipment', 'CT Equipment', 'MRI Equipment', 'Imaging Accessories', 'PACS & Imaging Systems', 'Radiology Equipment', 'Radiology Protection Equipment', 'Other Diagnostic Equipment']],
        'Surgical Supplies & Instruments' => ['icon' => 'fa-cut', 'children' => ['General Surgical Instruments', 'Surgical Instrument Sets', 'Obstetric & Gynaecology Instruments', 'Orthopaedic Surgical Instruments', 'ENT Surgical Instruments', 'Ophthalmic Surgical Instruments', 'Urology Instruments', 'Laparoscopic Instruments & Equipment', 'Endoscopy Equipment', 'Surgical Sutures & Staples', 'Surgical Blades', 'Surgical Consumables', 'Operating Theatre Equipment', 'Surgical Lighting', 'Instrument Trays & Trolleys']],
        'ICU & Critical Care' => ['icon' => 'fa-procedures', 'children' => ['ICU Beds', 'Patient Monitors', 'Ventilators', 'CPAP & BiPAP Equipment', 'Infusion & Syringe Pumps', 'Defibrillators', 'Critical Care Equipment', 'ICU Accessories', 'Neonatal Critical Care Equipment']],
        'Maternity & Newborn Care' => ['icon' => 'fa-baby', 'children' => ['Delivery Beds & Tables', 'Fetal Monitors & CTG Machines', 'Obstetric Dopplers', 'Infant Incubators', 'Neonatal Warmers', 'Phototherapy Equipment', 'Neonatal Resuscitation Equipment', 'Baby Scales', 'Neonatal Monitors', 'Breast Pumps', 'Maternity Equipment & Supplies']],
        'Hospital Furniture & Infrastructure' => ['icon' => 'fa-bed', 'children' => ['Hospital Beds', 'ICU Beds', 'Electric & Manual Beds', 'Maternity Beds', 'Examination Couches', 'Delivery Beds', 'Treatment Couches', 'Bedside Lockers & Tables', 'Hospital Cabinets & Storage', 'Medical Trolleys', 'Emergency Trolleys', 'Patient Stretchers', 'Wheelchair Stretchers', 'Hospital Screens & Dividers', 'Hospital Chairs', 'Waiting Area Furniture', 'Theatre Furniture', 'Laboratory Furniture', 'Mortuary Furniture']],
        'Dental Supplies & Equipment' => ['icon' => 'fa-tooth', 'children' => ['Dental Chairs & Units', 'Dental X-Ray & Imaging', 'Dental Handpieces', 'Dental Instruments', 'Dental Consumables', 'Dental Materials', 'Dental Laboratory Equipment', 'Dental Sterilisation Equipment', 'Orthodontic Supplies', 'Dental PPE']],
        'PPE, Infection Prevention & Hygiene' => ['icon' => 'fa-head-side-mask', 'children' => ['Examination & Surgical Gloves', 'Face Masks & Respirators', 'Protective Gowns & Aprons', 'Head & Shoe Covers', 'Eye & Face Protection', 'Hand Hygiene Products', 'Disinfectants', 'Sterilisation Supplies', 'Sharps Containers', 'Clinical Waste Products', 'Other Infection Prevention Products']],
        'Homecare & Personal Medical Equipment' => ['icon' => 'fa-home', 'children' => ['Home Oxygen Equipment', 'Home Monitoring Equipment', 'Home Respiratory Equipment', 'Homecare Beds', 'Pressure-Relief Mattresses', 'Home Nebulisers', 'Homecare Mobility Aids', 'Home Rehabilitation Equipment', 'Ostomy & Continence Products', 'Daily Living Aids']],
        'Emergency, Ambulance & First Aid' => ['icon' => 'fa-ambulance', 'children' => ['First Aid Kits', 'Emergency Bags', 'Ambulance Stretchers', 'Scoop Stretchers', 'Emergency Oxygen Equipment', 'Trauma Supplies', 'Splints & Cervical Collars', 'Emergency Monitoring Equipment', 'Emergency Resuscitation Equipment']],
        'Dialysis & Renal Care' => ['icon' => 'fa-tint', 'children' => ['Haemodialysis Machines', 'Dialysis Chairs & Beds', 'Dialysis Consumables', 'Dialysis Filters & Lines', 'Dialysis Catheters', 'Dialysis Water Treatment Systems', 'RO Systems', 'Renal Care Equipment']],
        'Ophthalmic & Optical Equipment' => ['icon' => 'fa-eye', 'children' => ['Ophthalmic Equipment', 'Slit Lamps', 'Ophthalmoscopes', 'Retinoscopes', 'Tonometers', 'Ophthalmic Diagnostic Equipment', 'Ophthalmic Surgical Instruments', 'Optical Instruments', 'Eyewear & Frames', 'Lenses & Optical Accessories']],
        'ENT Equipment & Supplies' => ['icon' => 'fa-deaf', 'children' => ['ENT Examination Equipment', 'ENT Diagnostic Equipment', 'ENT Surgical Instruments', 'Audiology Equipment', 'Hearing Assessment Equipment', 'ENT Consumables']],
        'Mortuary & Post-Mortem Equipment' => ['icon' => 'fa-archive', 'children' => ['Mortuary Refrigerators', 'Mortuary Beds', 'Body Trolleys', 'Body Bags', 'Mortuary Cabinets', 'Post-Mortem Tables', 'Autopsy Instruments', 'Mortuary Consumables']],
        'Medical Training & Simulation' => ['icon' => 'fa-user-graduate', 'children' => ['Medical Manikins', 'Nursing Manikins', 'CPR Training Manikins', 'Obstetric Manikins', 'Neonatal Manikins', 'Clinical Skills Equipment', 'Anatomy Models', 'Simulation Equipment', 'First Aid Training Equipment']],
        'Biomedical Engineering, Installation & Maintenance' => ['icon' => 'fa-tools', 'children' => ['Equipment Installation', 'Equipment Commissioning', 'Preventive Maintenance', 'Equipment Repair', 'Equipment Calibration', 'Biomedical Engineering Services', 'Equipment Testing', 'Spare Parts', 'Technical Support', 'Equipment Training', 'Equipment Maintenance Contracts']],
    ];

    /** Services a supplier can list (Suppliers brief, section 11). */
    public const SUPPLIER_SERVICES = [
        'Equipment Installation', 'Equipment Maintenance', 'Equipment Repair', 'Calibration', 'Equipment Training',
        'Technical Support', 'Equipment Servicing', 'Delivery', 'Equipment Commissioning', 'After-sales Support',
    ];

    /** Words that mark a pharmaceutical category or product, which the Suppliers brief excludes. */
    public const EXCLUDED_TERMS = ['pharmaceutical', 'medicine', 'drug', 'pharmacy', 'prescription'];

    public static function categorySlug(string $name): string
    {
        return Str::slug(str_replace('&', 'and', $name));
    }

    /** Subcategory slugs are prefixed with their parent so shared names (ICU Beds, Ventilators) stay unique. */
    public static function subcategorySlug(string $parent, string $child): string
    {
        return self::categorySlug($parent).'--'.self::categorySlug($child);
    }

    public static function categoryIcon(?string $name): string
    {
        return self::SUPPLIER_CATEGORIES[$name]['icon'] ?? 'fa-box-open';
    }

    public static function courseSlug(string $name): string
    {
        return Str::slug($name);
    }

    /** Returns the brief's spelling of a course when the given name matches one (ignoring case and spacing). */
    public static function canonicalCourse(string $name): string
    {
        $key = Str::of($name)->lower()->squish()->toString();
        foreach (self::COURSES as $course) {
            if (Str::lower($course) === $key) return $course;
        }
        return Str::squish($name);
    }

    public static function supplierAreas(): array
    {
        return array_values(array_unique(array_merge(self::PRIORITY_AREAS, self::KENYA_COUNTIES)));
    }
}
