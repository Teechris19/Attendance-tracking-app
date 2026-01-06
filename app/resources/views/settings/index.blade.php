@extends('layouts.org')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900">Settings - {{ $organization->name }}</h1>
        <p class="text-gray-600 mt-2">Manage your organization settings and preferences</p>
    </div>

    <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100">
        <h3 class="text-lg font-bold text-gray-900 mb-6">Organization Settings</h3>

        <form class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="md:col-span-1">
                    <h4 class="text-md font-bold text-gray-900">Basic Information</h4>
                    <p class="text-sm text-gray-500 mt-1">Update your organization's basic details.</p>
                </div>
                <div class="md:col-span-2">
                    <div class="space-y-4">
                        <div>
                            <label for="org_name" class="block text-sm font-medium text-gray-700 mb-1">Organization Name</label>
                            <input type="text" id="org_name" value="{{ $organization->name }}" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <div>
                            <label for="org_description" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                            <textarea id="org_description" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">{{ $organization->description }}</textarea>
                        </div>

                        <div>
                            <label for="org_slug" class="block text-sm font-medium text-gray-700 mb-1">Organization Slug</label>
                            <input type="text" id="org_slug" value="{{ $organization->slug }}" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="md:col-span-1">
                    <h4 class="text-md font-bold text-gray-900">Security</h4>
                    <p class="text-sm text-gray-500 mt-1">Configure security settings for your organization.</p>
                </div>
                <div class="md:col-span-2">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-900">Require Approval for New Members</p>
                                <p class="text-sm text-gray-500">New members will need admin approval before joining</p>
                            </div>
                            <button type="button" class="relative inline-flex flex-shrink-0 h-6 w-11 border-2 border-transparent rounded-full cursor-pointer transition-colors ease-in-out duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 bg-gray-200">
                                <span class="sr-only">Use setting</span>
                                <span class="pointer-events-none inline-block h-5 w-5 rounded-full bg-white shadow transform ring-0 transition ease-in-out duration-200 translate-x-0"></span>
                            </button>
                        </div>

                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-900">Enable Two-Factor Authentication</p>
                                <p class="text-sm text-gray-500">Require additional verification for account access</p>
                            </div>
                            <button type="button" class="relative inline-flex flex-shrink-0 h-6 w-11 border-2 border-transparent rounded-full cursor-pointer transition-colors ease-in-out duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 bg-gray-200">
                                <span class="sr-only">Use setting</span>
                                <span class="pointer-events-none inline-block h-5 w-5 rounded-full bg-white shadow transform ring-0 transition ease-in-out duration-200 translate-x-0"></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>
@endsection