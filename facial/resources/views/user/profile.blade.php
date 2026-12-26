@extends('layouts.user')

@section('title', 'My Profile')

@section('content')
    <div class="mx-auto max-w-xl rounded-2xl border border-black/10 bg-white p-6">
        <h1 class="text-2xl font-extrabold tracking-tight">My Profile</h1>

        <dl class="mt-4 divide-y divide-black/10">
            @foreach ([
                'Name'         => trim($user->first_name . ' ' . $user->last_name),
                'Email'        => $user->email,
                'Employee ID'  => $user->employee_id,
                'Role'         => $user->role?->name,
                'Organisation' => $user->organisation?->name,
                'Stream'       => $user->stream?->name,
            ] as $label => $value)
                <div class="flex justify-between gap-4 py-3 text-sm">
                    <dt class="text-black/55">{{ $label }}</dt>
                    <dd class="text-right font-semibold">{{ $value ?: '—' }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
@endsection