@extends('admin.layouts.app')

@section('content')
    @include('admin.appointments._pos_form', ['appointment' => null])
@endsection
