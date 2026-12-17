/**
 * ReportPdfMixin.js
 * Shared mixin for PDF export functionality across all report components.
 * Adds exportToPdf prop + exportPdfStatus / resetPdfValue methods.
 */
export default {
    data() {
        return {
            exportToPdf: false,
            pdfButtonLoader: false,
            pdfIsDisabled: false,
            pdfReportTitle: '',
        };
    },
    methods: {
        exportPdfStatus() {
            this.exportToPdf = true;
            this.pdfButtonLoader = true;
            this.pdfIsDisabled = true;
        },
        resetPdfValue(value) {
            this.exportToPdf = value;
            this.pdfButtonLoader = false;
            this.pdfIsDisabled = false;
        },
    },
};
