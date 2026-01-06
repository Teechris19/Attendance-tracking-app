@extends('layouts.org')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900">Groups - {{ $organization->name }}</h1>
        <p class="text-gray-600 mt-2">Manage groups and organize users within your organization</p>
    </div>

    @livewire('groups.index', ['org' => $organization])
</div>
@endsection