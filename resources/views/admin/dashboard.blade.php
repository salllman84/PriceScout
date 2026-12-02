@extends('layouts.admin')

@section('title', 'Overview')
@section('heading', 'Operations Overview')

@section('content')
<div class="space-y-6">
    @foreach ($widgets as $widget)
        @include($widget->view(), ['widget' => $widget, 'data' => $widget->resolveData()])
    @endforeach
</div>
@endsection
