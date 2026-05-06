@extends('iwrs.layouts.main')

@section('title', $title)

@section('main-section')
  @include('iwrs.partials.module-page-start', ['subnav' => $subnav])

  @include('iwrs.modules.partials.notification-outbox')

  @foreach ($sections as $section)
    @include('iwrs.partials.section-table', ['section' => $section])
  @endforeach
@endsection
