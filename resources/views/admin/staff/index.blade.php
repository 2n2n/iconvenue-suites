@extends('layouts.admin')

@section('page-title', 'Staff Management')

@section('main-content')
<div class="mb-6">
    <a href="{{ route('admin.staff.create') }}" class="bg-accent text-on-accent px-6 py-3 rounded-lg hover:bg-accent-hover transition">
        <x-hi name="plus" class="mr-2" />Add Staff Member
    </a>
</div>

<div class="bg-surface border border-line rounded-lg shadow overflow-hidden">
    <table class="min-w-full">
        <thead class="bg-surface-sunken">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Name</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Email</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Role</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-line">
            @forelse($staff as $member)
            <tr>
                <td class="px-6 py-4">
                    <div class="font-semibold text-fg">{{ $member->name }}</div>
                </td>
                <td class="px-6 py-4 text-fg-muted">{{ $member->email }}</td>
                <td class="px-6 py-4">
                    <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $member->role->name == 'admin' ? 'bg-accent/10 text-accent-hover' : 'bg-info/10 text-info' }}">
                        {{ ucfirst($member->role->name) }}
                    </span>
                </td>
                <td class="px-6 py-4">
                    <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $member->is_active ? 'bg-success/10 text-success' : 'bg-danger/10 text-danger' }}">
                        {{ $member->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </td>
                <td class="px-6 py-4">
                    <div class="flex flex-wrap gap-2">
                        <!-- Toggle Active/Deactivate Button -->
                        @if($member->id !== auth()->id())
                        <form action="{{ route('admin.staff.toggle', $member) }}" method="POST" class="inline">
                            @csrf
                            @method('PATCH')
                            <button type="submit" 
                                    class="inline-flex items-center px-3 py-2 {{ $member->is_active ? 'bg-success/15 border border-success/30' : 'bg-surface-raised' }} text-fg text-xs font-semibold rounded-lg hover:shadow-lg transition-all duration-200" 
                                    title="{{ $member->is_active ? 'Deactivate Staff Member' : 'Activate Staff Member' }}"
                                    onclick="return confirm('{{ $member->is_active ? 'Deactivate this staff member?' : 'Activate this staff member?' }}')">
                                <x-hi :name="$member->is_active ? 'user-minus' : 'user-plus'" class="mr-1" />{{ $member->is_active ? 'Deactivate' : 'Activate' }}
                            </button>
                        </form>
                        @endif
                        
                        <!-- Edit Button -->
                        <a href="{{ route('admin.staff.edit', $member) }}" 
                           class="inline-flex items-center px-3 py-2 bg-info/15 border border-info/30 text-info text-xs font-semibold rounded-lg hover:shadow-lg transition-all duration-200" 
                           title="Edit Staff">
                            <x-hi name="pencil-square" class="mr-1" />Edit
                        </a>
                        
                        <!-- Delete Button (Cannot delete yourself) -->
                        @if($member->id !== auth()->id())
                        <form action="{{ route('admin.staff.destroy', $member) }}" method="POST" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" 
                                    class="inline-flex items-center px-3 py-2 bg-danger/15 border border-danger/30 text-danger text-xs font-semibold rounded-lg hover:shadow-lg transition-all duration-200" 
                                    title="Delete Staff"
                                    onclick="return confirm('Permanently delete this staff member? This action cannot be undone.')">
                                <x-hi name="trash" class="mr-1" />Delete
                            </button>
                        </form>
                        @else
                        <span class="inline-flex items-center px-3 py-2 bg-surface-raised text-fg-muted text-xs font-semibold rounded-lg cursor-not-allowed" 
                              title="Cannot delete yourself">
                            <x-hi name="lock-closed" class="mr-1" />Current User
                        </span>
                        @endif
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="px-6 py-4 text-center text-fg-muted">No staff members found</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">
    {{ $staff->links() }}
</div>
@endsection
