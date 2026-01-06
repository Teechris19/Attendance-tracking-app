@extends('layouts.auth')

@section('content')
<div class="min-h-screen flex items-center justify-center bg-gradient-to-br from-gray-50 to-gray-100 py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
        <div class="text-center">
            <div class="mx-auto h-16 w-16 rounded-full bg-blue-100 flex items-center justify-center mb-4">
                <svg class="h-8 w-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                </svg>
            </div>
            <h2 class="mt-6 text-3xl font-extrabold text-gray-900">
                Create Organization
            </h2>
            <p class="mt-2 text-center text-sm text-gray-600">
                Set up your organization to manage attendance
            </p>
        </div>

        @auth
        <div class="bg-white rounded-2xl shadow-lg p-6 space-y-6">
            <p class="text-gray-600">Create a new organization to manage attendance.</p>

            <form method="POST" action="{{ route('org.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Organization Name</label>
                    <input type="text" name="name" id="name" class="appearance-none relative block w-full px-4 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:z-10 sm:text-sm transition-all" placeholder="Enter organization name" required>
                </div>

                <div>
                    <label for="slug" class="block text-sm font-medium text-gray-700 mb-1">Organization Slug</label>
                    <input type="text" name="slug" id="slug" class="appearance-none relative block w-full px-4 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:z-10 sm:text-sm transition-all" placeholder="unique-identifier" required>
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Description (Optional)</label>
                    <textarea name="description" id="description" class="appearance-none relative block w-full px-4 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:z-10 sm:text-sm transition-all" rows="3" placeholder="Describe your organization"></textarea>
                </div>

                <button type="submit" class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-medium rounded-lg text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 shadow-md hover:shadow-lg transition-all transform hover:-translate-y-0.5">
                    Create Organization
                </button>
            </form>

            <div class="text-center text-sm text-gray-600">
                <a href="{{ route('org.portal') }}" class="font-medium text-blue-600 hover:text-blue-500 transition-colors">
                    ← Back to portal
                </a>
            </div>
        </div>
        @else
        <div class="bg-white rounded-2xl shadow-lg p-6 space-y-6">
            <p class="text-gray-600">You need to be logged in to create an organization.</p>

            <div class="flex flex-col sm:flex-row gap-3">
                <a href="{{ route('login') }}" class="flex-1 py-2 px-4 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors">
                    Login
                </a>
                <a href="{{ route('register') }}" class="flex-1 py-2 px-4 bg-gray-600 hover:bg-gray-700 text-white font-medium rounded-lg focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition-colors">
                    Register
                </a>
            </div>

            <div class="text-center text-sm text-gray-600">
                <a href="{{ route('org.portal') }}" class="font-medium text-blue-600 hover:text-blue-500 transition-colors">
                    ← Back to portal
                </a>
            </div>
        </div>
        @endauth
    </div>
</div>
@endsection