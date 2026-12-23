<?php

use App\Models\Chat;
use App\Models\Connection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');

function testConnection(): Connection
{
    return Connection::query()->create([
        'name' => 'Local',
        'chatbot_url' => 'https://bot.test',
        'project_slug' => 'shop',
        'data_api_url' => 'https://shop.test/api/chat-data',
        'secret' => 'test-secret',
    ]);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function testChat(array $attributes = []): Chat
{
    return Chat::query()->create([
        'connection_id' => testConnection()->id,
        'scenario_name' => 'F1',
        'email' => 'jane@example.com',
        'lang' => 'en',
        'opening_message' => 'Where is my order?',
        ...$attributes,
    ]);
}
