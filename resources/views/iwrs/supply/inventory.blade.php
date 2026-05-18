@extends('iwrs.layouts.main')

@section('title', $title)

@section('main-section')
  @include('iwrs.partials.module-page-start')

  @include('iwrs.modules.partials.supply-inventory-action-form')
  @include('iwrs.modules.partials.supply-inventory-table')
@endsection
