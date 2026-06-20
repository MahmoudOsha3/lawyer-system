<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('office_name')->nullable();
            $table->string('office_phone')->nullable();
            $table->string('mobile')->nullable();
            $table->string('address')->nullable();
            $table->string('working_hours')->nullable();
            $table->string('tax_number')->nullable();
            $table->string('office_email')->nullable();
            $table->string('website')->nullable();
            $table->string('bar_number')->nullable();
            $table->date('bar_date')->nullable();
            $table->string('bar_degree')->nullable();
            $table->string('bar_status')->default('مشتغل');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
