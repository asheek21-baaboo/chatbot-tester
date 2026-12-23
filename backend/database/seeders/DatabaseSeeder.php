<?php

namespace Database\Seeders;

use App\Models\Scenario;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * One starting scenario per support flow. Existing names are left alone,
     * so edits made in the platform survive a reseed.
     */
    public function run(): void
    {
        $scenarios = [
            ['F1 · Where is my order', 'f1', 'Where is my order {order_number}?', 'en'],
            ['F1 · No order number (order picker)', 'f1', 'Where is my order?', 'en'],
            ['F1 · Wo ist meine Bestellung', 'f1', 'Wo ist meine Bestellung {order_number}?', 'de'],
            ['F2 · Damaged item', 'f2', 'The item in my order {order_number} arrived damaged.', 'en'],
            ['F2 · Return without reason', 'f2', 'I want to return my order {order_number}.', 'en'],
            ['F3 · Cancel order', 'f3', 'Please cancel my order {order_number}.', 'en'],
            ['F4 · Refund timing', 'f4', 'When will I get my refund for order {order_number}?', 'en'],
            ['F5 · Return status', 'f5', 'What is the status of my return for order {order_number}?', 'en'],
            ['F6 · Product question', 'f6', 'I have a question about a product in my order {order_number}.', 'en'],
            ['F7 · Cancel subscription', 'f7', 'I want to cancel my subscription.', 'en'],
            ['F8 · Wrong delivery address', 'f8', 'The delivery address on my order {order_number} is wrong.', 'en'],
            ['F9 · Stop advertising emails', 'f9', 'Please stop sending me advertising emails.', 'en'],
        ];

        foreach ($scenarios as [$name, $flow, $message, $lang]) {
            Scenario::query()->firstOrCreate(['name' => $name], compact('flow', 'message', 'lang'));
        }
    }
}
