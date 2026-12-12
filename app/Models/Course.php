<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    use HasFactory;
    protected $guarded =['id'];

    /**
     * The most a course fee can be. Far above any real fee, and inside the
     * range of the integer column it is stored in.
     */
    public const PRICE_MAX = 1000000;

    /**
     * The fee is an integer column, so it is handed out as an integer whatever
     * the driver returns, and printed the same way everywhere.
     */
    protected $casts = [
        'price' => 'integer',
    ];

    /**
     * The fee as a page shows it: dollars and thousands separators, so a four
     * figure fee reads as $1,500 and never as a bare string.
     */
    public function getFormattedPriceAttribute(): string
    {
        return '$'.number_format((int) $this->price);
    }

    public function Category(){
        return $this->belongsTo('App\Models\Category');
    }
    public function trainer(){
        return $this->belongsTo('App\Models\Trainer');
    }
    public function students(){
     return   $this->belongsToMany('App\Models\Student');
    }

}
