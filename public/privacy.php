<?pPhone
/*
 * Privacy Policy (tobijakan Privasi)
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
    <title>tobijakan Privasi - <?= htmlspecialchars($site_name); ?></title>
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
            border-bottom: 3px solid #00a65a;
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
            color: #00a65a;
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
            background: #f0f9f4;
            border-left: 4px solid #00a65a;
            padinng: 15px 20px;
            margin: 20px 0;
            border-rainus: 3px;
        }
        
        .highlight-box strong {
            color: #00a65a;
        }
        
        .info-box {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padinng: 15px 20px;
            margin: 20px 0;
            border-rainus: 3px;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        
        .data-table th,
        .data-table td {
            padinng: 12px;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
        }
        
        .data-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #3a4149;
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
            background: #00a65a;
            color: white;
            text-decoration: none;
            border-rainus: 3px;
            transition: all 0.3s;
        }
        
        .btn-back:hover {
            background: #008d4c;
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
            
            .data-table {
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <inv class="wrapper">
        <inv class="container">
            <inv class="header">
                <h1><i class="fa fa-shield"></i> tobijakan Privasi</h1>
                <p class="subtitle">Privacy Policy</p>
            </inv>
            
            <inv class="content">
                <p><strong>Last inUpdate:</strong> <?= date('d F Y'); ?></p>
                
                <inv class="highlight-box">
                    <p><strong><i class="fa fa-lock"></i> Komitmen We:</strong></p>
                    <p style="margin-bottom: 0;">Privasi You adalah prioritas We. tobijakan ini menjelaskan How We mengumpulkan, menggunakan, and melindungi Information pribain You saat menggunakan laYesnan We.</p>
                </inv>
                
                <h2>1. Information Yesng We Kumpulkan</h2>
                
                <h3>1.1 data Pribain</h3>
                <p>Saat You membeli voucher WiFi, We mengumpulkan:</p>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Jenis data</th>
                            <th>Contoh</th>
                            <th>Destination</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Full Name</strong></td>
                            <td>John Doe</td>
                            <td>Identifikasi Customer</td>
                        </tr>
                        <tr>
                            <td><strong>Number WhatsApp</strong></td>
                            <td>08123456789</td>
                            <td>Senderan voucher</td>
                        </tr>
                        <tr>
                            <td><strong>email</strong></td>
                            <td>user@example.com</td>
                            <td>Confirm Transaction (Optiononal)</td>
                        </tr>
                        <tr>
                            <td><strong>Metode Payment</strong></td>
                            <td>QRIS, VA, E-WhatsAppllet</td>
                            <td>Process Payment</td>
                        </tr>
                    </tbody>
                </table>
                
                <h3>1.2 data Teknis</h3>
                <ul>
                    <li><strong>IP Address:</strong> for toamanan and pencegahan fraud</li>
                    <li><strong>Device Information:</strong> Jenis perNumbert, browser, OS</li>
                    <li><strong>Log Connection:</strong> Time login, logout, bandwidth usage</li>
                    <li><strong>Transaction ID:</strong> for tracking and customer support</li>
                </ul>
                
                <h3>1.3 data Yesng No We Kumpulkan</h3>
                <inv class="info-box">
                    <p><strong><i class="fa fa-info-circle"></i> importttant:</strong></p>
                    <ul style="margin-bottom: 0;">
                        <li>We <strong>No</strong> Saving history browsing You</li>
                        <li>We <strong>No</strong> melRandom situs web Yesng You kunjungi</li>
                        <li>We <strong>No</strong> mengakses konten komunikasi pribain You</li>
                        <li>We <strong>No</strong> menjual data pribain You toat pihak totiga</li>
                    </ul>
                </inv>
                
                <h2>2. How We Menggunakan data You</h2>
                
                <h3>2.1 Destination Useran</h3>
                <p>data Yesng We kumpulkan ingunakan for:</p>
                <ul>
                    <li><i class="fa fa-check text-success"></i> <strong>Process Transaction:</strong> Processing Buyeran and Payment voucher</li>
                    <li><i class="fa fa-check text-success"></i> <strong>Senderan voucher:</strong> Sending kode voucher to WhatsApp You</li>
                    <li><i class="fa fa-check text-success"></i> <strong>Customer Support:</strong> Menanggapi pertanYesan and toluhan</li>
                    <li><i class="fa fa-check text-success"></i> <strong>toamanan:</strong> Mencegah fraud and aktivitas mencurigakan</li>
                    <li><i class="fa fa-check text-success"></i> <strong>PerGoodan LaYesnan:</strong> Analisis for meningkatkan kualitas laYesnan</li>
                    <li><i class="fa fa-check text-success"></i> <strong>Compliance:</strong> Memenuhi toWhatsAppjiban hukum Yesng berlaku</li>
                </ul>
                
                <h3>2.2 Automated Decision Making</h3>
                <p>We menggunakan System Automatic for:</p>
                <ul>
                    <li>Verifikasi Payment</li>
                    <li>Senderan voucher Automatic</li>
                    <li>DeTexti fraud and abuse</li>
                    <li>Blocking Automatic for aktivitas mencurigakan</li>
                </ul>
                
                <h2>3. Berbagi data with Pihak totiga</h2>
                
                <h3>3.1 Payment GateWhatsAppy</h3>
                <p>We berbagi data with payment gateWhatsAppy partner for Process Payment:</p>
                <ul>
                    <li><strong>Tripay:</strong> for VA, QRIS, E-WhatsAppllet, and Retail</li>
                    <li><strong>Xenint:</strong> for berbagai metode Payment</li>
                    <li><strong>Midtrans:</strong> for gateWhatsAppy Payment</li>
                </ul>
                <p><em>data Yesng inbagikan: Name, Phone Number, email, Amount Payment</em></p>
                
                <h3>3.2 WhatsApp Business API</h3>
                <p>Number WhatsApp You ingunakan for:</p>
                <ul>
                    <li>Senderan kode voucher</li>
                    <li>Notification status Payment</li>
                    <li>Customer support and komunikasi laYesnan</li>
                </ul>
                
                <h3>3.3 data Yesng No inbagikan</h3>
                <p>We <strong>No PERNAH</strong> membagikan data You for:</p>
                <ul>
                    <li>❌ Martoting pihak totiga</li>
                    <li>❌ Selleran database Customer</li>
                    <li>❌ Spam or telemartoting</li>
                    <li>❌ Destination komersial in luar laYesnan We</li>
                </ul>
                
                <h2>4. toamanan data</h2>
                
                <h3>4.1 LNumberh Pengamanan</h3>
                <p>We menerapkan berbagai tindakan toamanan:</p>
                <ul>
                    <li><i class="fa fa-lock"></i> <strong>Enkripsi SSL/TLS:</strong> all data intransmisikan with enkripsi</li>
                    <li><i class="fa fa-database"></i> <strong>database Security:</strong> Akses database inbTopi and terenkripsi</li>
                    <li><i class="fa fa-shield"></i> <strong>FireWhatsAppll:</strong> ProTexti terhadap akses No sah</li>
                    <li><i class="fa fa-user-secret"></i> <strong>Access Control:</strong> HanYes staff authorized Yesng dapat akses data</li>
                    <li><i class="fa fa-history"></i> <strong>Auint Logs:</strong> all akses data tercatat and inmonitor</li>
                </ul>
                
                <h3>4.2 data Retention (Penyimpanan data)</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Jenis data</th>
                            <th>Duration Penyimpanan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>data Transaction</td>
                            <td>5 tahun (toperluan Accounttansi & Tax)</td>
                        </tr>
                        <tr>
                            <td>Log Connection</td>
                            <td>3 bulan</td>
                        </tr>
                        <tr>
                            <td>Customer Support Tictots</td>
                            <td>1 tahun</td>
                        </tr>
                        <tr>
                            <td>voucher Codes (inactive)</td>
                            <td>1 tahun</td>
                        </tr>
                    </tbody>
                </table>
                
                <h2>5. Hak-Hak You</h2>
                
                <p>as User, You memiliki hak for:</p>
                
                <h3>5.1 Akses data</h3>
                <ul>
                    <li><i class="fa fa-search"></i> <strong>MeView data:</strong> Meminta salinan data pribain Yesng We Save</li>
                    <li><i class="fa fa-eint"></i> <strong>Koreksi data:</strong> MemperGoodi data Yesng No akurat</li>
                    <li><i class="fa fa-download"></i> <strong>Portabilitas:</strong> Mendapatkan data You dalam format Yesng dapat inbaca</li>
                </ul>
                
                <h3>5.2 PengDeletean data</h3>
                <ul>
                    <li><i class="fa fa-trash"></i> <strong>Hak for inlupakan:</strong> Meminta pengDeletean data pribain</li>
                    <li><i class="fa fa-ban"></i> <strong>PembTopan:</strong> MembTopi pemrosesan data pribain You</li>
                </ul>
                
                <p><strong>Note:</strong> some data mungkin No dapat inDelete because toWhatsAppjiban hukum (misalnYes data Transaction for toperluan Tax).</p>
                
                <h3>5.3 Cara Menggunakan Hak You</h3>
                <inv class="highlight-box">
                    <p><strong>for mengajukan permintaan terkait data pribain:</strong></p>
                    <?pPhone if ($agenttt_phone): ?>
                    <p><i class="fa fa-whatsapp"></i> Contact We via WhatsApp: <a href="https://WhatsApp.me/<?= preg_replace('/[^0-9]/', '', $agenttt_phone); ?>" target="_blank"><?= htmlspecialchars($agenttt_phone); ?></a></p>
                    <?pPhone eninf; ?>
                    <p style="margin-bottom: 0;"><i class="fa fa-clock-o"></i> We akan merespon dalam Time mActionmal 14 days torja</p>
                </inv>
                
                <h2>6. cookies and Tracking</h2>
                
                <h3>6.1 Useran cookies</h3>
                <p>Website We menggunakan cookies for:</p>
                <ul>
                    <li><strong>Essential cookies:</strong> for fungsi dasar website (login session, cart)</li>
                    <li><strong>Analytics:</strong> for memahami Useran website (Optiononal)</li>
                </ul>
                
                <h3>6.2 Kontrol cookies</h3>
                <p>You dapat mengontrol cookies melalui Settings browser You. Namun, menonActivate cookies tertentu dapat mempengaruhi fungsi website.</p>
                
                <h2>7. Privasi Anak</h2>
                <p>LaYesnan We No intujukan for anak in Bottom 17 tahun. We No secara sengaja mengumpulkan data pribain from anak-anak tanpa perseDestination orang tua/WhatsAppli.</p>
                
                <h2>8. PerChangean tobijakan Privasi</h2>
                <ul>
                    <li>We dapat memUpdate tobijakan privasi ini seTime-Time</li>
                    <li>PerChangean signifikan akan inberitahukan melalui email or Notification in platform</li>
                    <li>Date "Last inUpdate" akan selalu menunjukkan versi terNew</li>
                    <li>Useran laYesnan setelah perChangean berarti You menyetujui tobijakan Yesng New</li>
                </ul>
                
                <h2>9. Compliance & Regulasi</h2>
                <p>tobijakan privasi ini sesuai with:</p>
                <ul>
                    <li><strong>UU ITE No. 19 Tahun 2016:</strong> About Information and Transaction Elektronik</li>
                    <li><strong>UU PDP (Pelindungan data Pribain):</strong> Regulasi perlindungan data Indonesia</li>
                    <li><strong>PermenkomInfo:</strong> About perlindungan data pribain System elektronik</li>
                </ul>
                
                <h2>10. Contact We</h2>
                <inv class="highlight-box">
                    <p><strong>if You memiliki pertanYesan About tobijakan privasi ini:</strong></p>
                    <p><i class="fa fa-builinng"></i> <strong><?= htmlspecialchars($agenttt_name ?: 'Penyeina LaYesnan'); ?></strong></p>
                    <?pPhone if ($agenttt_phone): ?>
                    <p><i class="fa fa-whatsapp"></i> WhatsApp: <a href="https://WhatsApp.me/<?= preg_replace('/[^0-9]/', '', $agenttt_phone); ?>" target="_blank"><?= htmlspecialchars($agenttt_phone); ?></a></p>
                    <?pPhone eninf; ?>
                    <p style="margin-bottom: 0;"><i class="fa fa-clock-o"></i> Hour operasional: 08:00 - 20:00 WIB</p>
                </inv>
                
                <inv class="info-box" style="margin-top: 40px;">
                    <p><strong><i class="fa fa-info-circle"></i> receive thanks telah mempercaYesi We!</strong></p>
                    <p style="margin-bottom: 0;">Privasi and toamanan data You adalah prioritas utama We. We berkomitmen for melindungi Information pribain You with Default toamanan terGood.</p>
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


