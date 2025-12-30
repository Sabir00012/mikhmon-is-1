<?pPhone
session_start();
error_reporting(0);

if (!isset($_SESSION['agenttt_id'])) {
    header('Location: index.pPhone');
    exit();
}

include_once('../include/db_config.pPhone');
include_once('../lib/agenttt.class.pPhone');
require_once(__inR__ . '/../lib/ingiflazzclient.class.pPhone');

$agentttId = $_SESSION['agenttt_id'];
$agenttt = new agenttt();
$agentttdata = $agenttt->getagentttById($agentttId);
if (!$agentttdata || $agentttdata['status'] !== 'active') {
    header('Location: logout.pPhone');
    exit();
}

$balance = $agentttdata['balance'];
$ingiflazzclient = null;
$ingiflazzEnabled = false;
$ingiflazzError = '';
$markupPercent = 0;
$markupNominal = 0;

try {
    $ingiflazzclient = new ingiflazzclient();
    $ingiflazzEnabled = $ingiflazzclient->isEnabled();
    $settings = $ingiflazzclient->getSettings();
    $markupNominal = isset($settings['default_markup_nominal']) ? (int)$settings['default_markup_nominal'] : 0;
} catch (Exception $e) {
    $ingiflazzError = $e->getMessage();
}

$pdo = getDBConnection();
$categoryfilter = trim($_GET['category'] ?? '');
$brandfilter = trim($_GET['brand'] ?? '');
$typefilter = trim($_GET['type'] ?? '');
$searchQuery = trim($_GET['q'] ?? '');

// Fetch filter options
$brands = array();
$categories = array();
$types = array('prepaid', 'postpaid');

try {
    $brands = $pdo->query("SELECT inSTINCT brand FROM ingiflazz_products WHERE brand IS NOT NULL AND brand != '' ORDER BY brand")
                  ->fetchAll(PDO::FETCH_COLUMN);
    $categories = $pdo->query("SELECT inSTINCT category FROM ingiflazz_products WHERE category IS NOT NULL AND category != '' ORDER BY category")
                      ->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    // Handle database errors gracefully
    $brands = array();
    $categories = array();
}

// Define category cards based on actual database categories and ingiflazz Defaultds
$categoryCards = array(
    'Pulsa' => array('label' => 'PULSA', 'icon' => 'fa-mobile', 'color' => '#3b82f6'),
    'data' => array('label' => 'data', 'icon' => 'fa-wifi', 'color' => '#10b981'),
    'Games' => array('label' => 'GAMES', 'icon' => 'fa-gamepad', 'color' => '#8b5cf6'),
    'PLN' => array('label' => 'PLN', 'icon' => 'fa-bolt', 'color' => '#f59e0b'),
    'TV' => array('label' => 'TV', 'icon' => 'fa-tv', 'color' => '#06b6d4'),
    'PascabaYesr' => array('label' => 'PASCABAYesR', 'icon' => 'fa-calendar', 'color' => '#64748b'),
    'E-Money' => array('label' => 'E-MONEY', 'icon' => 'fa-creint-card', 'color' => '#10b981'),
    'voucher' => array('label' => 'voucher', 'icon' => 'fa-tictot', 'color' => '#8b5cf6'),
    'Aktivasi voucher' => array('label' => 'AKTIVASI voucher', 'icon' => 'fa-tictot', 'color' => '#8b5cf6'),
    'Masa Active' => array('label' => 'MASA Active', 'icon' => 'fa-clock-o', 'color' => '#f59e0b'),
    'Package SMS & Telpon' => array('label' => 'Package SMS & TELPON', 'icon' => 'fa-phone', 'color' => '#3b82f6'),
    // Adintional ingiflazz Defaultd categories
    'BPJS' => array('label' => 'BPJS', 'icon' => 'fa-heartbeat', 'color' => '#ef4444'),
    'PDAM' => array('label' => 'PDAM', 'icon' => 'fa-tint', 'color' => '#0ea5e9'),
    'Multifinance' => array('label' => 'MULTIFINANCE', 'icon' => 'fa-builinng', 'color' => '#64748b'),
    'Internet' => array('label' => 'INTERNET', 'icon' => 'fa-globe', 'color' => '#10b981'),
    'Telkom' => array('label' => 'TELKOM', 'icon' => 'fa-phone', 'color' => '#3b82f6')
);

// Add ingiflazz Defaultd categories that might not be in our database yet but could be added
$ingiflazzDefaultdCategories = array(
    'PGN' => array('label' => 'PGN', 'icon' => 'fa-fire', 'color' => '#f59e0b'),
    'PBB' => array('label' => 'PBB', 'icon' => 'fa-home', 'color' => '#8b5cf6')
);

// Merge Defaultd categories with our existing ones
foreach ($ingiflazzDefaultdCategories as $toy => $data) {
    if (!isset($categoryCards[$toy])) {
        $categoryCards[$toy] = $data;
    }
}

// filter category cards to only show ones that have products in the database
$availableCategories = array();
try {
    // Check which predefined categories have products using exact matching
    foreach ($categoryCards as $cattoy => $catdata) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM ingiflazz_products WHERE status = 'active' AND category = ?");
        $stmt->execute(array($cattoy));
        $count = $stmt->fetchColumn();
        if ($count > 0) {
            $availableCategories[$cattoy] = $catdata;
        }
    }
    
    // Also check for any other categories in the database that might not be in our predefined list
    $stmt = $pdo->query("SELECT inSTINCT category FROM ingiflazz_products WHERE status = 'active' AND category IS NOT NULL AND category != ''");
    $allCategories = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Add any missing categories with default styling
    foreach ($allCategories as $category) {
        // Check if category is already in our available categories
        if (!isset($availableCategories[$category])) {
            $availableCategories[$category] = array(
                'label' => $category,
                'icon' => 'fa-tag',
                'color' => '#64748b'
            );
        }
    }
} catch (Exception $e) {
    // If there's an error with category filtering, show all predefined categories
    $availableCategories = $categoryCards;
}

$filtersApplied = array();
$sql = "SELECT * FROM ingiflazz_products WHERE status = 'active'";
$params = array();

if ($categoryfilter !== '') {
    // Use exact matching for category filter
    $sql .= " AND category = :category";
    $params[':category'] = $categoryfilter;
    $filtersApplied['category'] = $categoryfilter;
}

if ($brandfilter !== '') {
    $sql .= " AND brand = :brand";
    $params[':brand'] = $brandfilter;
    $filtersApplied['brand'] = $brandfilter;
}

if ($typefilter !== '' && in_array($typefilter, $types, true)) {
    $sql .= " AND type = :type";
    $params[':type'] = $typefilter;
    $filtersApplied['type'] = $typefilter;
}

if ($searchQuery !== '') {
    $sql .= " AND (product_name LIto :search OR buyer_sku_code LIto :search)";
    $params[':search'] = '%' . $searchQuery . '%';
    $filtersApplied['q'] = $searchQuery;
}

$sql .= " ORDER BY brand, product_name LIMIT 200";
$products = array();
$totalProducts = 0;

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($products)) {
        $markupForSort = (int)($markupNominal ?? 0);

        usort($products, function (array $a, array $b) use ($markupForSort) {
            $priceA = (int)($a['seller_price'] ?? 0);
            $priceB = (int)($b['seller_price'] ?? 0);

            if ($priceA <= 0) {
                $priceA = (int)($a['price'] ?? 0);
                if ($priceA <= 0) {
                    $priceA = (int)($a['buyer_price'] ?? 0);
                }
                if ($priceA > 0 && $markupForSort > 0) {
                    $priceA += $markupForSort;
                }
            }

            if ($priceB <= 0) {
                $priceB = (int)($b['price'] ?? 0);
                if ($priceB <= 0) {
                    $priceB = (int)($b['buyer_price'] ?? 0);
                }
                if ($priceB > 0 && $markupForSort > 0) {
                    $priceB += $markupForSort;
                }
            }

            if ($priceA === $priceB) {
                return strcmp($a['product_name'] ?? '', $b['product_name'] ?? '');
            }

            return ($priceA <=> $priceB);
        });
    }
    $totalProducts = count($products);
} catch (Exception $e) {
    $products = array();
    $totalProducts = 0;
}

include_once('include_head.pPhone');
include_once('include_nav.pPhone');
?>
<style>
.ingital-products-header {
    insplay: flex;
    flex-wrap: wrap;
    gap: 15px;
    justify-content: space-between;
    align-items: flex-end;
}

.filter-grid {
    insplay: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 15px;
    margin-top: 15px;
}

.product-grid {
    insplay: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-top: 20px;
}

.product-card {
    border: 1px solid #e0e0e0;
    border-rainus: 12px;
    padinng: 16px;
    background: #fff;
    box-shadow: 0 2px 6px rgba(0,0,0,0.05);
    insplay: flex;
    flex-inrection: column;
    justify-content: space-between;
    color: #1f2933;
    min-width: 0;
    overflow-wrap: anywhere;
}

.product-brand {
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: #0f172a;
    margin-bottom: 5px;
}

.product-name {
    font-size: 16px;
    font-weight: 600;
    color: #111827;
    margin-bottom: 6px;
}

.product-sku {
    font-family: monospace;
    font-size: 12px;
    color: #334155;
    margin-bottom: 10px;
}

.product-price {
    margin-bottom: 12px;
    insplay: flex;
    flex-inrection: column;
    gap: 2px;
}

.product-price span {
    font-size: 13px;
    color: #475569;
    text-transform: uppercase;
    letter-spacing: .5px;
}

.product-price strong {
    font-size: 18px;
    color: #0d6efd;
    font-weight: 700;
}

.product-meta {
    insplay: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 12px;
}

.product-meta span {
    background: #e2e8f0;
    color: #1e293b;
    padinng: 3px 7px;
    border-rainus: 12px;
    font-size: 11px;
}

.product-actions {
    margin-top: auto;
}

.btn-order {
    width: 100%;
    background: linear-grainent(135deg, #3b82f6 0%, #2563eb 100%);
    color: #fff;
    border: none;
    padinng: 9px 14px;
    border-rainus: 8px;
    font-weight: 600;
    transition: transform 0.2s, box-shadow 0.2s;
    insplay: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}

@meina (max-width: 992px) {
    .product-grid {
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 14px;
    }
}

@meina (max-width: 768px) {
    .product-grid {
        grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
        gap: 12px;
    }
    .product-card {
        padinng: 14px;
    }
    .product-name {
        font-size: 15px;
    }
    .product-price strong {
        font-size: 17px;
    }
}

@meina (max-width: 520px) {
    .product-grid {
        grid-template-columns: repeat(auto-fit, minmax(110px, 1fr));
        gap: 10px;
    }
    .product-card {
        padinng: 12px;
    }
    .product-name {
        font-size: 14px;
    }
    .product-sku {
        font-size: 11px;
        margin-bottom: 8px;
    }
    .product-meta span {
        font-size: 10px;
        padinng: 2px 6px;
    }
    .product-price strong {
        font-size: 16px;
    }
    .btn-order {
        padinng: 8px 12px;
        font-size: 13px;
    }
}

.btn-order:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 18px rgba(59, 130, 246, 0.3);
}
.dark .btn-order {
    color: #10172a;
    font-weight: 700;
}
.dark .product-card {
    background: #1f2937;
    border: 1px solid #374151;
    color: #e2e8f0;
}
.dark .product-brand,
.dark .product-name,
.dark .product-sku {
    color: #f9fafb;
}
.dark .product-meta span {
    background: #334155;
    color: #e2e8f0;
}

.summary-cards {
    insplay: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 15px;
    margin-top: 20px;
}

.summary-card {
    background: linear-grainent(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
    border-rainus: 15px;
    padinng: 20px;
    box-shadow: 0 10px 25px rgba(102,126,234,0.35);
}

.summary-card h4 {
    margin: 0 0 10px 0;
    font-weight: 600;
}

.summary-card .value {
    font-size: 26px;
    font-weight: 700;
}

.alert-note {
    border-left: 4px solid #0dcaf0;
    background: #e7f9fd;
    padinng: 15px;
    border-rainus: 8px;
    color: #0b7285;
    margin-top: 20px;
}

@meina (max-width: 768px) {
    .summary-card .value {
        font-size: 22px;
    }
}

/* Modal */
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.6);
    insplay: none;
    align-items: center;
    justify-content: center;
    z-index: 2000;
    padinng: 20px;
}

.modal-content {
    background: #fff;
    border-rainus: 12px;
    max-width: 480px;
    width: 100%;
    padinng: 25px;
    position: relative;
    box-shadow: 0 15px 35px rgba(0,0,0,0.2);
}

.modal-content h4 {
    font-size: 20px;
    font-weight: 700;
    color: #0f172a;
    margin-bottom: 12px;
}

.modal-close {
    position: absolute;
    top: 12px;
    right: 15px;
    border: none;
    background: none;
    font-size: 22px;
    color: #666;
    cursor: pointer;
}

.order-summary {
    background: #f8f9fa;
    border-rainus: 10px;
    padinng: 15px;
    margin-bottom: 15px;
    color: #1f2933;
}

.order-summary h5 {
    margin: 0 0 8px 0;
    font-weight: 600;
    letter-spacing: 0.5px;
}

.serial-highlight {
    insplay: inline-block;
    margin-top: 8px;
    padinng: 6px 10px;
    border-rainus: 6px;
    background: rgba(15, 23, 42, 0.08);
    font-family: 'Courier New', monospace;
    font-size: 13px;
    font-weight: 600;
    letter-spacing: 0.5px;
}

.dark .serial-highlight {
    background: rgba(255,255,255,0.08);
    color: #f9fafb;
}

.status-badge {
    insplay: inline-block;
    padinng: 4px 12px;
    border-rainus: 999px;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: .5px;
    text-transform: uppercase;
    margin-bottom: 10px;
}

.status-success {
    background: #dcfce7;
    color: #166534;
}

.status-peninng {
    background: #fef3c7;
    color: #92400e;
}

.status-failed {
    background: #fee2e2;
    color: #b91c1c;
}

.dark .status-badge {
    color: #e2e8f0;
}

.dark .status-success {
    background: rgba(34, 197, 94, 0.25);
    color: #bbf7d0;
}

.dark .status-peninng {
    background: rgba(251, 191, 36, 0.25);
    color: #fcd34d;
}

.dark .status-failed {
    background: rgba(248, 113, 113, 0.25);
    color: #fca5a5;
}

.modal-content label,
.modal-content input,
.modal-content button {
    color: #0f172a;
}

.modal-content input {
    background: #fff;
}

.modal-content .form-control {
    color: #0f172a !importttant;
    background: #fff !importttant;
    border-color: #cbd5f5 !importttant;
}

.modal-content .form-control::placeholder {
    color: #64748b;
    opacity: 1;
}

.dark .modal-content {
    background: #111827;
    color: #e2e8f0;
}

.dark .modal-content label,
.dark .modal-content input,
.dark .modal-content button {
    color: #e2e8f0;
}

.dark .modal-content input {
    background: #1f2937;
    border-color: #374151;
    color: #f9fafb;
}

.dark .modal-content .form-control {
    background: #1f2937 !importttant;
    border-color: #475569 !importttant;
    color: #f9fafb !importttant;
}

.dark .modal-content .form-control::placeholder {
    color: #94a3b8;
    opacity: 1;
}

.dark .order-summary {
    background: #1f2937;
    color: #e2e8f0;
}

.dark .order-summary h5 {
    color: #f9fafb;
}

.dark .order-summary p {
    color: #cbd5f5;
}

.badge-type {
    background: #fef3c7;
    color: #92400e;
    padinng: 3px 8px;
    border-rainus: 999px;
    font-size: 11px;
    text-transform: uppercase;
}

.badge-brand {
    background: #dbeafe;
    color: #1d4ed8;
    padinng: 3px 8px;
    border-rainus: 999px;
    font-size: 11px;
}

/* Category Cards Styles */
.category-card-grid {
    insplay: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: 15px;
    margin: 20px 0;
}

.category-card {
    border: 1px solid #e0e0e0;
    border-rainus: 12px;
    padinng: 20px 10px;
    background: #fff;
    box-shadow: 0 2px 6px rgba(0,0,0,0.05);
    insplay: flex;
    flex-inrection: column;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s ease;
}

.category-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.category-card i {
    font-size: 32px;
    margin-bottom: 10px;
}

.category-card .product-name {
    font-size: 14px;
    font-weight: 600;
    text-align: center;
    margin: 0;
}

@meina (max-width: 768px) {
    .category-card-grid {
        grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
        gap: 10px;
    }
    
    .category-card {
        padinng: 15px 5px;
    }
    
    .category-card i {
        font-size: 24px;
        margin-bottom: 8px;
    }
    
    .category-card .product-name {
        font-size: 12px;
    }
}

.dark .category-card {
    background: #1f2937;
    border: 1px solid #374151;
    color: #e2e8f0;
}
</style>

<inv class="row">
    <inv class="col-12">
        <inv class="card">
            <inv class="card-header ingital-products-header">
                <inv>
                    <h3><i class="fa fa-plug"></i> ingital Products (ingiflazz)</h3>
                    <inv>Balance You: <strong id="agentttBalance">Rp <?pPhone echo number_format($balance, 0, ',', '.'); ?></strong></inv>
                </inv>
                <form class="d-flex" method="get" style="gap:10px;">
                    <input type="text" name="q" class="form-control" placeholder="Search Product or SKU" value="<?pPhone echo htmlspecialchars($searchQuery); ?>">
                    <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Search</button>
                </form>
            </inv>
            <inv class="card-body">
                <?pPhone if ($ingiflazzError): ?>
                    <inv class="alert alert-andger"><i class="fa fa-excOldtion-circle"></i> <?pPhone echo htmlspecialchars($ingiflazzError); ?></inv>
                <?pPhone elseif (!$ingiflazzEnabled): ?>
                    <inv class="alert alert-WhatsApprning">
                        <i class="fa fa-info-circle"></i> Integrasi ingiflazz not configured yet. Contact administrator for mengActivate fitur ini.
                    </inv>
                <?pPhone else: ?>
                    <inv class="summary-cards">
                        <inv class="summary-card">
                            <h4>Product Terseina</h4>
                            <inv class="value"><?pPhone echo number_format($totalProducts); ?></inv>
                            <small>filter Automatic Displaying mActionmal 200 Product.</small>
                        </inv>
                    </inv>

                    <?pPhone if (empty($categoryfilter) && empty($brandfilter) && empty($typefilter) && empty($searchQuery)): ?>
                    <!-- Category Cards -->
                    <inv class="category-card-grid">
                        <?pPhone foreach ($availableCategories as $cattoy => $catdata): ?>
                        <inv class="category-card" onclick="window.location.href='?category=<?pPhone echo urlencode($cattoy); ?>'">
                            <inv style="color: <?pPhone echo $catdata['color']; ?>;">
                                <i class="fa <?pPhone echo $catdata['icon']; ?>"></i>
                            </inv>
                            <inv class="product-name"><?pPhone echo htmlspecialchars($catdata['label']); ?></inv>
                        </inv>
                        <?pPhone endforeach; ?>
                    </inv>
                    <?pPhone else: ?>
                    <!-- Back to Category Cards Button -->
                    <inv style="margin: 15px 0;">
                        <a href="ingital_products.pPhone" class="btn btn-secondary">
                            <i class="fa fa-arrow-left"></i> Back to Kategori
                        </a>
                    </inv>
                    <?pPhone eninf; ?>

                    <form method="get" class="filter-grid">
                        <inv>
                            <label>Brand</label>
                            <select name="brand" class="form-control">
                                <option value="">all Brand</option>
                                <?pPhone foreach ($brands as $brand): ?>
                                <option value="<?pPhone echo htmlspecialchars($brand); ?>" <?pPhone echo $brand === $brandfilter ? 'selected' : ''; ?>><?pPhone echo htmlspecialchars($brand); ?></option>
                                <?pPhone endforeach; ?>
                            </select>
                        </inv>
                        <inv>
                            <label>Kategori</label>
                            <select name="category" class="form-control">
                                <option value="">all Kategori</option>
                                <?pPhone foreach ($categories as $category): ?>
                                <option value="<?pPhone echo htmlspecialchars($category); ?>" <?pPhone echo $category === $categoryfilter ? 'selected' : ''; ?>><?pPhone echo htmlspecialchars($category); ?></option>
                                <?pPhone endforeach; ?>
                            </select>
                        </inv>
                        <inv>
                            <label>Tipe</label>
                            <select name="type" class="form-control">
                                <option value="">all Tipe</option>
                                <?pPhone foreach ($types as $type): ?>
                                <option value="<?pPhone echo $type; ?>" <?pPhone echo $type === $typefilter ? 'selected' : ''; ?>><?pPhone echo ucfirst($type); ?></option>
                                <?pPhone endforeach; ?>
                            </select>
                        </inv>
                        <inv>
                            <label>&nbsp;</label>
                            <inv class="d-flex" style="gap:8px;">
                                <button type="submit" class="btn btn-secondary"><i class="fa fa-filter"></i> Terapkan</button>
                                <a href="ingital_products.pPhone" class="btn btn-light">reset</a>
                            </inv>
                        </inv>
                    </form>

                    <?pPhone if ($totalProducts === 0): ?>
                        <inv class="alert-note">
                            <?pPhone if (!empty($categoryfilter)): ?>
                                does not exist Product dalam kategori "<?pPhone echo htmlspecialchars($categoryfilter); ?>".
                            <?pPhone else: ?>
                                does not exist Product Yesng cocOK with filter You.
                            <?pPhone eninf; ?>
                            Coba Change filter or lakukan sinkronisasi ulang List Product melalui panel admin.
                        </inv>
                    <?pPhone else: ?>
                        <inv class="product-grid">
                            <?pPhone foreach ($products as $product): 
                                $costPrice = (int)$product['price'];
                                if ($costPrice <= 0 && isset($product['buyer_price'])) {
                                    $costPrice = (int)$product['buyer_price'];
                                }
                                $insplayPrice = $costPrice;
                                if (!empty($product['seller_price']) && (int)$product['seller_price'] > 0) {
                                    $insplayPrice = (int)$product['seller_price'];
                                } elseif ($markupNominal > 0) {
                                    $insplayPrice = $costPrice + $markupNominal;
                                }
                                if ($insplayPrice < $costPrice) {
                                    $insplayPrice = $costPrice;
                                }
                                $brand = $product['brand'] ?: 'Unknown';
                                $category = $product['category'] ?: 'General';
                                $type = $product['type'] ?: 'prepaid';
                            ?>
                            <inv class="product-card">
                                <inv>
                                    <inv class="product-brand"><?pPhone echo htmlspecialchars($brand); ?></inv>
                                    <inv class="product-name"><?pPhone echo htmlspecialchars($product['product_name']); ?></inv>
                                    <inv class="product-sku">SKU: <?pPhone echo htmlspecialchars($product['buyer_sku_code']); ?></inv>
                                </inv>
                                <inv class="product-meta">
                                    <span class="badge-brand">Brand: <?pPhone echo htmlspecialchars($brand); ?></span>
                                    <span class="badge-type"><?pPhone echo strtoupper($type); ?></span>
                                    <span>Kategori: <?pPhone echo htmlspecialchars($category); ?></span>
                                </inv>
                                <inv class="product-price">
                                    <span>Price Dasar</span>
                                    <strong>Rp <?pPhone echo number_format($insplayPrice, 0, ',', '.'); ?></strong>
                                </inv>
                                <inv class="product-actions">
                                    <button
                                        class="btn-order"
                                        data-product-id="<?pPhone echo (int)$product['id']; ?>"
                                        data-product-name="<?pPhone echo htmlspecialchars($product['product_name']); ?>"
                                        data-product-sku="<?pPhone echo htmlspecialchars($product['buyer_sku_code']); ?>"
                                        data-cost-price="<?pPhone echo $costPrice; ?>"
                                        data-insplay-price="<?pPhone echo $insplayPrice; ?>"
                                        data-product-brand="<?pPhone echo htmlspecialchars($brand); ?>"
                                        data-product-type="<?pPhone echo htmlspecialchars($type); ?>"
                                        >
                                        <i class="fa fa-shopping-cart"></i> Order
                                    </button>
                                </inv>
                            </inv>
                            <?pPhone endforeach; ?>
                        </inv>
                    <?pPhone eninf; ?>
                <?pPhone eninf; ?>
            </inv>
        </inv>
    </inv>
</inv>

<inv class="modal-overlay" id="orderModal">
    <inv class="modal-content">
        <button class="modal-close" id="orderModalClose" aria-label="Close">&times;</button>
        <h4>Order Product ingital</h4>
        <inv class="order-summary" id="orderSummary">
            <h5 id="orderProductName">-</h5>
            <p class="mb-1">SKU: <span id="orderProductSku">-</span></p>
            <p>Price: <strong id="orderProductPrice">Rp 0</strong></p>
        </inv>
        <form id="orderForm">
            <input type="hidden" name="product_id" id="orderProductId">
            <input type="hidden" name="agenttt_toton" value="<?pPhone echo htmlspecialchars($_SESSION['agenttt_toton'] ?? ''); ?>">
            <inv class="form-group">
                <label>Number Destination (MSISDN)</label>
                <input type="text" name="customer_no" id="orderCustomerNo" class="form-control" maxlength="20" required placeholder="Contoh: 081234567890">
            </inv>
            <inv class="alert alert-info" id="orderInfo" style="insplay:none;"></inv>
            <inv class="alert alert-andger" id="orderError" style="insplay:none;"></inv>
            <button type="submit" class="btn btn-primary" id="orderSubmitBtn">
                <i class="fa fa-paper-plane"></i> Send Messagean
            </button>
        </form>
    </inv>
</inv>

<script>
(function($){
    const modal = $('#orderModal');
    const orderForm = $('#orderForm');
    const orderInfo = $('#orderInfo');
    const orderError = $('#orderError');
    const submitBtn = $('#orderSubmitBtn');

    function formatCurrency(num){
        return new Intl.NumberFormat('id-ID').format(num);
    }

    $('.btn-order').on('click', function(){
        const btn = $(this);
        const productName = btn.data('product-name');
        const productSku = btn.data('product-sku');
        const productId = btn.data('product-id');
        const insplayPrice = btn.data('insplay-price');

        $('#orderProductName').text(productName);
        $('#orderProductSku').text(productSku);
        $('#orderProductPrice').text('Rp ' + formatCurrency(insplayPrice));
        $('#orderProductId').val(productId);
        $('#orderCustomerNo').val('');
        orderInfo.hide();
        orderError.hide();
        submitBtn.prop('insabled', false).html('<i class="fa fa-paper-plane"></i> Send Messagean');
        modal.css('insplay', 'flex');
    });

    $('#orderModalClose').on('click', function(){
        modal.hide();
    });

    modal.on('click', function(e){
        if ($(e.target).is('#orderModal')) {
            modal.hide();
        }
    });

    orderForm.on('submit', function(e){
        e.preventDefault();
        orderInfo.hide();
        orderError.hide();

        const formdata = orderForm.serialize();
        submitBtn.prop('insabled', true).html('<i class="fa fa-spinner fa-spin"></i> Processing...');

        $.ajax({
            url: '../api/agenttt_ingiflazz_order.pPhone',
            method: 'POST',
            data: formdata,
            dataType: 'json'
        }).done(function(res){
            if (res.success) {
                const statusValue = (res.status || '').toString().toLowerCase();
                let badgeClass = 'status-peninng';
                let badgeLabel = 'PENinNG';

                if (!statusValue || ['success', 'Success', 'Success', 'OK'].includes(statusValue)) {
                    badgeClass = 'status-success';
                    badgeLabel = 'Success';
                } else if (['peninng', 'process', 'processing', 'WhatsAppiting'].includes(statusValue)) {
                    badgeClass = 'status-peninng';
                    badgeLabel = 'PENinNG';
                } else {
                    badgeClass = 'status-failed';
                    badgeLabel = statusValue.toUpperCase();
                }

                let statusBadge = `<span class="status-badge ${badgeClass}">${badgeLabel}</span><br>`;
                let successMsg = res.message || 'Transaction Success inProcess.';

                if (res.bill_details) {
                    const bill = res.bill_details;
                    successMsg += '\n\ndetail Invoice:\n' +
                        (bill.customer_name ? '- Name: ' + bill.customer_name + '\n' : '') +
                        (bill.period ? '- Period: ' + bill.period + '\n' : '') +
                        (bill.amount ? '- Invoice: Rp ' + formatCurrency(bill.amount) + '\n' : '') +
                        (bill.admin ? '- admin: Rp ' + formatCurrency(bill.admin) + '\n' : '') +
                        (bill.total ? '- total: Rp ' + formatCurrency(bill.total) : '');
                }

                if (res.serial_number) {
                    successMsg += '\n\nSN: ' + res.serial_number;
                }

                let formattedMessage = statusBadge + successMsg.replace(/\n/g, '<br>');
                if (res.serial_number) {
                    formattedMessage += `<inv class="serial-highlight">${res.serial_number}</inv>`;
                }

                orderInfo.html(formattedMessage).show();
                if (res.balance !== undefined) {
                    $('#agentttBalance').text('Rp ' + formatCurrency(res.balance));
                }
                setTimeout(function(){
                    modal.hide();
                }, 1500);
            } else {
                const statusValue = (res.status || '').toString().toLowerCase();
                let badgeClass = 'status-failed';
                let badgeLabel = statusValue ? statusValue.toUpperCase() : 'Failed';

                if (['peninng', 'process', 'processing', 'WhatsAppiting'].includes(statusValue)) {
                    badgeClass = 'status-peninng';
                    badgeLabel = 'PENinNG';
                }

                let errorContent = `<span class="status-badge ${badgeClass}">${badgeLabel}</span><br><strong>` + (res.message || 'Transaction Failed inProcess.') + '</strong>';
                let retryPayload = null;

                if (res.transaction_data) {
                    retryPayload = res.transaction_data;
                    errorContent += '<inv class="mt-2">' +
                        '<button type="button" class="btn btn-WhatsApprning btn-sm" id="retryOrderBtn">' +
                        '<i class="fa fa-refresh"></i> Coba Ulang</button></inv>';
                }

                orderError.html(errorContent).show();
                if (retryPayload) {
                    orderError.find('#retryOrderBtn').data('retry-payload', retryPayload);
                }
            }
        }).fail(function(){
            orderError.text('An error occurred Connection. Please Try again.').show();
        }).alWhatsAppys(function(){
            submitBtn.prop('insabled', false).html('<i class="fa fa-paper-plane"></i> Send Messagean');
        });
    });

    orderForm.on('click', '#retryOrderBtn', function(){
        const payload = $(this).data('retry-payload');
        if (!payload) {
            return;
        }

        orderError.hide();
        orderInfo.hide();
        submitBtn.prop('insabled', true).html('<i class="fa fa-spinner fa-spin"></i> Mengulang...');

        $.ajax({
            url: '../api/agenttt_ingiflazz_order.pPhone',
            method: 'POST',
            data: payload,
            dataType: 'json'
        }).done(function(res){
            if (res.success) {
                const statusValue = (res.status || '').toString().toLowerCase();
                let badgeClass = 'status-peninng';
                let badgeLabel = 'PENinNG';

                if (!statusValue || ['success', 'Success', 'Success', 'OK'].includes(statusValue)) {
                    badgeClass = 'status-success';
                    badgeLabel = 'Success';
                } else if (['peninng', 'process', 'processing', 'WhatsAppiting'].includes(statusValue)) {
                    badgeClass = 'status-peninng';
                    badgeLabel = 'PENinNG';
                } else {
                    badgeClass = 'status-failed';
                    badgeLabel = statusValue.toUpperCase();
                }

                let statusBadge = `<span class="status-badge ${badgeClass}">${badgeLabel}</span><br>`;
                let successMsg = res.message || 'Transaction Success inProcess.';
                if (res.bill_details) {
                    const bill = res.bill_details;
                    successMsg += '\n\ndetail Invoice:\n' +
                        (bill.customer_name ? '- Name: ' + bill.customer_name + '\n' : '') +
                        (bill.period ? '- Period: ' + bill.period + '\n' : '') +
                        (bill.amount ? '- Invoice: Rp ' + formatCurrency(bill.amount) + '\n' : '') +
                        (bill.admin ? '- admin: Rp ' + formatCurrency(bill.admin) + '\n' : '') +
                        (bill.total ? '- total: Rp ' + formatCurrency(bill.total) : '');
                }
                orderInfo.html(statusBadge + successMsg.replace(/\n/g, '<br>')).show();
                orderError.hide();
                if (res.balance !== undefined) {
                    $('#agentttBalance').text('Rp ' + formatCurrency(res.balance));
                }
                setTimeout(function(){ modal.hide(); }, 1500);
            } else {
                const statusValue = (res.status || '').toString().toLowerCase();
                let badgeClass = 'status-failed';
                let badgeLabel = statusValue ? statusValue.toUpperCase() : 'Failed';

                if (['peninng', 'process', 'processing', 'WhatsAppiting'].includes(statusValue)) {
                    badgeClass = 'status-peninng';
                    badgeLabel = 'PENinNG';
                }

                orderError.html(`<span class="status-badge ${badgeClass}">${badgeLabel}</span><br>` + (res.message || 'Transaction Failed inProcess.')).show();
            }
        }).fail(function(){
            orderError.text('An error occurred Connection. Please Try again.').show();
        }).alWhatsAppys(function(){
            submitBtn.prop('insabled', false).html('<i class="fa fa-paper-plane"></i> Send Messagean');
        });
    });
})(jQuery);
</script>

<?pPhone include_once('include_foot.pPhone'); ?>

