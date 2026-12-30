<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Supplier Financial Statement</title>
    <style>
        body { font-family: sans-serif; }
        .tw-text-2xl { font-size: 1.5rem; }
        .tw-font-bold { font-weight: 700; }
        .tw-text-sm { font-size: 0.875rem; }
        .tw-text-gray-600 { color: #4b5563; }
    </style>
</head>
<body>
    @include('supplier_financial.partials.statement_content')
</body>
</html>
