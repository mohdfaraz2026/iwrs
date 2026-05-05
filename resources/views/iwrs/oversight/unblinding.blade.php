@extends('iwrs.layouts.main')

@section('title', $title)

@section('main-section')
  @include('iwrs.partials.module-page-start', ['sourceNote' => 'Source: IWRS stores emergency unblinding events, reasons, and role-based reveal history in the IWRS database.'])

  @include('iwrs.modules.partials.unblinding-form')

  @foreach ($sections as $section)
    @include('iwrs.partials.section-table', ['section' => $section])
  @endforeach
@endsection
