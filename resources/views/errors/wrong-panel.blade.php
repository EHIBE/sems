@extends('errors.layout', ['code' => $code])

@section('title', $title)
@section('accent', $accent)
@section('heading', $heading)
@section('message', $message)

@section('actions')
    <a class="sems-error-button sems-error-button-primary" href="{{ $primary['url'] }}">{{ $primary['label'] }}</a>

    @if ($signOutUrl !== null)
        <form method="post" action="{{ $signOutUrl }}">
            @csrf
            <button type="submit" class="sems-error-button sems-error-button-secondary">Sign out</button>
        </form>
    @endif
@endsection
