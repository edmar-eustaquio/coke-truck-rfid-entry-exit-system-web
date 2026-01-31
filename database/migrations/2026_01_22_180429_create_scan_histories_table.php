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
        Schema::create('scan_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('truck_id')
                ->constrained('trucks')
                ->onDelete("CASCADE");
            $table->date('date_scan');
            $table->time('time_scan');
            // $table->date('out_date_scan')->nullable();
            // $table->time('out_time_scan')->nullable();
            $table->string('location_code');
            $table->string('location');
            $table->string('station');
            $table->boolean('in_main_gate')->default(false);
            $table->boolean('last_has_exit_error')->default(false);
            $table->json('details')->nullable();
            $table->string('entry_error')->nullable();
            $table->string('exit_error')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scan_histories');
    }
};
