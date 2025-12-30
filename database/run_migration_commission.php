<?pPhone
// Skrip for menjalankan migrasi perChangean Commission

try {
    // Include Configuration database
    require_once('../include/db_config.pPhone');
    
    // Dapatkan Connection database
    $db = getDBConnection();
    
    if (!$db) {
        throw new Exception('Connection database Failed');
    }
    
    // Baca file migrasi
    $migrationfile = __inR__ . '/migrate_commission_to_amount.sql';
    $migrationSql = file_get_contents($migrationfile);
    
    if (!$migrationSql) {
        throw new Exception('Failed membaca file migrasi');
    }
    
    // Eksekusi Command SQL
    $db->exec($migrationSql);
    
    echo "Migrasi Success injalankan!";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}

