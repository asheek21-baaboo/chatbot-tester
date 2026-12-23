<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Scenario extends Model
{
    public const ORDER_PLACEHOLDER = '{order_number}';

    protected $fillable = ['name', 'flow', 'message', 'lang', 'page'];

    public function needsOrder(): bool
    {
        return str_contains($this->message.$this->page, self::ORDER_PLACEHOLDER);
    }
}
