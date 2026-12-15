<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    use HasFactory;
    protected $guarded =['id'];

    /**
     * What the academy wrote back, oldest first.
     */
    public function replies()
    {
        return $this->hasMany(MessageReply::class)->orderBy('id');
    }

    public function lastReply()
    {
        return $this->hasOne(MessageReply::class)->latestOfMany();
    }

    /**
     * Whether anybody has answered this message yet.
     */
    public function isAnswered(): bool
    {
        return $this->replies()->whereNotNull('sent_at')->exists();
    }

    /**
     * The thread this message belongs to: every message from the same address.
     */
    public function thread()
    {
        return static::where('email', $this->email)->orderBy('id');
    }
}
