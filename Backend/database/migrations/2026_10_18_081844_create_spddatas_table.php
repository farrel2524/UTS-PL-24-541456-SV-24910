<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('spddatas', function (Blueprint $table) {
            $table->id();
            $table->string('Username');
            $table->string('Time');
            $table->string('Difficulty');
        });
    }


    public function down(): void
    {
        Schema::dropIfExists('spddatas');
    }
};
