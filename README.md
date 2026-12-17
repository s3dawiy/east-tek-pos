# East-Tek / Gain.POS — Multi-Branch Laravel POS & Inventory System (Open-Source Sample)

![Laravel](https://img.shields.io/badge/Laravel_8-PHP_8-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![Vue.js](https://img.shields.io/badge/Vue_2-Chart.js-4FC08D?style=for-the-badge&logo=vuedotjs&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-Multi--Branch-4479A1?style=for-the-badge&logo=mysql&logoColor=white)

> Commercial multi-branch Point-of-Sale, inventory, barcode, and branch financial reporting platform (`52` Controllers, `42` Models, `35` Migrations) customized for Middle East RTL retail workflows.

## Architecture

```mermaid
flowchart LR
  POS["Vue 2 POS Terminal & RTL Invoice Print"] --> LAR["Laravel 8 Backend (52 Controllers · 42 Models)"]
  LAR --> RPT["DomPDF Invoices · Excel Exports · Barcode Engine"]
  LAR --> DB[("MySQL Multi-Branch Ledger (35 Migrations)")]
```

---
**Author:** [Ziad Sadawy](https://s3dawy.vercel.app) · [LinkedIn](https://linkedin.com/in/s3dawy)
