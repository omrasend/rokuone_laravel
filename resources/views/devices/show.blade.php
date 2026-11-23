@extends('layouts.app')

@section('title', 'Detail Device')

@section('content')
    <h2>Detail Device: {{ $device->name }}</h2>
    <p><strong>Code:</strong> {{ $device->device_code }}</p>
    <p><strong>Lokasi:</strong> {{ $device->location }}</p>
    <p><strong>Status:</strong> {{ $device->is_active ? 'Online' : 'Offline' }}</p>
    <hr>
    <a href="{{ route('devices.index') }}">← Kembali ke Daftar Devices</a>
@endsection