@push('styles')
    <style>
        .notepad-sheet {
            background-color: #fffef7;
            border: 1px solid #e5dcc5;
            border-radius: 0.75rem;
            overflow: hidden;
        }

        .notepad-sheet-header {
            background: linear-gradient(180deg, #fdf6dc 0%, #fcf2cf 100%);
            border-bottom: 2px solid #e7c973;
            padding: 1rem 1.25rem;
        }

        .notepad-textarea {
            width: 100%;
            min-height: 380px;
            border: 0;
            outline: none;
            resize: vertical;
            padding: 0.5rem 1.25rem 1rem 2.75rem;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
            font-size: 0.96rem;
            line-height: 28px;
            color: #1f2937;
            background-color: #fffef7;
            background-image:
                linear-gradient(90deg, transparent 2.1rem, #fca5a5 2.1rem, #fca5a5 calc(2.1rem + 1px), transparent calc(2.1rem + 1px)),
                repeating-linear-gradient(to bottom, transparent 0, transparent 27px, #e2e8f0 27px, #e2e8f0 28px);
            background-attachment: local;
        }

        .notepad-textarea:focus {
            box-shadow: none;
            background-color: #fffef7;
        }

        .notepad-textarea.is-invalid {
            box-shadow: inset 0 0 0 2px #dc3545;
        }
    </style>
@endpush

<div class="card card-outline card-warning">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="card-title">
            <i class="bi bi-journal-text me-1"></i>Expense Notepad
        </h3>
        <span class="small text-muted" id="notepad-stats">0 lines | 0 characters</span>
    </div>

    <div class="card-body">
        <div class="notepad-sheet">
            <div class="notepad-sheet-header">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="expense_date" class="form-label fw-semibold mb-1">Date</label>
                        <input
                            type="date"
                            id="expense_date"
                            name="expense_date"
                            class="form-control @error('expense_date') is-invalid @enderror"
                            value="{{ old('expense_date', optional($expense->expense_date)->format('Y-m-d') ?? now()->toDateString()) }}"
                            required
                        >
                        @error('expense_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-8">
                        <label for="title" class="form-label fw-semibold mb-1">Title / Heading</label>
                        <input
                            type="text"
                            id="title"
                            name="title"
                            class="form-control @error('title') is-invalid @enderror"
                            value="{{ old('title', $expense->title) }}"
                            placeholder="e.g., Daily Showroom Expenses, Electricity & Tea"
                            required
                        >
                        @error('title')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            <div>
                <label for="content" class="visually-hidden">Expense Note</label>
                <textarea
                    id="content"
                    name="content"
                    class="notepad-textarea @error('content') is-invalid @enderror"
                    placeholder="Write your expense notes freely here...&#10;- Tea & snacks&#10;- Electricity bill&#10;- Bike wash & polish"
                    required
                >{{ old('content', $expense->content) }}</textarea>
                @error('content')
                    <div class="px-3 py-2 text-danger small bg-white border-top">{{ $message }}</div>
                @enderror
            </div>
        </div>
    </div>

    <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="small text-muted">Free-text notepad for daily branch expense notes.</span>
        <div class="d-flex gap-2">
            @can('view expenses')
                <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary">Cancel</a>
            @endcan
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-floppy me-1"></i>{{ $submitLabel }}
            </button>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        (() => {
            const textarea = document.getElementById('content');
            const stats = document.getElementById('notepad-stats');

            if (!textarea || !stats) {
                return;
            }

            const updateStats = () => {
                const value = textarea.value || '';
                const lines = value === '' ? 0 : value.split(/\r\n|\r|\n/).length;
                stats.textContent = `${lines} ${lines === 1 ? 'line' : 'lines'} | ${value.length} characters`;
            };

            textarea.addEventListener('input', updateStats);
            updateStats();
        })();
    </script>
@endpush
