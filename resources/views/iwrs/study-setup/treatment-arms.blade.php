@extends('iwrs.layouts.main')

@section('title', $title)

@section('main-section')
  @include('iwrs.partials.module-page-start', ['sourceNote' => 'Source: EDC provides study/site/subject IDs. IWRS stores arm definitions and activation state in the IWRS database.'])

  @include('iwrs.modules.partials.treatment-arm-form')

  @foreach ($sections as $section)
    @include('iwrs.partials.section-table', ['section' => $section])
  @endforeach
@endsection
