@extends('layouts.admin')

@section('title', 'Expenses | ' . config('app.name', 'BikeMart POS'))
@section('page_title', 'Expenses Notepad')

@section('breadcrumbs')
    <li class="breadcrumb-item active">Expenses</li>
@endsection

@section('content')
    <div class="card card-outline card-primary">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h3 class="card-title mb-0">Expense Notes</h3>
            </div>
            @can('create expenses')
                <a href="{{ route('expenses.create') }}" class="btn btn-primary">
                    <i class="bi bi-journal-plus me-1"></i>New Expense Note
                </a>
            @endcan
        </div>

        <div class="card-body border-bottom">
            <form method="GET" action="{{ route('expenses.index') }}">
                <div class="row g-3 align-items-end">
                    <div class="col-lg-4">
                        <label for="search" class="form-label">Search Notes</label>
                        <input
                            type="text"
                            id="search"
                            name="search"
                            class="form-control"
                            value="{{ $search }}"
                            placeholder="Title, note content, or staff name"
                        >
                    </div>
                    <div class="col-lg-3">
                        <label for="date_from" class="form-label">Date From</label>
                        <input type="date" id="date_from" name="date_from" class="form-control" value="{{ $dateFrom }}">
                    </div>
                    <div class="col-lg-3">
                        <label for="date_to" class="form-label">Date To</label>
                        <input type="date" id="date_to" name="date_to" class="form-control" value="{{ $dateTo }}">
                    </div>
                    <div class="col-lg-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-funnel me-1"></i>Filter
                        </button>
                        <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </div>
            </form>
        </div>

        <div class="card-body">
            <div class="small text-muted mb-3">
                Showing {{ $expenses->total() }} expense {{ \Illuminate\Support\Str::plural('note', $expenses->total()) }}.
            </div>

            @if ($expenses->isEmpty())
                <div class="text-center py-5">
                    <div class="text-muted mb-3">
                        {{ $hasFilters ? 'No expense notes match the current filters.' : 'No expense notes recorded yet.' }}
                    </div>
                    @can('create expenses')
                        <a href="{{ route('expenses.create') }}" class="btn btn-primary">Write the first expense note</a>
                    @endcan
                </div>
            @else
                <div class="row g-3">
                    @foreach ($expenses as $expense)
                        <div class="col-lg-6">
                            <div class="card h-100 border shadow-none mb-0" style="background: #fffdf5;">
                                <div class="card-header bg-transparent d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <div class="fw-semibold fs-6">{{ $expense->title }}</div>
                                        <div class="small text-muted">
                                            {{ $expense->expense_date?->format('d M Y') }}
                                            @if ($expense->location)
                                                | {{ $expense->location->display_name }}
                                            @endif
                                            @if ($expense->user)
                                                | By {{ $expense->user->name }}
                                            @endif
                                        </div>
                                    </div>
                                    <div class="d-inline-flex gap-1 flex-shrink-0">
                                        @can('view expenses')
                                            <a href="{{ route('expenses.show', $expense) }}" class="btn btn-sm btn-outline-primary">Open</a>
                                        @endcan
                                        @can('edit expenses')
                                            <a href="{{ route('expenses.edit', $expense) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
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
                                <div class="card-body py-3">
                                    <div class="small text-dark" style="white-space: pre-line; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; max-height: 120px; overflow: hidden;">{{ \Illuminate\Support\Str::limit($expense->content, 280) }}</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        @if ($expenses->hasPages())
            <div class="card-footer clearfix">
                {{ $expenses->links() }}
            </div>
        @endif
    </div>
@endsection
