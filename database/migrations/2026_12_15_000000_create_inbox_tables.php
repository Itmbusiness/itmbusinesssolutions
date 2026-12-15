<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inbox_conversations', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 24);
            $table->string('external_key', 160);
            $table->string('contact_name')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 16)->default('open');
            $table->timestamp('last_message_at')->nullable();
            $table->timestamp('last_inbound_at')->nullable();
            $table->timestamps();
            $table->unique(['channel', 'external_key']);
            $table->index(['status', 'last_message_at']);
        });

        Schema::create('inbox_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inbox_conversation_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 24);
            $table->string('external_id', 160)->nullable();
            $table->string('direction', 16);
            $table->string('status', 16)->default('received');
            $table->string('subject')->nullable();
            $table->text('body');
            $table->text('error')->nullable();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('occurred_at');
            $table->timestamps();
            $table->unique(['channel', 'external_id']);
            $table->index(['inbox_conversation_id', 'occurred_at']);
        });

        Schema::create('inbox_sync_states', function (Blueprint $table) {
            $table->string('channel')->primary();
            $table->string('cursor')->nullable();
            $table->timestamp('last_success_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inbox_sync_states');
        Schema::dropIfExists('inbox_messages');
        Schema::dropIfExists('inbox_conversations');
    }
};
