<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap&family=Times+New+Roman,wght@0,400;0,700;1,400;1,700&display=swap');

        @page {
            margin: 0;
            size: A4;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
            margin: 0;
            padding: 0;
            color: #000;
            line-height: 1.5;
            background: #fdfdfd;
        }

        .page-wrapper {
            position: relative;
            width: 210mm;
            height: 297mm;
            margin: 0 auto;
            padding: 10mm 20mm;
            box-sizing: border-box;
            background: #fff;
            display: flex;
            flex-direction: column;
        }

        header,
        main,
        footer {
            position: relative;
            z-index: 10;
        }

        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 80%;
            z-index: 0;
            opacity: 0.25;
            pointer-events: none;
        }

        /* Header Styles */
        .header {
            position: relative;
            margin-bottom: 30px;
            padding-bottom: 5px;
            border-bottom: 2pt solid #f39200;
            /* Orange Line */
        }

        .header-top {
            display: table;
            width: 100%;
            margin-bottom: 2px;
        }

        .header-item {
            display: table-cell;
            vertical-align: bottom;
            font-size: 13px;
            font-weight: 600;
        }

        .header-email {
            text-align: left;
            width: 35%;
        }

        .header-logo {
            text-align: center;
            width: 30%;
        }

        .header-tel {
            text-align: right;
            width: 35%;
        }

        .header-logo img {
            height: 65px;
            display: inline-block;
        }

        /* Main Content Styles */
        .content {
            padding: 10px 0;
            flex-grow: 1;
        }

        .title {
            text-align: center;
            font-size: 24px;
            font-weight: 700;
            text-decoration: underline;
            margin: 10px 0 30px 0;
            text-transform: uppercase;
        }

        .meta-row {
            display: table;
            width: 100%;
            margin-bottom: 25px;
            font-size: 15px;
        }

        .meta-left {
            display: table-cell;
            width: 60%;
            line-height: 1.4;
        }

        .meta-right {
            display: table-cell;
            width: 40%;
            text-align: right;
            vertical-align: top;
        }

        p,
        .content-p {
            font-size: 16.5px;
            line-height: 1.52;
            margin-bottom: 14px;
            text-align: justify;
        }

        .skills-title {
            font-weight: 600;
            margin-bottom: 10px;
            font-size: 16px;
        }

        .skills-list {
            margin-left: 0;
            margin-bottom: 14px;
            font-size: 16px;
            line-height: 1.52;
            text-align: justify;
        }

        .skills-list .desc-para {
            font-size: 16px;
            line-height: 1.52;
            margin: 0 0 10px 0;
            text-align: justify;
        }

        .skills-list .desc-tech-line {
            font-size: 16px;
            line-height: 1.48;
            margin: 0 0 4px 16px;
            text-align: left;
        }

        .skills-list ul {
            margin-left: 35px;
            padding-left: 0;
        }

        .skills-list li {
            margin-bottom: 5px;
            font-size: 16px;
        }

        /* Signature Styles */
        .sig-container {
            margin-top: 20px;
            width: 250px;
        }

        .sig-line {
            border-top: 1px solid #000;
            margin-bottom: 8px;
            width: 100%;
        }

        .sig-name {
            font-weight: 700;
            font-size: 16px;
            margin-bottom: 2px;
        }

        .sig-title {
            font-size: 14px;
            font-weight: 500;
        }

        /* Footer Styles */
        .footer {
            margin-top: auto;
            text-align: center;
            padding-top: 20px;
        }

        .footer-line {
            border-top: 2pt solid #f39200;
            /* Orange Line */
            /* border-top: 1px solid #ddd; */
            margin-bottom: 15px;
        }

        .footer-content {
            font-size: 14px;
            color: #000;
            line-height: 1.4;
            font-weight: 700;
        }

        .footer-brand {
            font-weight: 700;
            color: #000;
            font-size: 15px;
        }

        .footer-link {
            color: #2808f8;
            text-decoration: none;
        }

        .system-remark {
            font-size: 10px;
            color: maroon;
            font-style: italic;
            margin-top: 10px;
            padding-top: 10px;
            display: block;
            text-align: right;
        }

        @media print {
            .page-wrapper {
                margin: 0;
                box-shadow: none;
            }
        }
    </style>
</head>

<body>
    <div class="page-wrapper">
        <img src="{{ $logo }}" class="watermark" alt="Watermark">
        <div class="header">
            <div class="header-top">
                <div class="header-item header-email">Email: info@techstrota.com </div>
                <div class="header-item header-logo">
                    <img src="{{ $logo }}" alt="TechStrota">
                </div>
                <div class="header-item header-tel">Tel: +91 81288 40055</div>
            </div>
        </div>

        <div class="content">
            @yield('content')
        </div>

        <div class="sig-container">
            <div class="sig-line"></div>
            <div class="sig-name">Mr. Badal Jamod</div>
            <div class="sig-title">CEO/CTO - Techstrota</div>
        </div>

        <div class="footer">
            <div class="footer-line"></div>
            <div class="footer-content">
                <span class="footer-brand">Techstrota</span> | <a href="https://www.techstrota.com"
                    class="footer-link">www.techstrota.com</a><br>
                503, Sterling Centre, R C Dutt Road, Near Fairfield Hotel, Alkapuri, Vadodara, Gujarat - 390007
            </div>
            <span class="system-remark">This is a system-generated document.</span>
        </div>
    </div>
</body>

</html>