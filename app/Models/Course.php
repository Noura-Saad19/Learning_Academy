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

}
