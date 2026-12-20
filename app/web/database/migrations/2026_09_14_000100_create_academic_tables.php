<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Academic records: students, courses, enrollments and the weekly data the model reads.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('student_code', 20)->unique();
            $table->string('program');
            $table->unsignedTinyInteger('year_of_study')->default(1);
            $table->unsignedTinyInteger('semester_credit_hours')->default(15);
            $table->decimal('cumulative_gpa', 3, 2)->nullable();
            $table->foreignId('advisor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20);
            $table->string('title');
            $table->string('semester', 40);
            $table->unsignedTinyInteger('credits')->default(3);
            $table->foreignId('instructor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('current_week')->default(1);
            $table->unsignedTinyInteger('total_weeks')->default(15);
            $table->timestamps();
            $table->unique(['code', 'semester']);
        });

        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('prev_attempts')->default(0);
            $table->string('status', 20)->default('active'); // active or withdrawn
            $table->timestamps();
            $table->unique(['student_id', 'course_id']);
        });

        // Attendance and LMS activity, one row per student, course and week.
        Schema::create('weekly_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('week');
            $table->unsignedInteger('lms_clicks')->default(0);
            $table->unsignedTinyInteger('sessions_attended')->default(0);
            $table->unsignedTinyInteger('sessions_held')->default(2);
            $table->timestamps();
            $table->unique(['enrollment_id', 'week']);
        });

        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('type', 20); // quiz or assignment
            $table->unsignedTinyInteger('due_week');
            $table->decimal('weight', 5, 2)->default(0);
            $table->timestamps();
            $table->unique(['course_id', 'title']);
        });

        Schema::create('assessment_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('submitted_week');
            $table->decimal('score', 5, 2);
            $table->timestamps();
            $table->unique(['assessment_id', 'enrollment_id']);
        });
    }

    public function down(): void
    {
        foreach (['assessment_results', 'assessments', 'weekly_activities', 'enrollments', 'courses', 'students'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
