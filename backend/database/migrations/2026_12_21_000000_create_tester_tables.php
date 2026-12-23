<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('connections', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('chatbot_url');
            $table->string('project_slug');
            $table->string('data_api_url');
            $table->text('secret');
            $table->timestamps();
        });

        Schema::create('scenarios', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('flow', 8)->nullable();
            $table->text('message');
            $table->string('lang', 2)->default('en');
            $table->string('page')->nullable();
            $table->timestamps();
        });

        Schema::create('chats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('connection_id')->constrained()->cascadeOnDelete();
            $table->string('scenario_name');
            $table->string('email');
            $table->string('order_number')->nullable();
            $table->string('lang', 2);
            $table->string('page')->nullable();
            $table->text('opening_message');
            $table->uuid('conversation_id')->nullable();
            $table->json('entries');
            $table->json('support')->nullable();
            $table->json('limit')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chats');
        Schema::dropIfExists('scenarios');
        Schema::dropIfExists('connections');
    }
};
