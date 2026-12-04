<style>
    @page {
        margin: 22mm 14mm 18mm 14mm;
    }

    * {
        box-sizing: border-box;
    }

    body {
        margin: 0;
        font-family: 'DejaVu Sans', sans-serif;
        font-size: 8.5pt;
        line-height: 1.35;
        color: #111827;
        background: #ffffff;
    }

    table.layout {
        width: 100%;
        border-collapse: collapse;
    }

    table.layout td {
        padding: 0;
        vertical-align: middle;
    }

    .running-header {
        position: fixed;
        top: -15mm;
        left: 0;
        right: 0;
        height: 9mm;
        border-bottom: 0.6pt solid #cbd5cf;
        font-size: 7.5pt;
        color: #4b5563;
    }

    .running-org {
        font-weight: bold;
        color: #0b5d33;
        text-transform: uppercase;
        letter-spacing: 0.6pt;
    }

    .running-title {
        text-align: right;
    }

    .running-footer {
        position: fixed;
        bottom: -12mm;
        left: 0;
        right: 0;
        height: 8mm;
        border-top: 0.6pt solid #cbd5cf;
        padding-top: 2mm;
        font-size: 7.5pt;
        color: #4b5563;
    }

    .page-number-space {
        width: 26mm;
    }

    .footer-band {
        font-weight: bold;
        color: #8a5a0b;
    }

    .accent-rule {
        height: 1.6mm;
        margin-bottom: 4mm;
        border-bottom: 1.2mm solid #0b5d33;
    }

    .masthead {
        margin-bottom: 4mm;
    }

    .masthead-logo {
        width: 18mm;
        padding-right: 4mm !important;
    }

    .masthead-logo img {
        width: 16mm;
        height: 16mm;
    }

    .masthead-org {
        font-size: 8pt;
        font-weight: bold;
        color: #0b5d33;
        text-transform: uppercase;
        letter-spacing: 0.8pt;
    }

    h1 {
        margin: 1mm 0 0 0;
        font-size: 17pt;
        line-height: 1.15;
        color: #111827;
    }

    .masthead-subject {
        margin-top: 1mm;
        font-size: 9.5pt;
        color: #374151;
    }

    .masthead-stamp {
        width: 46mm;
        text-align: right;
    }

    .stamp {
        display: inline-block;
        padding: 1.2mm 2.4mm;
        border-radius: 4px;
        font-size: 7pt;
        font-weight: bold;
        letter-spacing: 0.6pt;
        text-transform: uppercase;
    }

    .stamp-official {
        color: #0b5d33;
        background: #e6f4ec;
        border: 0.8pt solid #0b5d33;
    }

    .stamp-projected {
        color: #6b4500;
        background: #fbeed0;
        border: 0.8pt solid #d99625;
    }

    .band {
        margin-bottom: 2.5mm;
        padding: 2mm 3mm;
        border-left: 1.4mm solid #d99625;
        font-size: 9pt;
        font-weight: bold;
        letter-spacing: 0.8pt;
    }

    .band-projected {
        color: #6b4500;
        background: #fbeed0;
    }

    .band-rehearsal {
        color: #5c3b05;
        background: #fff4db;
    }

    .band-note {
        display: block;
        margin-top: 0.5mm;
        font-size: 7.5pt;
        font-weight: normal;
        letter-spacing: 0;
    }

    table.meta {
        width: 100%;
        margin-bottom: 5mm;
        border-collapse: collapse;
        background: #f4f7f5;
        border: 0.6pt solid #cbd5cf;
    }

    table.meta th,
    table.meta td {
        padding: 1.4mm 2.4mm;
        text-align: left;
        vertical-align: top;
        word-wrap: break-word;
    }

    table.meta th {
        width: 22mm;
        font-size: 7pt;
        font-weight: bold;
        color: #4b5563;
        text-transform: uppercase;
        letter-spacing: 0.5pt;
    }

    table.report {
        width: 100%;
        table-layout: fixed;
        border-collapse: collapse;
    }

    table.report thead {
        display: table-header-group;
    }

    table.report tr {
        page-break-inside: avoid;
    }

    table.report th {
        padding: 2mm 1.8mm;
        font-size: 7pt;
        font-weight: bold;
        color: #ffffff;
        background: #0b5d33;
        text-transform: uppercase;
        letter-spacing: 0.4pt;
        border-right: 0.6pt solid #08472a;
        word-wrap: break-word;
    }

    table.report td {
        padding: 1.6mm 1.8mm;
        vertical-align: top;
        border-bottom: 0.6pt solid #cbd5cf;
        white-space: pre-line;
        word-wrap: break-word;
    }

    table.report tbody tr:nth-child(even) td {
        background: #f4f7f5;
    }

    .align-text {
        text-align: left;
    }

    .align-number {
        text-align: right;
    }

    .align-rank {
        text-align: center;
        font-weight: bold;
    }

    td.empty {
        padding: 6mm 2mm;
        text-align: center;
        color: #4b5563;
        font-style: italic;
    }

    .notes {
        margin-top: 5mm;
        padding: 2.5mm 3mm;
        border: 0.6pt solid #cbd5cf;
        border-left: 1.4mm solid #0b5d33;
        page-break-inside: avoid;
    }

    .notes h2 {
        margin: 0 0 1.5mm 0;
        font-size: 8pt;
        color: #0b5d33;
        text-transform: uppercase;
        letter-spacing: 0.6pt;
    }

    .notes ul {
        margin: 0;
        padding-left: 4mm;
    }

    .section-heading {
        margin: 5mm 0 1.5mm 0;
        font-size: 11pt;
        color: #0b5d33;
        page-break-after: avoid;
    }

    .notes li {
        margin-bottom: 0.8mm;
        word-wrap: break-word;
    }

    table.signatures {
        width: 100%;
        margin-top: 14mm;
        page-break-inside: avoid;
    }

    td.signature {
        width: 50%;
        padding: 0 8mm 10mm 0;
        vertical-align: bottom;
    }

    .signature-line {
        height: 12mm;
        border-bottom: 0.8pt solid #111827;
    }

    .signature-name {
        margin-top: 1.5mm;
        font-size: 9pt;
        font-weight: bold;
        color: #111827;
    }

    .signature-affiliation {
        font-size: 8pt;
        color: #4b5563;
    }

    .end-note {
        margin-top: 3mm;
        font-size: 7pt;
        color: #4b5563;
        text-align: right;
    }
</style>
