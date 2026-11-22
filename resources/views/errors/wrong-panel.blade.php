@extends('errors.layout', ['code' => $code])

@section('title', $title)
@section('accent', $accent)
@section('heading', $heading)
@section('message', $message)


@section('visual')
    <span class="sems-error-stop">
        <span class="sems-error-plate sems-error-logo">
            @if ($from['logo'] !== null)
                <img src="{{ $from['logo'] }}" alt="" width="160" height="160" />
            @else
                {{ $from['label'] }}
            @endif
        </span>
        <span class="sems-error-caption">{{ $from['label'] }} panel</span>
    </span>

    @if ($to !== null)
        <span class="sems-error-lane">
            @svg('heroicon-m-chevron-right')
        </span>

        <span class="sems-error-stop sems-error-stop-own">
            <span class="sems-error-plate sems-error-logo">
                @if ($to['logo'] !== null)
                    <img src="{{ $to['logo'] }}" alt="" width="160" height="160" />
                @else
                    {{ $to['label'] }}
                @endif
            </span>
            <span class="sems-error-caption">Your panel</span>
        </span>
    @endif
@endsection

@section('actions')
    <a class="sems-error-button sems-error-button-primary" href="{{ $primary['url'] }}">{{ $primary['label'] }}@svg('heroicon-m-arrow-right', ['aria-hidden' => 'true'])</a>

    @if ($signOutUrl !== null)
        <form method="post" action="{{ $signOutUrl }}">
            @csrf
            <button type="submit" class="sems-error-button sems-error-button-secondary">@svg('heroicon-m-arrow-left-start-on-rectangle', ['aria-hidden' => 'true'])Sign out</button>
        </form>
    @endif
@endsection
