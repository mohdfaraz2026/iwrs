@extends('iwrs.layouts.main')

@section('title', $title)

@section('main-section')
  @include('iwrs.partials.module-page-start', ['sourceNote' => 'Source: IWRS stores shipment draft, dispatch, receive, and acknowledgment workflow in the IWRS database.'])

  @include('iwrs.modules.partials.shipment-lifecycle-forms')
@endsection
