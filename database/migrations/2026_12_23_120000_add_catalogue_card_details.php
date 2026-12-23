<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catalogue_items', function (Blueprint $table) {
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
        });

        if (DB::table('catalogue_items')->exists()) {
            return;
        }

        $now = now();
        $position = 0;
        $rows = [];
        foreach (DB::table('packages')->where('is_published', true)->orderBy('position')->orderBy('id')->pluck('id') as $id) {
            $rows[] = ['source_type' => 'package', 'source_id' => $id, 'position' => ++$position, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now];
        }
        foreach (DB::table('services')->join('service_categories', 'service_categories.id', '=', 'services.service_category_id')
            ->where('services.is_published', true)->where('service_categories.is_published', true)
            ->orderBy('services.position')->orderBy('services.id')->pluck('services.id') as $id) {
            $rows[] = ['source_type' => 'service', 'source_id' => $id, 'position' => ++$position, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now];
        }
        if ($rows !== []) {
            DB::table('catalogue_items')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::table('catalogue_items', function (Blueprint $table) {
            $table->dropColumn(['description', 'image_path']);
        });
    }
};
