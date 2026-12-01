<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$center=(string)file_get_contents($root.'/src/GuideCenter.php');
$batch=(string)file_get_contents($root.'/src/BatchTransmissionCandidates.php');
$listUi=(string)file_get_contents($root.'/public/task28-guide-center.php');
$batchUi=(string)file_get_contents($root.'/public/task63-batch.php');
$index=(string)file_get_contents($root.'/public/index.php');
foreach(["'created_from'", "'created_to'",'g.GNRE001_Data_Hora_Criacao>=?','g.GNRE001_Data_Hora_Criacao<DATE_ADD(?, INTERVAL 1 DAY)'] as $needle)if(strpos($center,$needle)===false)throw new RuntimeException('Filtro de intervalo de criação ausente: '.$needle);
foreach(["'created_date'",'DATE(g.GNRE001_Data_Hora_Criacao)=?'] as $needle)if(strpos($batch,$needle)===false)throw new RuntimeException('Filtro de criação da fila ausente: '.$needle);
foreach(["'created_from'=>['Emissão inicial','date'", "'created_to'=>['Emissão final','date'"] as $needle)if(strpos($listUi,$needle)===false)throw new RuntimeException('Campo de intervalo de emissão ausente na Central.');
if(strpos($batchUi,"'created_date'=>['Data de criação','date'")===false)throw new RuntimeException('Campo Data de criação ausente na fila.');
foreach([$listUi,$batchUi] as $source)if(strpos($source,'<th>Data de criação</th>')===false||strpos($source,'GNRE001_Data_Hora_Criacao')===false)throw new RuntimeException('Coluna Data de criação ausente na listagem.');
if(strpos($index,"!array_key_exists('created_from', \$_GET)")===false||strpos($index,"['created_from']=\$today")===false||strpos($index,"['created_to']=\$today")===false)throw new RuntimeException('Intervalo da data atual não é o padrão inicial da Central.');
echo "Creation-date filters checks passed\n";
