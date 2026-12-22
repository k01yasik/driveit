<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class SocialLink extends Model
{
    protected $fillable = ['name', 'url', 'icon', 'sort_order', 'is_visible'];

    protected $attributes = ['is_visible' => true, 'icon' => 'telegram', 'sort_order' => 0];

    protected $casts = ['is_visible' => 'boolean', 'sort_order' => 'integer'];
}
