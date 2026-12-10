@extends('layouts.master')

@section('content')
    <livewire:profile.profile-index :man-no="$manNo ?? null" />
@endsection
