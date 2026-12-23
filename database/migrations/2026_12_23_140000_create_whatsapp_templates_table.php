<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('whatsapp_templates')) {
            Schema::create('whatsapp_templates', function (Blueprint $table) {
                $table->id();
                $table->string('external_id', 100)->nullable();
                $table->string('name', 160);
                $table->string('language', 20)->default('en_US');
                $table->string('category', 40)->default('UTILITY');
                $table->string('status', 40)->default('APPROVED');
                $table->string('header_text', 255)->nullable();
                $table->text('body_text');
                $table->string('footer_text', 255)->nullable();
                $table->unsignedSmallInteger('parameter_count')->default(0);
                $table->timestamp('synced_at')->nullable();
                $table->timestamps();

                $table->unique(['name', 'language']);
                $table->index(['status', 'name']);
            });
        }

        // Seed Meta's universal default template idempotently so staff can test immediately.
        $now = now();
        DB::table('whatsapp_templates')->updateOrInsert(
            ['name' => 'hello_world', 'language' => 'en_US'],
            [
                'category' => 'UTILITY',
                'status' => 'APPROVED',
                'header_text' => 'Hello World',
                'body_text' => 'Welcome and congratulations!! This message demonstrates your ability to send a WhatsApp message notification from the Cloud API, hosted by Meta. Thank you for taking the time to test with us.',
                'footer_text' => 'WhatsApp Business Platform sample message',
                'parameter_count' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_templates');
    }
};
