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
