<html>
<head>
    <link type="text/css" media="all" rel="stylesheet" href="{{ asset('css/app.css') }}"/>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Invoice</title>
    <style>
        @font-face {
            font-family: 'SST Arabic';
            src: url('{{ public_path("fonts/SST_Arabic-Medium.ttf") }}') format('truetype');
            font-weight: normal;
            font-style: normal;
        }
        body, table, td, th, div, p, span, strong, a {
            font-family: 'SST Arabic', sans-serif !important;
        }
    </style>
</head>
<body>
<div class="p-3">
    {!! $templateData !!}
</div>
</body>
</html>