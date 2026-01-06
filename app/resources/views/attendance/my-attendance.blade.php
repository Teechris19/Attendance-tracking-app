@extends('layouts.org')

@section('content')
<div class="max-w-4xl mx-auto py-6 sm:px-6 lg:px-8">
    <div class="px-4 py-6 sm:px-0">
        <h1 class="text-2xl font-bold text-gray-900 mb-6">Mark My Attendance</h1>

        @if(session('status'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                {{ session('status') }}
            </div>
        @endif

        @if($groups->count() > 0)
            <div class="space-y-6">
                @foreach($groups as $group)
                    <div class="bg-white p-6 rounded-lg shadow">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">{{ $group->name }}</h3>

                        @php
                            $todayAttendance = \App\Models\Attendance::where([
                                ['user_id', auth()->id()],
                                ['group_id', $group->id],
                                ['marked_date', today()],
                            ])->first();
                        @endphp

                        @if($todayAttendance)
                            <div class="text-green-600 font-medium">Attendance already marked: {{ ucfirst($todayAttendance->status) }}</div>
                            @if($todayAttendance->notes)
                                <div class="text-gray-600 text-sm">{{ $todayAttendance->notes }}</div>
                            @endif
                        @else
                            <form method="POST" action="{{ route('org.attendance.mark', [$organization->slug, $group]) }}" class="space-y-4">
                                @csrf
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Status</label>
                                    <select name="status" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                        <option value="present">Present</option>
                                        <option value="late">Late</option>
                                        <option value="absent">Absent</option>
                                    </select>
                                </div>

                                <div class="late-fields hidden space-y-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Arrival Time</label>
                                        <input type="time" name="arrival_time" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Reason for Late</label>
                                        <select name="late_reason" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                            <option value="traffic">Traffic</option>
                                            <option value="sick">Sick</option>
                                            <option value="emergency">Emergency</option>
                                            <option value="other">Other</option>
                                        </select>
                                    </div>
                                    <div class="other-reason hidden">
                                        <label class="block text-sm font-medium text-gray-700">Specify Reason</label>
                                        <input type="text" name="other_reason" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                    </div>
                                </div>

                                <div class="absent-fields hidden">
                                    <label class="block text-sm font-medium text-gray-700">Reason for Absence</label>
                                    <select name="absent_reason" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                        <option value="sick">Sick</option>
                                        <option value="emergency">Emergency</option>
                                        <option value="vacation">Vacation</option>
                                        <option value="other">Other</option>
                                    </select>
                                    <div class="absent-other hidden mt-2">
                                        <input type="text" name="absent_other" placeholder="Specify reason" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                    </div>
                                </div>

                                <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                                    Mark Attendance
                                </button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-gray-500 text-center py-8">You are not a member of any active groups.</p>
        @endif
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // For each group form
    document.querySelectorAll('form').forEach(form => {
        const statusSelect = form.querySelector('select[name="status"]');
        const lateFields = form.querySelector('.late-fields');
        const absentFields = form.querySelector('.absent-fields');
        const lateReason = form.querySelector('select[name="late_reason"]');
        const otherReason = form.querySelector('.other-reason');
        const absentReason = form.querySelector('select[name="absent_reason"]');
        const absentOther = form.querySelector('.absent-other');

        if (!statusSelect) return;

        function updateFields() {
            const status = statusSelect.value;
            if (lateFields) lateFields.classList.toggle('hidden', status !== 'late');
            if (absentFields) absentFields.classList.toggle('hidden', status !== 'absent');
        }

        statusSelect.addEventListener('change', updateFields);

        if (lateReason) {
            lateReason.addEventListener('change', function() {
                if (otherReason) otherReason.classList.toggle('hidden', this.value !== 'other');
            });
        }

        if (absentReason) {
            absentReason.addEventListener('change', function() {
                if (absentOther) absentOther.classList.toggle('hidden', this.value !== 'other');
            });
        }
    });
});
</script>
@endsection