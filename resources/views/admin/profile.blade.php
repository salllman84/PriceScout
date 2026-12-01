@extends('layouts.admin')

@section('title', 'Profile & Password')
@section('heading', 'My Profile & Password')

@section('content')
<div class="max-w-xl bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-5">
    <div class="flex items-center justify-between border-b border-slate-100 pb-4">
        <div>
            <div class="text-sm font-bold text-slate-900">{{ $user->email }}</div>
            <div class="text-xs text-slate-500">Role: {{ $user->roleLabel() }}</div>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.profile.update') }}" class="space-y-4">
        @csrf

        <div>
            <label for="profile-name" class="block text-xs font-semibold text-slate-700 mb-1">Display Name</label>
            <input
                id="profile-name"
                type="text"
                name="name"
                value="{{ old('name', $user->name) }}"
                required
                class="w-full min-h-[40px] px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
            >
        </div>

        <div class="pt-3 border-t border-slate-100 space-y-3">
            <h2 class="text-sm font-bold text-slate-900">Change Password (Optional)</h2>

            <div>
                <label for="current_password" class="block text-xs font-semibold text-slate-700 mb-1">Current Password</label>
                <input
                    id="current_password"
                    type="password"
                    name="current_password"
                    class="w-full min-h-[40px] px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
            </div>

            <div>
                <label for="new_password" class="block text-xs font-semibold text-slate-700 mb-1">New Password (min 8 chars)</label>
                <input
                    id="new_password"
                    type="password"
                    name="password"
                    class="w-full min-h-[40px] px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
            </div>

            <div>
                <label for="new_password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1">Confirm New Password</label>
                <input
                    id="new_password_confirmation"
                    type="password"
                    name="password_confirmation"
                    class="w-full min-h-[40px] px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:outline-none"
                >
            </div>
        </div>

        <button
            type="submit"
            class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-xs transition cursor-pointer"
        >
            Save Changes
        </button>
    </form>
</div>
@endsection
