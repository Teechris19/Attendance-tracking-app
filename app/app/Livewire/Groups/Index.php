<?php

namespace App\Livewire\Groups;

use Livewire\Component;
use App\Models\Group;
use Illuminate\Support\Facades\Auth;

class Index extends Component
{
    public $organization;
    public $groups = [];
    public $showCreateForm = false;
    public $showEditModal = false;
    public $showMembersModal = false;
    public $editingGroup = null;
    public $managingGroup = null;

    public $name = '';
    public $description = '';
    public $group_type = 'class';
    public $color = '#3B82F6';
    public $is_active = true;

    protected $listeners = [
        'groupCreated' => 'refreshGroups',
        'groupUpdated' => 'refreshGroups',
        'groupDeleted' => 'refreshGroups',
    ];

    public function mount($org)
    {
        $this->organization = $org;
        $this->refreshGroups();
    }

    public function refreshGroups()
    {
        $this->groups = Group::where('organization_id', $this->organization->id)
            ->with('creator')
            ->withCount('members')
            ->get();
    }

    public function openCreateForm()
    {
        $this->resetForm();
        $this->showCreateForm = true;
    }

    public function cancelCreate()
    {
        $this->showCreateForm = false;
        $this->resetForm();
    }

    public function openEditModal($groupId)
    {
        $group = Group::find($groupId);
        if ($group && $group->organization_id === $this->organization->id) {
            $this->editingGroup = $group;
            $this->name = $group->name;
            $this->description = $group->description;
            $this->group_type = $group->group_type;
            $this->color = $group->color;
            $this->is_active = $group->is_active;
            $this->showEditModal = true;
        }
    }

    public function openMembersModal($groupId)
    {
        $group = Group::find($groupId);
        if ($group && $group->organization_id === $this->organization->id) {
            $this->managingGroup = $group;
            $this->showMembersModal = true;
        }
    }

    public function createGroup()
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'group_type' => 'required|in:class,department,event,team',
            'color' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        Group::create([
            'organization_id' => $this->organization->id,
            'name' => $this->name,
            'description' => $this->description,
            'group_type' => $this->group_type,
            'color' => $this->color,
            'is_active' => $this->is_active,
            'created_by' => Auth::id(),
        ]);

        $this->showCreateForm = false;
        $this->resetForm();
        $this->dispatch('groupCreated');
        session()->flash('message', 'Group created successfully.');
    }

    public function updateGroup()
    {
        if (!$this->editingGroup) return;

        $this->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'group_type' => 'required|in:class,department,event,team',
            'color' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $this->editingGroup->update([
            'name' => $this->name,
            'description' => $this->description,
            'group_type' => $this->group_type,
            'color' => $this->color,
            'is_active' => $this->is_active,
        ]);

        $this->showEditModal = false;
        $this->editingGroup = null;
        $this->resetForm();
        $this->dispatch('groupUpdated');
        session()->flash('message', 'Group updated successfully.');
    }

    public function deleteGroup($groupId)
    {
        $group = Group::find($groupId);
        if ($group && $group->organization_id === $this->organization->id) {
            $group->delete();
            $this->dispatch('groupDeleted');
            session()->flash('message', 'Group deleted successfully.');
        }
    }

    private function resetForm()
    {
        $this->name = '';
        $this->description = '';
        $this->group_type = 'class';
        $this->color = '#3B82F6';
        $this->is_active = true;
        $this->editingGroup = null;
    }

    public function render()
    {
        return view('livewire.groups.index');
    }
}