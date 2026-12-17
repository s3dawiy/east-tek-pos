/**
 * apply-pdf-to-reports.js
 * Node script that applies the PDF export pattern to all remaining report .vue files.
 * Run: node apply-pdf-to-reports.js
 */

const fs   = require('fs');
const path = require('path');

const reportsDir = path.join(__dirname, 'resources/assets/js/components/reports');

// List of files to patch (relative to reportsDir or subdirs)
const targets = [
    'paymentSummary.vue',
    'inventoryReports.vue',
    'salesSummaryReports.vue',
    'customersSummaryReports.vue',
    'suppliersSummaryReports.vue',
    'agentsSummaryReports.vue',
    'salesAndPurchaseReports.vue',
    'taxReport.vue',
    'cashRegisterLogReports.vue',
    'adjustStockReport.vue',
    'shipmentReport.vue',
    'salesDetails.vue',
    'profitLossReport.vue',
    'receivingReports/receviengsReports.vue',
    'receivingReports/receivingSummaryReports.vue',
    'AgentDetails.vue',
];

// The PDF button HTML to insert after/before the common-submit-button
const PDF_BTN = `
                               <button class="btn btn-danger" :disabled="pdfIsDisabled" @click.prevent="exportPdfStatus">
                                   <span v-if="!pdfButtonLoader"><i class="fa fa-file-pdf-o"></i> PDF</span>
                                   <span v-else><i class="fa fa-spinner fa-spin"></i></span>
                               </button>`;

// loadCompanyInfo method body
const LOAD_COMPANY_METHOD = `
            loadCompanyInfo() {
                let instance = this;
                instance.axiosGet('/settings', function (response) {
                    if (response.data && response.data.data) {
                        const s = response.data.data;
                        instance.companyInfo = {
                            name:    s.company_name || s.name    || 'East-Tek',
                            address: s.company_address || s.address || '',
                            phone:   s.company_phone   || s.phone   || '',
                            logo:    s.logo_base64 || null,
                        };
                    }
                }, function () {});
            },`;

let patchedCount = 0;
let skippedCount = 0;

targets.forEach(relPath => {
    const filePath = path.join(reportsDir, relPath);
    if (!fs.existsSync(filePath)) {
        console.log(`⚠  SKIP (not found): ${relPath}`);
        skippedCount++;
        return;
    }

    let content = fs.readFileSync(filePath, 'utf8');

    // Skip if already patched
    if (content.includes('ReportPdfMixin') || content.includes('exportPdfStatus')) {
        console.log(`✓  Already patched: ${relPath}`);
        skippedCount++;
        return;
    }

    let modified = content;

    // 1. Add mixin import (after axiosGetPost import)
    modified = modified.replace(
        /import axiosGetPost from ['"]\.\.\/\.\.\/helper\/axiosGetPostCommon['"]\s*;?/,
        (match) => match + `\n    import ReportPdfMixin from '../ReportPdfMixin';`
    );
    // For receivingReports subdir, path differs
    modified = modified.replace(
        /import axiosGetPost from ['"]\.\.\/\.\.\/\.\.\/helper\/axiosGetPostCommon['"]\s*;?/,
        (match) => match + `\n    import ReportPdfMixin from '../../ReportPdfMixin';`
    );

    // 2. Add mixin to mixins array or add mixins if not present
    if (/mixins\s*:\s*\[/.test(modified)) {
        modified = modified.replace(/mixins\s*:\s*\[([^\]]*)\]/, (m, inner) => {
            if (!inner.includes('ReportPdfMixin')) {
                return `mixins: [${inner.trim() ? inner + ', ' : ''}ReportPdfMixin]`;
            }
            return m;
        });
    } else {
        // inject mixins after extends: axiosGetPost,
        modified = modified.replace(
            /(extends\s*:\s*axiosGetPost\s*,)/,
            '$1\n        mixins: [ReportPdfMixin],'
        );
    }

    // 3. Add companyInfo to data()
    modified = modified.replace(
        /(tableOptions\s*:\s*\{\}\s*,)/,
        '$1\n                companyInfo: {},'
    );

    // 4. Add loadCompanyInfo() call in created() - find the last method called there
    modified = modified.replace(
        /created\s*\(\s*\)\s*\{([^}]+)\}/,
        (match) => {
            if (!match.includes('loadCompanyInfo')) {
                return match.replace(/\}$/, `    this.loadCompanyInfo();\n        }`);
            }
            return match;
        }
    );

    // 5. Add loadCompanyInfo method (before first method in methods block)
    modified = modified.replace(
        /(methods\s*:\s*\{(\s*))/,
        (m, p1) => p1 + LOAD_COMPANY_METHOD + '\n'
    );

    // 6. Wrap common-submit-button in btn-group and add PDF button
    // Find the common-submit-button pattern and wrap it
    const submitBtnPattern = /(<common-submit-button[^>]*v-on:submit="exportStatus"[^>]*>(?:<\/common-submit-button>)?)/gs;
    modified = modified.replace(submitBtnPattern, (match) => {
        if (modified.includes('btn-group') && modified.indexOf('btn-group') < modified.indexOf(match)) {
            return match; // already in a group
        }
        // Change buttonText to Excel
        let btn = match.replace(/buttonText="export"/, 'buttonText="Excel"');
        return `<div class="btn-group" role="group">\n                               ${btn.trim()}${PDF_BTN}\n                           </div>`;
    });

    // 7. Add PDF props to datatable-component
    modified = modified.replace(
        /(:exportData="exportToVue")/,
        '$1\n                                 :exportPdfData="exportToPdf"\n                                 :pdfReportTitle="pdfReportTitle || \'Report\'"\n                                 :companyInfo="companyInfo"'
    );

    // 8. Add @resetPdfStatus handler to datatable-component
    modified = modified.replace(
        /(@resetStatus="resetExportValue")/,
        '$1\n                                 @resetPdfStatus="resetPdfValue"'
    );

    fs.writeFileSync(filePath, modified, 'utf8');
    console.log(`✅ Patched: ${relPath}`);
    patchedCount++;
});

console.log(`\nDone. Patched: ${patchedCount}, Skipped: ${skippedCount}`);
