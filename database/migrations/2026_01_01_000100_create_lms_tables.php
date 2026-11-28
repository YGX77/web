<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Core LMS schema: roles, catalog (courses → levels → modules → lessons),
 * quizzes, enrollments and learner progress.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();       // machine name: admin, instructor...
            $table->string('label');                // display name
            $table->json('permissions')->nullable(); // list of permission keys, ["*"] = all
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->longText('value')->nullable();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('instructor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type')->default('recorded'); // recorded, live, program
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('summary', 500)->nullable();
            $table->longText('description')->nullable();
            $table->text('outcomes')->nullable();        // one per line
            $table->text('requirements')->nullable();    // one per line
            $table->string('audience')->nullable();
            $table->string('duration')->nullable();      // human readable e.g. "12 ساعة"
            $table->string('difficulty')->nullable();
            $table->string('language')->default('ar');
            $table->string('thumbnail')->nullable();
            $table->string('promo_video_url')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->decimal('sale_price', 10, 2)->nullable();
            $table->string('currency', 3)->default('USD');
            $table->unsignedInteger('access_days')->nullable(); // null = lifetime access
            $table->boolean('allow_installments')->default(false);
            $table->unsignedTinyInteger('max_installments')->default(1);
            $table->boolean('certificate_enabled')->default(true);
            $table->unsignedTinyInteger('completion_threshold')->default(100); // % of lessons required
            $table->boolean('require_quizzes_passed')->default(true);
            $table->unsignedInteger('capacity')->nullable(); // seats for live courses
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->string('schedule_note')->nullable();
            $table->string('status')->default('draft'); // draft, published, archived
            $table->boolean('is_featured')->default(false);
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'type']);
        });

        Schema::create('course_user', function (Blueprint $table) { // additional instructors / supervisors
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role')->default('instructor'); // instructor, supervisor
            $table->unique(['course_id', 'user_id']);
        });

        Schema::create('levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('level_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('module_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('type')->default('video'); // video, live, text, pdf
            $table->string('video_provider')->nullable(); // youtube, vimeo, bunny, url
            $table->string('video_url')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->longText('content')->nullable();
            $table->dateTime('live_starts_at')->nullable();
            $table->unsignedInteger('live_duration_minutes')->nullable();
            $table->string('meeting_url')->nullable();
            $table->string('recording_url')->nullable();
            $table->boolean('is_preview')->default(false);
            $table->unsignedInteger('drip_days')->nullable(); // available N days after enrollment
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('lesson_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('path');
            $table->string('mime')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->boolean('downloadable')->default(true);
            $table->timestamps();
        });

        Schema::create('quizzes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('module_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('pass_score')->default(60); // percent
            $table->unsignedTinyInteger('max_attempts')->nullable(); // null = unlimited
            $table->unsignedInteger('time_limit_minutes')->nullable();
            $table->boolean('is_final')->default(false);
            $table->boolean('is_required')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->string('type')->default('single'); // single, multiple, true_false
            $table->json('options');                   // ["a","b","c"]
            $table->json('correct');                   // [0] / [0,2]
            $table->unsignedSmallInteger('points')->default(1);
            $table->text('explanation')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->json('answers')->nullable();
            $table->unsignedSmallInteger('score')->default(0);     // points
            $table->unsignedSmallInteger('max_score')->default(0);
            $table->unsignedTinyInteger('percent')->default(0);
            $table->boolean('passed')->default(false);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->index();
            $table->string('source')->default('purchase'); // purchase, manual, package, subscription, free
            $table->string('status')->default('active');   // pending, active, suspended, expired, cancelled
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedTinyInteger('progress')->default(0);
            $table->foreignId('last_lesson_id')->nullable();
            $table->timestamp('last_accessed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'course_id']);
        });

        Schema::create('lesson_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position_seconds')->default(0); // resume point
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'lesson_id']);
        });

        Schema::create('lesson_favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'lesson_id']);
        });

        Schema::create('lesson_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['lesson_notes', 'lesson_favorites', 'lesson_progress', 'enrollments', 'quiz_attempts', 'questions',
            'quizzes', 'lesson_attachments', 'lessons', 'modules', 'levels', 'course_user', 'courses', 'categories',
            'settings', 'roles'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
