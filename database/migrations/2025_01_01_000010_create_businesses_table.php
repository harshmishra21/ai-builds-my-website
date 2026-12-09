<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('city', 120)->nullable();
            $table->string('slug', 160)->unique();
            $table->string('status', 40)->default('draft')->index();
            $table->string('language', 10)->default('en');
            $table->string('theme', 40)->default('modern-light');
            $table->json('selected_candidate')->nullable();
            $table->boolean('show_footer_badge')->default(true);
            $table->json('progress_state')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('businesses');
    }
};
