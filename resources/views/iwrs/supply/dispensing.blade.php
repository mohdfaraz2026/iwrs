@extends('iwrs.layouts.main')

@section('title', $title)

@section('main-section')
  @include('iwrs.partials.module-page-start', ['sourceNote' => 'Source: EDC provides study/site/subject IDs and visits. IWRS stores kit assignments and dispensation execution in the IWRS database.'])

  @include('iwrs.modules.partials.supply-dispensing-forms')

  @foreach ($sections as $section)
    @include('iwrs.partials.section-table', ['section' => $section])
  @endforeach
@endsection
