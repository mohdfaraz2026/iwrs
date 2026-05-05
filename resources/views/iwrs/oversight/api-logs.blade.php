@extends('iwrs.layouts.main')

@section('title', $title)

@section('main-section')
  @include('iwrs.partials.module-page-start', ['sourceNote' => 'Source: IWRS stores inbound EDC API request and response logs with idempotency tracking.'])

  @foreach ($sections as $section)
    @include('iwrs.partials.section-table', ['section' => $section])
  @endforeach
@endsection
