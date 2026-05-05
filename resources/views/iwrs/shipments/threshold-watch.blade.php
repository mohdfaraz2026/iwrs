@extends('iwrs.layouts.main')

@section('title', $title)

@section('main-section')
  @include('iwrs.partials.module-page-start', ['sourceNote' => 'Source: IWRS derives low-stock alerts from current kit inventory at each study site.'])

  @include('iwrs.modules.partials.shipment-threshold-watch')

  @foreach ($sections as $section)
    @include('iwrs.partials.section-table', ['section' => $section])
  @endforeach
@endsection
