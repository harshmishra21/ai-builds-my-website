<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30); // file | link | search | manual | user_pasted
            $table->string('label')->nullable();
            $table->string('url', 2048)->nullable();
            $table->string('original_filename')->nullable();
            $table->string('mime_type', 120)->nullable();
            $table->string('path', 512)->nullable();
            $table->string('file_hash', 64)->nullable();
            $table->string('status', 30)->default('queued')->index(); // queued | running | done | blocked | failed
            $table->text('error_message')->nullable();
            $table->longText('raw_text')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'status']);
            $table->index(['business_id', 'file_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sources');
    }
};
