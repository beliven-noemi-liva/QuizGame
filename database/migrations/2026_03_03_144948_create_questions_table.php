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
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->string('text'); // text of the question

            // state of the question
            $table->string('status')->default('waiting'); // waiting, active, claimed, answered, finished
            $table->integer('timer')->default(30);
            $table->timestamp('started_at')->nullable()->after('timer');

            // user that claimed the question and at what time
            $table->unsignedBigInteger('claimed_by')->nullable();
            $table->timestamp('claimed_at')->nullable();

            // answer and check from the admin
            $table->text('answer')->nullable();
            $table->boolean('verified')->nullable(); // true/false/null

            // winner
            $table->unsignedBigInteger('winner_id')->nullable();

            $table->timestamps();

            // relation with user's table
            $table->foreign('claimed_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('winner_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
