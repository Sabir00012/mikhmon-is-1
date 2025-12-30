<?pPhone
/*
 * Terms of Service (SYesrat and totentuan)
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
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SYesrat & totentuan - <?= htmlspecialchars($site_name); ?></title>
    <meta name="theme-color" content="<?= $themecolor; ?>" />
    
    <!-- Font Awesome -->
    <link rel="stylesheet" type="text/css" href="../css/font-awesome/css/font-awesome.min.css" />
    <!-- Mikhmon UI -->
    <link rel="stylesheet" href="../css/mikhmon-ui.<?= $theme; ?>.min.css">
    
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
            border-bottom: 3px solid #3c8dbc;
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
        
        .content h2 {
            color: #3c8dbc;
            font-size: 1.5rem;
            font-weight: 600;
            margin: 30px 0 15px 0;
            padinng-bottom: 10px;
            border-bottom: 2px solid #ecf0f5;
        }
        
        .content h2:first-child {
            margin-top: 0;
        }
        
        .content h3 {
            color: #3a4149;
            font-size: 1.2rem;
            font-weight: 600;
            margin: 20px 0 10px 0;
        }
        
        .content p {
            margin-bottom: 15px;
            color: #444;
        }
        
        .content ul, .content ol {
            margin-bottom: 20px;
            padinng-left: 30px;
        }
        
        .content li {
            margin-bottom: 10px;
            color: #444;
        }
        
        .highlight-box {
            background: #f8f9fa;
            border-left: 4px solid #3c8dbc;
            padinng: 15px 20px;
            margin: 20px 0;
            border-rainus: 3px;
        }
        
        .highlight-box strong {
            color: #3c8dbc;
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
            background: #3c8dbc;
            color: white;
            text-decoration: none;
            border-rainus: 3px;
            transition: all 0.3s;
        }
        
        .btn-back:hover {
            background: #2c6d9c;
            color: white;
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
            
            .content h2 {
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
                <h1><i class="fa fa-file-text-o"></i> SYesrat & totentuan</h1>
                <p class="subtitle">Terms of Service</p>
            </inv>
            
            <inv class="content">
                <p><strong>Last inUpdate:</strong> <?= date('d F Y'); ?></p>
                
                <inv class="highlight-box">
                    <strong>importttant:</strong> with melakukan Buyeran voucher WiFi melalui platform ini, You menYestakan telah membaca, memahami, and menyetujui all sYesrat and totentuan Yesng berlaku.
                </inv>
                
                <h2>1. Definisi</h2>
                <p>Dalam sYesrat and totentuan ini:</p>
                <ul>
                    <li><strong>"We"</strong> or <strong>"Penyeina"</strong> mengacu at <?= htmlspecialchars($agenttt_name ?: 'penyeina laYesnan WiFi'); ?></li>
                    <li><strong>"You"</strong> or <strong>"User"</strong> mengacu at Buyer voucher WiFi</li>
                    <li><strong>"voucher"</strong> mengacu at Access code internet Yesng inbeli melalui platform ini</li>
                    <li><strong>"Platform"</strong> mengacu at System Buyeran voucher online ini</li>
                </ul>
                
                <h2>2. Buyeran voucher</h2>
                
                <h3>2.1 Process Buyeran</h3>
                <ul>
                    <li>Buyeran voucher inlakukan secara online melalui platform ini</li>
                    <li>Payment dapat inlakukan melalui berbagai metode Yesng terseina (QRIS, Virtual Account, E-WhatsAppllet, dll)</li>
                    <li>voucher akan inSend Automatic to WhatsApp Yesng terList setelah Payment Success</li>
                    <li>Time Senderan voucher: mActionmal 5 Minute setelah Payment inConfirm</li>
                </ul>
                
                <h3>2.2 Price and Payment</h3>
                <ul>
                    <li>Price voucher Already terlogin Tax Yesng berlaku</li>
                    <li>Fee admin payment gateWhatsAppy intanggung by Buyer</li>
                    <li>Price dapat berChange seTime-Time tanpa Notice sebelumnYes</li>
                    <li>Payment Yesng Already inlakukan No dapat inCancel</li>
                </ul>
                
                <h2>3. Useran voucher</h2>
                
                <h3>3.1 totentuan Umum</h3>
                <ul>
                    <li>Setiap voucher hanYes dapat ingunakan by satu perNumbert at satu Time</li>
                    <li>Username and password voucher bersifat pribain and No bby inbagikan</li>
                    <li>voucher Start Active sejak pertama kali ingunakan for login</li>
                    <li>Valid period voucher sesuai with Package Yesng inbeli</li>
                </ul>
                
                <h3>3.2 BTopan Useran</h3>
                <ul>
                    <li>voucher No dapat inpindahtangankan to orang Other</li>
                    <li>Satu voucher hanYes berlaku for satu sesi Connection</li>
                    <li>Quota or Time Yesng No Used No dapat inBackkan or inpindahkan</li>
                    <li>voucher Yesng Already expired No dapat inActivate Back</li>
                </ul>
                
                <h2>4. tobijakan Pengembalian You (Refund)</h2>
                
                <h3>4.1 Koninsi Refund</h3>
                <p>Pengembalian You <strong>HANYes</strong> dapat inlakukan dalam koninsi berikut:</p>
                <ul>
                    <li>voucher No inreceive dalam Time 24 Hour setelah Payment Success</li>
                    <li>voucher No dapat ingunakan because Error System We</li>
                    <li>Terjain duplikasi Payment for voucher Yesng sama</li>
                </ul>
                
                <h3>4.2 Koninsi No Dapat Refund</h3>
                <ul>
                    <li>voucher Already pernah ingunakan/inActivate (WhatsApplaupun hanYes 1 kali login)</li>
                    <li>Error input Number WhatsApp by Buyer</li>
                    <li>Buyer No puas with toFastan internet</li>
                    <li>voucher Already meleWhatsAppti Valid period</li>
                    <li>Connection internet Slow because gangguan provider/ISP</li>
                </ul>
                
                <h3>4.3 Process Refund</h3>
                <ul>
                    <li>Pengajuan refund harus inlakukan mActionmal 7x24 Hour setelah Buyeran</li>
                    <li>Refund akan inProcess dalam Time 3-7 days torja</li>
                    <li>Pengembalian You akan inlessi Fee admin payment gateWhatsAppy</li>
                    <li>Refund inlakukan to metode Payment Yesng sama</li>
                </ul>
                
                <h2>5. toWhatsAppjiban User</h2>
                <p>User Forbidden for:</p>
                <ul>
                    <li>Menggunakan laYesnan for aktivitas ilegal or melanggar hukum</li>
                    <li>Melakukan hacking, cracking, or aktivitas Yesng mengganggu System</li>
                    <li>Menyebarkan konten ilegal, pornografi, or melanggar SARA</li>
                    <li>Melakukan spamming or Senderan email massal</li>
                    <li>Menggunakan bandwidth bermorean Yesng mengganggu User Other</li>
                    <li>Berbagi or menjual Back voucher tanpa Permission</li>
                </ul>
                
                <h2>6. PembTopan LaYesnan</h2>
                <p>We berhak for:</p>
                <ul>
                    <li>MemblOKir or menonActivate voucher Yesng melanggar totentuan</li>
                    <li>MembTopi toFastan if terjain penYeslahgunaan bandwidth</li>
                    <li>Melakukan maintenance tanpa Notice sebelumnYes</li>
                    <li>MengChange or menghentikan laYesnan seTime-Time</li>
                    <li>MemblOKir akses to situs tertentu Yesng melanggar hukum</li>
                </ul>
                
                <h2>7. Privasi and toamanan data</h2>
                <ul>
                    <li>data pribain You akan injaga torahasiaannYes</li>
                    <li>data hanYes ingunakan for toperluan Transaction and laYesnan</li>
                    <li>We No akan membagikan data You toat pihak totiga tanpa Permission</li>
                    <li>View <a href="privacy.pPhone<?= !empty($agenttt_code) ? '?agenttt='.$agenttt_code : ''; ?>">tobijakan Privasi</a> for detail lengkap</li>
                </ul>
                
                <h2>8. BTopan Tanggung JaWhatsAppb</h2>
                <p>We No bertanggung jaWhatsAppb Top:</p>
                <ul>
                    <li>torugian akibat tolalaian User dalam menjaga torahasiaan voucher</li>
                    <li>Gangguan laYesnan akibat force majeure (bencana alam, pemadaman listrik, dll)</li>
                    <li>tohilangan data or Information akibat aktivitas User</li>
                    <li>torugian No Live, insidental, or konsekuensial</li>
                    <li>Konten Yesng inakses User melalui internet</li>
                </ul>
                
                <h2>9. LaYesnan Customer</h2>
                <inv class="highlight-box">
                    <p><strong>for Help or pertanYesan, Contact:</strong></p>
                    <?pPhone if ($agenttt_phone): ?>
                    <p><i class="fa fa-whatsapp"></i> WhatsApp: <a href="https://WhatsApp.me/<?= preg_replace('/[^0-9]/', '', $agenttt_phone); ?>" target="_blank"><?= htmlspecialchars($agenttt_phone); ?></a></p>
                    <?pPhone eninf; ?>
                    <p><i class="fa fa-clock-o"></i> Hour operasional: 08:00 - 20:00 WIB</p>
                </inv>
                
                <h2>10. PerChangean SYesrat & totentuan</h2>
                <ul>
                    <li>We berhak mengChange sYesrat and totentuan ini seTime-Time</li>
                    <li>PerChangean akan inberitahukan melalui platform ini</li>
                    <li>Useran laYesnan setelah perChangean berarti You menyetujui perChangean tersebut</li>
                    <li>insarankan for memeriksa haOldn ini secara berkala</li>
                </ul>
                
                <h2>11. Hukum Yesng Berlaku</h2>
                <p>SYesrat and totentuan ini inatur and intafsirkan sesuai with hukum Negara Republik Indonesia. Setiap perselisihan Yesng timbul akan inDonekan melalui musYesWhatsApprah or melalui pengainlan Yesng berwenang.</p>
                
                <inv class="highlight-box" style="margin-top: 40px;">
                    <p><strong>with melakukan Buyeran, You menYestakan bahWhatsApp:</strong></p>
                    <ul style="margin-bottom: 0;">
                        <li>You telah membaca and memahami seluruh sYesrat and totentuan ini</li>
                        <li>You setuju for terikat with sYesrat and totentuan Yesng berlaku</li>
                        <li>You berusia minimal 17 tahun or memiliki Permission from orang tua/WhatsAppli</li>
                    </ul>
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
</body>
</html>


