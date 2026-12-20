<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Predictions, recommendations, alerts, advisor cases and the audit log.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('week');
            $table->decimal('probability', 5, 4);
            $table->string('risk_level', 10)->index(); // low, medium, high
            $table->json('factors');
            $table->json('features');
            $table->string('model_version', 80);
            $table->boolean('is_current')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prediction_id')->constrained()->cascadeOnDelete();
            $table->string('rule_code', 10);
            $table->string('title');
            $table->text('staff_action');
            $table->text('student_tip');
            $table->string('owner_role', 20); // advisor or instructor
            $table->unsignedTinyInteger('priority');
            $table->date('due_on');
            $table->string('status', 20)->default('open'); // open, done, dismissed
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->string('completion_note')->nullable();
            $table->timestamps();
            $table->index(['enrollment_id', 'rule_code', 'status']);
        });

        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrollment_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('message');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'read_at']);
        });

        // Advisor cases: referrals, meetings, notes and their outcome.
        Schema::create('interventions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('advisor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 30); // referral, meeting, tutoring, attendance_check, study_plan, other
            $table->string('status', 20)->default('open'); // open, in_progress, follow_up, closed
            $table->text('notes');
            $table->date('follow_up_on')->nullable();
            $table->string('outcome', 30)->nullable(); // improved, no_change, worse, withdrew
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('intervention_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intervention_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->text('body');
            $table->timestamps();
        });

        // Append-only. No route updates or deletes these rows.
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 60)->index();
            $table->string('subject_type', 60)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('details')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('prediction_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('week');
            $table->string('status', 20); // ok or failed
            $table->unsignedInteger('students')->default(0);
            $table->string('message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['prediction_runs', 'audit_logs', 'intervention_notes', 'interventions', 'alerts', 'recommendations', 'predictions'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
