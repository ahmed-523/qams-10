<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\Question;
use App\Models\SchoolClass;
use App\Models\Subject;
use Illuminate\Http\Request;

class QuizController extends Controller
{
    private function teacher()
    {
        return auth()->user()->teacher;
    }

    public function index()
    {
        $quizzes = Quiz::with(['subject', 'class', 'attempts'])
            ->where('teacher_id', $this->teacher()->id)
            ->latest()
            ->get();
        return view('teacher.quizzes.index', compact('quizzes'));
    }

    public function create()
    {
        $subjects = $this->teacher()->subjects()->with('class')->get();
        $classes  = SchoolClass::all();
        return view('teacher.quizzes.create', compact('subjects', 'classes'));
    }

    public function checkQuestions(Request $request)
    {
        $request->validate([
            'subject_id'          => 'required|exists:subjects,id',
            'number_of_questions' => 'required|integer|min:1',
        ]);

        $available = Question::where('subject_id', $request->subject_id)
            ->where('teacher_id', auth()->id())
            ->count();

        $requested = (int) $request->number_of_questions;

        return response()->json([
            'enough'    => $available >= $requested,
            'available' => $available,
            'requested' => $requested,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title'               => 'required|string|max:255',
            'subject_id'          => 'required|exists:subjects,id',
            'class_id'            => 'required|exists:classes,id',
            'start_date'          => 'required|date|after_or_equal:now',
            'deadline'            => 'required|date|after:start_date',
            'number_of_questions' => 'required|integer|min:1',
        ]);

        $requested = (int) $request->number_of_questions;

        $allQuestions = Question::where('subject_id', $request->subject_id)
            ->where('teacher_id', auth()->id())
            ->get();

        if ($allQuestions->count() < $requested) {
            return back()
                ->withInput()
                ->withErrors([
                    'number_of_questions' =>
                        "Not enough questions in the bank. You requested {$requested} but only "
                        . $allQuestions->count() . " are available. Please add more questions first.",
                ]);
        }

        $selectedQuestions = $allQuestions->shuffle()->take($requested);
        $totalMarks        = $selectedQuestions->sum('marks');

        $quiz = Quiz::create([
            'title'       => $request->title,
            'subject_id'  => $request->subject_id,
            'class_id'    => $request->class_id,
            'teacher_id'  => $this->teacher()->id,
            'start_date'  => $request->start_date,
            'deadline'    => $request->deadline,
            'total_marks' => $totalMarks,
        ]);

        $quiz->questions()->attach($selectedQuestions->pluck('id')->toArray());

        return redirect()
            ->route('teacher.quizzes.index')
            ->with('success', "Quiz created with {$requested} randomly selected questions (Total marks: {$totalMarks}).");
    }

    public function show(Quiz $quiz)
    {
        $quiz->load(['subject', 'class', 'questions']);
        return view('teacher.quizzes.show', compact('quiz'));
    }

    public function edit(Quiz $quiz)
    {
        return view('teacher.quizzes.edit', compact('quiz'));
    }

    public function update(Request $request, Quiz $quiz)
    {
        $request->validate([
            'title'      => 'required|string|max:255',
            'start_date' => 'required|date',
            'deadline'   => 'required|date|after:start_date',
        ]);

        $quiz->update([
            'title'      => $request->title,
            'start_date' => $request->start_date,
            'deadline'   => $request->deadline,
        ]);

        return redirect()->route('teacher.quizzes.index')->with('success', 'Quiz updated successfully.');
    }

    public function publishResults(Quiz $quiz)
    {
        if (!$quiz->isExpired()) {
            return back()->with('error', 'Results can only be published after the quiz end date has passed.');
        }

        $quiz->loadMissing('attempts');

        if ($quiz->attempts->count() === 0) {
            return back()->with('error', 'No attempts to publish results for.');
        }

        if (!$quiz->hasAwaitingStudents()) {
            return back()->with('error', 'All students have already seen their results. No re-publish needed.');
        }

        $quiz->update([
            'is_result_published' => true,
            'result_published_at' => now(),
        ]);

        return back()->with('success', 'Quiz results published. Students who attempted before this time can now see their results.');
    }

    public function results(Quiz $quiz)
    {
        $quiz->load('attempts.student.user');
        return view('teacher.quizzes.results', compact('quiz'));
    }
}
