<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One reply to a contact-form message, and how its send ended.
 *
 * A reply is kept whether it left or not: a failed send is a fact the academy
 * has to see, so the row stays with the reason on it rather than vanishing.
 */
class MessageReply extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'sent_at' => 'datetime',
        'failed_at' => 'datetime',
    ];

    public function message()
    {
        return $this->belongsTo(Message::class);
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }

    public function failed(): bool
    {
        return $this->failed_at !== null && $this->sent_at === null;
    }

    public function sent(): bool
    {
        return $this->sent_at !== null;
    }
}
