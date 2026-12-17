<template></template>

<script>
    import XLSX from 'xlsx';
    let publicPath = window.appConfig.publicPath;

    export default {

        props: [
            'exportExcelShow',
            'exportExcelData',
            'columnHeader',
            'excelFileName',
            'isImport',
            'exportPdfShow',
            'pdfReportTitle',
            'companyInfo',
        ],

        data: () => ({
            data: [],
            headers: [],
        }),

        watch: {
            exportExcelShow: function (newVal) {
                if (newVal) {
                    this.dataExport();
                }
            },
            exportPdfShow: function (newVal) {
                if (newVal) {
                    this.dataPdfExport();
                }
            },
        },

        methods: {

            /* ═══════════════════════════════════════════
             *  EXCEL EXPORT (unchanged original logic)
             * ═══════════════════════════════════════════ */
            dataExport() {
                this.data = [];
                if (this.isImport) {
                    this.headers = this.columnHeader;
                    this.data = this.exportExcelData;
                } else {
                    let header;
                    header = this.columnHeader.filter(function (element) {
                        return element['key'] !== 'action';
                    });

                    this.exportExcelData.forEach((dataValue) => {
                        let object = [];
                        header.forEach((value) => {
                            let title = this.trans(value.title);
                            if (this.headers.indexOf(title) === -1) {
                                this.headers.push(title);
                            }
                            object[title] = dataValue[value.key];
                        });
                        this.data.push(Object.assign({}, object));
                    });
                }

                let name = this.excelFileName + '.xlsx';
                let posWS = XLSX.utils.json_to_sheet(this.data);

                let columnWidth = [];
                this.headers.forEach((value) => {
                    const max = this.data.reduce((prev, current) => {
                        if (prev[value] === undefined || prev[value] === null) prev[value] = '';
                        if (current[value] === undefined || current[value] === null) current[value] = '';
                        return prev[value].length > current[value].length ? prev : current;
                    });
                    if (max[value] === undefined || max[value] === null) max[value] = '';
                    let maxLength = ((max[value].toString()).length > value.length)
                        ? (max[value].toString()).length : value.length;
                    columnWidth.push(Object.assign({ wch: maxLength + 2 }));
                });

                posWS['!cols'] = columnWidth;
                let wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, posWS, 'POS');
                XLSX.writeFile(wb, name);
                this.$emit('resetExport', false);
            },

            /* ═══════════════════════════════════════════
             *  PDF EXPORT  – professional, with logo header & footer
             * ═══════════════════════════════════════════ */
            async dataPdfExport() {
                // ── Collect headers (skip "action" column) ──
                const columns = (this.columnHeader || []).filter(c => c.key !== 'action');
                const headRow  = columns.map(c => this.trans(c.title));
                const bodyRows = (this.exportExcelData || []).map(row =>
                    columns.map(c => {
                        const v = row[c.key];
                        return (v === null || v === undefined) ? '' : String(v);
                    })
                );

                const reportTitle = this.pdfReportTitle || this.excelFileName || 'Report';

                try {
                    const response = await axios.post(publicPath + '/export-generic-pdf', {
                        title: reportTitle,
                        headers: headRow,
                        rows: bodyRows
                    }, {
                        responseType: 'blob'
                    });
                    
                    const url = window.URL.createObjectURL(new Blob([response.data]));
                    const link = document.createElement('a');
                    link.href = url;
                    const safeTitle = reportTitle.replace(/[^a-z0-9_\-]/gi, '_');
                    const printDate = new Date().toLocaleDateString('ar-EG', {
                        year: 'numeric', month: '2-digit', day: '2-digit',
                    }).replace(/\//g, '-');
                    link.setAttribute('download', safeTitle + '_' + printDate + '.pdf');
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    
                } catch(e) {
                    console.error('Failed to generate PDF', e);
                }

                this.$emit('resetPdfExport', false);
            },
        },
    };
</script>

