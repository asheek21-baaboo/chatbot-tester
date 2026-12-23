<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One test conversation: what was sent, what came back, and the chatbot's
 * open conversation and flow step.
 */
class Chat extends Model
{
    protected $fillable = [
        'connection_id', 'scenario_name', 'email', 'order_number', 'lang', 'page',
        'opening_message', 'conversation_id', 'entries', 'support', 'limit',
    ];

    protected $attributes = ['entries' => '[]'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['entries' => 'array', 'support' => 'array', 'limit' => 'array'];
    }

    /**
     * @return BelongsTo<Connection, $this>
     */
    public function connection(): BelongsTo
    {
        return $this->belongsTo(Connection::class);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addEntry(string $role, string $text = '', array $data = []): void
    {
        $this->entries = [...$this->entries, ['role' => $role, 'text' => $text, 'at' => now()->format('H:i:s'), ...$data]];
    }

    /**
     * What the chat page renders.
     *
     * @return array<string, mixed>
     */
    public function state(): array
    {
        return [
            'entries' => $this->entries,
            'support' => $this->support,
            'limit' => $this->limit,
            'conversation_id' => $this->conversation_id,
        ];
    }
}
