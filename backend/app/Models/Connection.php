<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One chatbot project: where its chatbot runs, where its order data lives,
 * and the secret both sides share with it.
 */
class Connection extends Model
{
    protected $fillable = ['name', 'chatbot_url', 'project_slug', 'data_api_url', 'secret'];

    protected $hidden = ['secret'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['secret' => 'encrypted'];
    }

    /**
     * @return HasMany<Chat, $this>
     */
    public function chats(): HasMany
    {
        return $this->hasMany(Chat::class);
    }
}
