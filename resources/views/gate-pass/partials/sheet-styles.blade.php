@php
    $gpStandalone = $standalone ?? false;
    $gpIsPdf = $isPdf ?? false;
@endphp
@if($gpStandalone)
        @page {
            size: A4 portrait;
            margin: 6mm 9mm 6mm 9mm;
        }
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        body {
            font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
            font-size: 8.4pt;
            color: #111827;
            background: {{ $gpIsPdf ? '#ffffff' : '#f1f5f9' }};
            margin: 0;
            padding: 0;
            line-height: 1.2;
        }
        .toolbar {
            background: #1e293b;
            color: #ffffff;
            padding: 10px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .toolbar-btn {
            display: inline-block;
            padding: 7px 14px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: bold;
            text-decoration: none;
            cursor: pointer;
            border: none;
        }
@endif
        .gp-sheet {
            font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
            font-size: 8.4pt;
            color: #111827;
            line-height: 1.2;
            width: 100%;
            margin: 0;
            padding: 0;
            background: #ffffff;
        }
@if($gpStandalone)
        .gp-sheet {
            {{ $gpIsPdf ? 'padding-bottom: 92mm;' : '' }}
        }
        .gp-bottom-block {
            @if($gpIsPdf)
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
            @else
                position: absolute;
                bottom: 6mm;
                left: 9mm;
                right: 9mm;
            @endif
        }
        @if(! $gpIsPdf)
        @media screen {
            .gp-sheet {
                position: relative;
                width: 210mm;
                min-height: 297mm;
                margin: 16px auto;
                padding: 6mm 9mm 96mm 9mm;
                box-shadow: 0 4px 20px rgba(0,0,0,0.12);
            }
        }
        @endif
        @media print {
            body {
                background: #ffffff !important;
            }
            .no-print {
                display: none !important;
            }
            .gp-sheet {
                width: 100% !important;
                min-height: 0 !important;
                margin: 0 !important;
                padding: 0 0 92mm 0 !important;
                box-shadow: none !important;
            }
            .gp-bottom-block {
                position: fixed !important;
                bottom: 0 !important;
                left: 0 !important;
                right: 0 !important;
            }
        }
@else
        /* Embedded inside multi-page shipments/pdf.blade.php (page margin 5mm 7mm -> +1mm 2mm = 6mm 9mm) */
        .gp-embedded-frame {
            padding: 1mm 2mm;
            background: #ffffff;
        }
        .gp-embedded-frame .gp-sheet {
            position: relative;
            {{ $gpIsPdf ? 'height: 280mm;' : 'min-height: 280mm; padding-bottom: 94mm;' }}
        }
        .gp-embedded-frame .gp-bottom-block {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
        }
        @if(! $gpIsPdf)
        @media screen {
            .sheet.gp-embedded-sheet {
                padding: 5mm 7mm;
            }
        }
        @endif
        @media print {
            .gp-embedded-frame {
                padding: 1mm 2mm !important;
            }
            .gp-embedded-frame .gp-sheet {
                position: relative !important;
                height: 283mm !important;
                min-height: 283mm !important;
                padding-bottom: 92mm !important;
            }
            .gp-embedded-frame .gp-bottom-block {
                position: absolute !important;
                bottom: 0 !important;
                left: 0 !important;
                right: 0 !important;
            }
        }
@endif
        .gp-top-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .gp-top-table td {
            vertical-align: top;
        }
        .gp-doc-heading {
            font-size: 14.5pt;
            font-weight: bold;
            letter-spacing: 0.4px;
            text-align: center;
            color: #111827;
        }
        .gp-serial-row {
            text-align: center;
            margin-top: 4px;
        }
        .gp-serial-prefix {
            font-size: 14.5pt;
            font-weight: bold;
            color: #15803d;
            margin-right: 16px;
        }
        .gp-serial-num {
            font-size: 13.5pt;
            font-weight: bold;
            letter-spacing: 1px;
            color: #111827;
        }
        .gp-info-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .gp-info-grid td {
            vertical-align: top;
        }
        .gp-info-label {
            width: 102px;
            white-space: nowrap;
            font-size: 8.5pt;
            vertical-align: top;
        }
        .gp-field-line {
            border-bottom: 1px dashed #4b5563;
            padding: 1.5px 4px 2px 0;
            min-height: 16px;
            font-size: 8.5pt;
            font-weight: bold;
            word-wrap: break-word;
            line-height: 1.25;
        }
        .gp-factory-box {
            font-size: 7.4pt;
            line-height: 1.26;
        }
        .gp-checklist-table {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0 8px 0;
        }
        .gp-checklist-table td {
            padding: 2.5px 3px;
            font-size: 8.4pt;
            vertical-align: middle;
        }
        .gp-cb-box {
            display: inline-block;
            width: 14px;
            height: 14px;
            border: 1.2px solid #111827;
            text-align: center;
            line-height: 12px;
            font-size: 9.5pt;
            font-weight: bold;
            margin-right: 5px;
            vertical-align: middle;
        }
        .gp-items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 3px;
        }
        .gp-items-table th, .gp-items-table td {
            border: 1px solid #111827;
            padding: 1.5px 5px;
            font-size: 8pt;
            word-wrap: break-word;
            line-height: 1.14;
        }
        .gp-items-table th {
            background-color: #f8fafc;
            font-weight: bold;
            text-align: center;
            font-size: 8.2pt;
            padding: 2.5px 5px;
        }
        .gp-items-table td {
            height: 22px;
            vertical-align: middle;
        }
        .gp-purpose-wrap {
            margin: 0 0 4px 0;
            font-size: 8.2pt;
        }
        .gp-sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
            table-layout: fixed;
        }
        .gp-sig-table td {
            border: 1px solid #111827;
            width: 33.33%;
            height: 23.5mm;
            vertical-align: top;
            padding: 2.5px 5px;
            font-size: 7.4pt;
            position: relative;
            overflow: hidden;
        }
        .gp-sig-header {
            width: 100%;
            border-collapse: collapse;
        }
        .gp-sig-header td {
            border: none !important;
            height: auto !important;
            padding: 0 !important;
            font-size: 7.2pt;
            white-space: nowrap;
        }
        .gp-sig-name-footer {
            margin-top: 32px;
            font-size: 7pt;
        }
        .gp-stamp-wrap {
            margin-top: 2px;
            text-align: left;
        }
        .gp-stamp-img {
            max-width: 100%;
            height: 54px;
            width: auto;
            display: block;
        }
        .gp-footer-note-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 6.6pt;
            line-height: 1.15;
        }
        .gp-footer-note-table td {
            vertical-align: top;
        }
        .gp-form-code {
            font-size: 7pt;
            font-weight: bold;
            margin-top: 2px;
        }
        .gp-head-office {
            font-size: 6pt;
            color: #374151;
            margin-top: 1px;
            line-height: 1.14;
        }
