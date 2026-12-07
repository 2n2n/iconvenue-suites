@extends('layouts.admin')

@section('page-title', 'Create Staff Member')

@section('main-content')
<div class="bg-surface border border-line rounded-lg shadow p-6">
    <form action="{{ route('admin.staff.store') }}" method="POST">
        @csrf
        
        <div class="grid md:grid-cols-2 gap-6">
            <div>
                <label class="block text-fg font-semibold mb-2">Name *</label>
                <input type="text" name="name" value="{{ old('name') }}" required 
                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40">
            </div>

            <div>
                <label class="block text-fg font-semibold mb-2">Email *</label>
                <input type="email" name="email" value="{{ old('email') }}" required 
                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40">
            </div>

            <div>
                <label class="block text-fg font-semibold mb-2">Password *</label>
                <input type="password" name="password" required 
                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40">
            </div>

            <div>
                <label class="block text-fg font-semibold mb-2">Confirm Password *</label>
                <input type="password" name="password_confirmation" required 
                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40">
            </div>

            <div>
                <label class="block text-fg font-semibold mb-2">Role *</label>
                <select name="role_id" required class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40">
                    @foreach($roles as $role)
                    <option value="{{ $role->id }}">{{ ucfirst($role->name) }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="mt-6">
            <label class="flex items-center">
                <input type="checkbox" name="is_active" checked class="mr-2">
                <span class="text-fg font-semibold">Active</span>
            </label>
        </div>

        <div class="mt-8 flex space-x-4">
            <button type="submit" class="bg-accent text-on-accent px-6 py-3 rounded-lg hover:bg-accent-hover transition">
                Create Staff Member
            </button>
            <a href="{{ route('admin.staff.index') }}" class="bg-surface-raised text-fg px-6 py-3 rounded-lg hover:bg-surface-raised transition">
                Cancel
            </a>
        </div>
    </form>
</div>
@endsection
