<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40); // hero, about, services, pricing, gallery, testimonials, hours_location, contact, footer
            $table->string('status', 30)->default('generated'); // generated | missing | needs_review | outdated
            $table->json('content')->nullable();
            $table->unsignedInteger('order')->default(0);
            $table->boolean('visible')->default(true);
            $table->json('used_fact_ids')->nullable();
            $table->boolean('needs_review')->default(false);
            $table->json('review_flags')->nullable();
            $table->boolean('is_outdated')->default(false);
            $table->timestamps();

            $table->unique(['business_id', 'type']);
            $table->index(['business_id', 'order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sections');
    }
};
