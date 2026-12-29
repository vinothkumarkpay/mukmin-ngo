<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subject }}</title>
    <style>
        body {
            font-family: 'Roboto', 'Helvetica Neue', Helvetica, Arial, sans-serif;
            background-color: #f4f6f8;
            color: #333333;
            margin: 0;
            padding: 0;
            line-height: 1.6;
        }
        .email-wrapper {
            width: 100%;
            background-color: #f4f6f8;
            padding: 40px 0;
        }
        .email-container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid #e1e4e8;
        }
        .email-header {
            background-color: #6b2d4a;
            padding: 0;
            text-align: left;
        }
        .email-header-top {
            background: #ffffff;
            padding: 16px 30px 12px;
            border-bottom: 1px solid #e6e6e6;
        }
        .email-header-main {
            padding: 22px 30px 24px;
        }
        .email-header-logo {
            max-width: 165px;
            height: auto;
            display: block;
        }
        .email-header h1 {
            color: #ffffff;
            margin: 0 0 6px 0;
            font-size: 20px;
            font-weight: 500;
        }
        .email-header p {
            color: #f8e8ef;
            margin: 0;
            font-size: 15px;
            font-weight: 500;
        }
        .email-body {
            padding: 40px 30px;
        }
        .intro-text {
            font-size: 16px;
            margin-bottom: 24px;
            color: #4a5568;
        }
        .intro-text p {
            margin: 0 0 14px 0;
        }
        .section-title {
            font-size: 16px;
            font-weight: 700;
            color: #2d3748;
            margin: 0 0 12px 0;
        }
        .event-card {
            background: #fdf6f8;
            border: 1px solid #f0d9e3;
            border-radius: 8px;
            padding: 18px 20px;
            margin: 0 0 24px 0;
            color: #4a5568;
            font-size: 15px;
        }
        .event-card p {
            margin: 0 0 8px 0;
        }
        .event-card p:last-child {
            margin-bottom: 0;
        }
        .event-card a {
            color: #6b2d4a;
            text-decoration: none;
        }
        .sign-off {
            font-size: 16px;
            color: #4a5568;
            margin: 0 0 8px 0;
        }
        .email-footer {
            background-color: #f7fafc;
            padding: 20px 30px;
            text-align: center;
            font-size: 13px;
            color: #a0aec0;
            border-top: 1px solid #edf2f7;
        }
        .email-footer p {
            margin: 5px 0;
        }
        .email-footer a {
            color: #6b2d4a;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="email-wrapper">
        <div class="email-container">
            <div class="email-header">
                <div class="email-header-top">
                    <img class="email-header-logo" src="{{ isset($message) ? $message->embed(public_path('welfare/img/mukmin_logo.png')) : asset('welfare/img/mukmin_logo.png') }}" alt="MUKMIN Logo">
                </div>
                <div class="email-header-main">
                    <h1>The Sisterhood Collective 2026</h1>
                    <p>Thank you for rising together with us</p>
                </div>
            </div>

            <div class="email-body">
                <div class="intro-text">
                    <p>✨ THANK YOU FOR RISING TOGETHER WITH US ✨</p>
                    <p>Assalamualaikum and warm greetings, dear sisters,</p>
                    <p>The Sisterhood Collective 2026 was beautiful because you were there.</p>
                    <p>Thank you for giving us your Sunday, and for filling Asiana Grand Hall with so much warmth. Every conversation, every smile and every word of encouragement you shared made it a true celebration of women inspiring, supporting and uplifting one another.</p>
                    <p>We hope you went home with a full heart and a few new sisters to call your own. Please stay in touch with them, and with us. This sisterhood is only getting started.</p>
                </div>

                <p class="section-title">🌙 SAVE THE DATE: LET'S MEET AGAIN!</p>
                <div class="intro-text">
                    <p>We would love to have you with us at the 2nd SIRAT Global Forum 2027 (SGF2027), jointly organised by MUKMIN and the United Economic Forum (UEF). Mark your calendar, bring a sister along, and let's continue the journey together.</p>
                </div>
                <div class="event-card">
                    <p>📅 16 - 18 April 2027</p>
                    <p>📍 The Arch Galeries, Kuala Lumpur</p>
                    <p>🌐 <a href="https://siratglobalforum.com">siratglobalforum.com</a></p>
                    <p>📧 <a href="mailto:inquiries@siratglobalforum.com">inquiries@siratglobalforum.com</a></p>
                </div>

                <p class="sign-off">Until we meet again, thank you from the bottom of our hearts.</p>
                <p class="sign-off" style="margin-top: 20px;">With love and appreciation,</p>
                <p class="sign-off">MUKMIN Women &amp; Family Development Bureau<br>
                    <em>She Leads. Generations Rise.</em></p>
            </div>

            <div class="email-footer">
                <p>&copy; 2026 Pertubuhan Gabungan MUKMIN Nasional. All rights reserved.</p>
                <p>Support: <a href="tel:0143021800">{{ \App\Support\SisterhoodCollective::SUPPORT_PHONE }}</a></p>
            </div>
        </div>
    </div>
</body>
</html>
