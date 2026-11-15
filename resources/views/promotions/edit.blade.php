@extends('layouts.app')

@section('title', 'Edit '.$promotion->name)

@section('content')
    <div class="dashboard-content promotion-editor-page">
        <nav class="promotion-breadcrumbs" aria-label="Breadcrumb">
            <a href="{{ route('promotions.index') }}">Discounts</a><span aria-hidden="true">/</span><a href="{{ route('promotions.show', $promotion) }}">{{ $promotion->code ?: $promotion->name }}</a><span aria-hidden="true">/</span><span>Edit</span>
        </nav>
        <header class="page-header">
            <div>
                <p class="eyebrow">Pricing tools</p>
                <h1>Edit promotion</h1>
                <p class="page-intro">Update the offer while keeping every rule clear for guests.</p>
            </div>
        </header>

        @include('promotions.partials.form')
    </div>
@endsection
