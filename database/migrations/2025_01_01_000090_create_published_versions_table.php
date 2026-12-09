<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('published_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->json('snapshot');
            $table->timestamp('published_at');
            $table->boolean('is_live')->default(false)->index();
            $table->timestamps();

            $table->unique(['business_id', 'version']);
            $table->index(['business_id', 'is_live']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('published_versions');
    }
};
