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
                Organization Portal
            </h2>
            <p class="mt-2 text-center text-sm text-gray-600">
                Access your organization dashboard or create a new one
            </p>
        </div>

        <div class="bg-white rounded-2xl shadow-lg p-6 space-y-6">
            <p class="text-gray-600">Enter your organization slug to access the dashboard or create a new organization.</p>

            <form method="POST" action="{{ route('org.login') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="org_slug" class="block text-sm font-medium text-gray-700 mb-1">Organization Slug</label>
                    <input type="text" name="org_slug" id="org_slug" class="appearance-none relative block w-full px-4 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:z-10 sm:text-sm transition-all" placeholder="e.g., mycompany" required>
                </div>

                <button type="submit" class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-medium rounded-lg text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 shadow-md hover:shadow-lg transition-all transform hover:-translate-y-0.5">
                    Login to Organization
                </button>
            </form>

            <div class="text-center text-sm text-gray-600 space-y-2">
                <p>
                    Don't have an organization?
                    <a href="{{ route('org.create') }}" class="font-medium text-blue-600 hover:text-blue-500 transition-colors">
                        Create one
                    </a>
                </p>
                <p>
                    <a href="{{ route('home') }}" class="font-medium text-blue-600 hover:text-blue-500 transition-colors">
                        ← Back to home
                    </a>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection