<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pivot-style rows for the menu_item_meal_types table.
 *
 * The table uses a composite primary key, so this model is only used for
 * reads and relationship queries; writes go through the relationship.
 */
#[Fillable(['menu_item_id', 'meal_type'])]
class MenuItemMealType extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $table = 'menu_item_meal_types';

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class);
    }
}
