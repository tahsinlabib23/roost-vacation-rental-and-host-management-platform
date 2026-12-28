@extends('layouts.app')

@section('title', 'Edit '.$promotion->name)

@section('content')
    <div class="dashboard-content promotion-editor-page">
        <nav class="promotion-breadcrumbs" aria-label="Breadcrumb">
            <a href="{{ route('promotions.index') }}">Discounts</a><span aria-hidden="true">/</span><a href="{{ route('promotions.show', $promotion) }}">{{ $promotion->code ?: $promotion->name }}</a><span aria-hidden="true">/</span><span>Edit</span>
        </nav>
        <x-promotions.header title="Edit promotion" eyebrow="Pricing tools" intro="Update the offer while keeping every rule clear for guests."><a class="f15-back" href="{{ route('promotions.show', $promotion) }}">← Promotion details</a></x-promotions.header>

        @include('promotions.partials.form')
    </div>
@endsection
