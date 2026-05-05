@extends('iwrs.layouts.main')

@section('title', $title)

@section('main-section')
  @include('iwrs.partials.module-page-start', ['sourceNote' => 'Source: IWRS stores outbox queue items and retry state for operational notifications.', 'subnav' => $subnav])

  @include('iwrs.modules.partials.notification-outbox')

  @foreach ($sections as $section)
    @include('iwrs.partials.section-table', ['section' => $section])
  @endforeach
@endsection
