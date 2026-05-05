@extends('iwrs.layouts.main')

@section('title', $title)

@section('main-section')
  @include('iwrs.partials.module-page-start', ['sourceNote' => 'Source: EDC provides study/site identifiers. IWRS stores shipments, resupply requests, and stock monitoring in the IWRS database.'])

  @include('iwrs.modules.partials.shipments-overview')
@endsection
