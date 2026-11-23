<?php
declare(strict_types=1);
require_once app_path('archive.php');
try {rokuArchiveMigration();}catch(Throwable $ex){error_log('RokuONE database: '.$ex->getMessage());}
$archiveFiles=rokuArchiveDates();
$selectedDate=trim((string)($_GET['tanggal']??''));
if($selectedDate!=='' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/',$selectedDate) || !checkdate((int)substr($selectedDate,5,2),(int)substr($selectedDate,8,2),(int)substr($selectedDate,0,4)))){$selectedDate='';}
$defaultDate=$archiveFiles?array_key_last($archiveFiles):'';
$effectiveDate=$selectedDate!==''?$selectedDate:$defaultDate;
$missingHistoryDate=$selectedDate!==''&&!isset($archiveFiles[$selectedDate]);
$dataPath=$archiveFiles[$effectiveDate]??null;
$data=$dataPath?json_decode((string)@file_get_contents($dataPath),true):null;
if(!is_array($data)){$data=['meta'=>['source'=>'-','updated_at'=>'','period'=>'','sheets'=>[]],'summary'=>['pagu'=>0,'realisasi'=>0,'sisa'=>0,'persentase'=>0],'ipa_kl'=>[],'ipa_eselon1'=>[]];}
if($missingHistoryDate){$data=['meta'=>['source'=>'-','updated_at'=>'','period'=>'','sheets'=>[]],'summary'=>['pagu'=>0,'realisasi'=>0,'sisa'=>0,'persentase'=>0],'ipa_kl'=>[],'ipa_eselon1'=>[]];}
function rupiah($n):string{return 'Rp '.number_format((float)$n,0,',','.');}
function pct($n):string{return number_format((float)$n,2,',','.').'%';}
$map=['ikpa eselon 1'=>['page'=>'ipa_eselon1','key'=>'ipa_eselon1','icon'=>'bi-speedometer2'],'ipa eselon 1'=>['page'=>'ipa_eselon1','key'=>'ipa_eselon1','icon'=>'bi-speedometer2'],'ikpa kl'=>['page'=>'ipa_kl','key'=>'ipa_kl','icon'=>'bi-award'],'ipa kl'=>['page'=>'ipa_kl','key'=>'ipa_kl','icon'=>'bi-award'],'rb per bagian anggaran'=>['page'=>'bagian_anggaran','key'=>'bagian_anggaran','icon'=>'bi-wallet2'],'rb eselon 1'=>['page'=>'rb_eselon1','key'=>'eselon1','icon'=>'bi-diagram-3'],'rb per sumber dana'=>['page'=>'sumber_dana','key'=>'sumber_dana','icon'=>'bi-cash-coin'],'rb per jenis kegiatan'=>['page'=>'kegiatan','key'=>'jenis_kegiatan','icon'=>'bi-list-check'],'rb per jenis kewenangan'=>['page'=>'kewenangan','key'=>'jenis_kewenangan','icon'=>'bi-layers'],'rb satker'=>['page'=>'satker','key'=>'satker','icon'=>'bi-buildings'],'deviasi'=>['page'=>'deviasi','key'=>'deviasi','icon'=>'bi-graph-up-arrow'],'peringkat kl'=>['page'=>'peringkat_kl','key'=>'peringkat_kl','icon'=>'bi-trophy']];
$metaSheets=$data['meta']['sheets']??[];$nav=[];
foreach($metaSheets as $sm){$sk=strtolower(trim($sm['sheet']??''));if(isset($map[$sk])){$it=$map[$sk];$it['title']=$sk==='deviasi'?'Deviasi':($sm['title']??($sk==='peringkat kl'?'Peringkat KL':$sk));$it['sheet']=$sk;$it['updated_at']=$sm['updated_at']??'';$it['period']=$sm['period']??'';$nav[]=$it;}}
$nav=array_values(array_filter($nav,fn($x)=>($x['page']??'')!=='bagian_anggaran'));
$devItem=null;$rankItem=null;$rest=[];
foreach($nav as $entry){if($entry['page']==='deviasi')$devItem=$entry;elseif($entry['page']==='peringkat_kl')$rankItem=$entry;else $rest[]=$entry;}
$nav=$rest;if($devItem)$nav[]=$devItem;if($rankItem)$nav[]=$rankItem;
array_unshift($nav,['page'=>'ikhtisar','key'=>'ikhtisar','title'=>'Ikhtisar','icon'=>'bi-grid-1x2-fill','sheet'=>'ikhtisar']);
$page=$_GET['page']??'ikhtisar';$current=null;foreach($nav as $it){if($it['page']===$page){$current=$it;break;}}if(!$current){$current=$nav[0]??['page'=>'ipa_kl','title'=>'Indikator Pelaksanaan Anggaran KL','key'=>'ipa_kl','icon'=>'bi-award','sheet'=>'ipa kl'];$page=$current['page'];}
$summary=$data['summary']??['pagu'=>0,'realisasi'=>0,'sisa'=>0,'persentase'=>0];$ipaKl=$data['ipa_kl'][0]??[];
function budgetTable($rows){echo '<div class="table-responsive"><table class="table table-hover align-middle data-table"><thead><tr><th>Nama / Unit</th><th class="text-end">Pagu</th><th class="text-end">Realisasi</th><th class="text-end">Sisa</th><th style="min-width:140px">Serapan</th></tr></thead><tbody>';foreach($rows as $r){$p=(float)($r['pagu']??0);$a=(float)($r['realisasi']??0);$s=(float)($r['sisa']??max(0,$p-$a));$rate=$p>0?$a/$p*100:0;echo '<tr><td class="fw-semibold">'.e($r['nama']??'-').'</td><td class="text-end">'.e(rupiah($p)).'</td><td class="text-end fw-semibold">'.e(rupiah($a)).'</td><td class="text-end text-secondary">'.e(rupiah($s)).'</td><td><div class="d-flex justify-content-between small mb-1"><span>'.e(pct($rate)).'</span></div><div class="progress"><div class="progress-bar" style="width:'.e(min(100,max(0,$rate))).'%"></div></div></td></tr>'; }echo '</tbody></table></div>';}
function integratedPie($items,$title,$centerLabel,$centerValue,$eyebrow='VISUALISASI ANGGARAN'){
 $items=array_values(array_filter($items,fn($x)=>(float)($x['nilai']??0)>0));
 $total=array_sum(array_map(fn($x)=>(float)$x['nilai'],$items));if($total<=0)return;
 $palette=['#426ee6','#16aa9a','#eca235','#8964d9','#e66d83','#478ec7','#92a4b8'];
 $n=count($items);$left=(int)ceil($n/2);$right=$n-$left;
 // SVG contains the diagram, connector lines, percentages and full rupiah figures together.
 echo '<section class="viz-panel integrated-viz"><div class="viz-heading"><div><div class="viz-eyebrow">'.e($eyebrow).'</div><h2>'.e($title).'</h2><p>Label dan angka melekat pada diagram; berdasarkan data master Excel.</p></div><span class="viz-pill"><i class="bi bi-pie-chart-fill"></i> Diagram terpadu</span></div>';
 echo '<div class="integrated-figure"><svg class="integrated-pie" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1100 590" role="img" aria-label="'.e($title).'">';
 echo '<circle cx="550" cy="290" r="157" fill="none" stroke="#edf1f8" stroke-width="75"/>';
 $circ=2*M_PI*157;$offset=0;
 foreach($items as $i=>$item){$share=(float)$item['nilai']/$total;$len=$share*$circ;$color=$palette[$i%count($palette)];echo '<circle cx="550" cy="290" r="157" fill="none" stroke="'.e($color).'" stroke-width="75" stroke-dasharray="'.e(sprintf('%.7f %.7f',$len,max(0,$circ-$len))).'" stroke-dashoffset="'.e(sprintf('%.7f',-$offset)).'" transform="rotate(-90 550 290)"><title>'.e($item['nama']).' – '.e(pct($share*100)).' – '.e(rupiah($item['nilai'])).'</title></circle>';$offset+=$len;}
 echo '<circle cx="550" cy="290" r="110" fill="var(--pie-inner, #fff)"/><text class="pie-center-caption" x="550" y="274" text-anchor="middle">'.e($centerLabel).'</text><text class="pie-center-number" x="550" y="309" text-anchor="middle">'.e($centerValue).'</text>';
 // Callout labels are laid out around the circle, and connected to matching slices.
 $cumulative=0;
 foreach($items as $i=>$item){$share=(float)$item['nilai']/$total;$theta=(-90+360*($cumulative+$share/2))*M_PI/180;$cumulative+=$share;
 $isLeft=$i<$left;$slot=$isLeft?$i:$i-$left;$count=$isLeft?$left:$right;
 $y=$count<=1?290:(110+$slot*(355/($count-1)));$labelX=$isLeft?20:850;$midX=$isLeft?275:825;$tx=550+210*cos($theta);$ty=290+210*sin($theta);$color=$palette[$i%count($palette)];
 echo '<path d="M'.e(sprintf('%.2f %.2f',$tx,$ty)).' L'.e($midX).' '.e($y).' L'.e($isLeft?255:845).' '.e($y).'" fill="none" stroke="'.e($color).'" stroke-width="2" opacity=".65"/>';
 echo '<circle cx="'.e(sprintf('%.2f',$tx)).'" cy="'.e(sprintf('%.2f',$ty)).'" r="4.5" fill="'.e($color).'"/>';
 $name=trim((string)$item['nama']);$chars=preg_split('//u',$name,-1,PREG_SPLIT_NO_EMPTY);$short=is_array($chars)&&count($chars)>34?implode('',array_slice($chars,0,33)).'…':$name;
 echo '<g><title>'.e($name).' – '.e(rupiah($item['nilai'])).'</title><rect x="'.e($labelX).'" y="'.e($y-47).'" width="230" height="83" rx="11" class="pie-label-bg"/><rect x="'.e($labelX+12).'" y="'.e($y-33).'" width="7" height="12" rx="3" fill="'.e($color).'"/><text x="'.e($labelX+26).'" y="'.e($y-23).'" class="pie-label-name">'.e($short).'</text><text x="'.e($labelX+12).'" y="'.e($y+1).'" class="pie-label-percentage">'.e(pct($share*100)).'</text><text x="'.e($labelX+12).'" y="'.e($y+24).'" class="pie-label-amount">'.e(rupiah($item['nilai'])).'</text></g>';
 }
 echo '</svg></div><p class="pie-integrated-note">Arahkan kursor ke irisan untuk melihat nama kategori lengkap. Angka rupiah tetap ditampilkan penuh.</p></section>';
}
function visualDonut($rows,$title='Komposisi Realisasi',$limit=6){
 $items=[];foreach($rows as $r){$value=max(0,(float)($r['realisasi']??0));if($value>0)$items[]=['nama'=>(string)($r['nama']??'Lainnya'),'nilai'=>$value];}
 usort($items,fn($a,$b)=>$b['nilai']<=>$a['nilai']);if(!$items)return;
 $total=array_sum(array_column($items,'nilai'));if(count($items)>$limit){$extra=array_slice($items,$limit);$items=array_slice($items,0,$limit);$items[]=['nama'=>'Lainnya ('.count($extra).' data)','nilai'=>array_sum(array_column($extra,'nilai'))];}
 integratedPie($items,$title,'Total Realisasi',rupiah($total));
}
function budgetExplodedPie(array $summary): void {
 $p=max(0,(float)($summary['pagu']??0));
 $a=max(0,(float)($summary['realisasi']??0));
 if($p<=0){echo '<section class="budget-overview"><h2>Serapan Anggaran Kementerian</h2><p>Data pagu belum tersedia.</p></section>';return;}
 $rate=max(0,min(1,$a/$p));$remain=1-$rate;$s=max(0,$p-$a);
 $start=-M_PI/2.15;
 $cx=288;$cy=176;$radius=110;$explode=22;$inner=55;
 $wedge=function(float $start,float $fraction,string $fill,float $dx,float $dy) use($cx,$cy,$radius):string {
   $ccx=$cx+$dx;$ccy=$cy+$dy;
   if($fraction<=0)return '';
   if($fraction>=.999999)return '<circle cx="'.e($ccx).'" cy="'.e($ccy).'" r="'.e($radius).'" fill="'.e($fill).'" />';
   $end=$start+2*M_PI*$fraction;
   $x1=$ccx+$radius*cos($start);$y1=$ccy+$radius*sin($start);
   $x2=$ccx+$radius*cos($end);$y2=$ccy+$radius*sin($end);
   $d=sprintf('M %.3f %.3f L %.3f %.3f A %.3f %.3f 0 %d 1 %.3f %.3f Z',$ccx,$ccy,$x1,$y1,$radius,$radius,$fraction>.5?1:0,$x2,$y2);
   return '<path d="'.e($d).'" fill="'.e($fill).'"/>';
 };
 $middleSisa=$start+M_PI*$remain;
 $middleRealisasi=$start+2*M_PI*$remain+M_PI*$rate;
 $sx=$explode*cos($middleSisa);$sy=$explode*sin($middleSisa);
 $ax=$explode*cos($middleRealisasi);$ay=$explode*sin($middleRealisasi);
 $svg=$wedge($start,$remain,'url(#pieceAmber)',$sx,$sy).$wedge($start+2*M_PI*$remain,$rate,'url(#pieceTeal)',$ax,$ay);
 $sisaCx=$cx+$sx; $sisaCy=$cy+$sy; $realCx=$cx+$ax; $realCy=$cy+$ay;
 $sisaPx=$sisaCx+($radius+6)*cos($middleSisa); $sisaPy=$sisaCy+($radius+6)*sin($middleSisa);
 $realPx=$realCx+($radius+6)*cos($middleRealisasi); $realPy=$realCy+($radius+6)*sin($middleRealisasi);
 echo '<section class="budget-overview budget-outward budget-v27" aria-label="Serapan Anggaran Kementerian">';
 // Overview screenshot: diagram starts immediately, without extra heading.

 echo '<div class="budget-overview-grid"><div class="budget-pie-area"><svg class="budget-exploded-chart" viewBox="0 0 520 350" role="img" aria-label="Diagram pie terurai. Realisasi '.e(pct($rate*100)).', sisa '.e(pct($remain*100)).'">';
 echo '<defs><linearGradient id="pieceTeal" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#46d2cd"/><stop offset="1" stop-color="#1672b9"/></linearGradient><linearGradient id="pieceAmber" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ffd05d"/><stop offset="1" stop-color="#ff8429"/></linearGradient></defs>';
 echo '<g>'.$svg.'</g>';
 echo '<circle cx="'.e($cx).'" cy="'.e($cy).'" r="'.e($inner).'" fill="white" stroke="#eef3fa" stroke-width="2"/>';
 // Donut center remains empty as in the approved dashboard preview. 

 echo '<line x1="15" y1="188" x2="'.e(sprintf('%.2f',$realPx)).'" y2="188" stroke="#10bca7" stroke-width="2.5" stroke-linecap="butt" vector-effect="non-scaling-stroke"/><circle cx="'.e(sprintf('%.2f',$realPx)).'" cy="188" r="5.5" fill="white" stroke="#10bca7" stroke-width="2.5"/>';
 echo '<text x="15" y="180" fill="#183554" font-size="13" font-weight="700">Realisasi</text><text x="15" y="220" fill="#1ca8b0" font-size="28" font-weight="800">'.e(pct($rate*100)).'</text>';
 // V30: one uninterrupted thin horizontal connector, matching the Realisasi line.
 // Keep the label adjacent to the chart rather than stretching the line far right.
 $sisaLineY=round($sisaPy,2);
 $sisaLineStart=$sisaPx;
 // Single SVG line, fixed weight, ending exactly below the percentage label.
 $sisaLabelX=$sisaLineStart+58;
 $sisaLineEnd=min(515,$sisaLabelX+182);
 echo '<line x1="'.e(sprintf('%.2f',$sisaLineStart)).'" y1="'.e(sprintf('%.2f',$sisaLineY)).'" x2="'.e(sprintf('%.2f',$sisaLineEnd)).'" y2="'.e(sprintf('%.2f',$sisaLineY)).'" stroke="#f17a1c" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="butt" vector-effect="non-scaling-stroke" />';
 echo '<circle cx="'.e(sprintf('%.2f',$sisaLineStart)).'" cy="'.e(sprintf('%.2f',$sisaLineY)).'" r="5" fill="white" stroke="#f17a1c" stroke-width="2"/>';
 echo '<text x="'.e(sprintf('%.2f',$sisaLabelX)).'" y="'.e(sprintf('%.2f',$sisaLineY-11)).'" fill="#183554" font-size="13" font-weight="700">Sisa Anggaran</text><text x="'.e(sprintf('%.2f',$sisaLabelX)).'" y="'.e(sprintf('%.2f',$sisaLineY+26)).'" fill="#f17a1c" font-size="28" font-weight="800">'.e(pct($remain*100)).'</text>';
 echo '</svg></div>';
 echo '<div class="budget-total-cards"><div class="budget-total-card budget-card-pagu"><span class="budget-card-icon"><i class="bi bi-folder2-open"></i></span><div class="budget-card-main"><b>Total Pagu</b><strong>'.e(rupiah($p)).'</strong></div><div class="budget-card-side"><span>100,00%</span></div></div>';
 echo '<div class="budget-total-card budget-card-realisasi"><span class="budget-card-icon"><i class="bi bi-bar-chart-line"></i></span><div class="budget-card-main"><b>Total Realisasi</b><strong>'.e(rupiah($a)).'</strong></div><div class="budget-card-side"><span>'.e(pct($rate*100)).'</span></div></div>';
 echo '<div class="budget-total-card budget-card-sisa"><span class="budget-card-icon"><i class="bi bi-pie-chart"></i></span><div class="budget-card-main"><b>Sisa Anggaran</b><strong>'.e(rupiah($s)).'</strong></div><div class="budget-card-side"><span>'.e(pct($remain*100)).'</span></div></div></div></div></section>';
}

function ipaTable($rows){echo '<div class="table-responsive"><table class="table table-hover align-middle data-table"><thead><tr><th>No</th><th>Kode</th><th>Nama Eselon / KL</th><th class="text-end">Nilai Perencanaan</th><th class="text-end">Nilai Pelaksanaan</th><th class="text-end">Nilai Hasil</th><th class="text-end nilai-akhir-col">Nilai Akhir</th></tr></thead><tbody>';foreach($rows as $r){echo '<tr><td>'.e($r['no']??'').'</td><td>'.e($r['kode']??'').'</td><td class="fw-semibold">'.e($r['nama']??'').'</td><td class="text-end">'.e(number_format((float)($r['nilai_perencanaan']??0),2,',','.')).'</td><td class="text-end">'.e(number_format((float)($r['nilai_pelaksanaan']??0),2,',','.')).'</td><td class="text-end">'.e(number_format((float)($r['nilai_hasil']??0),2,',','.')).'</td><td class="text-end fw-bold nilai-akhir-col">'.e(number_format((float)($r['nilai_akhir']??0),2,',','.')).'</td></tr>';}echo '</tbody></table></div>';}
$timestamp=$data['meta']['updated_at']??'';$period=$data['meta']['period']??'';
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $current['title'] ?? 'Dashboard' }} | Biro Keuangan &amp; BMN</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link href="{{ asset('assets/css/style.css') }}?v={{ file_exists(public_path('assets/css/style.css')) ? filemtime(public_path('assets/css/style.css')) : '1' }}" rel="stylesheet"><link href="{{ asset('assets/css/pie-visual-v2.css') }}?v=2" rel="stylesheet"><link href="{{ asset('assets/css/exploded-budget.css') }}?v={{ file_exists(public_path('assets/css/exploded-budget.css')) ? filemtime(public_path('assets/css/exploded-budget.css')) : '1' }}" rel="stylesheet"></head><body><div class="app-shell"><aside class="sidebar" id="sidebar"><div class="brand"><img class="brand-logo" src="{{ asset('assets/img/logo-kemendespdt.png') }}" alt="Logo Kementerian Desa dan Pembangunan Daerah Tertinggal"><div class="brand-caption">KEMENTERIAN DESA DAN PEMBANGUNAN DAERAH TERTINGGAL</div></div><nav class="nav flex-column"><?php foreach($nav as $it): ?><a class="nav-link <?=($it['page']===$page?'active':'')?>" href="?page={{ $it['page'] }}<?= $selectedDate!==''?'&amp;tanggal='.rawurlencode($selectedDate):'' ?>" title="{{ $it['title'] }}"><i class="{{ $it['icon'] }}"></i><span>{{ $it['title'] }}</span></a><?php endforeach;?></nav><a class="admin-link" href="admin.php?reauth=1"><i class="bi bi-shield-lock"></i> Admin / Update Data</a></aside><main class="main-area"><header class="topbar"><button class="btn btn-light menu-toggle" id="menuToggle" aria-label="Buka menu"><i class="bi bi-list"></i></button><div class="breadcrumb-line"><?php if($page==='ikhtisar'): ?><strong class="breadcrumb-brand">DASHBOARD INFORMASI KEUANGAN</strong><?php endif; ?></div><div class="topbar-right"><?php if($page==='ikhtisar'): ?><a class="download-link" href="report.php<?= $selectedDate!==''?'?tanggal='.rawurlencode($selectedDate):'' ?>" aria-label="Download laporan PDF seluruh data" title="Download laporan PDF seluruh data"><i class="bi bi-download"></i><span>Download</span></a><?php endif; ?><button type="button" class="theme-toggle" id="themeToggle" aria-label="Ganti tampilan terang atau gelap" title="Ganti mode tampilan"><i class="bi bi-moon-stars-fill" id="themeIcon" aria-hidden="true"></i></button></div></header><div class="page-content <?= $page==='ikhtisar'?'overview-page':'detail-page' ?>"><?php if($page==='ikhtisar'): ?><div class="page-heading"><form class="date-chip date-picker-chip" id="historyDateForm" method="get" action="/"><input type="hidden" name="page" value="ikhtisar"><label for="historyDate"><i class="bi bi-calendar3 me-1"></i> Pilih tanggal data</label><div class="date-picker-row"><input type="date" id="historyDate" name="tanggal" value="{{ $effectiveDate!==''?$effectiveDate:date('Y-m-d') }}" aria-label="Pilih tanggal data" title="Pilih tanggal untuk langsung membuka data" required></div></form></div><?php endif; ?><?php if($missingHistoryDate): ?><div class="history-empty" role="status"><i class="bi bi-calendar-x" aria-hidden="true"></i><div><strong>Data tanggal <?=e(date('d-m-Y',strtotime($selectedDate)))?> belum tersedia.</strong><p>Tidak ada data Excel dengan tanggal pembaruan tersebut. <a href="?page=ikhtisar">Pilih tanggal lain melalui kalender di Ikhtisar</a>.</p></div></div>
<?php elseif($page==='ikhtisar'): ?>
<!-- Ikhtisar: semua data langsung dalam dashboard; unduh laporan hanya tersedia melalui tombol di toolbar atas halaman ini. -->
<section class="ikhtisar-native" aria-label="Ikhtisar seluruh data laporan">
<?php
$meta=$data['meta']??[];
$sections=[
 ['key'=>'ipa_kl','title'=>'Indikator Pelaksanaan Anggaran KL','type'=>'ipa'],
 ['key'=>'ipa_eselon1','title'=>'Indikator Pelaksanaan Anggaran Eselon 1','type'=>'ipa'],
 ['key'=>'eselon1','title'=>'Realisasi per Eselon 1','type'=>'budget'],
 ['key'=>'jenis_kegiatan','title'=>'Realisasi per Jenis Kegiatan','type'=>'budget'],
 ['key'=>'jenis_kewenangan','title'=>'Realisasi per Jenis Kewenangan','type'=>'budget'],
 ['key'=>'sumber_dana','title'=>'Realisasi per Sumber Dana','type'=>'budget'],
 ['key'=>'satker','title'=>'Realisasi per Satker','type'=>'budget'],
];
$embed=true;
function h($v):string{return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function rp($n):string{return rupiah($n);}
function num($n):string{return number_format((float)$n,2,',','.');}
include __DIR__.'/report_content.php';
$isIkhtisarDeviasi=true;
include __DIR__.'/deviasi_content.php';
?>
</section>
<?php elseif(in_array($page,['bagian_anggaran','rb_eselon1','kegiatan','kewenangan','satker','sumber_dana'],true)): $key=$current['key'];$rows=$data[$key]??[]; ?>
<section class="panel data-only-panel"><div class="panel-head table-heading"><div><h2><?=e($current['title'])?></h2></div><div class="table-tools"><div class="search-box"><i class="bi bi-search"></i><input type="search" id="tableSearch" placeholder="Cari data..."></div><button class="btn btn-outline-secondary btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button></div></div><?php budgetTable($rows);?></section>
<?php elseif(in_array($page,['ipa_kl','ipa_eselon1'],true)): $rows=$data[$current['key']]??[]; ?>
<section class="panel data-only-panel"><div class="panel-head table-heading"><div><h2><?=e($current['title'])?></h2></div><div class="table-tools"><div class="search-box"><i class="bi bi-search"></i><input type="search" id="tableSearch" placeholder="Cari nama / kode..."></div><button class="btn btn-outline-secondary btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button></div></div><?php ipaTable($rows);?></section>
<?php elseif($page==='deviasi'): $isIkhtisarDeviasi=false; include __DIR__.'/deviasi_content.php'; ?>
<?php elseif($page==='peringkat_kl'): ?><div class="ranking-only birthday-burst"><div class="burst-glow glow-left"></div><div class="burst-glow glow-right"></div><div class="burst-rays" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span></div><div class="confetti-layer" aria-hidden="true"><i class="confetti c1"></i><i class="confetti c2"></i><i class="confetti c3"></i><i class="confetti c4"></i><i class="confetti c5"></i><i class="confetti c6"></i><i class="confetti c7"></i><i class="confetti c8"></i><i class="confetti c9"></i><i class="confetti c10"></i><i class="confetti c11"></i><i class="confetti c12"></i></div><div class="ranking-celebrate"><div class="celebrate-pill"><i class="bi bi-stars"></i><span>PERINGKAT KL</span></div><div class="ranking-main ranking-main-simple"><div class="ranking-value"><span class="ranking-number"><?=e($data['peringkat_kl']??'—')?></span></div></div></div></div>
<?php endif; ?><footer class="footer"><span>Biro Keuangan &amp; BMN <span class="footer-dot">•</span> Dashboard internal</span><span>Sumber: <?=e($data['meta']['source']??'update.xlsx')?></span></footer></div></main></div><script>document.getElementById('tableSearch')?.addEventListener('input',e=>{const q=e.target.value.toLocaleLowerCase('id');document.querySelectorAll('.data-table tbody tr').forEach(tr=>tr.style.display=tr.innerText.toLocaleLowerCase('id').includes(q)?'':'none')});document.getElementById('deviasiSearch')?.addEventListener('input',event=>{const q=event.target.value.trim().toLocaleLowerCase('id');document.querySelectorAll('[data-deviasi-panel]').forEach(panel=>{const table=panel.querySelector('.deviasi-values-table');const heading=Array.from(table.tHead.rows[0].cells),rows=Array.from(table.tBodies[0].rows);const title=panel.querySelector('h2').textContent.toLocaleLowerCase('id');panel.hidden=!!q&&!title.includes(q)&&!table.textContent.toLocaleLowerCase('id').includes(q);const matchingMonth=heading.map((cell,i)=>i===0||!q||title.includes(q)||cell.textContent.toLocaleLowerCase('id').includes(q)||rows.some(row=>row.cells[i]?.textContent.toLocaleLowerCase('id').includes(q)));heading.forEach((cell,i)=>cell.hidden=!matchingMonth[i]);rows.forEach(row=>{const matches=title.includes(q)||row.textContent.toLocaleLowerCase('id').includes(q);row.hidden=!!q&&!matches;Array.from(row.cells).forEach((cell,i)=>cell.hidden=!matchingMonth[i]);});});});document.getElementById('menuToggle')?.addEventListener('click',()=>document.getElementById('sidebar').classList.toggle('sidebar-open'));
(function(){const root=document.documentElement,btn=document.getElementById('themeToggle'),icon=document.getElementById('themeIcon');function setTheme(theme){root.setAttribute('data-theme',theme);try{localStorage.setItem('biroKeuanganTheme',theme)}catch(e){}if(icon)icon.className=theme==='dark'?'bi bi-sun-fill':'bi bi-moon-stars-fill';if(btn){btn.setAttribute('aria-pressed',theme==='dark'?'true':'false');btn.setAttribute('aria-label',theme==='dark'?'Ganti ke mode terang':'Ganti ke mode gelap');btn.setAttribute('title',theme==='dark'?'Mode gelap aktif — klik untuk mode terang':'Mode terang aktif — klik untuk mode gelap')}}let saved='light';try{saved=localStorage.getItem('biroKeuanganTheme')||'light'}catch(e){}setTheme(saved);btn?.addEventListener('click',()=>setTheme(root.getAttribute('data-theme')==='dark'?'light':'dark'))})();(function(){const field=document.getElementById('historyDate'),form=document.getElementById('historyDateForm');if(!field||!form)return;let sent=false;field.addEventListener('change',()=>{if(field.value&&!sent){sent=true;form.requestSubmit?form.requestSubmit():form.submit()}});field.addEventListener('click',()=>{if(typeof field.showPicker==='function'){try{field.showPicker()}catch(e){}}});})();</script></body></html>