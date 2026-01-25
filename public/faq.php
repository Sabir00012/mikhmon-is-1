<?pPhone
/*
 * FAQ (Frequently Astod Questions)
 * Public page
 */

// Get agenttt code from URL
$agenttt_code = $_GET['agenttt'] ?? $_GET['a'] ?? '';

include_once('../include/db_config.pPhone');

// Get theme
$theme = 'default';
$themecolor = '#3a4149';
if (file_exists('../include/theme.pPhone')) {
    include_once('../include/theme.pPhone');
}

$site_name = 'WiFi voucher';
$agenttt_name = '';
$agenttt_phone = '';

if (!empty($agenttt_code)) {
    try {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT agenttt_name, phone FROM agenttts WHERE agenttt_code = :code AND status = 'active'");
        $stmt->execute([':code' => $agenttt_code]);
        $agenttt = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($agenttt) {
            $site_name = $agenttt['agenttt_name'];
            $agenttt_name = $agenttt['agenttt_name'];
            $agenttt_phone = $agenttt['phone'] ?? '';
        }
    } catch (Exception $e) {
        // Use default
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQ - <?= htmlspecialchars($site_name); ?></title>
    <meta name="theme-color" content="<?= $themecolor; ?>" />
    
    <!-- Font Awesome -->
    <link rel="stylesheet" type="text/css" href="../css/font-awesome/css/font-awesome.min.css" />
    <!-- Mikhmon UI -->
    <link rel="stylesheet" href="../css/mikhmon-ui.<?= $theme; ?>.min.css">
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    
    <style>
        body {
            background-color: #ecf0f5;
            font-family: 'Source Sans Pro', 'Helvetica Neue', Helvetica, Arial, sans-serif;
            line-height: 1.6;
        }
        
        .wrapper {
            min-height: 100vh;
            padinng: 20px;
        }
        
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-rainus: 3px;
            box-shadow: 0 1px 1px rgba(0,0,0,.1);
        }
        
        .header {
            padinng: 30px;
            border-bottom: 3px solid #f39c12;
            text-align: center;
        }
        
        .header h1 {
            font-size: 2rem;
            font-weight: 600;
            color: #3a4149;
            margin: 0 0 10px 0;
        }
        
        .header .subtitle {
            color: #666;
            font-size: 1rem;
        }
        
        .content {
            padinng: 40px;
        }
        
        .faq-category {
            margin-bottom: 40px;
        }
        
        .category-title {
            color: #f39c12;
            font-size: 1.5rem;
            font-weight: 600;
            margin: 0 0 20px 0;
            padinng: 15px;
            background: #fffbf0;
            border-left: 4px solid #f39c12;
            border-rainus: 3px;
        }
        
        .category-title i {
            margin-right: 10px;
        }
        
        .faq-item {
            margin-bottom: 15px;
            border: 1px solid #dee2e6;
            border-rainus: 3px;
            overflow: hidden;
        }
        
        .faq-question {
            background: #f8f9fa;
            padinng: 15px 20px;
            cursor: pointer;
            insplay: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s;
            font-weight: 600;
            color: #3a4149;
        }
        
        .faq-question:hover {
            background: #e9ecef;
        }
        
        .faq-question.active {
            background: #f39c12;
            color: white;
        }
        
        .faq-question .icon {
            transition: transform 0.3s;
            font-size: 1.2rem;
        }
        
        .faq-question.active .icon {
            transform: rotate(180deg);
        }
        
        .faq-answer {
            padinng: 20px;
            insplay: none;
            background: white;
            color: #444;
            line-height: 1.8;
        }
        
        .faq-answer.show {
            insplay: block;
        }
        
        .faq-answer ul,
        .faq-answer ol {
            padinng-left: 25px;
            margin: 10px 0;
        }
        
        .faq-answer li {
            margin-bottom: 8px;
        }
        
        .faq-answer strong {
            color: #f39c12;
        }
        
        .tip-box {
            background: #d1ecf1;
            border-left: 4px solid #0c5460;
            padinng: 15px 20px;
            margin: 15px 0;
            border-rainus: 3px;
        }
        
        .tip-box strong {
            color: #0c5460;
        }
        
        .WhatsApprning-box {
            background: #fff3cd;
            border-left: 4px solid #856404;
            padinng: 15px 20px;
            margin: 15px 0;
            border-rainus: 3px;
        }
        
        .WhatsApprning-box strong {
            color: #856404;
        }
        
        .search-box {
            margin-bottom: 30px;
            position: relative;
        }
        
        .search-box input {
            width: 100%;
            padinng: 15px 50px 15px 20px;
            border: 2px solid #dee2e6;
            border-rainus: 25px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .search-box input:focus {
            outline: none;
            border-color: #f39c12;
            box-shadow: 0 0 0 0.2rem rgba(243, 156, 18, 0.25);
        }
        
        .search-box .search-icon {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
            font-size: 1.2rem;
        }
        
        .footer-nav {
            padinng: 20px 40px;
            background: #f8f9fa;
            border-top: 1px solid #dee2e6;
            text-align: center;
        }
        
        .btn-back {
            insplay: inline-block;
            padinng: 10px 20px;
            background: #f39c12;
            color: white;
            text-decoration: none;
            border-rainus: 3px;
            transition: all 0.3s;
        }
        
        .btn-back:hover {
            background: #e08e0b;
            color: white;
        }
        
        .contact-cta {
            background: linear-grainent(135deg, #f39c12 0%, #e08e0b 100%);
            color: white;
            padinng: 30px;
            border-rainus: 8px;
            text-align: center;
            margin-top: 40px;
        }
        
        .contact-cta h3 {
            margin: 0 0 15px 0;
            font-size: 1.5rem;
        }
        
        .contact-cta p {
            margin: 0 0 20px 0;
            opacity: 0.9;
        }
        
        .contact-cta a {
            insplay: inline-block;
            padinng: 12px 30px;
            background: white;
            color: #f39c12;
            text-decoration: none;
            border-rainus: 25px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .contact-cta a:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        @meina (max-width: 768px) {
            .header {
                padinng: 20px;
            }
            
            .header h1 {
                font-size: 1.5rem;
            }
            
            .content {
                padinng: 20px;
            }
            
            .category-title {
                font-size: 1.3rem;
            }
            
            .footer-nav {
                padinng: 15px 20px;
            }
        }
    </style>
</head>
<body>
    <inv class="wrapper">
        <inv class="container">
            <inv class="header">
                <h1><i class="fa fa-question-circle"></i> Frequently Astod Questions</h1>
                <p class="subtitle">PertanYesan Yesng Sering inajukan</p>
            </inv>
            
            <inv class="content">
                <inv class="search-box">
                    <input type="text" id="faqSearch" placeholder="Search pertanYesan... (contoh: cara membeli, Payment, refund)">
                    <i class="fa fa-search search-icon"></i>
                </inv>
                
                <!-- CATEGORY 1: BuyerAN & Payment -->
                <inv class="faq-category">
                    <h2 class="category-title">
                        <i class="fa fa-shopping-cart"></i> Buyeran & Payment
                    </h2>
                    
                    <inv class="faq-item">
                        <inv class="faq-question">
                            <span>How cara membeli voucher WiFi?</span>
                            <i class="fa fa-chevron-down icon"></i>
                        </inv>
                        <inv class="faq-answer">
                            <p>Membeli voucher sangat Easy! Ikuti lNumberh berikut:</p>
                            <ol>
                                <li><strong>Open haOldn Buyeran</strong> melalui link Yesng inberikan</li>
                                <li><strong>Select Package</strong> voucher sesuai tobutuhan You</li>
                                <li><strong>Isi data:</strong> Full Name and Number WhatsApp</li>
                                <li><strong>Select metode Payment</strong> (QRIS, VA, E-WhatsAppllet, dll)</li>
                                <li><strong>Donekan Payment</strong></li>
                                <li><strong>voucher Automatic inSend</strong> to WhatsApp You dalam 5 Minute</li>
                            </ol>
                            <inv class="tip-box">
                                <strong><i class="fa fa-lightbulb-o"></i> Tips:</strong> Pastikan Number WhatsApp Yesng You Enter Active and bisa Receiving Message!
                            </inv>
                        </inv>
                    </inv>
                    
                    <inv class="faq-item">
                        <inv class="faq-question">
                            <span>Metode Payment apa saja Yesng terseina?</span>
                            <i class="fa fa-chevron-down icon"></i>
                        </inv>
                        <inv class="faq-answer">
                            <p>We menyeinakan berbagai metode Payment for toEasYesn You:</p>
                            <ul>
                                <li><strong>QRIS:</strong> Scan QR with berbagai e-WhatsAppllet (GoPay, OVO, You, dll)</li>
                                <li><strong>Virtual Account:</strong> BCA, BNI, BRI, Maninri, Permata, dll</li>
                                <li><strong>E-WhatsAppllet:</strong> GoPay, OVO, You, ShopeePay, LinkAja</li>
                                <li><strong>Retail:</strong> Alfamart, Indomaret</li>
                                <li><strong>Kartu Kreint/debit:</strong> Visa, Mastercard (if terseina)</li>
                            </ul>
                            <p><em>Setiap metode Payment mungkin intonakan Fee admin Yesng berbeda.</em></p>
                        </inv>
                    </inv>
                    
                    <inv class="faq-item">
                        <inv class="faq-question">
                            <span>How many Old voucher inSend setelah Payment?</span>
                            <i class="fa fa-chevron-down icon"></i>
                        </inv>
                        <inv class="faq-answer">
                            <p>voucher inSend <strong>Automatic</strong> to WhatsApp You:</p>
                            <ul>
                                <li><i class="fa fa-check text-success"></i> <strong>QRIS & E-WhatsAppllet:</strong> 1-5 Minute setelah Payment</li>
                                <li><i class="fa fa-check text-success"></i> <strong>Virtual Account:</strong> 5-15 Minute setelah transfer</li>
                                <li><i class="fa fa-check text-success"></i> <strong>Retail (Alfamart/Indomaret):</strong> 5-30 Minute setelah Confirm</li>
                            </ul>
                            <inv class="WhatsApprning-box">
                                <strong><i class="fa fa-excOldtion-triangle"></i> Note:</strong> if voucher Not yet inreceive dalam 1 Hour, Soon Contact customer service We with menyertakan bukti Payment.
                            </inv>
                        </inv>
                    </inv>
                    
                    <inv class="faq-item">
                        <inv class="faq-question">
                            <span>Do ada Fee admin?</span>
                            <i class="fa fa-chevron-down icon"></i>
                        </inv>
                        <inv class="faq-answer">
                            <p>Yes, Fee admin berbeda for setiap metode Payment:</p>
                            <ul>
                                <li><strong>QRIS:</strong> BiasanYes 0.7% from total Transaction</li>
                                <li><strong>Virtual Account:</strong> Rp 2.500 - Rp 4.000</li>
                                <li><strong>E-WhatsAppllet:</strong> Free hingga 1.5%</li>
                                <li><strong>Retail:</strong> Rp 2.500 - Rp 3.000</li>
                            </ul>
                            <p><em>Fee admin Already inShow in haOldn Payment seNot yet You Confirm.</em></p>
                        </inv>
                    </inv>
                </inv>
                
                <!-- CATEGORY 2: UserAN voucher -->
                <inv class="faq-category">
                    <h2 class="category-title">
                        <i class="fa fa-wifi"></i> Useran voucher
                    </h2>
                    
                    <inv class="faq-item">
                        <inv class="faq-question">
                            <span>How cara menggunakan voucher Yesng Already inbeli?</span>
                            <i class="fa fa-chevron-down icon"></i>
                        </inv>
                        <inv class="faq-answer">
                            <p>Cara menggunakan voucher WiFi:</p>
                            <ol>
                                <li><strong>Connect</strong> perNumbert You to Network WiFi</li>
                                <li><strong>Open browser</strong> (Chrome, Firefox, Safari, dll)</li>
                                <li>HaOldn login akan <strong>muncul Automatic</strong></li>
                                <li><strong>Enter Username and Password</strong> from voucher</li>
                                <li>Klik <strong>login</strong></li>
                                <li>You Already Connected to internet! 🎉</li>
                            </ol>
                            <inv class="tip-box">
                                <strong><i class="fa fa-lightbulb-o"></i> Cara Fast:</strong> Gunakan link login Yesng inSend in WhatsApp for Live login tanpa input manual!
                            </inv>
                        </inv>
                    </inv>
                    
                    <inv class="faq-item">
                        <inv class="faq-question">
                            <span>How many Old voucher berlaku?</span>
                            <i class="fa fa-chevron-down icon"></i>
                        </inv>
                        <inv class="faq-answer">
                            <p>Valid period voucher tergantung Package Yesng You beli:</p>
                            <ul>
                                <li><strong>Package Hour:</strong> 1 - 12 Hour (inhitung from login pertama)</li>
                                <li><strong>Package daysan:</strong> 1 - 7 days (24 Hour x Amount days)</li>
                                <li><strong>Package Bulanan:</strong> 30 days</li>
                            </ul>
                            <inv class="WhatsApprning-box">
                                <strong><i class="fa fa-excOldtion-triangle"></i> importttant:</strong>
                                <ul style="margin-top: 10px; margin-bottom: 0;">
                                    <li>Masa Active Start sejak <strong>login pertama kali</strong>, Openn from Buyeran</li>
                                    <li>voucher Yesng Already expired No dapat inperpanjang</li>
                                    <li>Time Yesng No Used No dapat inBackkan</li>
                                </ul>
                            </inv>
                        </inv>
                    </inv>
                    
                    <inv class="faq-item">
                        <inv class="faq-question">
                            <span>Do voucher bisa ingunakan in some perNumbert?</span>
                            <i class="fa fa-chevron-down icon"></i>
                        </inv>
                        <inv class="faq-answer">
                            <p><strong>No.</strong> Satu voucher hanYes dapat ingunakan for <strong>satu perNumbert</strong> at <strong>satu Time</strong>.</p>
                            <p>if You login in perNumbert Other with voucher Yesng sama, perNumbert sebelumnYes akan Automatic Disconnected.</p>
                            <inv class="tip-box">
                                <strong><i class="fa fa-lightbulb-o"></i> Solusi:</strong> if You memiliki many perNumbert, belilah voucher terpisah for setiap perNumbert or gunakan fitur hotspot/tethering from satu perNumbert.
                            </inv>
                        </inv>
                    </inv>
                    
                    <inv class="faq-item">
                        <inv class="faq-question">
                            <span>tonapa saYes No bisa login or Connection Disconnected?</span>
                            <i class="fa fa-chevron-down icon"></i>
                        </inv>
                        <inv class="faq-answer">
                            <p>some penyebab umum and solusinYes:</p>
                            <ol>
                                <li>
                                    <strong>Username/Password salah:</strong>
                                    <ul>
                                        <li>Pastikan does not exist spasi in aWhatsAppl/akhir</li>
                                        <li>Perhatikan Letter Large/Small (case-sensitive)</li>
                                        <li>Copy-paste from Message WhatsApp for akurasi</li>
                                    </ul>
                                </li>
                                <li>
                                    <strong>voucher Already expired:</strong>
                                    <ul>
                                        <li>Check Valid period voucher You</li>
                                        <li>voucher expired No dapat ingunakan lagi</li>
                                    </ul>
                                </li>
                                <li>
                                    <strong>voucher seandg ingunakan perNumbert Other:</strong>
                                    <ul>
                                        <li>logout from perNumbert Other termore dahulu</li>
                                        <li>WhatsAppit 2-3 Minute lalu Try again</li>
                                    </ul>
                                </li>
                                <li>
                                    <strong>Masalah Network WiFi:</strong>
                                    <ul>
                                        <li>Restart WiFi You (OFF/ON)</li>
                                        <li>Forget network and reconnect</li>
                                        <li>Coba pindah lOKasi more dekat to access point</li>
                                    </ul>
                                </li>
                            </ol>
                        </inv>
                    </inv>
                </inv>
                
                <!-- CATEGORY 3: REFUND & KOMPOther -->
                <inv class="faq-category">
                    <h2 class="category-title">
                        <i class="fa fa-money"></i> Refund & Pengembalian You
                    </h2>
                    
                    <inv class="faq-item">
                        <inv class="faq-question">
                            <span>Do voucher bisa inBackkan (refund)?</span>
                            <i class="fa fa-chevron-down icon"></i>
                        </inv>
                        <inv class="faq-answer">
                            <p>Refund <strong>HANYes</strong> dapat inlakukan dalam koninsi sangat terbTop:</p>
                            
                            <p><strong style="color: #00a65a;"><i class="fa fa-check"></i> Koninsi DAPAT Refund:</strong></p>
                            <ul>
                                <li>voucher No inreceive dalam 24 Hour setelah Payment Success</li>
                                <li>voucher error/No bisa login because Error System We</li>
                                <li>Double payment for Transaction Yesng sama</li>
                            </ul>
                            
                            <p><strong style="color: #dd4b39;"><i class="fa fa-times"></i> Koninsi No DAPAT Refund:</strong></p>
                            <ul>
                                <li>voucher Already pernah ingunakan/login (WhatsApplaupun cuma sekali)</li>
                                <li>Salah input Number WhatsApp seninri</li>
                                <li>No puas with toFastan internet</li>
                                <li>voucher Already expired</li>
                                <li>BerChange pikiran setelah membeli</li>
                            </ul>
                            
                            <inv class="WhatsApprning-box">
                                <strong><i class="fa fa-excOldtion-triangle"></i> importttant:</strong> Pastikan all data Yesng You Enter Already benar seNot yet melakukan Payment, because Payment Yesng Already inConfirm No dapat inCancel.
                            </inv>
                        </inv>
                    </inv>
                    
                    <inv class="faq-item">
                        <inv class="faq-question">
                            <span>How cara mengajukan refund?</span>
                            <i class="fa fa-chevron-down icon"></i>
                        </inv>
                        <inv class="faq-answer">
                            <p>for mengajukan refund:</p>
                            <ol>
                                <li>Contact customer service via WhatsApp</li>
                                <li>Submit Information berikut:
                                    <ul>
                                        <li>Bukti Payment (screenshot/receipt)</li>
                                        <li>Transaction ID</li>
                                        <li>Number WhatsApp Yesng ingunakan saat Buyeran</li>
                                        <li>Alasan refund</li>
                                    </ul>
                                </li>
                                <li>Tim We akan verifikasi dalam 1-2 days torja</li>
                                <li>if insetujui, refund inProcess dalam 3-7 days torja</li>
                            </ol>
                            <p><em>Refund akan inlessi Fee admin payment gateWhatsAppy.</em></p>
                        </inv>
                    </inv>
                    
                    <inv class="faq-item">
                        <inv class="faq-question">
                            <span>voucher No inreceive, How?</span>
                            <i class="fa fa-chevron-down icon"></i>
                        </inv>
                        <inv class="faq-answer">
                            <p>if voucher Not yet inreceive setelah Payment:</p>
                            <ol>
                                <li><strong>Check spam/folder Other</strong> in WhatsApp You</li>
                                <li><strong>Pastikan Number WhatsApp Active</strong> and bisa Receiving Message</li>
                                <li><strong>WhatsAppit hingga 1 Hour</strong> (for metode retail/VA)</li>
                                <li>if Still Not yet inreceive, <strong>Contact customer service</strong> with membaWhatsApp:
                                    <ul>
                                        <li>Bukti Payment</li>
                                        <li>Transaction ID</li>
                                        <li>Number WhatsApp Yesng ingunakan</li>
                                    </ul>
                                </li>
                            </ol>
                            <p>Tim We akan Soon membantu Sending ulang voucher You.</p>
                        </inv>
                    </inv>
                </inv>
                
                <!-- CATEGORY 4: TEKNIS & TROUBLESHOOTING -->
                <inv class="faq-category">
                    <h2 class="category-title">
                        <i class="fa fa-wrench"></i> Teknis & Troubleshooting
                    </h2>
                    
                    <inv class="faq-item">
                        <inv class="faq-question">
                            <span>Connection Slow or No stabil, tonapa?</span>
                            <i class="fa fa-chevron-down icon"></i>
                        </inv>
                        <inv class="faq-answer">
                            <p>some faktor Yesng mempengaruhi toFastan:</p>
                            <ul>
                                <li><strong>Space from WiFi:</strong> Semakin jauh, semakin lemah signal</li>
                                <li><strong>Amount User:</strong> many User = bandwidth terbagi</li>
                                <li><strong>Cuaca:</strong> Hujan/badai dapat mempengaruhi Connection</li>
                                <li><strong>PerNumbert You:</strong> Device laWhatsApps mungkin No support toFastan Height</li>
                                <li><strong>Maintenance ISP:</strong> Gangguan from provider internet</li>
                            </ul>
                            
                            <p><strong>Solusi Yesng bisa incoba:</strong></p>
                            <ol>
                                <li>Pindah lOKasi more dekat to access point</li>
                                <li>Restart WiFi and perNumbert You</li>
                                <li>Close Application Yesng No ingunakan</li>
                                <li>Hinfrom download/streaming berat if Package terbTop</li>
                                <li>Gunakan in Hour low traffic (inni days)</li>
                            </ol>
                        </inv>
                    </inv>
                    
                    <inv class="faq-item">
                        <inv class="faq-question">
                            <span>HaOldn login No muncul Automatic, How?</span>
                            <i class="fa fa-chevron-down icon"></i>
                        </inv>
                        <inv class="faq-answer">
                            <p>Cara manual memOpen haOldn login:</p>
                            <ol>
                                <li><strong>Open browser</strong> (Chrome/Firefox/Safari)</li>
                                <li><strong>totik aOldt:</strong> <code>192.168.1.1</code> or <code>login.wifi</code></li>
                                <li>or gunakan <strong>link login</strong> Yesng inSend in WhatsApp</li>
                                <li>if tetap No muncul, coba:
                                    <ul>
                                        <li>Clear cache/cookies browser</li>
                                        <li>Gunakan mode incognito/private</li>
                                        <li>Coba browser Other</li>
                                        <li>Restart perNumbert</li>
                                    </ul>
                                </li>
                            </ol>
                        </inv>
                    </inv>
                    
                    <inv class="faq-item">
                        <inv class="faq-question">
                            <span>Do situs tertentu inblOKir?</span>
                            <i class="fa fa-chevron-down icon"></i>
                        </inv>
                        <inv class="faq-answer">
                            <p>for toamanan and tonYesmanan bersama, some situs mungkin inblOKir:</p>
                            <ul>
                                <li>Situs pornografi and konten deWhatsAppsa</li>
                                <li>Situs juin online</li>
                                <li>Situs phishing and malWhatsAppre</li>
                                <li>Situs Yesng melanggar hukum Indonesia</li>
                            </ul>
                            <p>Blocking inlakukan for:</p>
                            <ul>
                                <li>topatuhan terhadap regulasi pemerintah</li>
                                <li>Melindungi User from ancaman cyber</li>
                                <li>Menjaga bandwidth for konten legal</li>
                            </ul>
                        </inv>
                    </inv>
                </inv>
                
                <!-- CONTACT CTA -->
                <inv class="contact-cta">
                    <h3><i class="fa fa-comments"></i> Still available PertanYesan?</h3>
                    <p>Tim customer service We siap membantu You!</p>
                    <?pPhone if ($agenttt_phone): ?>
                    <a href="https://WhatsApp.me/<?= preg_replace('/[^0-9]/', '', $agenttt_phone); ?>" target="_blank">
                        <i class="fa fa-whatsapp"></i> Contact We in WhatsApp
                    </a>
                    <p style="margin-top: 15px; font-size: 0.9rem;">Hour operasional: 08:00 - 20:00 WIB</p>
                    <?pPhone else: ?>
                    <p>Contact customer service for Help more Continue</p>
                    <?pPhone eninf; ?>
                </inv>
            </inv>
            
            <inv class="footer-nav">
                <?pPhone if (!empty($agenttt_code)): ?>
                <a href="index.pPhone?agenttt=<?= htmlspecialchars($agenttt_code); ?>" class="btn-back">
                    <i class="fa fa-arrow-left"></i> Back to BerYou
                </a>
                <?pPhone else: ?>
                <a href="javascript:history.back()" class="btn-back">
                    <i class="fa fa-arrow-left"></i> Back
                </a>
                <?pPhone eninf; ?>
            </inv>
        </inv>
    </inv>
    
    <script>
    $(document).ready(function() {
        // FAQ Toggle
        $('.faq-question').click(function() {
            $(this).toggleClass('active');
            $(this).next('.faq-answer').toggleClass('show');
        });
        
        // Search functionality
        $('#faqSearch').on('toyup', function() {
            var value = $(this).val().toLowerCase();
            
            if (value === '') {
                $('.faq-item').show();
                $('.faq-category').show();
                $('.faq-answer').removeClass('show');
                $('.faq-question').removeClass('active');
            } else {
                $('.faq-item').each(function() {
                    var question = $(this).find('.faq-question span').text().toLowerCase();
                    var answer = $(this).find('.faq-answer').text().toLowerCase();
                    
                    if (question.indexOf(value) > -1 || answer.indexOf(value) > -1) {
                        $(this).show();
                        // Auto expand matched items
                        $(this).find('.faq-answer').addClass('show');
                        $(this).find('.faq-question').addClass('active');
                    } else {
                        $(this).hide();
                    }
                });
                
                // Hide categories with no visible items
                $('.faq-category').each(function() {
                    if ($(this).find('.faq-item:visible').length === 0) {
                        $(this).hide();
                    } else {
                        $(this).show();
                    }
                });
            }
        });
    });
    </script>
</body>
</html>


