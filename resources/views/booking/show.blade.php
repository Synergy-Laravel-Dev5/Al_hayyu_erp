<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking — {{ $booking->client->name ?? 'N/A' }} | Al-Hayyu Munazzam</title>
    <link
        href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Outfit:wght@300;400;500;600&display=swap"
        rel="stylesheet">
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/MaterialDesign-Webfont/7.2.96/css/materialdesignicons.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        :root {
            --accent: #005293;
            --accent-lt: #5E9E47;
            --accent-dk: #00264D;
            --accent-subtle: #eff6ff;
            --hero-bg: linear-gradient(135deg, #00264D 0%, #005293 62%, #5E9E47 100%);

            --gold: #005293;
            --gold-lt: #3b82f6;
            --gold-dk: #00264D;
            --green: #16a34a;
            --red: #dc2626;
            --text: #0f172a;
            --muted: #64748b;
            --border: #e2e8f0;
            --bg: #f1f5f9;
            --card: #ffffff;
            --head-bg: #f8fafc;
            --strip: #f8fafc;
        }

        .doc-previews {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 5px;
        }

        .doc-thumb-container {
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            border: 1px solid var(--border);
            border-radius: 6px;
            padding: 4px;
            background: var(--card);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            transition: transform 0.2s;
            width: 75px;
            text-align: center;
            cursor: pointer;
        }

        .doc-thumb-container:hover {
            transform: scale(1.05);
            border-color: var(--accent);
        }

        .doc-thumb {
            width: 65px;
            height: 45px;
            object-fit: cover;
            border-radius: 4px;
            border: 1px solid #f0f0f0;
        }

        .doc-label {
            font-size: 9px;
            font-weight: 600;
            color: var(--muted);
            margin-top: 3px;
            text-overflow: ellipsis;
            white-space: nowrap;
            overflow: hidden;
            width: 100%;
        }

        .pdf-badge {
            width: 65px;
            height: 45px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            background: #ffebee;
            color: #c62828;
            font-size: 9px;
            font-weight: bold;
            text-decoration: none;
            border-radius: 4px;
            border: 1px solid #ffcdd2;
            cursor: pointer;
        }

        .pdf-badge i {
            font-size: 18px;
            margin-bottom: 2px;
        }

        .gallery-img-trigger {
            cursor: pointer;
            transition: opacity .15s;
        }

        .gallery-img-trigger:hover {
            opacity: 0.85;
        }

        .gallery-pdf-trigger {
            cursor: pointer;
            display: block;
            width: 100%;
            height: 250px;
            background: #ffebee;
            color: #c62828;
            border-radius: 4px;
            border: 1px solid #ffcdd2;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 600;
            gap: 6px;
        }

        .gallery-pdf-trigger i {
            font-size: 30px;
        }

        .doc-modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(10, 8, 3, 0.82);
            z-index: 10000;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .doc-modal-overlay.show {
            display: flex;
        }

        .doc-modal-box {
            background: var(--card);
            border-radius: 14px;
            max-width: 90vw;
            max-height: 90vh;
            width: 720px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
        }

        .doc-modal-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 14px 18px;
            border-bottom: 1px solid var(--border);
            background: var(--head-bg);
        }

        .doc-modal-title {
            font-size: 13px;
            font-weight: 700;
            color: var(--gold-dk);
            text-transform: uppercase;
            letter-spacing: .8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .doc-modal-close {
            background: none;
            border: none;
            font-size: 22px;
            color: var(--muted);
            cursor: pointer;
            line-height: 1;
            padding: 4px 8px;
            border-radius: 6px;
        }

        .doc-modal-close:hover {
            background: rgba(0, 0, 0, 0.06);
            color: var(--text);
        }

        .doc-modal-body {
            padding: 18px;
            overflow: auto;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f4f1e8;
            flex: 1;
            min-height: 200px;
        }

        .doc-modal-body img {
            max-width: 100%;
            max-height: 70vh;
            object-fit: contain;
            border-radius: 6px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
        }

        .doc-modal-body embed {
            width: 100%;
            height: 70vh;
            border-radius: 6px;
        }

        .doc-modal-foot {
            padding: 12px 18px;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .doc-modal-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 20px;
            border-radius: 8px;
            font-size: 12.5px;
            font-weight: 600;
            font-family: 'Outfit', sans-serif;
            cursor: pointer;
            border: none;
            text-decoration: none;
            letter-spacing: .2px;
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dk) 100%);
            color: #fff;
        }

        .doc-modal-btn:hover {
            filter: brightness(1.1);
        }

        .pdf-preview-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(10, 8, 3, 0.85);
            z-index: 10001;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .pdf-preview-overlay.show {
            display: flex;
        }

        .pdf-preview-box {
            background: var(--card);
            border-radius: 14px;
            width: 900px;
            max-width: 95vw;
            height: 90vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
        }

        .pdf-preview-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 14px 18px;
            border-bottom: 1px solid var(--border);
            background: var(--head-bg);
        }

        .pdf-preview-title {
            font-size: 13px;
            font-weight: 700;
            color: var(--gold-dk);
            text-transform: uppercase;
            letter-spacing: .8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .pdf-preview-body {
            flex: 1;
            background: #4a4a4a;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .pdf-preview-body iframe {
            width: 100%;
            height: 100%;
            border: none;
        }

        .pdf-preview-loading {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 14px;
            color: rgba(255, 255, 255, 0.8);
            font-size: 13px;
        }

        .pdf-preview-foot {
            padding: 12px 18px;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .no-print {
                display: none !important;
            }

            .costing-section.costing-hidden {
                display: none !important;
            }

            @page {
                margin: 8mm 10mm;
            }
        }

        body {
            background-color: var(--bg);
            background-image:
                
                radial-gradient(circle at 25px 25px, rgba(201, 168, 76, 0.10) 2px, transparent 2px),
                radial-gradient(circle at 75px 75px, rgba(201, 168, 76, 0.10) 2px, transparent 2px),
                radial-gradient(circle at 75px 25px, rgba(201, 168, 76, 0.06) 1.5px, transparent 1.5px),
                radial-gradient(circle at 25px 75px, rgba(201, 168, 76, 0.06) 1.5px, transparent 1.5px),
                
                repeating-linear-gradient(45deg, rgba(201, 168, 76, 0.04) 0, rgba(201, 168, 76, 0.04) 1px, transparent 1px, transparent 50px),
                repeating-linear-gradient(-45deg, rgba(201, 168, 76, 0.04) 0, rgba(201, 168, 76, 0.04) 1px, transparent 1px, transparent 50px);
            background-size: 100px 100px, 100px 100px, 100px 100px, 100px 100px, 100px 100px, 100px 100px;
            color: var(--text);
            font-family: 'Outfit', sans-serif;
            font-size: 14px;
            line-height: 1.6;
            min-height: 100vh;
        }

        .hero {
            position: relative;
            min-height: 230px;
            overflow: hidden;
            display: flex;
            align-items: flex-end;
            background: var(--hero-bg);
        }

        .hero-tex {
            position: absolute;
            inset: 0;
            background-image:
                repeating-linear-gradient(45deg, rgba(201, 168, 76, 0.04) 0, rgba(201, 168, 76, 0.04) 1px, transparent 1px, transparent 28px),
                repeating-linear-gradient(-45deg, rgba(201, 168, 76, 0.04) 0, rgba(201, 168, 76, 0.04) 1px, transparent 1px, transparent 28px);
        }

        .hero-glow {
            position: absolute;
            inset: 0;
            background:
                radial-gradient(ellipse 60% 80% at 10% 70%, rgba(201, 168, 76, 0.14) 0%, transparent 60%),
                radial-gradient(ellipse 35% 45% at 85% 25%, rgba(201, 168, 76, 0.07) 0%, transparent 55%);
        }

        .hero-kaaba {
            position: absolute;
            right: 0;
            top: 0;
            bottom: 0;
            width: 300px;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.18;
            pointer-events: none;
        }

        .hero-content {
            position: relative;
            z-index: 2;
            padding: 20px 32px 22px;
            width: 100%;
        }

        .hero-topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
            flex-wrap: wrap;
            gap: 10px;
        }

       
        .hero-logo-wrap {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logo-img-box {
            background: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.35);
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.16);
            padding: 4px 8px;
            padding: 6px 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(4px);
        }

        .logo-img-box img {
            height: 48px;
            width: auto;
            max-width: 140px;
            object-fit: contain;
            display: block;
            filter: brightness(1.15) drop-shadow(0 2px 8px rgba(201, 168, 76, 0.4));
        }

        .logo-text-wrap {
            display: flex;
            flex-direction: column;
        }

        .logo-name {
            font-family: 'Cormorant Garamond', serif;
            font-size: 18px;
            font-weight: 700;
            color: var(--accent-lt);
            line-height: 1.1;
            letter-spacing: .3px;
        }

        .logo-sub {
            font-size: 9px;
            letter-spacing: 2.5px;
            text-transform: uppercase;
            color: rgba(201, 168, 76, 0.48);
            margin-top: 2px;
        }

        .hero-btns {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            font-family: 'Outfit', sans-serif;
            cursor: pointer;
            border: none;
            white-space: nowrap;
            letter-spacing: .2px;
            text-decoration: none;
            transition: all .18s;
        }

        .btn-pdf {
            background: linear-gradient(135deg, #5E9E47 0%, #3d7a2a 100%);
            color: #fff;
            box-shadow: 0 4px 14px rgba(94, 158, 71, 0.35);
        }

        .btn-pdf:hover {
            filter: brightness(1.1);
            transform: translateY(-1px);
        }

        .btn-toggle {
            background: rgba(255, 255, 255, 0.07);
            color: rgba(255, 255, 255, 0.70);
            border: 1px solid rgba(255, 255, 255, 0.14);
        }

        .btn-toggle:hover {
            background: rgba(255, 255, 255, 0.12);
        }

        .hero-meta {
            display: flex;
            align-items: flex-end;
            gap: 14px;
        }

        .hero-avatar {
            width: 56px;
            height: 56px;
            border-radius: 13px;
            background: linear-gradient(135deg, #5E9E47, #005293);
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Cormorant Garamond', serif;
            font-size: 26px;
            font-weight: 700;
            color: #fff;
            flex-shrink: 0;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.25);
        }

        .hero-info h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 27px;
            font-weight: 700;
            color: #fff;
            line-height: 1.15;
            margin-bottom: 3px;
        }

        .hero-company {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.38);
            margin-bottom: 9px;
        }

        .badge-row {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .bk-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 11px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: .3px;
            text-transform: uppercase;
        }

        .stats-strip {
            background: var(--strip);
            border-bottom: 1.5px solid var(--border);
            display: flex;
            overflow-x: auto;
        }

        .stat-item {
            padding: 14px 22px;
            border-right: 1px solid var(--border);
            flex: 1;
            min-width: 110px;
            text-align: center;
        }

        .stat-item:last-child {
            border-right: none;
        }

        .stat-label {
            font-size: 9px;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 1.2px;
            margin-bottom: 3px;
        }

        .stat-value {
            font-family: 'Cormorant Garamond', serif;
            font-size: 22px;
            font-weight: 700;
        }

        .stat-sub {
            font-size: 9px;
            color: var(--muted);
            margin-top: 1px;
        }

        .progress-wrap {
            padding: 11px 32px;
            background: var(--strip);
            border-bottom: 1.5px solid var(--border);
        }

        .progress-labels {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            color: var(--muted);
            margin-bottom: 6px;
        }

        .progress-track {
            height: 6px;
            background: #e0d4b0;
            border-radius: 10px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            border-radius: 10px;
            background: linear-gradient(90deg, var(--gold), var(--green));
        }

        .main-body {
            padding: 24px 32px 60px;
        }

        .section-label {
            font-size: 9.5px;
            font-weight: 600;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 1.8px;
            margin: 0 0 12px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-label::after {
            content: '';
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, var(--border), transparent);
        }

        .info-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 14px;
            overflow: hidden;
            margin-bottom: 16px;
            box-shadow: 0 2px 16px rgba(100, 70, 10, 0.07), 0 1px 4px rgba(100, 70, 10, 0.04);
        }

        .info-card:last-child {
            margin-bottom: 0;
        }

        .row-2col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 16px;
        }

        .row-2col .info-card {
            margin-bottom: 0;
        }

        .card-head {
            padding: 11px 18px;
            background: var(--head-bg);
            border-bottom: 1px solid var(--border);
            font-size: 10.5px;
            font-weight: 700;
            color: var(--gold-dk);
            text-transform: uppercase;
            letter-spacing: 1.3px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .card-head .mdi {
            color: var(--gold);
            font-size: 15px;
        }

        .count-pill {
            margin-left: auto;
            background: rgba(201, 168, 76, 0.13);
            color: var(--gold-dk);
            border: 1px solid rgba(201, 168, 76, 0.30);
            border-radius: 12px;
            padding: 1px 10px;
            font-size: 10px;
            font-weight: 600;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
        }

        .info-table tr {
            border-bottom: 1px solid #f0e5c8;
        }

        .info-table tr:last-child {
            border-bottom: none;
        }

        .info-table tr:hover {
            background: #fdf7e8;
        }

        .info-table td {
            padding: 10px 18px;
            font-size: 13px;
            vertical-align: middle;
        }

        .info-table td:first-child {
            width: 38%;
            font-size: 11.5px;
            font-weight: 600;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: .5px;
            border-right: 1px solid #f0e5c8;
            background: rgba(250, 243, 220, 0.5);
        }

        .info-table td:last-child {
            color: var(--text);
            font-weight: 400;
            padding-left: 20px;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12.5px;
        }

        .data-table thead tr {
            border-bottom: 2px solid var(--border);
        }

        .data-table thead th {
            padding: 10px 14px;
            font-size: 10px;
            font-weight: 700;
            color: var(--gold-dk);
            text-transform: uppercase;
            letter-spacing: .6px;
            background: var(--head-bg);
            white-space: nowrap;
            text-align: left;
        }

        .data-table thead th:first-child {
            text-align: center;
        }

        .data-table tbody tr {
            border-bottom: 1px solid #f0e5c8;
        }

        .data-table tbody tr:last-child {
            border-bottom: none;
        }

        .data-table tbody tr:hover td {
            background: #fdf7e8;
        }

        .data-table tbody td {
            padding: 10px 14px;
            vertical-align: middle;
            color: var(--text);
        }

        .data-table tbody td:first-child {
            text-align: center;
        }

        .pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 3px 12px;
            border-radius: 20px;
            font-size: 10.5px;
            font-weight: 600;
            white-space: nowrap;
        }

        .flight-route {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 16px 18px;
            background: linear-gradient(90deg, #fdf6e3, #faf0cc, #fdf6e3);
            border-bottom: 1px solid var(--border);
        }

        .flight-city .city-code {
            font-family: 'Cormorant Garamond', serif;
            font-size: 26px;
            font-weight: 700;
            color: var(--text);
            letter-spacing: 1px;
        }

        .flight-city .city-date {
            font-size: 10.5px;
            color: var(--muted);
            margin-top: 2px;
        }

        .flight-arrow {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
        }

        .flight-line {
            width: 100%;
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--gold), transparent);
        }

        .flight-city.right {
            text-align: right;
        }

        .cost-card {
            background: linear-gradient(135deg, #fefaf0 0%, #f8f0d8 100%);
            border-color: rgba(201, 168, 76, 0.32) !important;
        }

        .cost-table {
            width: 100%;
            border-collapse: collapse;
        }

        .cost-table tr {
            border-bottom: 1px solid #ece0b8;
        }

        .cost-table tr:last-child {
            border-bottom: none;
        }

        .cost-table td {
            padding: 11px 18px;
            font-size: 13px;
            color: var(--text);
        }

        .cost-table td:first-child {
            font-weight: 500;
            width: 50%;
        }

        .cost-table td:nth-child(2) {
            text-align: right;
            color: var(--muted);
            font-size: 11px;
        }

        .cost-table td:last-child {
            text-align: right;
            font-weight: 600;
            width: 25%;
        }

        .cost-total td {
            background: rgba(201, 168, 76, 0.10) !important;
            border-top: 1px solid rgba(201, 168, 76, 0.30) !important;
            border-bottom: 1px solid rgba(201, 168, 76, 0.30) !important;
            font-weight: 700 !important;
        }

        .costing-section.costing-hidden .cost-table {
            display: none;
        }

        .cost-hidden-msg {
            display: none;
            padding: 32px 18px;
            text-align: center;
            color: var(--muted);
            font-size: 13px;
        }

        .costing-section.costing-hidden .cost-hidden-msg {
            display: block;
        }

        .row-tv {
            display: grid;
            gap: 16px;
            margin-bottom: 16px;
        }

        .row-tv.both {
            grid-template-columns: 1fr 1fr;
        }

        .row-tv .info-card {
            margin-bottom: 0;
        }

        @media (max-width: 860px) {

            .row-2col,
            .row-tv.both {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 580px) {

            .hero-content,
            .progress-wrap,
            .main-body {
                padding-left: 14px;
                padding-right: 14px;
            }

            .stat-item {
                padding: 12px 10px;
            }

            .doc-modal-box {
                width: 95vw;
            }

            .pdf-preview-box {
                width: 100vw;
                height: 100vh;
                border-radius: 0;
            }
        }

        #pdf-loading {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(10, 8, 3, 0.75);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 14px;
        }

        #pdf-loading.show {
            display: flex;
        }

        .pdf-spinner {
            width: 44px;
            height: 44px;
            border: 3px solid rgba(201, 168, 76, 0.2);
            border-top: 3px solid var(--gold);
            border-radius: 50%;
            animation: spin .8s linear infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        .pdf-loading-text {
            font-family: 'Outfit', sans-serif;
            font-size: 14px;
            color: rgba(201, 168, 76, 0.8);
            letter-spacing: .5px;
        }
    </style>
</head>

<body>

    <div id="pdf-loading">
        <div class="pdf-spinner"></div>
        <div class="pdf-loading-text">Preparing PDF…</div>
    </div>

    <div class="doc-modal-overlay no-print" id="docModalOverlay" onclick="closeDocModalOnOverlay(event)">
        <div class="doc-modal-box">
            <div class="doc-modal-head">
                <div class="doc-modal-title"><i class="mdi mdi-file-image" id="docModalIcon"></i> <span
                        id="docModalTitle">Document</span></div>
                <button class="doc-modal-close" onclick="closeDocModal()">&times;</button>
            </div>
            <div class="doc-modal-body" id="docModalBody">
            </div>
            <div class="doc-modal-foot">
                <a href="#" id="docModalDownload" class="doc-modal-btn" download>
                    <i class="mdi mdi-download"></i> Download
                </a>
            </div>
        </div>
    </div>

    <div class="pdf-preview-overlay no-print" id="pdfPreviewOverlay">
        <div class="pdf-preview-box">
            <div class="pdf-preview-head">
                <div class="pdf-preview-title"><i class="mdi mdi-file-pdf-box"></i> PDF Preview</div>
                <button class="doc-modal-close" onclick="closePdfPreview()">&times;</button>
            </div>
            <div class="pdf-preview-body" id="pdfPreviewBody">
                <div class="pdf-preview-loading" id="pdfPreviewLoading">
                    <div class="pdf-spinner"></div>
                    <div>Generating PDF preview…</div>
                </div>
            </div>
            <div class="pdf-preview-foot">
                <button class="doc-modal-btn" style="background:rgba(0,0,0,0.3)"
                    onclick="closePdfPreview()">Close</button>
                <button class="doc-modal-btn" id="pdfPreviewDownloadBtn" onclick="downloadPDFFromPreview()">
                    <i class="mdi mdi-download"></i> Download PDF
                </button>
            </div>
        </div>
    </div>

    @php
        $confirmedTxns = $booking->transactions ? $booking->transactions->where('status', 'confirmed')->sum('amount') : 0;
        $totalPaidAmount = ($booking->transactions && $booking->transactions->count() > 0) ? (float) $confirmedTxns : (float) ($booking->total_received ?? 0);
        $percent = $booking->total_amount > 0 ? min(100, ($totalPaidAmount / $booking->total_amount) * 100) : 0;
        $persons = $booking->persons ?? collect();
        $paxCount = max(1, (int) ($persons->count() ?: ($booking->total_pax ?? 1)));
        $leadPerson = $persons->first();
        $displayName = $leadPerson->full_name ?? ($booking->client->name ?? ($booking->company->company_name ?? $booking->company->name ?? 'N/A'));
        $companyDisplay = $booking->company->company_name ?? $booking->company->name ?? ($booking->client->company_name ?? 'Al-Hayyu Munazzam');
        $voucherNo = $booking->booking_number ?? ('BK-' . $booking->id);
        $leadPhone = $leadPerson->phone ?? ($booking->client->phone ?? null);
        $pkgCode = $booking->package?->code ?? null;
        $maktabInfo = $booking->package?->camp_category ? ('MAKTAB ' . $booking->package->camp_category . ($booking->package->camp_zone ? ' (ZONE ' . $booking->package->camp_zone . ')' : '')) : ($booking->package?->maktab ?? null);
        $perPaxCost = (float) ($booking->package_cost ?? ($paxCount > 0 ? $booking->total_amount / $paxCount : $booking->total_amount));
    @endphp

    <style>
        .pw-portal-bar {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 12px 24px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .pw-brand { display: flex; align-items: center; gap: 12px; }
        .pw-brand img { height: 38px; width: auto; object-fit: contain; border-radius: 6px; }
        .pw-brand-title { font-size: 14px; font-weight: 800; color: #0f172a; text-transform: uppercase; letter-spacing: 0.3px; }
        .pw-brand-sub { font-size: 11px; color: #64748b; }
        .pw-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 7px; }
        .pw-btn {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 6px 12px; border-radius: 7px; font-size: 12px; font-weight: 700;
            border: 1px solid #cbd5e1; background: #ffffff; color: #1e293b; text-decoration: none; cursor: pointer;
        }
        .pw-btn:hover { background: #f8fafc; color: #0f172a; }
        .pw-btn-gold { background: #c9a84c; border-color: #b59238; color: #111827; }
        .pw-btn-gold:hover { background: #b8963b; color: #111827; }
        .pw-btn-blue { background: #0ea5e9; border-color: #0284c7; color: #ffffff; }
        .pw-btn-blue:hover { background: #0284c7; color: #ffffff; }
        .pw-hero {
            background: linear-gradient(135deg, #091829 0%, #0d2137 55%, #163656 100%);
            padding: 22px 26px; color: #ffffff; border-bottom: 3px solid #c9a84c;
        }
        .pw-hero-inner { display: flex; flex-wrap: wrap; align-items: center; gap: 16px; }
        .pw-avatar {
            width: 58px; height: 58px; border-radius: 12px;
            background: linear-gradient(135deg, #c9a84c 0%, #9b7824 100%);
            color: #ffffff; display: flex; align-items: center; justify-content: center;
            font-size: 24px; font-weight: 800; flex-shrink: 0;
        }
        .pw-hero-title { font-size: 22px; font-weight: 800; color: #ffffff; margin: 0 0 4px; text-transform: uppercase; }
        .pw-hero-sub { font-size: 12px; color: #cbd5e1; margin-bottom: 8px; }
        .pw-pill-row { display: flex; flex-wrap: wrap; gap: 6px; }
        .pw-pill {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 3px 10px; border-radius: 999px; font-size: 10.5px; font-weight: 700; text-transform: uppercase;
        }
        .pw-kpi-strip {
            display: grid; grid-template-columns: repeat(5, 1fr);
            background: #ffffff; border-bottom: 1px solid #e2e8f0;
        }
        .pw-kpi-cell { padding: 14px 20px; border-right: 1px solid #e2e8f0; }
        .pw-kpi-cell:last-child { border-right: none; }
        .pw-kpi-lbl { font-size: 10px; font-weight: 700; text-transform: uppercase; color: #64748b; letter-spacing: 0.4px; }
        .pw-kpi-val { font-size: 20px; font-weight: 800; margin: 2px 0; color: #0f172a; }
        .pw-kpi-sub { font-size: 11px; color: #64748b; }
        .pw-manifest-card {
            background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px;
            overflow: hidden; margin-bottom: 24px; box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
        }
        .pw-manifest-head {
            background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 12px 18px;
            display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px;
        }
        .pw-manifest-title { font-size: 12.5px; font-weight: 800; color: #0f172a; letter-spacing: 0.4px; text-transform: uppercase; display: flex; align-items: center; gap: 6px; }
        .pw-manifest-tools { display: flex; align-items: center; gap: 8px; }
        .pw-btn-all-id {
            display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px;
            background: #0d2137; color: #ffffff; border-radius: 7px; font-size: 11.5px; font-weight: 700; text-decoration: none;
        }
        .pw-count-pill {
            padding: 4px 10px; border-radius: 999px; background: #e0f2fe; color: #0369a1; font-size: 11px; font-weight: 700;
        }
        .pw-table-wrap { width: 100%; overflow-x: auto; }
        .pw-manifest-table { width: 100%; border-collapse: collapse; font-size: 12.5px; text-align: left; }
        .pw-manifest-table th {
            background: #f8fafc; color: #475569; font-size: 10.5px; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.4px; padding: 10px 14px; border-bottom: 1px solid #e2e8f0; white-space: nowrap;
        }
        .pw-manifest-table td { padding: 12px 14px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; color: #1e293b; }
        .pw-manifest-table tbody tr:hover { background: #f8fafc; }
        .pw-photo-img { width: 38px; height: 38px; border-radius: 50%; object-fit: cover; border: 2px solid #e2e8f0; }
        .pw-photo-fallback {
            width: 38px; height: 38px; border-radius: 50%; background: #0d2137; color: #f4d88c;
            display: inline-flex; align-items: center; justify-content: center; font-weight: 800; font-size: 14px;
        }
        .pw-tag-dark { display: inline-block; padding: 2px 8px; border-radius: 5px; background: #0f172a; color: #f4d88c; font-size: 11px; font-weight: 700; }
        .pw-tag-blue { display: inline-block; padding: 2px 8px; border-radius: 5px; background: #e0f2fe; color: #0369a1; font-size: 11px; font-weight: 700; margin-top: 3px; }
        .pw-id-btn {
            display: inline-flex; align-items: center; gap: 5px; padding: 6px 11px; border-radius: 7px;
            background: #0d2137; color: #ffffff; font-size: 11.5px; font-weight: 700; text-decoration: none;
        }
        .pw-pass-btn {
            display: inline-flex; align-items: center; gap: 5px; padding: 6px 11px; border-radius: 7px;
            background: #eff6ff; color: #0284c7; border: 1px solid #bae6fd; font-size: 11.5px; font-weight: 700; text-decoration: none; margin-left: 4px;
        }
        @media (max-width: 992px) { .pw-kpi-strip { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 576px) { .pw-kpi-strip { grid-template-columns: 1fr; } }
    </style>

    {{-- Top Portal Bar --}}
    <div class="pw-portal-bar no-print" id="page-top">
        <div class="pw-brand">
            <img src="{{ asset('assets/images/al_hayyu.png') }}" alt="{{ $companyDisplay }}"
                 onerror="this.src='{{ asset('assets/images/logo-light.png') }}'">
            <div>
                <div class="pw-brand-title">{{ $companyDisplay }}</div>
                <div class="pw-brand-sub">Booking Management &amp; Manifest Portal</div>
            </div>
        </div>

        <div class="pw-actions">
            <a href="{{ route('booking.hajj-id-card', $booking->id) }}" target="_blank" class="pw-btn pw-btn-gold">
                <i class="mdi mdi-card-account-details-outline"></i> Hajji ID Card
            </a>
            <a href="{{ route('booking.voucher', $booking->id) }}" target="_blank" class="pw-btn">
                <i class="mdi mdi-bed-outline"></i> Hotel Voucher
            </a>
            <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('booking.agreement', $booking->id) }}" target="_blank" class="pw-btn">
                <i class="mdi mdi-file-sign"></i> Agreement
            </a>
            <a href="{{ route('booking.epass', ['booking' => $booking->id, 'person' => $leadPerson?->id ?? 0, 'token' => hash_hmac('sha256', $booking->id . '|' . ($leadPerson?->id ?? 0), config('app.key'))]) }}" target="_blank" class="pw-btn pw-btn-blue">
                <i class="mdi mdi-qrcode"></i> E-Pass
            </a>
            @if ($booking->canBeEdited())
                <a href="{{ route('booking.edit', $booking->id) }}" class="pw-btn">
                    <i class="mdi mdi-square-edit-outline"></i> Edit Booking
                </a>
            @endif
            @if((auth()->user()?->canApproveOrManage() ?? false) || (!isCompanyUser() && !in_array($booking->status, ['approved', 'confirmed', 'first_approved'])))
                <form action="{{ route('booking.quick-status', $booking->id) }}" method="POST" style="display:inline-flex;align-items:center;">
                    @csrf
                    <select name="status" style="padding:5px 8px;font-size:12px;font-weight:700;border:1px solid #c9a84c;border-radius:7px;background:#fff;" onchange="if(confirm('Change booking status?')) this.form.submit()">
                        <option value="" disabled selected>Status: {{ ucfirst($booking->status) }}</option>
                        <option value="approved">Approved</option>
                        <option value="pending">Pending</option>
                        <option value="rejected">Rejected</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </form>
            @endif
            @if ($booking->isFinalApproved() && (isCompanyUser() || (auth('web')->check() && auth('web')->user()->can('client_Transactions_create'))))
                <a href="{{ route('transaction.create', ['booking_id' => $booking->id]) }}" class="pw-btn" style="background:#16a34a;border-color:#16a34a;color:#fff;">
                    <i class="mdi mdi-cash-plus"></i> Add Payment
                </a>
            @endif
            <button type="button" class="pw-btn" id="toggleCostBtn" onclick="toggleCosting()">
                <i class="mdi mdi-eye-off-outline" id="toggleCostIcon"></i>
                <span id="toggleCostText">Hide Costing</span>
            </button>
            <a href="{{ route('booking.pdf', $booking->id) }}" class="pw-btn">
                <i class="mdi mdi-file-pdf-box"></i> PDF Export
            </a>
            <a href="{{ route('booking.index') }}" class="pw-btn">
                <i class="mdi mdi-arrow-left"></i> Back to Bookings
            </a>
        </div>
    </div>

    {{-- Dark Navy Hero Banner --}}
    <div class="pw-hero">
        <div class="pw-hero-inner">
            <div class="pw-avatar">{{ strtoupper(substr($displayName, 0, 1)) }}</div>
            <div>
                <h1 class="pw-hero-title">{{ $displayName }}</h1>
                <div class="pw-hero-sub">
                    <i class="mdi mdi-domain me-1"></i> {{ $companyDisplay }}
                    &nbsp;&bull;&nbsp; <i class="mdi mdi-ticket-confirmation-outline me-1"></i> Voucher #{{ $voucherNo }}
                    @if ($leadPhone)
                        &nbsp;&bull;&nbsp; <i class="mdi mdi-phone me-1"></i> {{ $leadPhone }}
                    @endif
                </div>
                <div class="pw-pill-row">
                    <span class="pw-pill" style="background:rgba(201,168,76,0.25);border:1px solid rgba(201,168,76,0.65);color:#f4d88c;">
                        HAJJ {{ $booking->package_year ?? '2027' }}
                    </span>
                    <span class="pw-pill" style="background:rgba(16,185,129,0.22);border:1px solid rgba(52,211,153,0.55);color:#6ee7b7;">
                        <i class="mdi mdi-check-circle-outline"></i> {{ strtoupper($booking->status ?? 'CONFIRMED') }}
                    </span>
                    @if ($maktabInfo)
                        <span class="pw-pill" style="background:rgba(255,255,255,0.12);border:1px solid rgba(255,255,255,0.25);color:#e2e8f0;">
                            {{ $maktabInfo }}
                        </span>
                    @endif
                    @if ($pkgCode)
                        <span class="pw-pill" style="background:rgba(255,255,255,0.12);border:1px solid rgba(255,255,255,0.25);color:#e2e8f0;">
                            CODE: {{ $pkgCode }}
                        </span>
                    @endif
                    <span class="pw-pill" style="background:rgba(201,168,76,0.2);border:1px solid rgba(201,168,76,0.5);color:#f4d88c;">
                        <i class="mdi mdi-account-group-outline"></i> {{ $paxCount }} PAX
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- 5-Column KPI Strip --}}
    <div class="pw-kpi-strip">
        <div class="pw-kpi-cell">
            <div class="pw-kpi-lbl">Total Invoice Amount</div>
            <div class="pw-kpi-val">PKR {{ number_format($booking->total_amount, 0) }}</div>
            <div class="pw-kpi-sub">Official Package Total</div>
        </div>
        <div class="pw-kpi-cell">
            <div class="pw-kpi-lbl">Total Received</div>
            <div class="pw-kpi-val" style="color:#16a34a;">PKR {{ number_format($totalPaidAmount, 0) }}</div>
            <div class="pw-kpi-sub">{{ number_format($percent, 1) }}% Cleared</div>
        </div>
        <div class="pw-kpi-cell">
            <div class="pw-kpi-lbl">Outstanding Balance</div>
            <div class="pw-kpi-val" style="color:{{ $booking->balance > 0 ? '#dc2626' : '#16a34a' }};">PKR {{ number_format($booking->balance, 0) }}</div>
            <div class="pw-kpi-sub">{{ $booking->balance > 0 ? 'Pending Collection' : 'Fully Settled' }}</div>
        </div>
        <div class="pw-kpi-cell">
            <div class="pw-kpi-lbl">Per Pax Package Cost</div>
            <div class="pw-kpi-val" style="color:#b45309;">PKR {{ number_format($perPaxCost, 0) }}</div>
            <div class="pw-kpi-sub">per person rate</div>
        </div>
        <div class="pw-kpi-cell">
            <div class="pw-kpi-lbl">Registered Pilgrims</div>
            <div class="pw-kpi-val">{{ $paxCount }} Pax</div>
            <div class="pw-kpi-sub">Booking Manifest</div>
        </div>
    </div>

    <div class="progress-wrap" style="background:#ffffff;padding:12px 24px;border-bottom:1px solid #e2e8f0;">
        <div class="progress-labels">
            <span>Payment Clearance Progress</span>
            <span style="color:var(--gold-dk);font-weight:700">{{ number_format($percent, 0) }}% Paid</span>
        </div>
        <div class="progress-track">
            <div class="progress-fill" style="width:{{ $percent }}%"></div>
        </div>
    </div>

    <div class="main-body" id="pdf-content">

        {{-- ================= 0. REGISTERED TRAVELLING PILGRIMS MANIFEST ================= --}}
        @if ($persons->count() > 0)
            <div class="section-label">Registered Travelling Pilgrims ({{ $persons->count() }})</div>
            <div class="pw-manifest-card">
                <div class="pw-manifest-head">
                    <div class="pw-manifest-title">
                        <i class="mdi mdi-card-account-details-outline" style="color:#0284c7;font-size:16px;"></i>
                        PILGRIM IDENTITY MANIFEST &amp; ID BADGES
                    </div>
                    <div class="pw-manifest-tools">
                        <a href="{{ route('booking.hajj-id-card', $booking->id) }}" target="_blank" class="pw-btn-all-id">
                            <i class="mdi mdi-printer" style="color:#f4d88c;"></i> HAJJI ID CARD (ALL)
                        </a>
                        <span class="pw-count-pill">{{ $persons->count() }} PILGRIMS</span>
                    </div>
                </div>
                <div class="pw-table-wrap">
                    <table class="pw-manifest-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Photo</th>
                                <th>Pilgrim Name</th>
                                <th>Hajj ID &amp; HB #</th>
                                <th>Father / Husband</th>
                                <th>Passport #</th>
                                <th>Issue / Expiry</th>
                                <th>CNIC / Phone</th>
                                <th>Passport Doc</th>
                                <th style="text-align:right;">ID Card Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($persons as $idx => $p)
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td>
                                        @if ($p->photo)
                                            <img src="{{ getMediaUrl($p->photo) }}" alt="Photo" class="pw-photo-img">
                                        @else
                                            <div class="pw-photo-fallback">{{ strtoupper(substr($p->full_name ?: 'P', 0, 1)) }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <div style="font-weight:700;color:#0f172a;">{{ $p->full_name ?: ($p->given_name . ' ' . $p->surname) }}</div>
                                        <div style="font-size:11px;color:#64748b;">{{ ucfirst($p->gender ?? '') }}</div>
                                    </td>
                                    <td>
                                        @if ($p->hajj_id)<span class="pw-tag-dark">{{ $p->hajj_id }}</span>@endif
                                        @if ($p->hb_number)<div><span class="pw-tag-blue">{{ $p->hb_number }}</span></div>@endif
                                        @if (!$p->hajj_id && !$p->hb_number) — @endif
                                    </td>
                                    <td>{{ $p->father_name ?: '—' }}</td>
                                    <td style="font-weight:700;">{{ $p->passport_number ?: '—' }}</td>
                                    <td style="font-size:11.5px;">
                                        @if ($p->passport_issue_date)<div>Iss: {{ \Carbon\Carbon::parse($p->passport_issue_date)->format('d M Y') }}</div>@endif
                                        @if ($p->passport_expiry_date)<div>Exp: {{ \Carbon\Carbon::parse($p->passport_expiry_date)->format('d M Y') }}</div>@endif
                                        @if (!$p->passport_issue_date && !$p->passport_expiry_date) — @endif
                                    </td>
                                    <td style="font-size:11.5px;">
                                        <div>{{ $p->cnic ?: '—' }}</div>
                                        <div style="color:#64748b;">{{ $p->phone ?: '' }}</div>
                                    </td>
                                    <td>
                                        @if ($p->passport_photo)
                                            <a href="{{ getMediaUrl($p->passport_photo) }}" target="_blank" style="color:#0284c7;text-decoration:none;font-weight:600;">
                                                <i class="mdi mdi-file-eye-outline"></i> View
                                            </a>
                                        @else
                                            <span style="color:#94a3b8;">—</span>
                                        @endif
                                    </td>
                                    <td style="text-align:right;white-space:nowrap;">
                                        <a href="{{ route('booking.hajj-id-card', $booking->id) }}" target="_blank" class="pw-id-btn">
                                            <i class="mdi mdi-card-account-details-outline" style="color:#f4d88c;"></i> ID Card
                                        </a>
                                        <a href="{{ route('booking.epass', ['booking' => $booking->id, 'person' => $p->id, 'token' => hash_hmac('sha256', $booking->id . '|' . $p->id, config('app.key'))]) }}" target="_blank" class="pw-pass-btn">
                                            <i class="mdi mdi-qrcode"></i> Pass
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- ================= 1. PASSENGER DOCUMENTS GALLERY (TOP) ================= --}}
        @php
            $mainPerson = $booking->persons->first();
            $hasAnyDocs = $mainPerson && (
                $mainPerson->cnic_front ||
                $mainPerson->cnic_back ||
                $mainPerson->passport_photo ||
                $mainPerson->photo ||
                $mainPerson->medical_certificate
            );
        @endphp
        @if ($hasAnyDocs)
            <div class="section-label">Main Passenger Uploaded Documents Gallery</div>
            <div class="info-card" style="margin-bottom: 16px;">
                <div class="card-head">
                    <i class="mdi mdi-file-image"></i> Documents for Main Passenger: {{ $mainPerson->full_name }}
                </div>
                <div
                    style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 15px; padding: 15px;">
                    @if ($mainPerson->cnic_front)
                        <div
                            style="border: 1px solid var(--border); border-radius: 8px; padding: 10px; background: #fff; text-align: center;">
                            <div
                                style="font-weight: 600; font-size: 12px; margin-bottom: 8px; color: var(--accent-dk);">
                                CNIC Front</div>
                            @if (Str::endsWith(strtolower($mainPerson->cnic_front), '.pdf'))
                                <div class="gallery-pdf-trigger"
                                    onclick="openDocModal('{{ getMediaUrl($mainPerson->cnic_front) }}', 'pdf', 'CNIC Front — {{ $mainPerson->full_name }}')">
                                    <i class="mdi mdi-file-pdf-box"></i> Click to view PDF
                                </div>
                            @else
                                <img src="{{ getMediaUrl($mainPerson->cnic_front) }}"
                                    class="gallery-img-trigger"
                                    style="max-width: 100%; max-height: 250px; object-fit: contain; border-radius: 4px;"
                                    alt="CNIC Front"
                                    onerror="this.onerror=null; this.src='{{ asset('assets/images/images.png') }}'"
                                    onclick="openDocModal('{{ getMediaUrl($mainPerson->cnic_front) }}', 'image', 'CNIC Front — {{ $mainPerson->full_name }}')">
                            @endif
                        </div>
                    @endif

                    @if ($mainPerson->cnic_back)
                        <div
                            style="border: 1px solid var(--border); border-radius: 8px; padding: 10px; background: #fff; text-align: center;">
                            <div
                                style="font-weight: 600; font-size: 12px; margin-bottom: 8px; color: var(--accent-dk);">
                                CNIC Back</div>
                            @if (Str::endsWith(strtolower($mainPerson->cnic_back), '.pdf'))
                                <div class="gallery-pdf-trigger"
                                    onclick="openDocModal('{{ getMediaUrl($mainPerson->cnic_back) }}', 'pdf', 'CNIC Back — {{ $mainPerson->full_name }}')">
                                    <i class="mdi mdi-file-pdf-box"></i> Click to view PDF
                                </div>
                            @else
                                <img src="{{ getMediaUrl($mainPerson->cnic_back) }}"
                                    class="gallery-img-trigger"
                                    style="max-width: 100%; max-height: 250px; object-fit: contain; border-radius: 4px;"
                                    alt="CNIC Back"
                                    onerror="this.onerror=null; this.src='{{ asset('assets/images/images.png') }}'"
                                    onclick="openDocModal('{{ getMediaUrl($mainPerson->cnic_back) }}', 'image', 'CNIC Back — {{ $mainPerson->full_name }}')">
                            @endif
                        </div>
                    @endif

                    @if ($mainPerson->passport_photo)
                        <div
                            style="border: 1px solid var(--border); border-radius: 8px; padding: 10px; background: #fff; text-align: center;">
                            <div
                                style="font-weight: 600; font-size: 12px; margin-bottom: 8px; color: var(--accent-dk);">
                                Passport First Page</div>
                            @if (Str::endsWith(strtolower($mainPerson->passport_photo), '.pdf'))
                                <div class="gallery-pdf-trigger"
                                    onclick="openDocModal('{{ getMediaUrl($mainPerson->passport_photo) }}', 'pdf', 'Passport — {{ $mainPerson->full_name }}')">
                                    <i class="mdi mdi-file-pdf-box"></i> Click to view PDF
                                </div>
                            @else
                                <img src="{{ getMediaUrl($mainPerson->passport_photo) }}"
                                    class="gallery-img-trigger"
                                    style="max-width: 100%; max-height: 250px; object-fit: contain; border-radius: 4px;"
                                    alt="Passport"
                                    onerror="this.onerror=null; this.src='{{ asset('assets/images/images.png') }}'"
                                    onclick="openDocModal('{{ getMediaUrl($mainPerson->passport_photo) }}', 'image', 'Passport — {{ $mainPerson->full_name }}')">
                            @endif
                        </div>
                    @endif

                    @if ($mainPerson->photo)
                        <div
                            style="border: 1px solid var(--border); border-radius: 8px; padding: 10px; background: #fff; text-align: center;">
                            <div
                                style="font-weight: 600; font-size: 12px; margin-bottom: 8px; color: var(--accent-dk);">
                                Picture of Haji</div>
                            @if (Str::endsWith(strtolower($mainPerson->photo), '.pdf'))
                                <div class="gallery-pdf-trigger"
                                    onclick="openDocModal('{{ getMediaUrl($mainPerson->photo) }}', 'pdf', 'Haji Photo — {{ $mainPerson->full_name }}')">
                                    <i class="mdi mdi-file-pdf-box"></i> Click to view PDF
                                </div>
                            @else
                                <img src="{{ getMediaUrl($mainPerson->photo) }}"
                                    class="gallery-img-trigger"
                                    style="max-width: 100%; max-height: 250px; object-fit: contain; border-radius: 4px;"
                                    alt="Haji Photo"
                                    onerror="this.onerror=null; this.src='{{ asset('assets/images/images.png') }}'"
                                    onclick="openDocModal('{{ getMediaUrl($mainPerson->photo) }}', 'image', 'Haji Photo — {{ $mainPerson->full_name }}')">
                            @endif
                        </div>
                    @endif

                    @if ($mainPerson->medical_certificate)
                        <div
                            style="border: 1px solid var(--border); border-radius: 8px; padding: 10px; background: #fff; text-align: center;">
                            <div
                                style="font-weight: 600; font-size: 12px; margin-bottom: 8px; color: var(--accent-dk);">
                                Medical Fitness Certificate</div>
                            @if (Str::endsWith(strtolower($mainPerson->medical_certificate), '.pdf'))
                                <div class="gallery-pdf-trigger"
                                    onclick="openDocModal('{{ getMediaUrl($mainPerson->medical_certificate) }}', 'pdf', 'Medical Certificate — {{ $mainPerson->full_name }}')">
                                    <i class="mdi mdi-file-pdf-box"></i> Click to view PDF
                                </div>
                            @else
                                <img src="{{ getMediaUrl($mainPerson->medical_certificate) }}"
                                    class="gallery-img-trigger"
                                    style="max-width: 100%; max-height: 250px; object-fit: contain; border-radius: 4px;"
                                    alt="Medical Certificate"
                                    onerror="this.onerror=null; this.src='{{ asset('assets/images/images.png') }}'"
                                    onclick="openDocModal('{{ getMediaUrl($mainPerson->medical_certificate) }}', 'image', 'Medical Certificate — {{ $mainPerson->full_name }}')">
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        @endif

        {{-- ================= 2. ACCOMMODATION & CAMPS ================= --}}
        @if (($booking->package && $booking->package->accommodations && $booking->package->accommodations->count()) || $booking->hotels->count())
            <div class="section-label">Accommodation & Camp Details</div>

            {{-- Package Accommodations (Mina, Arafat, Makkah, Madinah, Azizia, Tents, Camps) --}}
            @if ($booking->package && $booking->package->accommodations && $booking->package->accommodations->count())
                <div class="info-card" style="margin-bottom: 16px;">
                    <div class="card-head">
                        <i class="mdi mdi-kaaba"></i> Package Accommodation & Tent / Camp Details
                        <span class="count-pill">{{ $booking->package->accommodations->count() }}</span>
                    </div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Location</th>
                                <th>Type & Rating</th>
                                <th>Hotel / Tent Name</th>
                                <th>Camp & Tent Details</th>
                                <th>Sharing & Room</th>
                                <th style="text-align:center">Nights</th>
                                <th>Dates</th>
                                <th>Food & Shuttle</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($booking->package->accommodations as $acc)
                                @php
                                    $locName = strtolower($acc->place ?? 'makkah');
                                    $lc = [
                                        'makkah'  => ['rgba(201,168,76,0.12)', 'rgba(201,168,76,0.32)', '#7a5c18'],
                                        'madinah' => ['rgba(46,204,138,0.12)', 'rgba(46,204,138,0.32)', '#12845e'],
                                        'mina'    => ['rgba(13,202,240,0.15)', 'rgba(13,202,240,0.35)', '#055160'],
                                        'arafat'  => ['rgba(255,193,7,0.15)', 'rgba(255,193,7,0.35)', '#664d03'],
                                        'azizia'  => ['rgba(111,66,193,0.15)', 'rgba(111,66,193,0.35)', '#432874'],
                                    ][$locName] ?? ['rgba(0,0,0,0.03)', 'rgba(0,0,0,0.08)', 'var(--muted)'];
                                @endphp
                                <tr>
                                    <td>
                                        <span class="pill" style="background:{{ $lc[0] }};border:1px solid {{ $lc[1] }};color:{{ $lc[2] }}">
                                            {{ ucfirst($acc->place ?? 'N/A') }}
                                        </span>
                                    </td>
                                    <td>
                                        <strong style="color:var(--text)">{{ ucfirst($acc->accommodation_type ?? 'Hotel') }}</strong>
                                        @if($acc->saudi_star_rating)
                                            <div style="font-size:11px; color:var(--gold-dk)">
                                                <i class="mdi mdi-star"></i> {{ $acc->saudi_star_rating }} Star
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <strong style="color:var(--text)">
                                            {{ $acc->hotel ? $acc->hotel->name : ($acc->hotel ?? 'N/A') }}
                                        </strong>
                                        @if($acc->distance)
                                            <div style="font-size:11px; color:var(--muted)">
                                                <i class="mdi mdi-map-marker-distance"></i> {{ $acc->distance }}m
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        @if(!empty($acc->camp))
                                            <div style="font-size:12px; font-weight:600; color:#055160;">
                                                <i class="mdi mdi-tent"></i> Camp: {{ $acc->camp }}
                                            </div>
                                        @endif
                                        @if(!empty($acc->arafat))
                                            <div style="font-size:11px; color:#664d03; margin-top:2px;">
                                                <strong>Arafat:</strong> {{ $acc->arafat }}
                                            </div>
                                        @endif
                                        @if(empty($acc->camp) && empty($acc->arafat))
                                            <span style="color:var(--muted)">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($acc->sharing || $acc->sharing_type)
                                            <div style="font-size:12px;"><strong>Sharing:</strong> {{ ucfirst($acc->sharing_type ?? $acc->sharing) }}</div>
                                        @endif
                                        @if($acc->bedding)
                                            <div style="font-size:11px; color:var(--muted);">Bedding: {{ $acc->bedding }}</div>
                                        @endif
                                        @if(empty($acc->sharing) && empty($acc->sharing_type) && empty($acc->bedding))
                                            <span style="color:var(--muted)">—</span>
                                        @endif
                                    </td>
                                    <td style="text-align:center">
                                        <strong>{{ $acc->nights ?? $acc->days ?? '—' }}</strong>
                                    </td>
                                    <td>
                                        @if($acc->check_in || $acc->check_out)
                                            <div style="font-size:11px;">
                                                <strong>In:</strong> {{ $acc->check_in ? \Carbon\Carbon::parse($acc->check_in)->format('d M Y') : '—' }}
                                            </div>
                                            <div style="font-size:11px;">
                                                <strong>Out:</strong> {{ $acc->check_out ? \Carbon\Carbon::parse($acc->check_out)->format('d M Y') : '—' }}
                                            </div>
                                        @elseif($acc->azizia_date)
                                            <div style="font-size:11px;">
                                                <strong>Azizia Date:</strong> {{ \Carbon\Carbon::parse($acc->azizia_date)->format('d M Y') }}
                                            </div>
                                        @else
                                            <span style="color:var(--muted)">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($acc->food_package)
                                            <div style="font-size:11px;"><i class="mdi mdi-silverware-fork-knife"></i> {{ $acc->food_package }}</div>
                                        @endif
                                        @if($acc->shuttle)
                                            <div style="font-size:11px; color:var(--muted);"><i class="mdi mdi-bus"></i> Shuttle: {{ $acc->shuttle }}</div>
                                        @endif
                                        @if(empty($acc->food_package) && empty($acc->shuttle))
                                            <span style="color:var(--muted)">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    @if($booking->package->maktabAddress && ($booking->package->maktabAddress->maktab_address || $booking->package->maktabAddress->office_address))
                        <div style="background: rgba(201,168,76,0.08); border-top: 1px solid rgba(201,168,76,0.2); padding: 10px 16px; font-size: 12px; display: flex; flex-wrap: wrap; gap: 20px;">
                            @if($booking->package->maktabAddress->maktab_address)
                                <div><strong style="color:var(--accent-dk);"><i class="mdi mdi-office-building-marker"></i> Maktab Address:</strong> {{ $booking->package->maktabAddress->maktab_address }}</div>
                            @endif
                            @if($booking->package->maktabAddress->office_address)
                                <div><strong style="color:var(--accent-dk);"><i class="mdi mdi-map-marker"></i> Office Address:</strong> {{ $booking->package->maktabAddress->office_address }}</div>
                            @endif
                        </div>
                    @endif
                </div>
            @endif

            {{-- Custom Booking Hotels --}}
            @if ($booking->hotels->count())
                <div class="info-card" style="margin-bottom: 16px;">
                    <div class="card-head">
                        <i class="mdi mdi-hotel"></i> Custom Booking Hotels
                        <span class="count-pill">{{ $booking->hotels->count() }}</span>
                    </div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Location</th>
                                <th>Hotel Name</th>
                                <th style="text-align:center">Nights</th>
                                <th>Room Type</th>
                                <th style="text-align:center">Rooms</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Voucher</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($booking->hotels as $hotel)
                                @php
                                    $lc = [
                                        'makkah' => ['rgba(201,168,76,0.12)', 'rgba(201,168,76,0.32)', '#7a5c18'],
                                        'madinah' => ['rgba(46,204,138,0.12)', 'rgba(46,204,138,0.32)', '#12845e'],
                                        'other' => ['rgba(0,0,0,0.03)', 'rgba(0,0,0,0.08)', 'var(--muted)'],
                                    ][$hotel->location] ?? ['rgba(0,0,0,0.03)', 'rgba(0,0,0,0.08)', 'var(--muted)'];
                                @endphp
                                <tr>
                                    <td><span class="pill"
                                            style="background:{{ $lc[0] }};border:1px solid {{ $lc[1] }};color:{{ $lc[2] }}">{{ ucfirst($hotel->location) }}</span>
                                    </td>
                                    <td><strong style="color:var(--text)">{{ $hotel->hotel_name }}</strong></td>
                                    <td style="text-align:center">{{ $hotel->no_of_nights }}</td>
                                    <td>
                                        <span class="fw-semibold">{{ ucfirst($hotel->room_type) }}</span>
                                        @if(strtolower(trim($hotel->room_type)) === 'sharing')
                                            <span class="badge" style="background:#e0f2fe; color:#0369a1; font-size:10px; margin-left:4px;">Sharing</span>
                                        @endif
                                    </td>
                                    <td style="text-align:center">
                                        <strong style="color:var(--text)">{{ $hotel->no_of_rooms }}</strong>
                                        @if(strtolower(trim($hotel->room_type)) === 'sharing' && ($hotel->male_beds > 0 || $hotel->female_beds > 0))
                                            <div style="font-size:11px; margin-top:3px; display:flex; justify-content:center; gap:4px;">
                                                @if($hotel->male_beds > 0)
                                                    <span class="badge" style="background:#e0f2fe; color:#0369a1; font-size:10px; font-weight:600;">
                                                        <i class="mdi mdi-gender-male"></i> {{ $hotel->male_beds }} M
                                                    </span>
                                                @endif
                                                @if($hotel->female_beds > 0)
                                                    <span class="badge" style="background:#fee2e2; color:#b91c1c; font-size:10px; font-weight:600;">
                                                        <i class="mdi mdi-gender-female"></i> {{ $hotel->female_beds }} F
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td>{{ $hotel->check_in ? \Carbon\Carbon::parse($hotel->check_in)->format('d M Y') : '—' }}
                                    </td>
                                    <td>{{ $hotel->check_out ? \Carbon\Carbon::parse($hotel->check_out)->format('d M Y') : '—' }}
                                    </td>
                                    <td>
                                        @if ($hotel->hotel_voucher)
                                            @php $hvIsPdf = Str::endsWith(strtolower($hotel->hotel_voucher), '.pdf'); @endphp
                                            <div class="doc-thumb-container"
                                                onclick="openDocModal('{{ getMediaUrl($hotel->hotel_voucher) }}', '{{ $hvIsPdf ? 'pdf' : 'image' }}', 'Hotel Voucher — {{ $hotel->hotel_name }}')">
                                                @if ($hvIsPdf)
                                                    <div class="pdf-badge"><i class="mdi mdi-file-pdf-box"></i>PDF</div>
                                                @else
                                                    <img src="{{ getMediaUrl($hotel->hotel_voucher) }}"
                                                        class="doc-thumb" alt="Hotel Voucher" onerror="this.onerror=null; this.src='{{ asset('assets/images/images.png') }}'">
                                                @endif
                                                <span class="doc-label">Voucher</span>
                                            </div>
                                        @else
                                            <span style="color:var(--muted)">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endif

        {{-- ================= 3. PASSENGER & TRANSPORT LOGISTICS ================= --}}
        <div class="section-label">Passengers & Personal Details</div>

        @if ($booking->persons->count())
            @foreach ($booking->persons as $paxIdx => $paxPerson)
            <div class="info-card" style="margin-bottom: 16px;">
                <div class="card-head">
                    <i class="mdi mdi-account"></i> {{ $paxIdx === 0 ? 'Main Passenger (Primary Applicant)' : 'Passenger #' . ($paxIdx + 1) }}: {{ $paxPerson->full_name ?: ($paxPerson->given_name . ' ' . $paxPerson->surname) }}
                </div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Passenger & Family</th>
                            <th>Passport & Personal Info</th>
                            <th>Contact & Location</th>
                            <th>Nominee & Bank Details</th>
                            <th>Documents</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="vertical-align:top;">
                                <div style="font-size:12px; line-height:1.4;">
                                    <strong style="color:var(--text); font-size:13px;">{{ $paxPerson->full_name ?: '—' }}</strong>
                                    @if($paxPerson->given_name || $paxPerson->surname)
                                        <div style="color:var(--muted); font-size:11px;">
                                            Given: {{ $paxPerson->given_name ?? '—' }} | Surname: {{ $paxPerson->surname ?? '—' }}
                                        </div>
                                    @endif
                                    @if($paxPerson->father_name)
                                        <div style="color:var(--muted); font-size:11px;">
                                            S/O, D/O, W/O: <strong>{{ $paxPerson->father_name }}</strong>
                                        </div>
                                    @endif
                                    @if($paxPerson->marital_status)
                                        <div style="font-size:11px;">
                                            <strong>Marital Status:</strong> {{ $paxPerson->marital_status }}
                                        </div>
                                    @endif
                                    @if($paxPerson->fiqa)
                                        <div style="font-size:11px;">
                                            <strong>Fiqa:</strong> {{ $paxPerson->fiqa }}
                                        </div>
                                    @endif
                                </div>
                            </td>
                            <td style="vertical-align:top;">
                                <div style="font-size:12px; line-height:1.4;">
                                    <div><strong>Pass #:</strong> <span class="badge bg-secondary" style="font-size:11px;">{{ $paxPerson->passport_number ?? '—' }}</span> ({{ $paxPerson->passport_type ?? 'P' }})</div>
                                    <div><strong>Issue:</strong> {{ $paxPerson->passport_issue_date ? \Carbon\Carbon::parse($paxPerson->passport_issue_date)->format('d M Y') : '—' }}</div>
                                    <div><strong>Expiry:</strong> {{ $paxPerson->passport_expiry_date ? \Carbon\Carbon::parse($paxPerson->passport_expiry_date)->format('d M Y') : '—' }}</div>
                                    <div>
                                        <strong>DOB:</strong> {{ $paxPerson->dob ? \Carbon\Carbon::parse($paxPerson->dob)->format('d M Y') : '—' }}
                                        @if($paxPerson->dob)
                                            <span class="badge bg-primary text-white ms-1" style="font-size:10px; padding:2px 7px; border-radius:10px; font-weight:600;"><i class="mdi mdi-cake-variant-outline me-1"></i>{{ \Carbon\Carbon::parse($paxPerson->dob)->age }} yrs</span>
                                        @endif
                                    </div>
                                    <div class="mt-1">
                                        @if($paxPerson->gender)
                                            <span class="badge bg-secondary" style="font-size:10px;">{{ ucfirst($paxPerson->gender) }}</span>
                                        @endif
                                        @if($paxPerson->blood_group)
                                            <span class="badge bg-danger" style="font-size:10px;">{{ $paxPerson->blood_group }}</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td style="vertical-align:top;">
                                <div style="font-size:12px; line-height:1.4;">
                                    <div><strong>CNIC:</strong> {{ $paxPerson->cnic ?? '—' }}</div>
                                    @if(!empty($paxPerson->hajj_app_no))
                                        <div><strong>Hajj App #:</strong> <span class="badge bg-primary text-white" style="font-size:11px;">{{ $paxPerson->hajj_app_no }}</span></div>
                                    @endif
                                    <div><strong>Phone:</strong> {{ $paxPerson->phone ?? '—' }}</div>
                                    @if($paxPerson->whatsapp_number)
                                        <div><strong>WhatsApp:</strong> {{ $paxPerson->whatsapp_number }}</div>
                                    @endif
                                    @if($paxPerson->email)
                                        <div><strong>Email:</strong> {{ $paxPerson->email }}</div>
                                    @endif
                                    <div><strong>Location:</strong> {{ implode(', ', array_filter([$paxPerson->tehsil, $paxPerson->district, $paxPerson->province, $paxPerson->city])) ?: '—' }}</div>
                                    @if($paxPerson->residential_address)
                                        <div style="font-size:11px;color:var(--muted);"><strong>Res:</strong> {{ $paxPerson->residential_address }}</div>
                                    @endif
                                    @if($paxPerson->postal_address)
                                        <div style="font-size:11px;color:var(--muted);"><strong>Postal:</strong> {{ $paxPerson->postal_address }}</div>
                                    @endif
                                </div>
                            </td>
                            <td style="vertical-align:top;">
                                <div style="font-size:12px; line-height:1.4;">
                                    <div style="font-weight:600; color:var(--gold-dk); margin-bottom:2px;">Nominee Details:</div>
                                    @if($paxPerson->nominee_name)
                                        <div><strong>Name:</strong> {{ $paxPerson->nominee_name }} ({{ $paxPerson->nominee_relation ?? 'Kin' }})</div>
                                        @if($paxPerson->nominee_cnic)<div><strong>CNIC:</strong> {{ $paxPerson->nominee_cnic }}</div>@endif
                                        @if($paxPerson->nominee_mobile)<div><strong>Mobile:</strong> {{ $paxPerson->nominee_mobile }}</div>@endif
                                    @else
                                        <div style="color:var(--muted)">—</div>
                                    @endif
                                    <div style="font-weight:600; color:var(--gold-dk); margin-top:6px; margin-bottom:2px;">Bank Account:</div>
                                    @if($paxPerson->bank_name || $paxPerson->account_number || $paxPerson->iban)
                                        @if($paxPerson->bank_name)<div><strong>Bank:</strong> {{ $paxPerson->bank_name }}</div>@endif
                                        @if($paxPerson->account_number)<div><strong>Acc/Title:</strong> {{ $paxPerson->account_number }}</div>@endif
                                        @if($paxPerson->iban)<div><strong>IBAN:</strong> <span style="font-family:monospace;font-size:11px;">{{ $paxPerson->iban }}</span></div>@endif
                                    @else
                                        <div style="color:var(--muted)">—</div>
                                    @endif
                                </div>
                            </td>
                            <td style="vertical-align:top;">
                                <div class="doc-previews">
                                    @if ($paxPerson->cnic_front)
                                        <div class="doc-thumb-container"
                                            onclick="openDocModal('{{ getMediaUrl($paxPerson->cnic_front) }}', '{{ Str::endsWith(strtolower($paxPerson->cnic_front), '.pdf') ? 'pdf' : 'image' }}', 'CNIC Front — {{ $paxPerson->full_name }}', '{{ route('booking.download-document', ['booking' => $booking->id, 'person' => $paxPerson->id, 'field' => 'cnic_front']) }}')">
                                            @if (Str::endsWith(strtolower($paxPerson->cnic_front), '.pdf'))
                                                <div class="pdf-badge"><i class="mdi mdi-file-pdf-box"></i>PDF</div>
                                            @else
                                                <img src="{{ getMediaUrl($paxPerson->cnic_front) }}" class="doc-thumb" alt="CNIC Front" onerror="this.onerror=null; this.src='{{ asset('assets/images/images.png') }}'">
                                            @endif
                                            <span class="doc-label">CNIC Front</span>
                                        </div>
                                    @endif

                                    @if ($paxPerson->cnic_back)
                                        <div class="doc-thumb-container"
                                            onclick="openDocModal('{{ getMediaUrl($paxPerson->cnic_back) }}', '{{ Str::endsWith(strtolower($paxPerson->cnic_back), '.pdf') ? 'pdf' : 'image' }}', 'CNIC Back — {{ $paxPerson->full_name }}', '{{ route('booking.download-document', ['booking' => $booking->id, 'person' => $paxPerson->id, 'field' => 'cnic_back']) }}')">
                                            @if (Str::endsWith(strtolower($paxPerson->cnic_back), '.pdf'))
                                                <div class="pdf-badge"><i class="mdi mdi-file-pdf-box"></i>PDF</div>
                                            @else
                                                <img src="{{ getMediaUrl($paxPerson->cnic_back) }}" class="doc-thumb" alt="CNIC Back" onerror="this.onerror=null; this.src='{{ asset('assets/images/images.png') }}'">
                                            @endif
                                            <span class="doc-label">CNIC Back</span>
                                        </div>
                                    @endif

                                    @if ($paxPerson->passport_photo)
                                        <div class="doc-thumb-container"
                                            onclick="openDocModal('{{ getMediaUrl($paxPerson->passport_photo) }}', '{{ Str::endsWith(strtolower($paxPerson->passport_photo), '.pdf') ? 'pdf' : 'image' }}', 'Passport — {{ $paxPerson->full_name }}', '{{ route('booking.download-document', ['booking' => $booking->id, 'person' => $paxPerson->id, 'field' => 'passport_photo']) }}')">
                                            @if (Str::endsWith(strtolower($paxPerson->passport_photo), '.pdf'))
                                                <div class="pdf-badge"><i class="mdi mdi-file-pdf-box"></i>PDF</div>
                                            @else
                                                <img src="{{ getMediaUrl($paxPerson->passport_photo) }}" class="doc-thumb" alt="Passport" onerror="this.onerror=null; this.src='{{ asset('assets/images/images.png') }}'">
                                            @endif
                                            <span class="doc-label">Passport</span>
                                        </div>
                                    @endif

                                    @if ($paxPerson->photo)
                                        <div class="doc-thumb-container"
                                            onclick="openDocModal('{{ getMediaUrl($paxPerson->photo) }}', '{{ Str::endsWith(strtolower($paxPerson->photo), '.pdf') ? 'pdf' : 'image' }}', 'Haji Photo — {{ $paxPerson->full_name }}', '{{ route('booking.download-document', ['booking' => $booking->id, 'person' => $paxPerson->id, 'field' => 'photo']) }}')">
                                            @if (Str::endsWith(strtolower($paxPerson->photo), '.pdf'))
                                                <div class="pdf-badge"><i class="mdi mdi-file-pdf-box"></i>PDF</div>
                                            @else
                                                <img src="{{ getMediaUrl($paxPerson->photo) }}" class="doc-thumb" alt="Haji Photo" onerror="this.onerror=null; this.src='{{ asset('assets/images/images.png') }}'">
                                            @endif
                                            <span class="doc-label">Haji Photo</span>
                                        </div>
                                    @endif

                                    @if ($paxPerson->medical_certificate)
                                        <div class="doc-thumb-container"
                                            onclick="openDocModal('{{ getMediaUrl($paxPerson->medical_certificate) }}', '{{ Str::endsWith(strtolower($paxPerson->medical_certificate), '.pdf') ? 'pdf' : 'image' }}', 'Medical Cert — {{ $paxPerson->full_name }}', '{{ route('booking.download-document', ['booking' => $booking->id, 'person' => $paxPerson->id, 'field' => 'medical_certificate']) }}')">
                                            @if (Str::endsWith(strtolower($paxPerson->medical_certificate), '.pdf'))
                                                <div class="pdf-badge"><i class="mdi mdi-file-pdf-box"></i>PDF</div>
                                            @else
                                                <img src="{{ getMediaUrl($paxPerson->medical_certificate) }}" class="doc-thumb" alt="Medical" onerror="this.onerror=null; this.src='{{ asset('assets/images/images.png') }}'">
                                            @endif
                                            <span class="doc-label">Medical Cert</span>
                                        </div>
                                    @endif

                                    @if (
                                        !$paxPerson->cnic_front &&
                                        !$paxPerson->cnic_back &&
                                        !$paxPerson->passport_photo &&
                                        !$paxPerson->photo &&
                                        !$paxPerson->medical_certificate)
                                        <span style="color:var(--muted)">—</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            @endforeach
        @endif

        {{-- Row: Flight Details & Transportation --}}
        @php
            $hasFlightDetails = $booking->departure_date || $booking->arrival_date || $booking->departure_flight || $booking->arrival_flight || $booking->departure_airline || $booking->arrival_airline;
            $hasTransports = $booking->transports->count() > 0;
        @endphp

        @if ($hasFlightDetails || $hasTransports)
            <div class="row-2col" style="margin-bottom: 16px;">
                @if ($hasFlightDetails)
                    <div class="info-card">
                        <div class="card-head"><i class="mdi mdi-airplane"></i> Flight Details</div>
                        @if ($booking->departure_date || $booking->arrival_date)
                            <div class="flight-route">
                                <div class="flight-city">
                                    <div class="city-code">{{ $booking->departure_flight ?? 'DEP' }}</div>
                                    <div class="city-date">
                                        {{ $booking->departure_date ? \Carbon\Carbon::parse($booking->departure_date)->format('d M Y') : '—' }}
                                        @if ($booking->departure_time)
                                            · {{ $booking->departure_time }}
                                        @endif
                                    </div>
                                </div>
                                <div class="flight-arrow">
                                    <i class="mdi mdi-airplane-takeoff" style="color:var(--gold);font-size:18px"></i>
                                    <div class="flight-line"></div>
                                    <div style="font-size:10px;color:var(--muted)">{{ $booking->airline ?? '' }}</div>
                                </div>
                                <div class="flight-city right">
                                    <div class="city-code">{{ $booking->arrival_flight ?? 'ARR' }}</div>
                                    <div class="city-date">
                                        {{ $booking->arrival_date ? \Carbon\Carbon::parse($booking->arrival_date)->format('d M Y') : '—' }}
                                        @if ($booking->arrival_time)
                                            · {{ $booking->arrival_time }}
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endif
                        <table class="info-table">
                            <tr>
                                <td>Dep. Airline</td>
                                <td>{{ $booking->departure_airline ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td>Dep. Flight #</td>
                                <td>{{ $booking->departure_flight ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td>Dep. PNR</td>
                                <td><strong style="color:var(--gold-dk)">{{ $booking->departure_pnr ?? '—' }}</strong></td>
                            </tr>
                            <tr>
                                <td>Departure</td>
                                <td>{{ $booking->departure_date ? \Carbon\Carbon::parse($booking->departure_date)->format('d M Y') : '—' }}
                                </td>
                            </tr>
                            <tr>
                                <td>Arr. Airline</td>
                                <td>{{ $booking->arrival_airline ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td>Arr. Flight #</td>
                                <td>{{ $booking->arrival_flight ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td>Arr. PNR</td>
                                <td><strong style="color:var(--gold-dk)">{{ $booking->arrival_pnr ?? '—' }}</strong></td>
                            </tr>
                            <tr>
                                <td>Return</td>
                                <td>{{ $booking->arrival_date ? \Carbon\Carbon::parse($booking->arrival_date)->format('d M Y') : '—' }}
                                </td>
                            </tr>
                            <tr>
                                <td>Flight Ticket</td>
                                <td>
                                    @if ($booking->flight_attachment)
                                        @php
                                            $fUrl = getMediaUrl($booking->flight_attachment);
                                            $fIsPdf = Str::endsWith(strtolower($booking->flight_attachment), '.pdf');
                                        @endphp
                                        <div class="doc-thumb-container"
                                            onclick="openDocModal('{{ $fUrl }}', '{{ $fIsPdf ? 'pdf' : 'image' }}', 'Flight Ticket')">
                                            @if ($fIsPdf)
                                                <div class="pdf-badge"><i class="mdi mdi-file-pdf-box"></i>PDF</div>
                                            @else
                                                <img src="{{ $fUrl }}" class="doc-thumb" alt="Flight Ticket" onerror="this.onerror=null; this.src='{{ asset('assets/images/images.png') }}'">
                                            @endif
                                            <span class="doc-label">Flight Ticket</span>
                                        </div>
                                    @else
                                        <span style="color:var(--muted)">Not Uploaded</span>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </div>
                @endif

                @if ($hasTransports)
                    <div class="info-card">
                        <div class="card-head"><i class="mdi mdi-bus"></i> Transportation <span
                                class="count-pill">{{ $booking->transports->count() }}</span></div>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Route</th>
                                    <th>Type</th>
                                    <th>Notes</th>
                                    <th>Ticket</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($booking->transports as $t)
                                    <tr>
                                        <td>{{ $t->route }}</td>
                                        <td><span class="pill"
                                                style="background:rgba(120,90,20,0.07);color:var(--muted);border:1px solid var(--border)">{{ ucfirst(str_replace('_', ' ', $t->transport_type)) }}</span>
                                        </td>
                                        <td>{{ $t->notes ?? '—' }}</td>
                                        <td>
                                            @if ($t->transport_ticket)
                                                @php
                                                    $ttUrl = getMediaUrl($t->transport_ticket);
                                                    $ttIsPdf = Str::endsWith(strtolower($t->transport_ticket), '.pdf');
                                                @endphp
                                                <div class="doc-thumb-container"
                                                    onclick="openDocModal('{{ $ttUrl }}', '{{ $ttIsPdf ? 'pdf' : 'image' }}', 'Transport Ticket — {{ $t->route }}')">
                                                    @if ($ttIsPdf)
                                                        <div class="pdf-badge"><i class="mdi mdi-file-pdf-box"></i>PDF
                                                        </div>
                                                    @else
                                                        <img src="{{ $ttUrl }}"
                                                            class="doc-thumb" alt="Transport Ticket" onerror="this.onerror=null; this.src='{{ asset('assets/images/images.png') }}'">
                                                    @endif
                                                    <span class="doc-label">Ticket</span>
                                                </div>
                                            @else
                                                <span style="color:var(--muted)">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif

        {{-- Visa Details --}}
        @if ($booking->visas->count())
            <div class="info-card" style="margin-bottom: 16px;">
                <div class="card-head"><i class="mdi mdi-passport"></i> Visa Details <span
                        class="count-pill">{{ $booking->visas->count() }}</span></div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Passport #</th>
                            <th>DOB</th>
                            <th>Send To</th>
                            <th>Status</th>
                            <th>Attachment</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($booking->visas as $visa)
                            @php
                                $vc = [
                                    'pending' => ['rgba(224,155,60,0.12)', 'rgba(224,155,60,0.32)', '#8a5c10'],
                                    'submitted' => [
                                        'rgba(201,168,76,0.12)',
                                        'rgba(201,168,76,0.32)',
                                        '#7a5c18',
                                    ],
                                    'approved' => ['rgba(46,204,138,0.12)', 'rgba(46,204,138,0.32)', '#12845e'],
                                    'rejected' => ['rgba(224,92,92,0.12)', 'rgba(224,92,92,0.32)', '#a02828'],
                                ] [$visa->status] ?? ['rgba(0,0,0,0.03)', 'rgba(0,0,0,0.08)', 'var(--muted)'];
                            @endphp
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><strong style="color:var(--text)">{{ $visa->given_name ?? '—' }}</strong>
                                </td>
                                <td>{{ $visa->passport_number ?? '—' }}</td>
                                <td>{{ $visa->date_of_birth ? \Carbon\Carbon::parse($visa->date_of_birth)->format('d M Y') : '—' }}
                                </td>
                                <td>{{ ucfirst($visa->send_to ?? '—') }}</td>
                                <td><span class="pill"
                                        style="background:{{ $vc[0] }};border:1px solid {{ $vc[1] }};color:{{ $vc[2] }}">{{ ucfirst($visa->status) }}</span>
                                </td>
                                <td>
                                    @if ($visa->visa_attachment)
                                        @php
                                            $vaUrl = getMediaUrl($visa->visa_attachment);
                                            $vaIsPdf = Str::endsWith(strtolower($visa->visa_attachment), '.pdf');
                                        @endphp
                                        <div class="doc-thumb-container"
                                            onclick="openDocModal('{{ $vaUrl }}', '{{ $vaIsPdf ? 'pdf' : 'image' }}', 'Visa — {{ $visa->given_name }}')">
                                            @if ($vaIsPdf)
                                                <div class="pdf-badge"><i class="mdi mdi-file-pdf-box"></i>PDF
                                                </div>
                                            @else
                                                <img src="{{ $vaUrl }}"
                                                    class="doc-thumb" alt="Visa" onerror="this.onerror=null; this.src='{{ asset('assets/images/images.png') }}'">
                                            @endif
                                            <span class="doc-label">Visa</span>
                                        </div>
                                    @else
                                        <span style="color:var(--muted)">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="section-label">Financial Summary</div>

        <div class="info-card cost-card costing-section" id="costingSection">
            <div class="card-head d-flex align-items-center justify-content-between" style="background:rgba(201,168,76,0.10);border-color:rgba(201,168,76,0.28)">
                <div><i class="mdi mdi-cash-multiple"></i> Costing Summary</div>
                @if ($booking->isFinalApproved() && (isCompanyUser() || (auth('web')->check() && auth('web')->user()->can('client_Transactions_create'))))
                    <a href="{{ route('transaction.create', ['booking_id' => $booking->id]) }}" class="btn btn-sm btn-primary no-print" style="font-size:12px; font-weight: 500; border-radius: 4px; padding: 4px 10px;">
                        <i class="mdi mdi-plus me-1"></i> Add Transaction
                    </a>
                @endif
            </div>
            <table class="cost-table">
                <tr>
                    <td>Package Cost</td>
                    <td></td>
                    <td>PKR {{ number_format($booking->package_cost, 0) }}</td>
                </tr>
                <tr>
                    <td>Extra Facilities Amount</td>
                    <td></td>
                    <td>PKR {{ number_format($booking->extra_facilities_amount ?? 0, 0) }}</td>
                </tr>
                @if($booking->extra_facilities_details)
                <tr>
                    <td colspan="3" style="font-size:11px;color:var(--muted);padding-top:0;padding-left:15px;font-style:italic;">
                        Details: {{ $booking->extra_facilities_details }}
                    </td>
                </tr>
                @endif
                @if(($booking->discount ?? 0) > 0)
                <tr>
                    <td style="color:var(--red)">
                        Discount
                        @if($booking->discount_reason)
                            <small class="text-muted">({{ $booking->discount_reason }})</small>
                        @endif
                    </td>
                    <td></td>
                    <td style="color:var(--red)">- PKR {{ number_format($booking->discount, 0) }}</td>
                </tr>
                @endif
                <tr class="cost-total">
                    <td style="color:var(--gold-dk)"><strong>Total Amount</strong></td>
                    <td></td>
                    <td style="color:var(--gold-dk)"><strong>PKR
                            {{ number_format($booking->total_amount, 0) }}</strong></td>
                </tr>
                <tr>
                    <td style="color:var(--green);font-weight:600">Total Received</td>
                    <td></td>
                    <td style="color:var(--green);font-weight:600">PKR {{ number_format($totalPaidAmount, 0) }}</td>
                </tr>
                <tr class="cost-total">
                    <td style="color:{{ $booking->balance > 0 ? 'var(--red)' : 'var(--green)' }};font-weight:700">
                        Balance Due</td>
                    <td></td>
                    <td
                        style="color:{{ $booking->balance > 0 ? 'var(--red)' : 'var(--green)' }};font-size:15px;font-weight:700">
                        PKR {{ number_format($booking->balance, 0) }}
                    </td>
                </tr>
                @if($booking->transactions && $booking->transactions->count() > 0)
                    <tr>
                        <td colspan="3" style="background:#f8f9fa;font-weight:bold;font-size:12px;color:var(--text-muted);text-transform:uppercase;padding:8px 12px;">Payment Transactions ({{ $booking->transactions->count() }})</td>
                    </tr>
                    <tr>
                        <td colspan="3" style="padding:0;">
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered mb-0" style="font-size:12px;">
                                    <thead class="bg-light">
                                        <tr>
                                            <th>#</th>
                                            <th>Date</th>
                                            <th>Mode</th>
                                            <th>Ref #</th>
                                            <th>Notes</th>
                                            <th>Status</th>
                                            <th>Proof</th>
                                            <th class="text-end">Amount (PKR)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($booking->transactions as $txn)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $txn->payment_date ? \Carbon\Carbon::parse($txn->payment_date)->format('d M, Y') : '-' }}</td>
                                                <td><span class="badge bg-secondary">{{ ucfirst(str_replace('_', ' ', $txn->payment_type)) }}</span></td>
                                                <td>{{ $txn->reference_number ?: '-' }}</td>
                                                <td>{{ $txn->notes ?: '-' }}</td>
                                                <td>
                                                    <span class="badge {{ $txn->status === 'confirmed' ? 'bg-success' : ($txn->status === 'pending' ? 'bg-warning text-dark' : 'bg-danger') }}">
                                                        {{ ucfirst($txn->status) }}
                                                    </span>
                                                </td>
                                                <td>
                                                    @if($txn->proof_of_payment)
                                                        @php
                                                            $txnProofUrl = getMediaUrl($txn->proof_of_payment);
                                                            $txnProofIsPdf = Str::endsWith(strtolower($txn->proof_of_payment), '.pdf');
                                                        @endphp
                                                        <a href="{{ $txnProofUrl }}" target="_blank" class="badge bg-info text-white text-decoration-none">
                                                            <i class="mdi {{ $txnProofIsPdf ? 'mdi-file-pdf-box' : 'mdi-file-image' }}"></i> Proof
                                                        </a>
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                                <td class="text-end fw-bold text-success">{{ number_format($txn->amount, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </td>
                    </tr>
                @elseif($booking->payment_mode || $booking->receipt_no || $booking->payment_proof)
                    <tr>
                        <td colspan="3" style="background:#f8f9fa;font-weight:bold;font-size:12px;color:var(--text-muted);text-transform:uppercase;padding:8px 12px;">Payment Details</td>
                    </tr>
                    @if($booking->payment_mode)
                        <tr>
                            <td><strong>Mode of Payment:</strong></td>
                            <td></td>
                            <td><span class="badge bg-secondary">{{ $booking->payment_mode }}</span></td>
                        </tr>
                    @endif
                    @if($booking->receipt_no)
                        <tr>
                            <td><strong>Receipt Number:</strong></td>
                            <td></td>
                            <td><strong>{{ $booking->receipt_no }}</strong></td>
                        </tr>
                    @endif
                    @if($booking->payment_proof)
                        <tr>
                            <td><strong>Proof of Payment:</strong></td>
                            <td></td>
                            <td>
                                @php
                                    $ppIsPdf = Str::endsWith(strtolower($booking->payment_proof), '.pdf');
                                    $ppUrl = getMediaUrl($booking->payment_proof);
                                    $ppDownloadUrl = route('booking.download-document', ['booking' => $booking->id, 'person' => 0, 'field' => 'payment_proof']);
                                @endphp
                                <div class="doc-thumb-container" style="width: 110px; cursor: pointer; text-align: center; display: inline-flex; flex-direction: column; align-items: center;"
                                    onclick="openDocModal('{{ $ppUrl }}', '{{ $ppIsPdf ? 'pdf' : 'image' }}', 'Proof of Payment', '{{ $ppDownloadUrl }}')">
                                    @if ($ppIsPdf)
                                        <div class="pdf-badge" style="width: 100px; height: 65px; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                                            <i class="mdi mdi-file-pdf-box" style="font-size: 24px;"></i>
                                            <span style="font-size: 9px; margin-top: 2px;">PDF Proof</span>
                                        </div>
                                    @else
                                        <img src="{{ $ppUrl }}" class="doc-thumb" style="width: 100px; height: 65px; object-fit: cover; border-radius: 4px;" alt="Payment Proof" onerror="this.onerror=null; this.src='{{ asset('assets/images/images.png') }}'">
                                    @endif
                                    <div class="doc-label" style="margin-top: 4px; font-size: 10px; font-weight: 600;">Payment Proof</div>
                                </div>
                            </td>
                        </tr>
                    @endif
                @endif
            </table>
            <div class="cost-hidden-msg">
                <i class="mdi mdi-eye-off-outline"
                    style="font-size:32px;color:var(--border);display:block;margin-bottom:8px"></i>
                Costing is hidden — will not appear in PDF
            </div>
        </div>

    </div>

    <script>
       
        function openDocModal(url, type, title, downloadUrl) {
            var overlay = document.getElementById('docModalOverlay');
            var body = document.getElementById('docModalBody');
            var titleEl = document.getElementById('docModalTitle');
            var iconEl = document.getElementById('docModalIcon');
            var downloadBtn = document.getElementById('docModalDownload');

            titleEl.textContent = title || 'Document';
            downloadBtn.href = downloadUrl || url;

            if (downloadUrl) {
                downloadBtn.removeAttribute('download');
            } else {
                var fname = (title || 'document').replace(/[^a-z0-9\-_. ]/gi, '').replace(/\s+/g, '-');
                var ext = url.split('.').pop().split('?')[0];
                downloadBtn.setAttribute('download', fname + '.' + ext);
            }

            var isPdfType = (type === 'pdf') || (url && url.toLowerCase().split('?')[0].endsWith('.pdf'));
            if (isPdfType) {
                iconEl.className = 'mdi mdi-file-pdf-box';
                body.innerHTML = '<iframe src="' + url + '" style="width:100%;height:70vh;border:none;border-radius:6px;background:#fff;"></iframe>';
            } else {
                iconEl.className = 'mdi mdi-file-image';
                body.innerHTML = '<img src="' + url + '" alt="' + (title || 'document') + '">';
            }

            overlay.classList.add('show');
            document.body.style.overflow = 'hidden';
        }

        function closeDocModal() {
            var overlay = document.getElementById('docModalOverlay');
            overlay.classList.remove('show');
            document.getElementById('docModalBody').innerHTML = '';
            document.body.style.overflow = '';
        }

        function closeDocModalOnOverlay(e) {
            if (e.target.id === 'docModalOverlay') {
                closeDocModal();
            }
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeDocModal();
                closePdfPreview();
            }
        });

        var costingVisible = true;

        function toggleCosting() {
            var s = document.getElementById('costingSection');
            var i = document.getElementById('toggleCostIcon');
            var t = document.getElementById('toggleCostText');
            if (costingVisible) {
                s.classList.add('costing-hidden');
                i.className = 'mdi mdi-eye-outline';
                t.textContent = 'Show Costing';
            } else {
                s.classList.remove('costing-hidden');
                i.className = 'mdi mdi-eye-off-outline';
                t.textContent = 'Hide Costing';
            }
            costingVisible = !costingVisible;
        }

        var lastPdfBlobUrl = null;
        var lastPdfFilename = 'booking.pdf';

        function buildPdfOptions() {
            var clientName = '{{ addslashes($booking->client->name ?? 'booking') }}';
            var filename = 'Gulf-Hajj-' + clientName.replace(/\s+/g, '-') + '.pdf';
            lastPdfFilename = filename;

            return {
                margin: [6, 6, 6, 6],
                filename: filename,
                image: {
                    type: 'jpeg',
                    quality: 0.97
                },
                html2canvas: {
                    scale: 2,
                    useCORS: true,
                    allowTaint: true,
                    backgroundColor: '#fdfaf4',
                    logging: false
                },
                jsPDF: {
                    unit: 'mm',
                    format: 'a4',
                    orientation: 'portrait'
                },
                pagebreak: {
                    mode: ['avoid-all', 'css', 'legacy']
                }
            };
        }

        function openPdfPreview() {
            var overlay = document.getElementById('pdfPreviewOverlay');
            var body = document.getElementById('pdfPreviewBody');
            var loading = document.getElementById('pdfPreviewLoading');

            overlay.classList.add('show');
            document.body.style.overflow = 'hidden';

            body.innerHTML = '';
            body.appendChild(loading);
            loading.style.display = 'flex';

            var streamUrl = "{{ route('booking.pdf', ['id' => $booking->id, 'stream' => 1]) }}";
            var iframe = document.createElement('iframe');
            iframe.src = streamUrl;
            iframe.style.width = '100%';
            iframe.style.height = '100%';
            iframe.style.border = 'none';

            iframe.onload = function() {
                loading.style.display = 'none';
            };

            body.innerHTML = '';
            body.appendChild(iframe);
        }

        function closePdfPreview() {
            var overlay = document.getElementById('pdfPreviewOverlay');
            overlay.classList.remove('show');
            document.body.style.overflow = '';
        }

        function downloadPDFFromPreview() {
            window.location.href = "{{ route('booking.pdf', $booking->id) }}";
        }

        function downloadPDF() {
            window.location.href = "{{ route('booking.pdf', $booking->id) }}";
        }
    </script>

</body>

</html>
