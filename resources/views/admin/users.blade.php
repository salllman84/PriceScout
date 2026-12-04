@extends('layouts.admin')

@section('title', 'Team Management')
@section('heading', 'Team & Role Management (Super Admin)')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    {{-- Create New Team Member --}}
    <form method="POST" action="{{ route('admin.users.store') }}" class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 shadow-xs p-5 space-y-4">
        @csrf
        <div>
            <h2 class="text-base font-bold text-slate-900">Add Team / Partner Account</h2>
            <p class="text-xs text-slate-500">Create a Super Admin, Marketer, Editor, Fulfillment Ops, or store-scoped Merchant Partner account.</p>
        </div>

        <div>
            <label for="user-name" class="block text-xs font-semibold text-slate-700 mb-1">Full Name</label>
            <input id="user-name" type="text" name="name" value="{{ old('name') }}" required class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none">
        </div>

        <div>
            <label for="user-email" class="block text-xs font-semibold text-slate-700 mb-1">Email Address</label>
            <input id="user-email" type="email" name="email" value="{{ old('email') }}" required class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none">
        </div>

        <div>
            <label for="user-role" class="block text-xs font-semibold text-slate-700 mb-1">Role</label>
            <select id="user-role" name="role" class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none">
                @foreach ($roles as $key => $label)
                    <option value="{{ $key }}" @selected(old('role', 'editor') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="user-store" class="block text-xs font-semibold text-slate-700 mb-1">Assigned Store (Required for Merchant role)</label>
            <select id="user-store" name="store_id" class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none">
                <option value="">None (Internal Team Only)</option>
                @foreach ($stores as $st)
                    <option value="{{ $st->id }}" @selected((int) old('store_id') === (int) $st->id)>{{ $st->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="user-password" class="block text-xs font-semibold text-slate-700 mb-1">Initial Password (min 8 chars)</label>
            <input id="user-password" type="password" name="password" required class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:border-indigo-500 focus:outline-none">
        </div>

        <button type="submit" class="w-full min-h-[40px] px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold cursor-pointer">
            Create Team Account
        </button>
    </form>

    {{-- Existing Team Members --}}
    <section class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Internal Team Accounts ({{ $users->count() }})</h2>
        </div>

        <div class="divide-y divide-slate-100">
            @foreach ($users as $member)
                <div class="p-4 sm:p-5 flex flex-col gap-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-bold text-slate-900 text-sm">{{ $member->name }}</span>
                                <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-800 text-white">
                                    {{ $member->roleProfile()->label() }}
                                </span>
                                <span class="px-2 py-0.5 rounded text-[11px] font-semibold {{ $member->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700' }}">
                                    {{ $member->is_active ? 'Active' : 'Inactive' }}
                                </span>
                                @if ($member->store)
                                    <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-teal-50 text-teal-800 border border-teal-200">
                                        Store: {{ $member->store->name }}
                                    </span>
                                @endif
                                @if ($member->id === auth()->id())
                                    <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-indigo-50 text-indigo-700">You</span>
                                @endif
                            </div>
                            <div class="text-xs text-slate-500">{{ $member->email }}</div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <form method="POST" action="{{ route('admin.users.role', $member) }}" class="flex flex-wrap items-center gap-1.5">
                                @csrf
                                <select name="role" class="min-h-[32px] px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-800">
                                    @foreach ($roles as $key => $label)
                                        <option value="{{ $key }}" @selected($member->role === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <select name="store_id" class="min-h-[32px] px-2 py-1 rounded-lg border border-slate-200 bg-slate-50 text-xs text-slate-700">
                                    <option value="">No store</option>
                                    @foreach ($stores as $st)
                                        <option value="{{ $st->id }}" @selected((int) $member->store_id === (int) $st->id)>{{ $st->name }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="min-h-[32px] px-2.5 py-1 rounded-lg bg-slate-900 text-white text-xs font-semibold cursor-pointer">
                                    Save Role
                                </button>
                            </form>

                            @if ($member->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.users.revoke-sessions', $member) }}">
                                    @csrf
                                    <button type="submit" class="min-h-[32px] px-2.5 py-1 rounded-lg border border-amber-200 text-xs font-semibold text-amber-800 hover:bg-amber-50 cursor-pointer">
                                        Force Logout
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('admin.users.toggle', $member) }}">
                                    @csrf
                                    <button type="submit" class="min-h-[32px] px-2.5 py-1 rounded-lg border text-xs font-semibold cursor-pointer {{ $member->is_active ? 'border-rose-200 text-rose-700 hover:bg-rose-50' : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50' }}">
                                        {{ $member->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.users.password', $member) }}" class="flex items-center gap-2 max-w-md">
                        @csrf
                        <input
                            type="password"
                            name="password"
                            placeholder="Reset password (min 8 chars)"
                            required
                            class="flex-1 min-h-[32px] px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-xs"
                        >
                        <button type="submit" class="min-h-[32px] px-3 py-1 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                            Reset Password
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </section>
</div>
@endsection
