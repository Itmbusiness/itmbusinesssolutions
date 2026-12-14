<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->string('title');
            $table->string('package_slug')->nullable();
            $table->unsignedInteger('first_year_cents');
            $table->unsignedInteger('renewal_cents')->nullable();
            $table->text('scope');
            $table->date('valid_until');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('superseded_at')->nullable();
            $table->timestamps();
            $table->unique(['lead_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_quotes');
    }
};
