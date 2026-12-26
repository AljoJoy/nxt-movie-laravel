<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('title_reactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('tmdb_id');
            $table->string('media_type', 10);
            $table->string('reaction', 10);
            $table->timestamps();

            $table->unique(['user_id', 'media_type', 'tmdb_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('title_reactions');
    }
};
