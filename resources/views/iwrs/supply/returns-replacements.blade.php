@extends('iwrs.layouts.main')

@section('title', $title)

@section('main-section')
  @include('iwrs.partials.module-page-start', ['sourceNote' => 'Source: EDC provides subject context. IWRS stores returns, replacement requests, and supply accountability actions in the IWRS database.'])

  @include('iwrs.modules.partials.supply-returns-replacements-forms')

  @foreach ($sections as $section)
    @include('iwrs.partials.section-table', ['section' => $section])
  @endforeach
@endsection
