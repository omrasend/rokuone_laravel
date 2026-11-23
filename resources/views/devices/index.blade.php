@extends('layouts.app')

@section('title', 'Daftar Devices')

@section('content')
    <h1>Daftar Devices</h1>

    @forelse ($devices as $device)
        <article class="device-card">
            <h3>
                <a href="{{ route('devices.show', $device->id) }}">{{ $device->name }}</a>
            </h3>
            <p><strong>Code:</strong> {{ $device->device_code }}</p>
            <p><strong>Location:</strong> {{ $device->location }}</p>
            <p><strong>Status:</strong> 
                <span class="{{ $device->is_active ? 'badge-active' : 'badge-inactive' }}">
                    {{ $device->is_active ? 'Online' : 'Offline' }}
                </span>
            </p>
        </article>
    @empty
        <p>Belum ada device.</p>
    @endforelse
@endsection