@extends('layouts.app')

@section('title', 'Create a promotion')

@section('content')
    <div class="dashboard-content promotion-editor-page">
        <nav class="promotion-breadcrumbs" aria-label="Breadcrumb">
            <a href="{{ route('promotions.index') }}">Discounts</a><span aria-hidden="true">/</span><span>New promotion</span>
        </nav>
        <header class="page-header">
            <div>
                <p class="eyebrow">Pricing tools</p>
                <h1>Create a promotion</h1>
                <p class="page-intro">Set the rules once. Roost will validate every use.</p>
            </div>
        </header>

        @if ($properties->isEmpty())
            <div class="notice promotion-error-summary" role="alert">
                <strong>You need an existing property first.</strong>
                <span>Promotion creation does not create or modify property listings.</span>
            </div>
        @endif

        @include('promotions.partials.form', ['promotion' => null])
    </div>
@endsection
