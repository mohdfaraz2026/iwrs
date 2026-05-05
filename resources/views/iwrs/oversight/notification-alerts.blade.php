@extends('iwrs.layouts.main')

@section('title', $title)

@section('main-section')
  @include('iwrs.partials.module-page-start', ['sourceNote' => 'Source: Alerts are derived from low stock, reconciliation exceptions, and threshold resupply monitoring.', 'subnav' => $subnav])

  @include('iwrs.modules.partials.notification-alerts')
@endsection
