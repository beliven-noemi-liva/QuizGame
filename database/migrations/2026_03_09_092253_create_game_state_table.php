<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('game_state', function (Blueprint $table) {
            // one single line table
            $table->id();
            $table->boolean('is_game_over')->default(false);
            $table->unsignedBigInteger('winner_id')->nullable();
            $table->string('winner_name')->nullable();

            $table->timestamps();

            $table->foreign('winner_id')->references('id')->on('users')->onDelete('set null');
        });

        // Initialize the single record for game state
        DB::table('game_state')->insert([
            'is_game_over' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('game_state');
    }
};
