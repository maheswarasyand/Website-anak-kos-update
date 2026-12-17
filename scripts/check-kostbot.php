<?php
/** Standalone regression smoke test; requires composer install, no database/API. */
require dirname(__DIR__).'/vendor/autoload.php';
use App\Support\KostBotIntent;
use App\Support\IndonesianText;
use Carbon\Carbon;
$cases = [
 ['saran makan murah hari ini',null,'recipe'],['menu hari ini',null,'meal'],['pengingat bayar kos',null,'reminder'],['jadwal besok',null,'schedule'],['kalau besok?','jadwal hari ini','schedule'],['kalau besok?',null,'unknown'],['analisis keuanganku',null,'finance'],['sisa anggaranku berapa?',null,'budget'],['pengeluaran makan',null,'budget'],['tugas masak',null,'task'],['cek tagihan sewa',null,'rental'],['tagihan apa saja?',null,'bill'],['rencana hari ini',null,'plan'],['Halo KostBot',null,'greeting'],['makasih',null,'thanks'],['ini',null,'unknown'],['jadwal minggu depan',null,'unknown'],['apa maksudnya?',null,'unknown'],['stok bahan habis',null,'stock'],['tips hemat',null,'tips'],['menu besok',null,'meal'],['kalau besok?','menu hari ini','meal'],['daftar belanja apa?',null,'shopping'],['pengeluaran belanja',null,'budget'],['menu lusa',null,'meal']];
$count=0;$fail=0;
$check=function($label,$actual,$expected)use(&$count,&$fail){$count++;if($actual!==$expected){$fail++;echo "FAIL $label: ".var_export($actual,true).' expected '.var_export($expected,true).PHP_EOL;}else echo "PASS $label\n";};
foreach($cases as [$q,$prev,$expected])$check($q,KostBotIntent::detect($q,$prev),$expected);
$now=Carbon::parse('2026-10-31 10:00:00');
foreach([['tgl 31','2026-10-31 09:00'],['tgl 30','2026-11-30 09:00'],['tgl 32',null],['besok jam 8 malam','2026-11-01 20:00'],['jam 25',null],['jam 8:99',null],['besok jam 12 pagi','2026-11-01 00:00'],['tgl 5','2026-11-05 09:00']] as [$q,$expected])$check($q,IndonesianText::parseDateTime($q,$now)?->format('Y-m-d H:i'),$expected);
foreach([['makan 25rb',25000],['1,5jt',1500000],['Rp25.000',25000],['-25rb',null],['makan -25000',null],['tugas besok',null]] as [$q,$expected])$check($q,IndonesianText::parseAmount($q),$expected);
$check('follow-up beruntun',KostBotIntent::detect('kalau lusa?', KostBotIntent::previousTopic(['kalau besok?', 'menu hari ini'])),'meal');
$check('jangan lompat topik',KostBotIntent::detect('kalau lusa?', KostBotIntent::previousTopic(['kalau besok?', 'halo', 'menu hari ini'])),'unknown');
$check('tanggal spesifik bukan hari ini',KostBotIntent::detect('jadwal tanggal 23'),'unknown');
$check('minggu lalu bukan hari ini',KostBotIntent::detect('menu minggu lalu'),'unknown');
echo "$count cases; $fail failed\n";exit($fail?1:0);
