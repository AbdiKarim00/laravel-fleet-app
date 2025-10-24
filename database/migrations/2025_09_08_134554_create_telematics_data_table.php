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
        Schema::create('telematics_data', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->onDelete('cascade');
            $table->foreignId('driver_id')->nullable()->constrained()->onDelete('set null');
            $table->timestamp('timestamp')->index();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('speed_kph', 8, 2)->nullable();
            $table->integer('odometer_km')->nullable();
            $table->decimal('fuel_level_percent', 5, 2)->nullable();
            $table->decimal('engine_temp_c', 5, 2)->nullable();
            $table->string('event_type')->nullable(); // e.g., 'harsh_braking', 'overspeed', 'idle_start'
            $table->text('event_description')->nullable();
            $table->jsonb('raw_data')->nullable(); // Store raw JSON from telematics provider
            $table->timestamps();

            $table->index(['vehicle_id', 'timestamp']);
            $table->index('event_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telematics_data');
    }
};
