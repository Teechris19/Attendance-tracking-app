@extends('layouts.org')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900">Dashboard</h1>
        <p class="text-gray-600 mt-2">Welcome back! Here's your attendance overview for {{ $organization->name }}.</p>
    </div>

    <!-- Key Metrics -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- Total Users Card -->
        <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100 hover:shadow-xl transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm font-medium">Total Users</p>
                    <p class="text-3xl font-bold text-gray-900 mt-2">{{ $organization->getUserCount() }}</p>
                </div>
                <div class="bg-blue-100 p-4 rounded-xl">
                    <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Active Groups Card -->
        <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100 hover:shadow-xl transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm font-medium">Active Groups</p>
                    <p class="text-3xl font-bold text-gray-900 mt-2">{{ $organization->getGroupCount() }}</p>
                </div>
                <div class="bg-green-100 p-4 rounded-xl">
                    <svg class="h-6 w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Today's Check-ins Card -->
        <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100 hover:shadow-xl transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm font-medium">Today's Check-ins</p>
                    <p class="text-3xl font-bold text-gray-900 mt-2">{{ $organization->attendances()->whereDate('marked_date', today())->count() }}</p>
                </div>
                <div class="bg-emerald-100 p-4 rounded-xl">
                    <svg class="h-6 w-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Attendance Rate Card -->
        <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100 hover:shadow-xl transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm font-medium">Attendance Rate</p>
                    <p class="text-3xl font-bold text-gray-900 mt-2">
                        @php
                            $todayAttendance = $organization->attendances()->whereDate('marked_date', today())->count();
                            $totalUsers = $organization->getUserCount();
                            $rate = $totalUsers > 0 ? round(($todayAttendance / $totalUsers) * 100) : 0;
                        @endphp
                        {{ $rate }}%
                    </p>
                </div>
                <div class="bg-purple-100 p-4 rounded-xl">
                    <svg class="h-6 w-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions & Pending Requests -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        <!-- Quick Actions -->
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-lg p-6 border border-gray-100">
            <h3 class="text-lg font-bold text-gray-900 mb-4">Quick Actions</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <a href="{{ route('org.attendance.index', ['org' => $organization->slug]) }}"
                   class="flex flex-col items-center justify-center p-6 rounded-xl border border-gray-200 hover:border-blue-300 hover:bg-blue-50 transition-colors text-center">
                    <div class="bg-blue-100 p-4 rounded-xl mb-3">
                        <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                             <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                         </svg>
                     </div>
                     <p class="font-semibold text-gray-900">Check In</p>
                     <p class="text-sm text-gray-500 mt-1">Mark your attendance</p>
                 </a>

                 @if(auth()->user()->isAdminOf($organization))
                     <a href="{{ route('org.groups.index', ['org' => $organization->slug]) }}"
                        class="flex flex-col items-center justify-center p-6 rounded-xl border border-gray-200 hover:border-green-300 hover:bg-green-50 transition-colors text-center">
                         <div class="bg-green-100 p-4 rounded-xl mb-3">
                             <svg class="h-6 w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                 <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                             </svg>
                         </div>
                         <p class="font-semibold text-gray-900">Manage Groups</p>
                         <p class="text-sm text-gray-500 mt-1">Create and edit groups</p>
                     </a>
                 @endif

                 <a href="{{ route('org.reports.index', ['org' => $organization->slug]) }}"
                    class="flex flex-col items-center justify-center p-6 rounded-xl border border-gray-200 hover:border-purple-300 hover:bg-purple-50 transition-colors text-center">
                     <div class="bg-purple-100 p-4 rounded-xl mb-3">
                         <svg class="h-6 w-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                             <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                         </svg>
                     </div>
                     <p class="font-semibold text-gray-900">View Reports</p>
                     <p class="text-sm text-gray-500 mt-1">Attendance analytics</p>
                 </a>
             </div>
         </div>

         <!-- Pending Requests (for admins) -->
         @if(auth()->user()->isAdminOf($organization))
         <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100">
             <div class="flex items-center justify-between mb-4">
                 <h3 class="text-lg font-bold text-gray-900">Pending Requests</h3>
                 <span class="bg-red-100 text-red-800 text-xs font-semibold px-2.5 py-0.5 rounded-full">
                     {{ $organization->users()->wherePivot('is_active', 0)->count() }} pending
                 </span>
             </div>

             @php
                 $pendingUsers = $organization->users()->wherePivot('is_active', 0)->get();
             @endphp

             @if($pendingUsers->count() > 0)
                 <div class="space-y-3">
                     @foreach($pendingUsers->take(3) as $user)
                         <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                             <div>
                                 <p class="font-medium text-gray-900">{{ $user->name }}</p>
                                 <p class="text-sm text-gray-500">{{ $user->email }}</p>
                             </div>
                             <a href="{{ route('org.admin.pending-users', ['org' => $organization->slug]) }}"
                                class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                 Review
                             </a>
                         </div>
                     @endforeach
                     @if($pendingUsers->count() > 3)
                         <a href="{{ route('org.admin.pending-users', ['org' => $organization->slug]) }}"
                            class="block text-center text-blue-600 hover:text-blue-800 text-sm font-medium mt-2">
                             View all {{ $pendingUsers->count() }} requests
                         </a>
                     @endif
                 </div>
             @else
                 <div class="text-center py-4">
                     <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                         <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                     </svg>
                     <p class="mt-2 text-sm text-gray-500">No pending requests</p>
                 </div>
             @endif
         </div>
         @endif
     </div>

     <!-- Recent Activity -->
     <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100">
         <h3 class="text-lg font-bold text-gray-900 mb-4">Recent Activity</h3>

         @php
             $recentAttendances = $organization->attendances()->with('user')->latest()->take(5)->get();
         @endphp

         @if($recentAttendances->count() > 0)
             <div class="overflow-x-auto">
                 <table class="min-w-full divide-y divide-gray-200">
                     <thead class="bg-gray-50">
                         <tr>
                             <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                             <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                             <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                             <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time</th>
                         </tr>
                     </thead>
                     <tbody class="bg-white divide-y divide-gray-200">
                         @foreach($recentAttendances as $attendance)
                             <tr>
                                 <td class="px-6 py-4 whitespace-nowrap">
                                     <div class="text-sm font-medium text-gray-900">{{ $attendance->user->name }}</div>
                                     <div class="text-sm text-gray-500">{{ $attendance->user->email }}</div>
                                 </td>
                                 <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                     {{ $attendance->marked_date->format('M d, Y') }}
                                 </td>
                                 <td class="px-6 py-4 whitespace-nowrap">
                                     <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                                         @if($attendance->status === 'present') bg-green-100 text-green-800
                                         @elseif($attendance->status === 'late') bg-yellow-100 text-yellow-800
                                         @elseif($attendance->status === 'absent') bg-red-100 text-red-800
                                         @else bg-gray-100 text-gray-800 @endif">
                                         {{ ucfirst($attendance->status) }}
                                     </span>
                                 </td>
                                 <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                     {{ $attendance->checked_in_at ? $attendance->checked_in_at->format('h:i A') : 'N/A' }}
                                 </td>
                             </tr>
                         @endforeach
                     </tbody>
                 </table>
             </div>
         @else
             <div class="text-center py-8">
                 <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                     <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                 </svg>
                 <h3 class="mt-2 text-sm font-medium text-gray-900">No activity yet</h3>
                 <p class="mt-1 text-sm text-gray-500">Get started by marking attendance or creating groups.</p>
             </div>
         @endif
     </div>
</div>
@endsection