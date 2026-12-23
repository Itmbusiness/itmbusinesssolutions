<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tools', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('short_name');
            $table->string('category', 120);
            $table->string('icon', 60)->default('wrench');
            $table->string('image', 120)->nullable();
            $table->string('eyebrow')->nullable();
            $table->text('lead');
            $table->text('quick_answer')->nullable();
            $table->text('disclaimer')->nullable();
            $table->string('last_updated', 80)->nullable();
            $table->string('seo_title')->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->json('related_services')->nullable();
            $table->json('faqs')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_published')->default(true);
            $table->boolean('is_indexable')->default(true);
            $table->timestamps();

            $table->index(['is_published', 'position']);
        });

        $items = config('tools.items', []);
        if (! is_array($items)) {
            return;
        }

        $now = now();
        $position = 1;

        foreach ($items as $slug => $item) {
            if (! is_array($item)) {
                continue;
            }

            $toolSlug = is_string($item['slug'] ?? null) && $item['slug'] !== '' ? $item['slug'] : (string) $slug;

            DB::table('tools')->updateOrInsert(
                ['slug' => $toolSlug],
                [
                    'name' => (string) ($item['name'] ?? $toolSlug),
                    'short_name' => (string) ($item['short_name'] ?? $item['name'] ?? $toolSlug),
                    'category' => (string) ($item['category'] ?? 'Business Tools'),
                    'icon' => (string) ($item['icon'] ?? 'wrench'),
                    'image' => isset($item['image']) ? (string) $item['image'] : null,
                    'eyebrow' => isset($item['eyebrow']) ? (string) $item['eyebrow'] : null,
                    'lead' => (string) ($item['lead'] ?? ''),
                    'quick_answer' => isset($item['quick_answer']) ? (string) $item['quick_answer'] : null,
                    'disclaimer' => isset($item['disclaimer']) ? (string) $item['disclaimer'] : null,
                    'last_updated' => isset($item['last_updated']) ? (string) $item['last_updated'] : null,
                    'seo_title' => isset($item['seo_title']) ? (string) $item['seo_title'] : null,
                    'meta_description' => isset($item['meta_description']) ? (string) $item['meta_description'] : null,
                    'related_services' => json_encode(array_values(is_array($item['related_services'] ?? null) ? $item['related_services'] : [])),
                    'faqs' => json_encode(array_values(is_array($item['faqs'] ?? null) ? $item['faqs'] : [])),
                    'position' => $position++,
                    'is_published' => true,
                    'is_indexable' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tools');
    }
};
