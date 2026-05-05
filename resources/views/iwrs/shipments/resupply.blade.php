@extends('iwrs.layouts.main')

@section('title', $title)

@section('main-section')
  @include('iwrs.partials.module-page-start', ['sourceNote' => 'Source: IWRS stores manual and threshold resupply requests, approvals, and fulfillment in the IWRS database.'])

  @include('iwrs.modules.partials.shipment-resupply-forms')
@endsection
