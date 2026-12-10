<?php

use App\Support\HealthcareDirectoryCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Loads the 19 main supplier categories (in the client's order) and their subcategories.
 * Safe to run more than once. Existing admin-made categories are kept and listed after these;
 * pharmaceutical/medicine categories are switched off because the brief excludes them.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('medical_supplier_categories')) return;
        $now = now();

        $position = 0;
        foreach (HealthcareDirectoryCatalog::SUPPLIER_CATEGORIES as $name => $definition) {
            $position++;
            $parentId = $this->upsert($name, HealthcareDirectoryCatalog::categorySlug($name), null, $position, $now);
            foreach ($definition['children'] as $index => $child) {
                $this->upsert($child, HealthcareDirectoryCatalog::subcategorySlug($name, $child), $parentId, $index + 1, $now);
            }
        }

        $known = array_keys(HealthcareDirectoryCatalog::SUPPLIER_CATEGORIES);
        DB::table('medical_supplier_categories')->whereNull('parent_id')->whereNotIn('name', $known)->where('sort_order', '<', 100)
            ->update(['sort_order' => DB::raw('sort_order + 100'), 'updated_at' => $now]);

        foreach (HealthcareDirectoryCatalog::EXCLUDED_TERMS as $term) {
            DB::table('medical_supplier_categories')->whereRaw('lower(name) like ?', ['%'.$term.'%'])->update(['is_active' => false, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        // Categories may already be linked to suppliers and products, so they are left in place.
    }

    private function upsert(string $name, string $slug, ?int $parentId, int $sortOrder, $now): int
    {
        $existing = DB::table('medical_supplier_categories')->where('slug', $slug)->first()
            ?? DB::table('medical_supplier_categories')->where('name', $name)
                ->when($parentId === null, fn ($q) => $q->whereNull('parent_id'), fn ($q) => $q->where('parent_id', $parentId))->first();

        $values = ['name' => $name, 'parent_id' => $parentId, 'sort_order' => $sortOrder, 'is_active' => true, 'updated_at' => $now];
        if ($existing) {
            DB::table('medical_supplier_categories')->where('id', $existing->id)->update($values);
            return (int) $existing->id;
        }

        $base = $slug; $suffix = 2;
        while (DB::table('medical_supplier_categories')->where('slug', $slug)->exists()) $slug = Str::limit($base, 240, '').'-'.$suffix++;

        return (int) DB::table('medical_supplier_categories')->insertGetId($values + ['slug' => $slug, 'created_at' => $now]);
    }
};
