<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteVisit extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'visited_date',
        'visitor_hash',
        'path',
        'source',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'referrer',
        'device',
        'locale',
        'ip',
        'created_at',
    ];

    protected $casts = [
        'visited_date' => 'date',
        'created_at' => 'datetime',
    ];
}
