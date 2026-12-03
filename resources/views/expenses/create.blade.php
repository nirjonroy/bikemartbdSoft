@extends('layouts.admin')

@section('title', 'New Expense Note | ' . config('app.name', 'BikeMart POS'))
@section('page_title', 'New Expense Note')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('expenses.index') }}">Expenses</a></li>
    <li class="breadcrumb-item active">Create</li>
@endsection

@section('content')
    <form method="POST" action="{{ route('expenses.store') }}">
        @csrf
        @include('expenses.partials.form', ['submitLabel' => 'Save Expense Note'])
    </form>
@endsection
