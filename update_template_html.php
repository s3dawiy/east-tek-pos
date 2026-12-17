<?php
$html = file_get_contents('large_invoice_template.html');

// 1. Insert CSS rules before the closing </style> tag.
$css_to_add = "\n    .barcode-container { text-align: center; margin-top: 15px; }\n    .barcode-container:empty { display: none; margin: 0; }\n";
$html = str_replace('</style>', $css_to_add . '</style>', $html);

// 2. Insert the barcode container right after the credit-box div.
$target_div = '<!-- Show Installment detail if installment_count exists --> <div class="credit-box" style="margin-top: 10px;"> <div><strong>طريقة الدفع:</strong> أجل / أقساط</div> <div style="margin-top: 5px;"><strong>عدد الأقساط:</strong> {installment_count}</div> <div style="margin-top: 3px;"><strong>مدة السداد:</strong> {repayment_duration}</div> </div>';
$replacement = $target_div . "\n <div class=\"barcode-container\">{barcode}</div>";

if (strpos($html, $target_div) !== false) {
    $html = str_replace($target_div, $replacement, $html);
    echo "Successfully added barcode container to HTML!\n";
} else {
    // Try a more relaxed search
    echo "Warning: target credit-box div not found exactly. Searching dynamically...\n";
    $html = preg_replace('/(<div class="credit-box".*?<\/div>)/s', "$1\n <div class=\"barcode-container\">{barcode}</div>", $html, 1, $count);
    if ($count > 0) {
        echo "Successfully added barcode container using regex!\n";
    } else {
        echo "ERROR: could not add barcode container!\n";
    }
}

file_put_contents('large_invoice_template_modified.html', $html);
