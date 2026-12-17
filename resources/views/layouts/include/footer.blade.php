@inject('settingApp', 'App\Http\Controllers\API\SettingController')
<!-- Scripts -->
<?php
/** @var \App\Http\Controllers\API\SettingController $settingApp */
$publicPath = $settingApp->getAppPublicPath();
$appDetails = config('gain');
$scriptSources=[
    [
        'comment' =>'<!--Import app.js-->',
        'src' => asset($publicPath.'/js/app.js'),
    ],
    [
        'comment' =>'<!--Import ActionButton.js-->',
        'src' => asset($publicPath.'/js/ActionButton.js'),
    ],
    [
        'comment' =>'<!--Import accounting.js-->',
        'src' => asset($publicPath.'/js/accounting.js'),
    ],
    [
        'comment' =>'<!--Import summernote-lite.js-->',
        'src' => asset($publicPath.'/summernote-0.8.18/summernote-bs4.js'),
    ],


    [
        'comment' =>'<!-- Import Excel js too import excel file -->',
        'src' => asset($publicPath.'/js/xlsx.js'),
    ],
    [
        'comment' =>'<!-- Import Excel js to import excel file -->',
        'src' => asset($publicPath.'/js/jszip.js'),
    ],
    [
        'comment' =>'<!-- Import Excel js too import excel file -->',
        'src' => asset($publicPath.'/js/xlsx.full.min.js'),
    ],
    [
        'comment' =>'<!-- Import print functionality -->',
        'src' => asset($publicPath.'/js/print.min.js'),
    ],

];
foreach ($scriptSources as $scriptSource)
{
    if ($scriptSource['comment'])
    {
        echo $scriptSource['comment']."\n";
    }

    echo "<script src='" .$scriptSource['src']. "?app_version=2.0" . "'></script> \n";

}
?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
<script src="https://checkout.stripe.com/checkout.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    let accordion = document.querySelector(".accordion");
    if (accordion) {
        let cashRegisterDiv = accordion.querySelector(".pl-2");
        if (cashRegisterDiv && cashRegisterDiv.textContent.trim() === "Main Cash Register") {
            cashRegisterDiv.textContent = "{{ trans('lang.Main_Cash_Register') }}";
        }
    }
});

</script>





</body>
</html>