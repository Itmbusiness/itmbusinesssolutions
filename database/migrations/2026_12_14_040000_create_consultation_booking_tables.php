<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultation_services', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('description', 500);
            $table->unsignedSmallInteger('duration_minutes');
            $table->unsignedInteger('price_cents');
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('consultation_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_service_id')->constrained()->restrictOnDelete();
            $table->dateTime('starts_at')->unique();
            $table->string('channel', 20);
            $table->string('status', 20)->default('available');
            $table->timestamps();
            $table->index(['status', 'starts_at']);
        });

        Schema::create('consultation_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_slot_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference', 32)->unique();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 50)->nullable();
            $table->text('topic')->nullable();
            $table->json('service_snapshot');
            $table->string('status', 20)->default('requested');
            $table->string('joining_details', 500)->nullable();
            $table->timestamp('consent_at');
            $table->timestamps();
        });

        foreach ([
            ['Introductory call', 'Confirm whether ITM can help with your registration, compliance or business question.', 15, 0],
            ['Business consultation', 'Discuss a specific setup, compliance or operational decision and agree on next steps.', 30, 3500],
            ['Business planning session', 'Work through a business plan, operating priorities or a more involved compliance question.', 60, 7000],
        ] as [$name, $description, $minutes, $cents]) {
            DB::table('consultation_services')->insert([
                'name' => $name,
                'description' => $description,
                'duration_minutes' => $minutes,
                'price_cents' => $cents,
                'is_published' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('consultation_bookings');
        Schema::dropIfExists('consultation_slots');
        Schema::dropIfExists('consultation_services');
    }
};
