<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    use HasFactory;
    protected $guarded =['id'];
    public function Category(){
        return $this->belongsTo('App\Models\Category');
    }
    public function trainer(){
        return $this->belongsTo('App\Models\Trainer');
    }
    public function students(){
     return   $this->belongsToMany('App\Models\Student');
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
