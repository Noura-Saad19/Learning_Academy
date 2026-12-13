<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    /**
     * The mark the project ships with.
     *
     * It is the theme's own wordmark, not the academy's, so the site never
     * shows it as one: until a logo is uploaded through the dashboard the
     * academy's name stands as its mark instead. An upload is always stored
     * under a name of its own, so this file name can only be the shipped one.
     */
    public const SHIPPED_LOGO = 'logo.png';

    protected $guarded = ['id'];

    /**
     * Whether the academy has a logo of its own to show.
     */
    public function hasOwnLogo(): bool
    {
        $logo = trim((string) $this->logo);

        return $logo !== '' && $logo !== self::SHIPPED_LOGO;
    }
}
