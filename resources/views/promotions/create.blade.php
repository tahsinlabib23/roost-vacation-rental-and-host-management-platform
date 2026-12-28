@extends('layouts.app')

@section('title', 'Create a promotion')

@section('content')
    <div class="dashboard-content promotion-editor-page">
        <nav class="promotion-breadcrumbs" aria-label="Breadcrumb">
            <a href="{{ route('promotions.index') }}">Discounts</a><span aria-hidden="true">/</span><span>New promotion</span>
        </nav>
        <x-promotions.header title="Create a promotion" eyebrow="Pricing tools" intro="Set the rules once. Roost will validate every use."><a class="f15-back" href="{{ route('promotions.index') }}">← All promotions</a></x-promotions.header>

        @if ($properties->isEmpty())
            <div class="notice promotion-error-summary" role="alert">
                <strong>You need an existing property first.</strong>
                <span>Promotion creation does not create or modify property listings.</span>
            </div>
        @endif

        @include('promotions.partials.form', ['promotion' => null])
    </div>
@endsection
