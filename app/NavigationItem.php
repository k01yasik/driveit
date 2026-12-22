<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class NavigationItem extends Model
{
    protected $fillable = ['label', 'url', 'icon', 'sort_order', 'is_visible'];

    protected $attributes = ['is_visible' => true, 'icon' => 'home', 'sort_order' => 0];

    protected $casts = ['is_visible' => 'boolean', 'sort_order' => 'integer'];
}
