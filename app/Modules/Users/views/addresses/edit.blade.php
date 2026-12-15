@extends('layouts.app')

@section('title', 'Edit address')

@section('content')
<div class="max-w-2xl mx-auto bg-white rounded shadow p-6">
    <h1 class="text-xl font-bold mb-4">Edit address</h1>
    @include('users::addresses._form')
</div>
@endsection
