<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $title ?? 'Report' }}</title>
    <style>
        body {
            font-family: 'SST Arabic', sans-serif, arial;
            margin: 0;
            padding: 0;
            color: #333;
            font-size: 14px;
            direction: rtl;
        }
        @page {
            header: page-header;
            footer: page-footer;
            margin-top: 110px;
            margin-bottom: 80px;
            margin-left: 15px;
            margin-right: 15px;
        }
        .report-title {
            text-align: center;
            font-size: 22px;
            margin-bottom: 20px;
            font-weight: bold;
            color: #1e3c72;
            text-decoration: underline;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        th {
            background-color: #1e3c72;
            color: #fff;
            text-align: center;
            padding: 10px;
            font-size: 14px;
            border: 1px solid #1e3c72;
        }
        td {
            text-align: center;
            padding: 8px;
            border: 1px solid #ddd;
            font-size: 13px;
        }
        tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        .footer {
            width: 100%;
            text-align: center;
            font-size: 12px;
            color: #555;
            border-top: 2px solid #1e3c72;
            padding-top: 10px;
        }
    </style>
</head>
<body>

    <htmlpageheader name="page-header">
        <div style="text-align: center; width: 100%; padding-top: 10px;">
            @if(isset($invoiceLogo) && $invoiceLogo && file_exists(public_path('uploads/logo/'.$invoiceLogo)))
                <img src="{{ public_path('uploads/logo/'.$invoiceLogo) }}" style="max-height: 80px; width: auto;" alt="Logo">
            @endif
        </div>
    </htmlpageheader>

    <htmlpagefooter name="page-footer">
        <div class="footer">
            <p style="margin: 3px 0;">Email: info@east-tek.com | Web: east-tek.com | Tel: 0774 000 0544 / 0784 000 0544</p>
            <p style="margin: 3px 0;">Main Office: Baghdad - Karada | Main Showroom: Baghdad - Mansour</p>
            <p style="margin: 3px 0;">{{ date('Y-m-d H:i') }} | صفحة {PAGENO} من {nbpg}</p>
        </div>
    </htmlpagefooter>

    <div class="report-title">
        {{ $title ?? 'Report' }}
    </div>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    @foreach($headers as $header)
                        <th>{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        @foreach($row as $cell)
                            <td>{{ $cell }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($headers) }}">{{ trans('lang.no_data_found') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

</body>
</html>
