@extends('layouts.admin')

@section('title', $expense->title . ' | ' . config('app.name', 'BikeMart POS'))
@section('page_title', 'Expense Note')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('expenses.index') }}">Expenses</a></li>
    <li class="breadcrumb-item active">View Note</li>
@endsection

@push('styles')
    <style>
        .notepad-view-sheet {
            background-color: #fffef7;
            border: 1px solid #e5dcc5;
            border-radius: 0.75rem;
            overflow: hidden;
        }

        .notepad-view-header {
            background: linear-gradient(180deg, #fdf6dc 0%, #fcf2cf 100%);
            border-bottom: 2px solid #e7c973;
            padding: 1rem 1.25rem;
        }

        .notepad-view-body {
            min-height: 320px;
            padding: 0.5rem 1.25rem 1.25rem 2.75rem;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
            font-size: 0.96rem;
            line-height: 28px;
            color: #1f2937;
            white-space: pre-wrap;
            word-break: break-word;
            background-color: #fffef7;
            background-image:
                linear-gradient(90deg, transparent 2.1rem, #fca5a5 2.1rem, #fca5a5 calc(2.1rem + 1px), transparent calc(2.1rem + 1px)),
                repeating-linear-gradient(to bottom, transparent 0, transparent 27px, #e2e8f0 27px, #e2e8f0 28px);
        }
    </style>
@endpush

@section('content')
    <div class="card card-outline card-warning">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h3 class="card-title mb-0">
                <i class="bi bi-journal-text me-1"></i>{{ $expense->title }}
            </h3>
            <div class="d-inline-flex gap-2">
                <a href="{{ route('expenses.index') }}" class="btn btn-sm btn-outline-secondary">Back to Notes</a>
                @can('edit expenses')
                    <a href="{{ route('expenses.edit', $expense) }}" class="btn btn-sm btn-primary">Edit Note</a>
                @endcan
                @can('delete expenses')
                    <form method="POST" action="{{ route('expenses.destroy', $expense) }}" class="d-inline" onsubmit="return confirm('Delete this expense note?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                @endcan
            </div>
        </div>

        <div class="card-body">
            <div class="notepad-view-sheet">
                <div class="notepad-view-header d-flex justify-content-between flex-wrap gap-2 small">
                    <div>
                        <strong>Date:</strong> {{ $expense->expense_date?->format('d M Y') ?: 'N/A' }}
                        @if ($expense->location)
                            <span class="ms-3"><strong>Branch:</strong> {{ $expense->location->display_name }}</span>
                        @endif
                    </div>
                    <div class="text-muted">
                        Recorded by <strong>{{ $expense->user?->name ?: 'System' }}</strong>
                        @if ($expense->updated_at)
                            | Updated {{ $expense->updated_at->format('d M Y h:i A') }}
                        @endif
                    </div>
                </div>
                <div class="notepad-view-body">{{ $expense->content }}</div>
            </div>
        </div>
    </div>
@endsection
