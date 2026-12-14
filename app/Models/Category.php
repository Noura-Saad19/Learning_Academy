<?php

namespace App\Models;

use App\Models\Concerns\KeepsAPlainName;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;
    use KeepsAPlainName;
    protected $guarded =['id'];

    protected $casts = [
        'commission_rate' => 'float',
        'min_price' => 'integer',
        'max_price' => 'integer',
    ];

    /**
     * The range a price in this category may fall in, as the sentence a refusal
     * prints, or null when the category sets no bound at all.
     *
     * The sentence is built here rather than in each form so the admin form and
     * the trainer's form cannot word the same rule differently.
     */
    public function priceRangeSentence(): ?string
    {
        $min = $this->min_price;
        $max = $this->max_price;

        if ($min === null && $max === null) {
            return null;
        }

        if ($min !== null && $max !== null) {
            return __('courses.price_range_between', [
                'min' => \App\Support\Money::whole($min),
                'max' => \App\Support\Money::whole($max),
            ]);
        }

        if ($min !== null) {
            return __('courses.price_range_at_least', ['min' => \App\Support\Money::whole($min)]);
        }

        return __('courses.price_range_at_most', ['max' => \App\Support\Money::whole($max)]);
    }

    /**
     * Whether a price in whole currency units sits inside this category's range.
     */
    public function allowsPrice($price): bool
    {
        if ($price === null || $price === '') {
            return true;
        }

        $price = (int) $price;

        if ($this->min_price !== null && $price < (int) $this->min_price) {
            return false;
        }

        if ($this->max_price !== null && $price > (int) $this->max_price) {
            return false;
        }

        return true;
    }

    public function courses(){
        return $this->hasMany('App\Models\Course');
    }

    /**
     * The name to print: the Arabic one on an Arabic page, the plain one
     * everywhere else, and the plain one as the fallback when the Arabic name
     * was never written.
     */
    public function displayName(): string
    {
        $arabic = trim((string) $this->name_ar);

        return app()->getLocale() === 'ar' && $arabic !== '' ? $arabic : (string) $this->name;
    }
}
