@extends('layouts.app')

@section('title', $task->title)

@section('content')
    <div class="narrow">
        <a class="back mb-3" href="{{ $returnUrl }}"><x-icon name="arrow-left" />Kembali</a>
        <div class="panel">
            @include('tasks._detail', ['fullPage' => true])
        </div>
    </div>
@endsection
