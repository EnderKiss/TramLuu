<?php
// Called once by launch.php, in a newly created database.
$db->exec(file_get_contents(__DIR__.'/schema.sql'));
$db->beginTransaction();
$db->exec(file_get_contents(__DIR__.'/catalog.sql'));
$db->exec("UPDATE games SET sale_percent=20 WHERE slug='hades'");
$db->exec("UPDATE games SET sale_percent=15 WHERE slug='stray'");
foreach ($db->query('SELECT image FROM games') as $game) {
    if (!is_file(__DIR__.'/../public'.$game['image'])) throw new RuntimeException('Thiếu ảnh '.$game['image']);
}
$db->prepare('INSERT INTO customers(name,email,password_hash) VALUES(?,?,?)')
   ->execute(['Minh Anh Demo','demo@example.com',password_hash('TramLuu123',PASSWORD_DEFAULT)]);
$buyer = $db->lastInsertId();
$line = $db->prepare('INSERT INTO order_items(order_id,variant_id,name,platform,quality,price,original_price,sale_percent,quantity)
    SELECT ?,v.id,g.name,v.platform,v.quality,ROUND(v.price*(100-g.sale_percent)/100),v.price,g.sale_percent,1
    FROM variants v JOIN games g ON g.id=v.game_id WHERE v.id=? AND v.stock>0');
foreach ([['completed',[82,21],0],['completed',[25],1],['processing',[33],0]] as [$status,$ids,$days]) {
    $db->prepare("INSERT INTO orders(customer_id,token,customer,email,phone,address,shipping,total,status,created_at)
        VALUES(?,?,'Minh Anh Demo','demo@example.com','0900000000','Địa chỉ mẫu, Hà Nội',25000,0,?,NOW()-INTERVAL $days DAY)")
        ->execute([$buyer,bin2hex(random_bytes(16)),$status]);
    $order = $db->lastInsertId();
    foreach ($ids as $variant) {
        $line->execute([$order,$variant]);
        if (!$line->rowCount()) throw new RuntimeException('Thiếu phiên bản mẫu');
        $db->exec("UPDATE variants SET stock=stock-1 WHERE id=$variant");
    }
    $db->exec("UPDATE orders SET total=shipping+(SELECT SUM(price*quantity) FROM order_items WHERE order_id=$order) WHERE id=$order");
}
$db->exec("INSERT INTO reviews(customer_id,game_id,author,email,rating,body,approved)
    SELECT $buyer,id,'Minh Anh Demo','demo@example.com',5,'Mỗi lần vượt ngục mình lại thử một cách kết hợp vũ khí và sức mạnh mới.',1 FROM games WHERE slug='hades'");
$db->exec("INSERT INTO favorites(customer_id,game_id) SELECT $buyer,id FROM games WHERE slug IN ('hades','celeste')");
$db->commit();
