<?php

namespace Modules\MedicalSupplier\app\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplierCategory extends Model
{
    use HasFactory;

    protected $table = 'medical_supplier_categories';
    protected $fillable = ['parent_id', 'name', 'slug', 'sort_order', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];

    public function parent(): BelongsTo { return $this->belongsTo(self::class, 'parent_id'); }
    public function children(): HasMany { return $this->hasMany(self::class, 'parent_id'); }
    /** Active categories as a flat list: each main category (in the brief's order) followed by its subcategories. */
    public static function orderedTree(): \Illuminate\Support\Collection
    {
        $all = static::query()->with('parent')->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $children = $all->whereNotNull('parent_id')->groupBy('parent_id');
        return $all->whereNull('parent_id')->values()->flatMap(fn ($parent) => collect([$parent])->merge($children->get($parent->id, collect())))
            ->merge($all->whereNotNull('parent_id')->filter(fn ($c) => ! $all->contains('id', $c->parent_id)))->values();
    }

    public function suppliers(): BelongsToMany { return $this->belongsToMany(MedicalSupplier::class, 'medical_supplier_category_supplier'); }
}
