<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    use HasFactory;

    protected $fillable = [
        'phone',
        'profile_name',
    ];

    public function conversations()
    {
        return $this->hasMany(Conversation::class);
    }

    // Si quieres obtener directamente la conversación abierta:
    public function activeConversation()
    {
        return $this->hasOne(Conversation::class)->where('status', 'open');
    }
}
