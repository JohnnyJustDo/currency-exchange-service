<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    protected $fillable = [
        'code',
        'name',
        'rate',
        'fetched_at',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'fetched_at' => 'datetime',
        'rate' => 'string', // 'string' to maintain BCMath precision
    ];}
