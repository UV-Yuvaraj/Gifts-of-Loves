@extends('layouts.shop')

@section('title', 'Your cart')

@section('content')
    <div class="shell pt-8 sm:pt-12">
        <livewire:cart-page />
    </div>
@endsection
