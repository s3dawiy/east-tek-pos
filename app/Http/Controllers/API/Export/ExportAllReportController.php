<?php


namespace App\Http\Controllers\API\Export;


use App\Exports\InventoryReportExport;
use App\Exports\ProductsExport;
use App\Exports\PurchaseReportExport;
use App\Exports\SalesReportExport;
use App\Http\Controllers\Controller;
use Mccarlosen\LaravelMpdf\Facades\LaravelMpdf;

class ExportAllReportController extends Controller
{
    public function exportAllSales()
    {
        return (new SalesReportExport)->download('sales_report.xlsx');
    }

    public function exportAllPurchase()
    {
        return (new PurchaseReportExport)->download('purchase_report.xlsx');
    }

    public function exportAllInventory()
    {
        return (new InventoryReportExport)->download('inventory_report.xlsx');
    }

    public function generateGenericPdf(\Illuminate\Http\Request $request)
    {
        try {
            $title = $request->input('title', 'Report');
            $headers = $request->input('headers', []);
            $rows = $request->input('rows', []);
            
            $appName = \Illuminate\Support\Facades\Config::get('app_name', 'East-Tek');
            $invoiceLogo = \Illuminate\Support\Facades\Config::get('invoiceLogo', 'logo_technologya.png');
            
            $defaultConfig = (new \Mpdf\Config\ConfigVariables())->getDefaults();
            $fontDirs = $defaultConfig['fontDir'];

            $defaultFontConfig = (new \Mpdf\Config\FontVariables())->getDefaults();
            $fontData = $defaultFontConfig['fontdata'];

            $config = [
                'autoScriptToLang' => true,
                'autoLangToFont'   => true,
                'mode'             => 'utf-8',
                'fontDir'          => array_merge($fontDirs, [
                    public_path('fonts'),
                ]),
                'fontdata'         => $fontData + [
                    'sstarabic' => [
                        'R' => 'SST_Arabic-Medium.ttf',
                        'useOTL' => 0xFF,
                        'useKashida' => 75,
                    ]
                ],
                'default_font'     => 'sstarabic'
            ];
            
            // Bypass laravel-mpdf completely and use raw Mpdf to avoid config issues
            $mpdf = new \Mpdf\Mpdf($config);
            $html = view('reports.genericReportTemplate', compact('title', 'headers', 'rows', 'appName', 'invoiceLogo'))->render();
            $mpdf->WriteHTML($html);
            
            return response($mpdf->Output('', 'S'), 200)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'attachment; filename="report.pdf"');
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'PDF Generation Failed',
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ], 500);
        }
    }
}