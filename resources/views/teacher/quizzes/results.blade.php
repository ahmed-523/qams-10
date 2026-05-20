@extends('layouts.app')
@section('title', 'Quiz Results')
@section('page-title', 'Results: ' . $quiz->title)
@section('sidebar')
    <a href="{{ route('teacher.dashboard') }}"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
    <a href="{{ route('teacher.questions.index') }}"><i class="bi bi-question-circle me-2"></i>Question Bank</a>
    <a href="{{ route('teacher.quizzes.index') }}" class="active"><i class="bi bi-journal-check me-2"></i>Quizzes</a>
    <a href="{{ route('teacher.assignments.index') }}"><i class="bi bi-file-earmark-text me-2"></i>Assignments</a>
    <a href="{{ route('teacher.reports') }}"><i class="bi bi-bar-chart me-2"></i>Reports</a>
@endsection
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h6 class="text-muted mb-1">
            Total Marks: <strong>{{ $quiz->total_marks }}</strong>
            &nbsp;|&nbsp; Attempts: <strong>{{ $quiz->attempts->count() }}</strong>
        </h6>
        @if($quiz->result_published_at)
            <small class="text-muted">
                <i class="bi bi-clock-history me-1"></i>
                Last published: <strong>{{ $quiz->result_published_at->format('d M Y, h:i A') }}</strong>
                — students who attempted before this time can see their result.
            </small>
        @endif
    </div>
    @if($quiz->attempts->count() === 0)
        <span class="badge bg-secondary fs-6">
            <i class="bi bi-person-x me-1"></i>No attempts yet — nothing to publish
        </span>
    @elseif(!$quiz->isExpired())
        <span class="badge bg-warning text-dark fs-6">
            <i class="bi bi-clock me-1"></i>Can publish after end date: {{ $quiz->deadline->format('d M Y, h:i A') }}
        </span>
    @elseif($quiz->hasAwaitingStudents())
        <form action="{{ route('teacher.quizzes.publish', $quiz) }}" method="POST">
            @csrf
            <button class="btn btn-success btn-sm"
                    onclick="return confirm('{{ $quiz->result_published_at ? 'Re-publish results? Students who attempted before this moment will now see their results.' : 'Publish results? Students who have already attempted will be able to see their scores.' }}')">
                <i class="bi bi-send me-1"></i>
                {{ $quiz->result_published_at ? 'Re-publish Results' : 'Publish Results' }}
            </button>
        </form>
    @else
        <span class="badge bg-success fs-6">
            <i class="bi bi-check-all me-1"></i>All students have seen their results
        </span>
    @endif
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Student</th>
                    <th>Attempted At</th>
                    <th>Score</th>
                    <th>Total</th>
                    <th>Percentage</th>
                    <th>Grade</th>
                    <th>Result Visible</th>
                </tr>
            </thead>
            <tbody>
                @forelse($quiz->attempts->sortByDesc('score') as $attempt)
                @php
                    $pct        = $attempt->total_marks > 0 ? round(($attempt->score/$attempt->total_marks)*100,1) : 0;
                    $grade      = $pct>=80?'A':($pct>=65?'B':($pct>=50?'C':($pct>=40?'D':'F')));
                    $color      = $pct>=80?'success':($pct>=65?'primary':($pct>=50?'warning':($pct>=40?'secondary':'danger')));
                    $visible    = $quiz->isResultVisibleForAttempt($attempt->created_at);
                @endphp
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $attempt->student->user->name ?? '-' }}</td>
                    <td class="text-muted small">{{ $attempt->created_at->format('d M Y, h:i A') }}</td>
                    <td>{{ $attempt->score }}</td>
                    <td>{{ $attempt->total_marks }}</td>
                    <td>{{ $pct }}%</td>
                    <td><span class="badge bg-{{ $color }}">{{ $grade }}</span></td>
                    <td>
                        @if($visible)
                            <span class="badge bg-success"><i class="bi bi-check-lg me-1"></i>Yes</span>
                        @else
                            <span class="badge bg-secondary"><i class="bi bi-hourglass-split me-1"></i>Awaiting</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-muted py-4">No attempts yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
