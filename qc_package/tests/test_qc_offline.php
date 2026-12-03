<?php
// Static smoke tests, no MySQL connection, no external dependencies.
if(PHP_SAPI!=='cli') {http_response_code(403);exit;}
$root=dirname(__DIR__);$ok=0;$fail=0;
$checks=[
 'QC controller'=>is_file($root.'/app/controllers/QcController.php'),
 'QC repository'=>is_file($root.'/app/repositories/QcRepository.php'),
 'QC list view'=>is_file($root.'/app/views/qc/index.php'),
 'QC inspect view'=>is_file($root.'/app/views/qc/inspect.php'),
 'QC migration'=>is_file($root.'/database/migrations/MARVEL_QC_01_TAO_BANG.sql'),
 'QC gate'=>is_file($root.'/database/migrations/MARVEL_QC_02_BAT_CHOT_CHAN_SQL.sql'),
 'QC in/out/return rules'=>str_contains(file_get_contents($root.'/database/migrations/MARVEL_QC_02_BAT_CHOT_CHAN_SQL.sql'),'trg_qc_truoc_xac_nhan_xuat') && str_contains(file_get_contents($root.'/database/migrations/MARVEL_QC_02_BAT_CHOT_CHAN_SQL.sql'),'trg_qc_truoc_xu_ly_tra_ve'),
 'QC permission check'=>str_contains(file_get_contents($root.'/app/controllers/QcController.php'),'requirePermission'),
 'QC CSRF check'=>str_contains(file_get_contents($root.'/app/controllers/QcController.php'),'validateCsrf'),
 'Return lot checks'=>str_contains(file_get_contents($root.'/app/repositories/QcRepository.php'),'Phải lập mã lô trả riêng'),
 'Quarantine fail lot'=>str_contains(file_get_contents($root.'/app/repositories/QcRepository.php'),"trangThaiChatLuong='CACH_LY'"),
];
foreach($checks as $name=>$good) { if($good){$ok++;echo "[PASS] $name\n";}else{$fail++;echo "[FAIL] $name\n";}}
echo "STATIC: $ok pass, $fail fail. NOT a MySQL end-to-end test.\n";exit($fail>0?1:0);
