<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\AccessService;
use App\Services\ProgressService;
use Illuminate\Http\Request;

class QuizController extends Controller
{
    public function __construct(private AccessService $access, private ProgressService $progress) {}

    private function guard(Request $request, Course $course, Quiz $quiz): void
    {
        abort_unless($quiz->course_id === $course->id, 404);
        abort_unless($this->access->canAccessCourse($request->user(), $course), 403);
    }

    public function show(Request $request, Course $course, Quiz $quiz)
    {
        $this->guard($request, $course, $quiz);
        $user = $request->user();
        $quiz->load('questions');
        $attempts = $quiz->attempts()->where('user_id', $user->id)->whereNotNull('submitted_at')->latest()->get();
        $left = $quiz->attemptsLeft($user);

        // Open (or reuse) an attempt so the time limit is enforced server side.
        $attempt = null;
        if ($left !== 0 && $quiz->questions->isNotEmpty()) {
            $attempt = QuizAttempt::firstOrCreate(
                ['quiz_id' => $quiz->id, 'user_id' => $user->id, 'submitted_at' => null],
                ['started_at' => now()]
            );
        }

        return view('learn.quiz', compact('course', 'quiz', 'attempts', 'left', 'attempt'));
    }

    public function submit(Request $request, Course $course, Quiz $quiz)
    {
        $this->guard($request, $course, $quiz);
        $user = $request->user();
        if ($quiz->attemptsLeft($user) === 0) {
            return back()->with('error', 'لقد استنفدت عدد المحاولات المتاحة.');
        }
        $attempt = QuizAttempt::where('quiz_id', $quiz->id)->where('user_id', $user->id)->whereNull('submitted_at')->latest()->first()
            ?? QuizAttempt::create(['quiz_id' => $quiz->id, 'user_id' => $user->id, 'started_at' => now()]);

        $answers = (array) $request->input('answers', []);
        $score = 0;
        $max = 0;
        foreach ($quiz->questions as $question) {
            $max += $question->points;
            if (array_key_exists($question->id, $answers) && $question->isCorrect($answers[$question->id])) {
                $score += $question->points;
            }
        }
        $percent = $max ? (int) round($score / $max * 100) : 0;

        $late = $quiz->time_limit_minutes && $attempt->started_at
            && now()->gt($attempt->started_at->copy()->addMinutes($quiz->time_limit_minutes + 1));

        $attempt->update([
            'answers' => $answers,
            'score' => $score,
            'max_score' => $max,
            'percent' => $late ? 0 : $percent,
            'passed' => ! $late && $percent >= $quiz->pass_score,
            'submitted_at' => now(),
        ]);

        $this->progress->recalculate($user, $course);

        return redirect()->route('quizzes.result', [$course, $attempt])
            ->with($late ? 'error' : 'success', $late ? 'انتهى الوقت المحدد للاختبار قبل الإرسال.' : 'تم تسليم الاختبار.');
    }

    public function result(Request $request, Course $course, QuizAttempt $attempt)
    {
        abort_unless($attempt->user_id === $request->user()->id && $attempt->quiz->course_id === $course->id, 404);
        $attempt->load('quiz.questions');

        return view('learn.quiz-result', ['course' => $course, 'attempt' => $attempt, 'quiz' => $attempt->quiz]);
    }
}
