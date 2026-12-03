@extends('layouts.admin')

@section('title', 'Edit Expense Note | ' . config('app.name', 'BikeMart POS'))
@section('page_title', 'Edit Expense Note')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('expenses.index') }}">Expenses</a></li>
    @can('view expenses')
        <li class="breadcrumb-item"><a href="{{ route('expenses.show', $expense) }}">Note</a></li>
    @endcan
    <li class="breadcrumb-item active">Edit</li>
@endsection

@section('content')
    <form method="POST" action="{{ route('expenses.update', $expense) }}">
        @csrf
        @method('PUT')
        @include('expenses.partials.form', ['submitLabel' => 'Update Expense Note'])
    </form>
@endsection
