<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('electoral_contests', function (Blueprint $table) {
            $table->id();

            $table->foreignId('electoral_event_id')
                ->constrained('electoral_events')
                ->cascadeOnDelete();

            $table->foreignId('state_id')
                ->nullable()
                ->constrained('states')
                ->nullOnDelete();

            $table->foreignId('lga_id')
                ->nullable()
                ->constrained('lgas')
                ->nullOnDelete();

            $table->string('name');

            $table->string('office_type');
            $table->string('scope');

            $table->string('jurisdiction_name')->nullable();

            $table->date('election_date')->nullable();

            $table->string('status')->default('planned');

            $table->boolean('published')->default(true);

            $table->timestamps();

            $table->index('office_type');
            $table->index('scope');
            $table->index('election_date');
            $table->index([
                'electoral_event_id',
                'state_id',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('electoral_contests');
    }
};
