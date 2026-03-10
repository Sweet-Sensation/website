<?php
require_once __DIR__ . '/../private/vendor/autoload.php';

use App\Database;

// Load Env
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../private/');
$dotenv->load();

try {
    $db = new Database();
    $pdo = $db->connect();

    $code = $_GET['code'] ?? null;

    if (!$code) {
        die("Certificate code is required.");
    }

    // Fetch certificate details
    $stmt = $pdo->prepare("
        SELECT c.certificate_code, c.issued_at, u.name as user_name, crs.title as course_title 
        FROM certificates c
        JOIN users u ON c.user_id = u.id
        JOIN courses crs ON c.course_id = crs.id
        WHERE c.certificate_code = ?
    ");
    $stmt->execute([$code]);
    $cert = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cert) {
        die("Invalid certificate code.");
    }

    $dateFormatted = date('F j, Y', strtotime($cert['issued_at']));
    $instructorName = 'Sweet Sensation Team';
} catch (\Exception $e) {
    die("An error occurred while loading the certificate. Details for debugging: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate of Completion - <?= htmlspecialchars($cert['user_name']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Inter:wght@300;400;600&family=Pinyon+Script&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet" />
    <style>
        :root {
            --tc: #c05a41;
            --tc-dark: #a24b37;
            --cream: #fdfaf1;
            --bark: #4a3b34;
            --wheat: #e8d8c3;
            --gold: #d4af37;
        }

        body {
            background-color: #2c2420;
            display: flex;
            flex-direction: column;
            align-items: center;
            /* Remove justify-content center so scroll view top isn't cut off if too tall */
            min-height: 100vh;
            margin: 0;
            padding: 40px 20px;
            font-family: 'Inter', sans-serif;
            color: var(--bark);
        }

        .action-bar {
            margin-bottom: 24px;
            display: flex;
            gap: 16px;
            flex-wrap: wrap; /* allow wrapping on small phones */
            justify-content: center;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            border-radius: 8px;
            font-family: 'Inter', sans-serif;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s;
            border: none;
            font-size: 14px;
        }

        .btn-primary {
            background-color: var(--tc);
            color: #fff;
            box-shadow: 0 4px 15px rgba(192, 90, 65, 0.3);
        }

        .btn-primary:hover {
            background-color: var(--tc-dark);
            transform: translateY(-2px);
        }

        .btn-outline {
            background-color: transparent;
            color: #fff;
            border: 1px solid rgba(255,255,255,0.2);
        }

        .btn-outline:hover {
            background-color: rgba(255,255,255,0.1);
        }

        /* Responsive Scroll Container */
        .scroll-wrapper {
            width: 100%;
            max-width: 1000px;
            overflow-x: auto;
            position: relative;
            display: flex;
            justify-content: flex-start;
            flex-grow: 1; /* take up vertical space so we can vertical center if tall enough */
            -webkit-overflow-scrolling: touch; /* smooth scrolling on iOS */
        }
        
        @media (min-width: 850px) {
            .scroll-wrapper {
                justify-content: center;
                align-items: center; 
            }
        }

        /* Certificate Container */
        .certificate-wrapper {
            background: #fff;
            padding: 24px;
            width: 100%;
            min-width: 800px; /* Force minimum width to prevent squishing */
            max-width: 1000px;
            aspect-ratio: 1.414 / 1; /* ISO A series ratio roughly */
            box-shadow: 0 20px 50px rgba(0,0,0,0.5);
            position: relative;
            box-sizing: border-box;
            display: flex;
            flex-shrink: 0; /* Ensures the flex children downsize correctly or dont */
        }

        .certificate-inner {
            border: 2px solid var(--wheat);
            padding: 4px;
            width: 100%;
            height: 100%;
            box-sizing: border-box;
            display: flex;
        }

        .certificate-content {
            border: 1px solid var(--wheat);
            background: linear-gradient(135deg, var(--cream) 0%, #fff 100%);
            width: 100%;
            height: 100%;
            box-sizing: border-box;
            position: relative;
            padding: 60px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            justify-content: center;
            overflow: hidden;
        }

        /* Decorative Corners */
        .corner {
            position: absolute;
            width: 100px;
            height: 100px;
            border: 3px solid var(--gold);
            opacity: 0.3;
        }
        .corner-tl { top: 20px; left: 20px; border-right: none; border-bottom: none; }
        .corner-tr { top: 20px; right: 20px; border-left: none; border-bottom: none; }
        .corner-bl { bottom: 20px; left: 20px; border-right: none; border-top: none; }
        .corner-br { bottom: 20px; right: 20px; border-left: none; border-top: none; }

        /* Brand Logo/Icon */
        .brand-logo {
            font-size: 48px;
            color: var(--tc);
            margin-bottom: 20px;
        }

        .header-text {
            font-family: 'Inter', sans-serif;
            font-weight: 600;
            letter-spacing: 0.3em;
            text-transform: uppercase;
            color: var(--gold);
            font-size: 14px;
            margin-bottom: 30px;
        }

        h1 {
            font-family: 'Playfair Display', serif;
            font-size: 56px;
            font-weight: 700;
            color: var(--bark);
            margin: 0 0 40px;
            line-height: 1.1;
        }

        .presented-to {
            font-family: 'Inter', sans-serif;
            font-style: italic;
            font-size: 18px;
            color: #666;
            margin-bottom: 20px;
        }

        h2 {
            font-family: 'Pinyon Script', cursive;
            font-size: 72px;
            color: var(--tc);
            margin: 0 0 20px;
            line-height: 1;
        }

        .for-completing {
            font-family: 'Inter', sans-serif;
            font-size: 16px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            margin-bottom: 10px;
        }

        h3 {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            font-weight: 700;
            color: var(--bark);
            margin: 0 0 60px;
        }

        .footer-metrics {
            display: flex;
            justify-content: space-between;
            width: 100%;
            margin-top: auto;
            padding: 0 40px;
            box-sizing: border-box;
        }

        .signature-block {
            text-align: center;
            width: 250px;
        }

        .signature-line {
            border-bottom: 1px solid var(--bark);
            margin-bottom: 8px;
            height: 40px;
            display: flex;
            align-items: flex-end;
            justify-content: center;
        }

        .signature-font {
            font-family: 'Pinyon Script', cursive;
            font-size: 36px;
            color: var(--bark);
            line-height: 0.8;
            opacity: 0.8;
        }

        .signature-title {
            font-family: 'Inter', sans-serif;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: #888;
        }

        .seal {
            position: absolute;
            bottom: 60px;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 100px;
            background: radial-gradient(circle, var(--gold) 0%, #b8952b 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            border: 2px dashed rgba(255,255,255,0.5);
            outline: 2px solid var(--gold);
            outline-offset: 4px;
        }

        .seal-inner {
            color: #fff;
            text-transform: uppercase;
            font-family: 'Inter', sans-serif;
            font-size: 9px;
            font-weight: 700;
            text-align: center;
            letter-spacing: 0.1em;
            line-height: 1.4;
        }

        .certificate-id {
            position: absolute;
            bottom: 20px;
            right: 20px;
            font-family: 'Inter', sans-serif;
            font-size: 10px;
            color: #aaa;
        }

        /* Background Pattern */
        .bg-pattern {
            position: absolute;
            inset: 0;
            background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23c05a41' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
            opacity: 0.5;
            pointer-events: none;
        }

        /* --- Print Styles --- */
        @media print {
            @page {
                size: A4 landscape;
                margin: 0;
            }
            body {
                background: none;
                padding: 0;
                display: block;
            }
            .scroll-wrapper {
                overflow: visible !important;
                display: block !important;
            }
            .action-bar {
                display: none;
            }
            .certificate-wrapper {
                box-shadow: none;
                width: 297mm;
                height: 210mm;
                max-width: none;
                aspect-ratio: auto;
            }
            .certificate-content {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
        
        @media (max-width: 1024px) {
            .certificate-wrapper {
                font-size: 0.8em;
                padding: 12px;
            }
            h1 { font-size: 32px; margin-bottom: 20px; }
            h2 { font-size: 48px; }
            h3 { font-size: 20px; margin-bottom: 30px; }
            .certificate-content { padding: 30px; }
            .seal { width: 70px; height: 70px; bottom: 40px; }
            .seal-inner { font-size: 7px; }
            .signature-block { width: 150px; }
            .signature-font { font-size: 24px; }
        }
    </style>
</head>
<body>

    <div class="action-bar">
        <button onclick="window.print()" class="btn btn-primary">
            <span class="material-icons-round">print</span>
            Print / Save PDF
        </button>
        <a href="dashboard.php" class="btn btn-outline">
            <span class="material-icons-round">arrow_back</span>
            Back to Dashboard
        </a>
    </div>

    <div class="scroll-wrapper">
        <div class="certificate-wrapper" id="certificate">
            <div class="certificate-inner">
                <div class="certificate-content">
                    <div class="bg-pattern"></div>
                    
                    <div class="corner corner-tl"></div>
                    <div class="corner corner-tr"></div>
                    <div class="corner corner-bl"></div>
                    <div class="corner corner-br"></div>

                    <div class="brand-logo">
                        <span class="material-icons-round" style="font-size: inherit;">cake</span>
                    </div>

                    <div class="header-text">Sweet Sensation Academy</div>

                    <h1>Certificate of Completion</h1>

                    <div class="presented-to">This is proudly presented to</div>

                    <h2><?= htmlspecialchars($cert['user_name']) ?></h2>

                    <div class="for-completing">For successfully completing the course</div>

                    <h3><?= htmlspecialchars($cert['course_title']) ?></h3>

                    <div class="footer-metrics">
                        <div class="signature-block">
                            <div class="signature-line">
                                <span style="font-family: 'Inter', sans-serif; font-size: 14px; color: var(--bark);"><?= $dateFormatted ?></span>
                            </div>
                            <div class="signature-title">Date of Completion</div>
                        </div>

                        <div class="signature-block">
                            <div class="signature-line">
                                <span class="signature-font"><?= htmlspecialchars($instructorName) ?></span>
                            </div>
                            <div class="signature-title">Course Instructor</div>
                        </div>
                    </div>

                    <div class="seal">
                        <div class="seal-inner">
                            Official<br>Certified<br>Graduate
                        </div>
                    </div>

                    <div class="certificate-id">
                        ID: <?= htmlspecialchars($cert['certificate_code']) ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
