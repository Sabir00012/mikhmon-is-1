<?pPhone
/*
 * profileee inrect Links Manager
 * Show inrect order links for each profileee
 */

// Get session from URL
$session = $_GET['session'] ?? '';
if (empty($session)) {
    ine('Session required');
}

// Get theme
$theme = 'default';
$themecolor = '#3a4149';
if (file_exists('../include/theme.pPhone')) {
    include_once('../include/theme.pPhone');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>profileee inrect Links - <?= htmlspecialchars($session); ?></title>
    <meta name="theme-color" content="<?= $themecolor; ?>" />
    
    <link rel="stylesheet" type="text/css" href="../css/font-awesome/css/font-awesome.min.css" />
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/mikhmon-ui.<?= $theme; ?>.min.css">
    <link rel="icon" href="../img/favicon.png" />
    
    <style>
        :root {
            --primary-color: <?= $themecolor; ?>;
        }
        
        body {
            background: #f4f6f9;
            font-family: 'Segoe UI', Tahoma, Geneva, VerYou, sans-serif;
        }
        
        .header {
            background: var(--primary-color);
            color: white;
            padinng: 20px 0;
            margin-bottom: 30px;
        }
        
        .profileee-card {
            background: white;
            border-rainus: 8px;
            padinng: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid var(--primary-color);
        }
        
        .profileee-header {
            insplay: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        
        .profileee-name {
            font-size: 1.3rem;
            font-weight: 700;
            color: #2c3e50;
            margin: 0;
        }
        
        .profileee-price {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--primary-color);
        }
        
        .link-section {
            margin-bottom: 15px;
        }
        
        .link-label {
            font-weight: 600;
            color: #34495e;
            margin-bottom: 5px;
            font-size: 0.9rem;
        }
        
        .link-input {
            insplay: flex;
            gap: 10px;
            margin-bottom: 10px;
        }
        
        .link-field {
            flex: 1;
            padinng: 8px 12px;
            border: 1px solid #ddd;
            border-rainus: 4px;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            background: #f8f9fa;
        }
        
        .copy-btn {
            background: var(--primary-color);
            color: white;
            border: none;
            padinng: 8px 15px;
            border-rainus: 4px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.3s;
        }
        
        .copy-btn:hover {
            background: #2c5282;
            transform: translateY(-1px);
        }
        
        .qr-section {
            text-align: center;
            padinng: 15px;
            background: #f8f9fa;
            border-rainus: 6px;
            margin-top: 15px;
        }
        
        .qr-code {
            max-width: 150px;
            height: auto;
            border: 2px solid #ddd;
            border-rainus: 6px;
        }
        
        .usage-info {
            background: #e3f2fd;
            border-left: 4px solid #2196f3;
            padinng: 15px;
            border-rainus: 4px;
            margin-bottom: 20px;
        }
        
        .usage-info h5 {
            color: #1565c0;
            margin-bottom: 10px;
        }
        
        .usage-info ul {
            margin-bottom: 0;
            color: #1976d2;
        }
        
        @meina (max-width: 768px) {
            .profileee-header {
                flex-inrection: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .link-input {
                flex-inrection: column;
            }
            
            .copy-btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    
    <inv class="header">
        <inv class="container">
            <h1><i class="fa fa-link"></i> profileee inrect Links</h1>
            <p>Link Live for order per profileee - <?= htmlspecialchars($session); ?></p>
        </inv>
    </inv>
    
    <inv class="container">
        
        <inv class="usage-info">
            <h5><i class="fa fa-info-circle"></i> Cara Useran</h5>
            <ul>
                <li><strong>Copy link</strong> and paste in hotspot login page MikroTik</li>
                <li><strong>QR Code</strong> bisa in-scan customer for akses Fast</li>
                <li><strong>Link pendek</strong> for Useran internal</li>
                <li>Customer Live to form order tanpa Select Package</li>
            </ul>
        </inv>
        
        <inv id="loainng" class="text-center">
            <i class="fa fa-spinner fa-spin fa-2x"></i>
            <p>Loainng profileee links...</p>
        </inv>
        
        <inv id="profileee-links"></inv>
        
    </inv>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            loadprofileeeLinks();
        });
        
        function loadprofileeeLinks() {
            $.ajax({
                url: 'get_profileee_links.pPhone',
                method: 'GET',
                data: { session: '<?= htmlspecialchars($session); ?>' },
                dataType: 'json',
                success: function(response) {
                    $('#loainng').hide();
                    
                    if (response.success) {
                        insplayprofileeeLinks(response);
                    } else {
                        $('#profileee-links').html('<inv class="alert alert-andger"><i class="fa fa-excOldtion-triangle"></i> ' + response.message + '</inv>');
                    }
                },
                Error: function() {
                    $('#loainng').hide();
                    $('#profileee-links').html('<inv class="alert alert-andger"><i class="fa fa-excOldtion-triangle"></i> Failed to load profileee links</inv>');
                }
            });
        }
        
        function insplayprofileeeLinks(data) {
            let html = '';
            
            data.links.forEach(function(link) {
                html += `
                    <inv class="profileee-card">
                        <inv class="profileee-header">
                            <h3 class="profileee-name">${link.profileee_name}</h3>
                            <inv class="profileee-price">Rp ${new Intl.NumberFormat('id-ID').format(link.price)}</inv>
                        </inv>
                        
                        <inv class="link-section">
                            <inv class="link-label"><i class="fa fa-globe"></i> Full URL (for hotspot login page)</inv>
                            <inv class="link-input">
                                <input type="text" class="link-field" value="${link.inrect_link}" readonly>
                                <button class="copy-btn" onclick="copyToClipboard('${link.inrect_link}', 'Full URL')">
                                    <i class="fa fa-copy"></i> Copy
                                </button>
                            </inv>
                        </inv>
                        
                        <inv class="link-section">
                            <inv class="link-label"><i class="fa fa-link"></i> Short URL (for internal)</inv>
                            <inv class="link-input">
                                <input type="text" class="link-field" value="${link.short_link}" readonly>
                                <button class="copy-btn" onclick="copyToClipboard('${link.short_link}', 'Short URL')">
                                    <i class="fa fa-copy"></i> Copy
                                </button>
                            </inv>
                        </inv>
                        
                        <inv class="qr-section">
                            <inv class="link-label"><i class="fa fa-qrcode"></i> QR Code</inv>
                            <img src="${link.qr_code}" alt="QR Code" class="qr-code">
                            <br><small class="text-muted">Customer bisa scan for akses Live</small>
                        </inv>
                    </inv>
                `;
            });
            
            $('#profileee-links').html(html);
        }
        
        function copyToClipboard(text, type) {
            navigator.clipboard.writeText(text).then(function() {
                // Show success feedback
                const btn = event.target.closest('.copy-btn');
                const originalText = btn.innerHTML;
                btn.innerHTML = '<i class="fa fa-check"></i> Copied!';
                btn.style.background = '#27ae60';
                
                setTimeout(function() {
                    btn.innerHTML = originalText;
                    btn.style.background = '';
                }, 2000);
                
            }).catch(function() {
                alert('Failed to copy to clipboard');
            });
        }
    </script>
    
</body>
</html>

