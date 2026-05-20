@extends('layouts.app')
@section('title', 'Edit Quiz')
@section('page-title', 'Edit Quiz')
@section('sidebar')
    <a href="{{ route('teacher.dashboard') }}"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
    <a href="{{ route('teacher.questions.index') }}"><i class="bi bi-question-circle me-2"></i>Question Bank</a>
    <a href="{{ route('teacher.quizzes.index') }}" class="active"><i class="bi bi-journal-check me-2"></i>Quizzes</a>
    <a href="{{ route('teacher.assignments.index') }}"><i class="bi bi-file-earmark-text me-2"></i>Assignments</a>
    <a href="{{ route('teacher.reports') }}"><i class="bi bi-bar-chart me-2"></i>Reports</a>
@endsection
@section('content')
<div class="form-card-wrap-sm">
    <div class="card">
        <div class="card-body p-4">
            <p class="text-muted small mb-4">
                <i class="bi bi-info-circle me-1"></i>
                You can update the title and dates of an existing quiz. To change questions, delete and recreate.
            </p>

            @if($errors->any())
            <div class="alert alert-danger mb-4">
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            <form action="{{ route('teacher.quizzes.update', $quiz) }}" method="POST">
                @csrf @method('PUT')
                <div class="mb-3">
                    <label class="form-label">Quiz Title</label>
                    <input type="text" name="title" class="form-control" value="{{ $quiz->title }}" required>
                </div>
                <div class="row g-3 mb-4">
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Start Date *</label>
                        <input type="datetime-local" name="start_date" id="start-date" class="form-control" required
                               value="{{ $quiz->start_date ? $quiz->start_date->format('Y-m-d\TH:i') : '' }}">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">End Date *</label>
                        <input type="datetime-local" name="deadline" id="end-date" class="form-control" required
                               value="{{ $quiz->deadline->format('Y-m-d\TH:i') }}">
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-1"></i>Update Quiz
                    </button>
                    <a href="{{ route('teacher.quizzes.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var startDateIn = document.getElementById('start-date');
    var endDateIn   = document.getElementById('end-date');

    startDateIn.addEventListener('change', function () {
        if (this.value) {
            endDateIn.min = this.value;
            if (endDateIn.value && endDateIn.value <= this.value) {
                endDateIn.value = '';
            }
        }
    });
});
</script>
@endsection
