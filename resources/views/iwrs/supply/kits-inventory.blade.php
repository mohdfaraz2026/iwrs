@extends('iwrs.layouts.main')

@section('title', $title)

@section('main-section')
  @include('iwrs.partials.module-page-start', ['sourceNote' => 'Source: EDC provides study/site/subject IDs. IWRS stores kits and inventory state changes in the IWRS database.'])

  @include('iwrs.modules.partials.supply-kits-inventory-forms')

  @foreach ($sections as $section)
    @include('iwrs.partials.section-table', ['section' => $section])
  @endforeach
@endsection
