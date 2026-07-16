<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reform_assessments', function (Blueprint $table) {
            $table->string('assessment_context')
                ->default('baseline')
                ->after('assessment_period');

            $table->foreignId('electoral_event_id')
                ->nullable()
                ->after('assessment_context')
                ->constrained('electoral_events')
                ->nullOnDelete();

            $table->foreignId('electoral_contest_id')
                ->nullable()
                ->after('electoral_event_id')
                ->constrained('electoral_contests')
                ->nullOnDelete();

            $table->foreignId('baseline_assessment_id')
                ->nullable()
                ->after('electoral_contest_id')
                ->constrained('reform_assessments')
                ->nullOnDelete();

            $table->date('observation_start_date')
                ->nullable()
                ->after('baseline_assessment_id');

            $table->date('observation_end_date')
                ->nullable()
                ->after('observation_start_date');

            $table->index('assessment_context');
            $table->index('electoral_event_id');
            $table->index('electoral_contest_id');

            $table->index(
                [
                    'reform_id',
                    'electoral_event_id',
                    'assessment_context',
                ],
                'reform_event_context_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('reform_assessments', function (Blueprint $table) {
            $table->dropIndex('reform_event_context_index');
            $table->dropIndex(['assessment_context']);
            $table->dropIndex(['electoral_event_id']);
            $table->dropIndex(['electoral_contest_id']);

            $table->dropConstrainedForeignId(
                'baseline_assessment_id'
            );

            $table->dropConstrainedForeignId(
                'electoral_contest_id'
            );

            $table->dropConstrainedForeignId(
                'electoral_event_id'
            );

            $table->dropColumn([
                'assessment_context',
                'observation_start_date',
                'observation_end_date',
            ]);
        });
    }
};
