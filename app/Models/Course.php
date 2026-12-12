<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    use HasFactory;

    /**
     * The languages a course can be taught in. A course is taught in one of
     * them, and its title and description are written in that language; the
     * site around it stays bilingual.
     */
    public const LANGUAGES = [
        'en' => 'English',
        'ar' => 'Arabic',
    ];

    /**
     * What a course reads as when it carries no language of its own: every
     * course that was in the table before the column existed.
     */
    public const DEFAULT_LANGUAGE = 'en';

    protected $guarded =['id'];

    /**
     * The most a course fee can be. Far above any real fee, and inside the
     * range of the integer column it is stored in.
     */
    public const PRICE_MAX = 1000000;

    /**
     * The fee is an integer column, so it is handed out as an integer whatever
     * the driver returns, and printed the same way everywhere. An archived
     * course carries the time it was archived, which is what the public pages
     * filter on.
     */
    protected $casts = [
        'price' => 'integer',
        'archived_at' => 'datetime',
    ];

    /**
     * The fee as a page shows it: dollars and thousands separators, so a four
     * figure fee reads as $1,500 and never as a bare string.
     */
    public function getFormattedPriceAttribute(): string
    {
        return '$'.number_format((int) $this->price);
    }

    /**
     * The name of the language the course is taught in, ready to show. A value
     * the list does not know falls back to the default instead of breaking the
     * page.
     */
    public function languageLabel(): string
    {
        return self::LANGUAGES[$this->language] ?? self::LANGUAGES[self::DEFAULT_LANGUAGE];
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

    /**
     * A course that is still on the public site and still takes enrolments.
     * Archiving is the reversible alternative to deleting a course that
     * already has enrolments, so every public listing starts here.
     */
    public function scopeActive($query)
    {
        return $query->whereNull('archived_at');
    }

    /**
     * A course that was taken off the public site but is still on record in
     * the admin and in the reports.
     */
    public function scopeArchived($query)
    {
        return $query->whereNotNull('archived_at');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function archive(): void
    {
        if (! $this->isArchived()) {
            $this->archived_at = now();
            $this->save();
        }
    }

    public function unarchive(): void
    {
        if ($this->isArchived()) {
            $this->archived_at = null;
            $this->save();
        }
    }
    public function reviews(){
        return $this->hasMany('App\Models\Review');
    }

    /**
     * The reviews the academy has published. Everything else stays off the
     * course page and out of the averages.
     */
    public function publishedReviews(){
        return $this->hasMany('App\Models\Review')->published();
    }

}
