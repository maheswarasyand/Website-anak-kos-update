<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kos_id')->constrained('kos')->cascadeOnDelete();
            $table->string('name', 100);
            $table->unsignedTinyInteger('floor')->default(1);
            $table->unsignedTinyInteger('slot')->default(0);
            $table->string('size', 30)->nullable();
            $table->unsignedInteger('price')->default(0);
            $table->enum('status', ['tersedia', 'terisi'])->default('tersedia');
            $table->string('color', 7)->default('#E6EEFB');
            $table->json('facilities')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['kos_id', 'floor', 'slot']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
