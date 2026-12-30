@extends('layouts.app')
@section('title', 'Supplier Financial Statement')

@section('content')
    @include('supplier_financial.partials.statement_content')
@endsection

@section('javascript')
    <script>
        window.addEventListener('DOMContentLoaded', function () {
            window.print();
        });
    </script>
@endsection
