@extends('iwrs.layouts.main')

@section('title', $title)

@section('main-section')
  @include('iwrs.partials.module-page-start', ['sourceNote' => 'Source: IWRS compares kits, inventory, assignments, shipments, and returns across IWRS tables for accountability review.'])

  @include('iwrs.modules.partials.supply-reconciliation')
@endsection
