@extends('layouts.app')

@section('title', 'Manage users')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold">Manage users</h1>
    <a href="{{ route('admin.dashboard') }}" class="text-sm underline">Back to dashboard</a>
</div>

<div class="overflow-x-auto bg-white rounded shadow">
    <table class="w-full text-left text-sm">
        <thead class="bg-gray-100">
            <tr>
                <th class="px-4 py-3">Name</th>
                <th class="px-4 py-3">Email</th>
                <th class="px-4 py-3">Verification</th>
                <th class="px-4 py-3">Role</th>
                <th class="px-4 py-3">Update role</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($users as $user)
                <tr class="border-t">
                    <td class="px-4 py-3">{{ $user->name }}</td>
                    <td class="px-4 py-3">{{ $user->email }}</td>
                    <td class="px-4 py-3">{{ $user->hasVerifiedEmail() ? 'Verified' : 'Not verified' }}</td>
                    <td class="px-4 py-3">{{ ucfirst($user->role) }}</td>
                    <td class="px-4 py-3">
                        <form method="POST" action="{{ route('admin.users.update-role', $user) }}" class="flex gap-2">
                            @csrf
                            @method('PATCH')
                            <select name="role" class="border rounded px-2 py-1" aria-label="Role for {{ $user->name }}">
                                <option value="customer" @selected($user->role === 'customer')>Customer</option>
                                <option value="admin" @selected($user->role === 'admin')>Admin</option>
                            </select>
                            <button class="bg-gray-900 text-white rounded px-3 py-1">Save</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $users->links() }}</div>
@endsection
