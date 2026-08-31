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
            $table->string('name');
            $table->string('room_number');
            $table->string('building')->nullable();
            $table->string('floor')->nullable();
            $table->unsignedInteger('capacity');
            $table->text('description')->nullable();
            $table->enum('status', ['available', 'unavailable', 'maintenance'])->default('available');
            $table->json('features')->nullable(); // e.g. ["Projector", "TV", "AC"]
            $table->timestamps();

            $table->index('status');
            $table->index('room_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};