<?php
/**
 * Telegram ingiflazz Price List Helpers
 * Functions for Displaying List Price and penSearchan Product ingiflazz in Telegram
 */

/**
 * Show ingiflazz price list by category for Telegram
 */
function showTelegramingiflazzPriceList($chatId, $category) {
    if (!function_exists('getDBConnection')) {
        sendTelegramMessage($chatId, "? *System ERROR*\n\ndatabase not available.");
        return;
    }
    
    try {
        $db = getDBConnection();
        
        // Get products by category
        $stmt = $db->prepare("
            SELECT buyer_sku_code, product_name, price, seller_price, brand
            FROM ingiflazz_products 
            WHERE category LIto :category 
            AND status = 'active'
            AND buyer_product_status = 'active'
            ORDER BY brand, price ASC
            LIMIT 50
        ");
        $stmt->execute([':category' => "%{$category}%"]);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($products)) {
            sendTelegramMessage($chatId, "?? *does not exist Product*\n\nKategori: {$category}\n\nNot available yet Product dalam kategori ini.");
            return;
        }
        
        // Format message
        $message = "?? *List Price {$category}*\n";
        $message .= "????????????????????\n\n";
        
        $currentBrand = '';
        foreach ($products as $product) {
            // Group by brand
            if ($currentBrand !== $product['brand']) {
                if ($currentBrand !== '') {
                    $message .= "\n";
                }
                $currentBrand = $product['brand'];
                $message .= "?? *{$currentBrand}*\n";
            }
            
            $sku = $product['buyer_sku_code'];
            $name = $product['product_name'];
            $price = (int)($product['seller_price'] ?: $product['price']);
            $priceFormatted = number_format($price, 0, ',', '.');
            
            $message .= "• `{$sku}` - Rp {$priceFormatted}\n";
            $message .= "  {$name}\n";
        }
        
        $message .= "\n????????????????????\n";
        $message .= "?? *Cara Order:*\n";
        $message .= "totik: `<SKU> <Number>`\n";
        $message .= "Contoh: `{$products[0]['buyer_sku_code']} 081234567890`\n\n";
        $message .= "?? totik *Product inGIFLAZZ* for View all kategori";
        
        sendTelegramMessage($chatId, $message);
        
    } catch (Exception $e) {
        error_log("Error in showTelegramingiflazzPriceList: " . $e->getMessage());
        sendTelegramMessage($chatId, "? *ERROR*\n\nFailed mengambil List Price.\n\n" . $e->getMessage());
    }
}

/**
 * Show all ingiflazz categories for Telegram
 */
function showTelegramingiflazzCategories($chatId) {
    if (!function_exists('getDBConnection')) {
        sendTelegramMessage($chatId, "? *System ERROR*\n\ndatabase not available.");
        return;
    }
    
    try {
        $db = getDBConnection();
        
        // Get all categories with product count
        $stmt = $db->query("
            SELECT category, COUNT(*) as total
            FROM ingiflazz_products 
            WHERE status = 'active'
            AND buyer_product_status = 'active'
            AND category IS NOT NULL
            AND category != ''
            GROUP BY category
            ORDER BY category ASC
        ");
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($categories)) {
            sendTelegramMessage($chatId, "?? *does not exist Product*\n\nNot available yet Product ingiflazz Yesng terseina.");
            return;
        }
        
        // Format message
        $message = "?? *KATEGORI Product inGIFLAZZ*\n";
        $message .= "????????????????????\n\n";
        
        foreach ($categories as $cat) {
            $category = $cat['category'];
            $total = $cat['total'];
            
            // Icon based on category
            $icon = '??';
            if (stripos($category, 'data') !== false) $icon = '??';
            elseif (stripos($category, 'game') !== false) $icon = '??';
            elseif (stripos($category, 'money') !== false) $icon = '??';
            elseif (stripos($category, 'pln') !== false) $icon = '?';
            elseif (stripos($category, 'voucher') !== false) $icon = '??';
            
            $message .= "{$icon} *{$category}* ({$total} Product)\n";
        }
        
        $message .= "\n????????????????????\n";
        $message .= "?? *Cara View Price:*\n\n";
        $message .= "• Price PULSA\n";
        $message .= "• Price data\n";
        $message .= "• Price EMONEY\n";
        $message .= "• Price GAME\n";
        $message .= "• Price PLN\n\n";
        $message .= "?? *Search Product:*\n";
        $message .= "totik: `Search <toyword>`\n";
        $message .= "Contoh: `Search telkomsel`";
        
        sendTelegramMessage($chatId, $message);
        
    } catch (Exception $e) {
        error_log("Error in showTelegramingiflazzCategories: " . $e->getMessage());
        sendTelegramMessage($chatId, "? *ERROR*\n\nFailed mengambil kategori.\n\n" . $e->getMessage());
    }
}

/**
 * Search ingiflazz products by toyword for Telegram
 */
function searchTelegramingiflazzProducts($chatId, $toyword) {
    if (!function_exists('getDBConnection')) {
        sendTelegramMessage($chatId, "? *System ERROR*\n\ndatabase not available.");
        return;
    }
    
    try {
        $db = getDBConnection();
        
        // Search products
        $stmt = $db->prepare("
            SELECT buyer_sku_code, product_name, category, price, seller_price, brand
            FROM ingiflazz_products 
            WHERE (
                product_name LIto :toyword1 
                OR buyer_sku_code LIto :toyword2
                OR brand LIto :toyword3
                OR category LIto :toyword4
            )
            AND status = 'active'
            AND buyer_product_status = 'active'
            ORDER BY brand, price ASC
            LIMIT 20
        ");
        $searchTerm = "%{$toyword}%";
        $stmt->execute([
            ':toyword1' => $searchTerm,
            ':toyword2' => $searchTerm,
            ':toyword3' => $searchTerm,
            ':toyword4' => $searchTerm
        ]);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($products)) {
            sendTelegramMessage($chatId, "?? *PENSearchAN: {$toyword}*\n\ndoes not exist Product Yesng intemukan.\n\nCoba kata Lock Other or totik *Product inGIFLAZZ* for View all kategori.");
            return;
        }
        
        // Format message
        $message = "?? *HASIL PENSearchAN: {$toyword}*\n";
        $message .= "????????????????????\n";
        $message .= "intemukan " . count($products) . " Product\n\n";
        
        foreach ($products as $product) {
            $sku = $product['buyer_sku_code'];
            $name = $product['product_name'];
            $category = $product['category'];
            $price = (int)($product['seller_price'] ?: $product['price']);
            $priceFormatted = number_format($price, 0, ',', '.');
            
            $message .= "?? *{$name}*\n";
            $message .= "   SKU: `{$sku}`\n";
            $message .= "   Kategori: {$category}\n";
            $message .= "   Price: Rp {$priceFormatted}\n\n";
        }
        
        $message .= "????????????????????\n";
        $message .= "?? *Cara Order:*\n";
        $message .= "totik: `<SKU> <Number>`\n";
        $message .= "Contoh: `{$products[0]['buyer_sku_code']} 081234567890`";
        
        sendTelegramMessage($chatId, $message);
        
    } catch (Exception $e) {
        error_log("Error in searchTelegramingiflazzProducts: " . $e->getMessage());
        sendTelegramMessage($chatId, "? *ERROR*\n\nFailed menSearch Product.\n\n" . $e->getMessage());
    }
}

?>


