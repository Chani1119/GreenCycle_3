<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seed_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('cares_per_level')->default(5);
            $table->integer('harvest_reward')->default(10);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seed_types');
    }
};
