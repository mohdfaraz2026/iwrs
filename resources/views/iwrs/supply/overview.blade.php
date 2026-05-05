@extends('iwrs.layouts.main')

@section('title', $title)

@section('main-section')
  @include('iwrs.partials.module-page-start', ['sourceNote' => 'Source: EDC provides study/site/subject IDs. IWRS stores kits, assignments, returns, replacements, and inventory actions in the IWRS database.'])

  @include('iwrs.modules.partials.supply-overview')
@endsection
