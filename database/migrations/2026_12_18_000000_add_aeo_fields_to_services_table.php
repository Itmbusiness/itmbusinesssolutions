<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->text('quick_answer')->nullable()->after('intro');
            $table->string('governing_authority')->nullable()->after('quick_answer');
            $table->string('statutory_forms')->nullable()->after('governing_authority');
            $table->string('typical_turnaround')->nullable()->after('statutory_forms');
            $table->string('statutory_fee_summary')->nullable()->after('price_unit');
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn([
                'quick_answer',
                'governing_authority',
                'statutory_forms',
                'typical_turnaround',
                'statutory_fee_summary',
            ]);
        });
    }
};
