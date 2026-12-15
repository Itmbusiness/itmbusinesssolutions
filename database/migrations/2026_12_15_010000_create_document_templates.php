<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_templates', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('body');
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('generated_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_template_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->unsignedInteger('template_version');
            $table->text('body');
            $table->timestamps();
            $table->index(['lead_id', 'created_at']);
        });

        DB::table('document_templates')->insert([
            [
                'slug' => 'client-onboarding-checklist',
                'name' => 'Client onboarding checklist',
                'body' => "ITM Business Solutions\nClient onboarding checklist\n\nDate: {{date}}\nReference: {{lead_reference}}\nClient: {{contact_name}}\nCompany: {{company_name}}\n\nConfirm the agreed service scope and quotation.\nConfirm the primary contact and preferred communication channel.\nList the information and source records required for the agreed work.\nConfirm who at ITM Business Solutions owns the next action and its due date.\n\nThis is an operational checklist. Add the case-specific requirements before sharing.",
                'version' => 1, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'slug' => 'records-request',
                'name' => 'Records request',
                'body' => "ITM Business Solutions\nRecords request\n\nDate: {{date}}\nReference: {{lead_reference}}\nTo: {{contact_name}}\nCompany: {{company_name}}\n\nPlease provide the records listed for your agreed service.\n\nRecords needed:\n[Complete this list for this client.]\n\nRequested by: ITM Business Solutions\nDue date: [Confirm the case-specific date.]\n\nPlease use the agreed secure delivery channel for sensitive records.",
                'version' => 1, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('generated_documents');
        Schema::dropIfExists('document_templates');
    }
};
