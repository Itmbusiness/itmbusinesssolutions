<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_companies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('registration_number', 80)->nullable();
            $table->timestamps();
        });

        Schema::create('compliance_engagements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_company_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->json('package_snapshot');
            $table->date('starts_on');
            $table->date('renews_on')->nullable()->index();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('compliance_obligations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('compliance_engagement_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40);
            $table->string('period', 60);
            $table->date('due_on')->index();
            $table->date('records_due_on')->nullable();
            $table->string('status', 30);
            $table->date('filed_on')->nullable();
            $table->string('filing_reference', 120)->nullable();
            $table->timestamps();
            $table->unique(['compliance_engagement_id', 'type', 'period'], 'obligation_period_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compliance_obligations');
        Schema::dropIfExists('compliance_engagements');
        Schema::dropIfExists('client_companies');
    }
};
