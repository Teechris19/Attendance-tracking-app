<div>
    <div class="bg-white p-6 rounded-lg shadow mb-6">
        <h3 class="text-lg font-medium text-gray-900 mb-4">Mark Team Attendance</h3>

        @if($submitted)
            <div class="bg-green-50 border border-green-200 rounded-md p-4 mb-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-green-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-green-800">
                            Attendance Submitted
                        </h3>
                        <div class="mt-2 text-sm text-green-700">
                            <p>{{ $message }}</p>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <form wire:submit.prevent="submitAttendance" class="space-y-4">
                <div>
                    <label for="group" class="block text-sm font-medium text-gray-700">Select Group</label>
                    <select wire:model.live="selectedGroup" id="group" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Choose a group</option>
                        @foreach($groups as $group)
                            <option value="{{ $group->id }}">{{ $group->name }}</option>
                        @endforeach
                    </select>
                    @error('group') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                </div>

                @if($selectedGroup && count($members) > 0)
                    <div class="mt-6">
                        <h4 class="text-md font-medium text-gray-900 mb-4">Mark Attendance for Team Members</h4>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Member</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Reason</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($members as $member)
                                        <tr wire:key="member-row-{{ $member->id }}">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <div class="flex-shrink-0 w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center text-white font-medium text-sm">
                                                        {{ strtoupper(substr($member->name, 0, 2)) }}
                                                    </div>
                                                    <div class="ml-3">
                                                        <div class="text-sm font-medium text-gray-900">{{ $member->name }}</div>
                                                        <div class="text-sm text-gray-500">{{ $member->email }}</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <select wire:model.live="memberStatuses.{{ $member->id }}" class="block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm">
                                                    <option value="present">Present</option>
                                                    <option value="early">Early</option>
                                                    <option value="late">Late</option>
                                                    <option value="absent">Absent</option>
                                                    <option value="excused">Excused</option>
                                                </select>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                @if(isset($memberStatuses[$member->id]) && in_array($memberStatuses[$member->id], ['early', 'late']))
                                                    <input type="time" wire:model="memberLateTimes.{{ $member->id }}" class="block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm"
                                                           @if($memberStatuses[$member->id] === 'early') placeholder="Arrival time" @else placeholder="Late time" @endif>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                @if(isset($memberStatuses[$member->id]) && $memberStatuses[$member->id] === 'late')
                                                    <input type="text" wire:model="memberReasons.{{ $member->id }}" placeholder="Reason for being late" class="block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm">
                                                @endif
                                                @if(isset($memberStatuses[$member->id]) && in_array($memberStatuses[$member->id], ['absent', 'excused']))
                                                    <select wire:model="memberReasons.{{ $member->id }}" class="block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm">
                                                        <option value="">Select reason</option>
                                                        <option value="travel">Travel</option>
                                                        <option value="sick">Sick</option>
                                                        <option value="personal">Personal</option>
                                                        <option value="other">Other</option>
                                                    </select>
                                                @endif
                                                @if(isset($memberReasons[$member->id]) && $memberReasons[$member->id] === 'other')
                                                    <textarea wire:model="memberOtherReasons.{{ $member->id }}" placeholder="Specify reason" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm" rows="2"></textarea>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                     </div>
                  @endif

                 @if($selectedGroup)
                    <div>
                        <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50" wire:loading.attr="disabled">
                            <span wire:loading.remove>Submit Attendance</span>
                            <span wire:loading>Submitting...</span>
                        </button>
                    </div>
                @endif

                @error('submit') <span class="text-red-500 text-sm block">{{ $message }}</span> @enderror
                @error('members') <span class="text-red-500 text-sm block">{{ $message }}</span> @enderror
            </form>
        @endif
    </div>
</div>