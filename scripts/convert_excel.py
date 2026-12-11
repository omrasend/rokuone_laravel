#!/usr/bin/env python3
"""Convert update.xlsx to data.json. Requires openpyxl: python -m pip install openpyxl"""
import sys, json, re, os
from datetime import datetime, date
from openpyxl import load_workbook
src = sys.argv[1] if len(sys.argv)>1 else os.path.join(os.path.dirname(__file__),'update.xlsx')
output_path = sys.argv[2] if len(sys.argv)>2 else os.path.join(os.path.dirname(__file__),'data.json')
wb=load_workbook(src,data_only=True,read_only=True)
def s(v):
    if v is None: return None
    return str(v).strip()
def n(v):
    if v is None or v=='': return 0.0
    if isinstance(v,(int,float)): return float(v)
    t=str(v).strip().replace('Rp','').replace(' ','')
    if '%' in t: t=t.replace('%','')
    # Excel-export values use Indonesian thousands separators
    if ',' in t and '.' in t: t=t.replace('.','').replace(',','.')
    elif ',' in t: t=t.replace(',','.')
    elif t.count('.')>1: t=t.replace('.','')
    try: return float(t)
    except: return 0.0
def val(ws,r,c): return ws.cell(r,c).value
def sheet_meta(ws):
    title=s(val(ws,1,1)) or ws.title
    row2=s(val(ws,2,1)) or ''
    period=' '.join(str(ws.cell(4,c).value).strip() for c in range(1,ws.max_column+1) if ws.cell(4,c).value is not None)
    period=re.sub(r'^Sampai Dengan\s*:?\s*','',period,flags=re.I).strip()
    # common label in this workbook is "Sampai Dengan : September"
    return {'sheet':ws.title,'title':title,'updated_at':row2.replace('Waktu unduh excel:','').strip(),'period':period}
meta_sheets=[]
for ws in wb.worksheets:
    m=sheet_meta(ws)
    if ws.title.lower()=='peringkat kl': m['title']='Peringkat KL'
    meta_sheets.append(m)
# Prefer the latest date/time found in row 2 across sheets.
def dt_key(x):
    t=x.get('updated_at','')
    m=re.search(r'(\d{2}-\d{2}-\d{4})\s+(\d{2}:\d{2}:\d{2})',t)
    if m:
        try:return datetime.strptime(m.group(1)+' '+m.group(2),'%d-%m-%Y %H:%M:%S')
        except: pass
    return datetime.min
latest=max(meta_sheets,key=dt_key) if meta_sheets else {}
period=latest.get('period') or next((x.get('period') for x in meta_sheets if x.get('period')), '')
meta={'source':os.path.basename(src),'updated_at':latest.get('updated_at',''),'period':period,'note':'Data hasil konversi workbook Excel.','sheets':meta_sheets}
data={'meta':meta}
# IPA tables
for aliases,key in [(['ikpa kl','ipa kl'],'ipa_kl'),(['ikpa eselon 1','ipa eselon 1'],'ipa_eselon1')]:
    sheet=next((name for name in aliases if name in wb.sheetnames), None)
    if sheet is None: raise ValueError('Sheet IKPA/IPA tidak ditemukan: '+', '.join(aliases))
    ws=wb[sheet]; rows=[]
    for r in range(8,ws.max_row+1):
        if str(val(ws,r,5) or '').strip().upper()!='NILAI': continue
        rows.append({'no':s(val(ws,r,1)),'periode':s(val(ws,r,2)),'kode':s(val(ws,r,3)),'nama':s(val(ws,r,4)),
          'revisi_dipa':n(val(ws,r,6)),'deviasi_hal_iii':n(val(ws,r,7)),'nilai_perencanaan':n(val(ws,r,8)),'penyerapan':n(val(ws,r,9)),
          'belanja_kontraktual':n(val(ws,r,10)),'penyelesaian_tagihan':n(val(ws,r,11)),'pengelolaan_up_tup':n(val(ws,r,12)),
          'nilai_pelaksanaan':n(val(ws,r,13)),'capaian_output':n(val(ws,r,14)),'nilai_hasil':n(val(ws,r,15)),
          'nilai_total':n(val(ws,r,16)),'konversi_bobot':s(val(ws,r,17)),'dispensasi_spm':n(val(ws,r,18)),'nilai_akhir':n(val(ws,r,19))})
    data[key]=rows
# Budget sheets; names can be merged vertically, carry the most recent non-empty label.
types=['Pegawai','Barang','Modal','Beban Bunga','Subsidi','Hibah','Bansos','Lain-Lain','Transfer']
sheetmap=[('rb per bagian anggaran','bagian_anggaran'),('rb eselon 1','eselon1'),('rb per jenis kegiatan','jenis_kegiatan'),('rb per jenis kewenangan','jenis_kewenangan'),('rb satker','satker'),('rb per sumber dana','sumber_dana')]
for sheet,key in sheetmap:
    if sheet not in wb.sheetnames: continue
    ws=wb[sheet]; records=[]; current=None
    for r in range(7,ws.max_row+1):
        name=s(val(ws,r,2))
        if name: current=name
        status=s(val(ws,r,3))
        if current and status and status.upper() in ('PAGU','REALISASI','SISA'):
            rec={'nama':current,'status':status.upper()}
            for j,t in enumerate(types,start=4): rec[t.lower().replace(' ','_')]=n(val(ws,r,j))
            rec['total']=n(val(ws,r,13)); records.append(rec)
    grouped={}
    for rec in records: grouped.setdefault(rec['nama'],{})[rec['status']]=rec
    out=[]
    for name,g in grouped.items():
        pg=g.get('PAGU',{}); rl=g.get('REALISASI',{}); ss=g.get('SISA',{})
        if not pg and not rl: continue
        out.append({'nama':name,'pagu':pg.get('total',0),'realisasi':rl.get('total',0),'sisa':ss.get('total',max(0,pg.get('total',0)-rl.get('total',0))),
          'jenis':{t:{'pagu':pg.get(t.lower().replace(' ','_'),0),'realisasi':rl.get(t.lower().replace(' ','_'),0),'sisa':ss.get(t.lower().replace(' ','_'),0)} for t in types}})
    data[key]=out
# Baca hanya tabel sumber diagram nilai RPD/REALISASI/DEVIASI pada tiap sheet.
# Sheet tambahan tidak menjadi item sidebar; hanya menjadi bagian dari menu Deviasi.
def read_deviation_chart(ws):
    header_row=next((r for r in range(1,ws.max_row+1)
        if str(val(ws,r,2) or '').strip().upper()=='KDPDTT'
        and str(val(ws,r,3) or '').strip().upper()=='JAN'
        and all(str(val(ws,r+j,2) or '').strip().upper()==key
                for j,key in enumerate(('RPD','REALISASI','DEVIASI'),1))),None)
    if header_row is None:
        raise ValueError('Tabel sumber grafik RPD / REALISASI / DEVIASI tidak ditemukan pada sheet '+ws.title)
    months=[]; series={'rpd':[],'realisasi':[],'deviasi':[]}
    for col in range(3,ws.max_column+1):
        month=s(val(ws,header_row,col))
        if month is None or month.upper() not in ('JAN','FEB','MAR','APR','MEI','JUN','JUL','AGS','SEP','SEPT','OKT','NOV','DES'):
            continue
        months.append(month)
        for j,key in enumerate(('rpd','realisasi','deviasi'),1):
            cell=val(ws,header_row+j,col)
            series[key].append(None if cell is None or str(cell).strip()=='' or (isinstance(cell,str) and cell.startswith('#')) else n(cell)*100)
    return {'months':months,'series':series}
for sheet,key in [('deviasi','deviasi'),('deviasi pegawai','deviasi_pegawai'),('deviasi barang','deviasi_barang'),('deviasi modal','deviasi_modal')]:
    if sheet in wb.sheetnames:
        data[key]=read_deviation_chart(wb[sheet])

# Ranking KL sheet is a single cell in this workbook; preserve that value, never invent a ranking.
ws=wb['peringkat kl']; data['peringkat_kl']=val(ws,1,1)
ba=data.get('bagian_anggaran',[{}])[0] if data.get('bagian_anggaran') else {}
p=float(ba.get('pagu',0)); r=float(ba.get('realisasi',0)); ss=float(ba.get('sisa',max(0,p-r)))
data['summary']={'pagu':p,'realisasi':r,'sisa':ss,'persentase':round(r/p*100,2) if p else 0,'jumlah_eselon1':len(data.get('eselon1',[])),'jumlah_satker':len(data.get('satker',[]))}
with open(output_path,'w',encoding='utf-8') as f: json.dump(data,f,ensure_ascii=False,indent=2)
print('OK: data.json berhasil diperbarui dari',os.path.basename(src))
