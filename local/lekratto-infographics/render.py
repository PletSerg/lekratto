import base64, html, io, json, re, sys, time
from pathlib import Path
from PIL import Image, ImageOps
from playwright.sync_api import sync_playwright
from collections import Counter

root=Path(__file__).parent
template=(root/'template.html').read_text()
out=Path(sys.argv[2]); out.mkdir(parents=True,exist_ok=True)
rows=json.loads(Path(sys.argv[1]).read_text())
assert len(rows)==20 and len({p['id'] for p in rows})==20
esc=lambda s:html.escape(str(s),quote=True)
priority=['объем','объём','количество','вес','масса','назначение','совместимость','материал','размер','тип','форма','ресурс','комплектация']
def facts(p):
    candidates=[]
    for name, vals in p['attributes'].items():
        n=name.lower()
        if any(x in n for x in ['упаковки','упаковка','логист','артикул','штрихкод','код товара','бренд','страна','гарантия']): continue
        score=next((i for i,x in enumerate(priority) if x in n),99)
        v=', '.join(dict.fromkeys(str(x).strip() for x in vals if str(x).strip()))
        if score<99 and 0<len(v)<=90 and len(name)<=55:
            candidates.append((score,name,v,'attribute'))
    # Conservative extraction from descriptions: only verbatim unit phrases.
    if len(candidates)<4:
        for match in re.finditer(r'(?<![\w.,])(\d+(?:[.,]\d+)?\s*(?:мл|л|кг|г|шт\.?))(?=\s|[,;.)]|$)',p['description'],re.I):
            # Context is ambiguous without a label; retain for manual review only.
            pass
        for match in re.finditer(r'(Объ[её]м|Масса|Вес|Количество)\s*[:—]\s*(\d+(?:[.,]\d+)?\s*(?:мл|л|кг|г|шт\.?))(?=\s|[,;.)]|$)',p['description'],re.I):
            if not any(c[1].lower()==match[1].lower() for c in candidates):
                candidates.append((50,match[1],match[2],'description'))
    return sorted(candidates,key=lambda x:x[0])[:4]
def variant(p):
    n=(p['category']+' '+p['name']).lower()
    if any(x in n for x in ['набор','комплект']): return 'kit'
    if any(x in n for x in ['фильтр','щетк','щёт','запчаст']): return 'parts'
    if any(x in n for x in ['жидк','декальц','молоч']): return 'liquid'
    return 'standard'
report=[]; start=time.monotonic()
with sync_playwright() as pw:
    browser=pw.chromium.launch(headless=True)
    page=browser.new_page(viewport={'width':1200,'height':1600},device_scale_factor=1)
    page.route('**/*',lambda route:route.abort())
    for p in rows:
        t=time.monotonic(); f=facts(p)
        with Image.open(io.BytesIO(base64.b64decode(p['image'],validate=True))) as im:
            im=ImageOps.exif_transpose(im).convert('RGB'); im.thumbnail((1500,1500))
            buf=io.BytesIO(); im.save(buf,format='PNG')
        data='data:image/png;base64,'+base64.b64encode(buf.getvalue()).decode()
        hero=next((x for x in f if re.search(r'\d',x[2]) and any(k in x[1].lower() for k in ['вес','масса','объем','объём','количество'])),None)
        side=[x for x in f if x!=hero][:3]
        f=side+([hero] if hero else [])
        markup=''.join('<div class="fact"><div class="label">'+esc(n)+'</div><div class="value">'+esc(v)+'</div></div>' for _,n,v,_ in side)
        hero_markup=('<div class="value">'+esc(hero[2])+'</div><div class="label">'+esc(hero[1])+'</div>') if hero else ''
        values={'variant':variant(p),'category':esc(p['category']),'name':esc(p['name']),'image':data,'facts':markup,'hero':hero_markup,'article':esc(p['article'])}
        doc=re.sub(r'\{\{(\w+)\}\}',lambda m:values[m[1]],template)
        page.set_content(doc,wait_until='load'); page.evaluate('document.fonts.ready')
        layout=page.evaluate("""() => {
          const name=document.querySelector('.name');
          for(let size=68;name.getBoundingClientRect().height>260||name.scrollHeight>260;size-=2){if(size<30)break;name.style.fontSize=size+'px';}
          const canvas=document.querySelector('.canvas'), photo=document.querySelector('.photo');
          const facts=document.querySelector('.facts'), hero=document.querySelector('.hero-fact'), footer=document.querySelector('.footer');
          const bounds=el=>el.getBoundingClientRect();
          const category=document.querySelector('.category');
          for(let size=30;bounds(category).height>105&&size>=20;size-=2)category.style.fontSize=size+'px';
          for(let size=66;bounds(name).bottom>bounds(photo).top-24&&size>=28;size-=2)name.style.fontSize=size+'px';
          if(hero.textContent.trim()) photo.style.height=Math.max(250,bounds(hero).top-bounds(photo).top-28)+'px';
          for(let size=34;bounds(facts).bottom>bounds(footer).top-24&&size>=22;size-=2){for(const el of facts.querySelectorAll('.value'))el.style.fontSize=size+'px';for(const el of facts.querySelectorAll('.label'))el.style.fontSize=Math.max(18,size-8)+'px';}
          if(hero.textContent.trim() && bounds(hero).height>220){hero.querySelector('.value').style.fontSize='34px';hero.querySelector('.label').style.fontSize='23px';photo.style.height=Math.max(250,bounds(hero).top-bounds(photo).top-28)+'px';}
          return {overflow:canvas.scrollHeight>1600||canvas.scrollWidth>1200||bounds(name).bottom>bounds(photo).top||bounds(facts).bottom>bounds(footer).top||(hero.textContent.trim()&&bounds(hero).top<bounds(photo).bottom)||photo.clientHeight<250,loaded:document.querySelector('img').naturalWidth>0};
        }""")
        if layout['overflow'] or not layout['loaded']: raise RuntimeError('Layout failure '+str(p['id'])+': '+json.dumps(layout))
        png=page.screenshot()
        target=out/f"{p['id']}.webp"
        with Image.open(io.BytesIO(png)) as im:
            assert im.size==(1200,1600)
            im.save(target,'WEBP',quality=88,method=4)
        report.append({'id':p['id'],'name':p['name'],'article':p['article'],'category':p['category'],'template':variant(p),'facts':[{'label':n,'value':v,'source':s} for _,n,v,s in f],'file':target.name,'bytes':target.stat().st_size,'seconds':round(time.monotonic()-t,2),'review_required':True})
        print(f"Rendered {p['id']} in {report[-1]['seconds']}s",flush=True)
    browser.close()
elapsed=round(time.monotonic()-start,2)
(out/'report.json').write_text(json.dumps({'count':len(report),'seconds':elapsed,'templates':dict(Counter(r['template'] for r in report)),'products':report},ensure_ascii=False,indent=2))
cards=''.join('<article><img loading="lazy" src="'+r['file']+'"><p>'+esc(r['name'])+'</p><small>'+esc(r['article'])+' · '+str(len(r['facts']))+' характеристик</small></article>' for r in report)
(out/'index.html').write_text('<!doctype html><html lang="ru"><meta charset="utf-8"><title>Lekratto Studio — пилот</title><style>body{font:16px system-ui;background:#fff4dc;color:#301710;padding:24px}main{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:20px}article{background:white;padding:12px;border-radius:12px}img{width:100%}</style><h1>Lekratto Studio — 20 товаров</h1><p>Требуется проверка. Оригиналы не изменены.</p><main>'+cards+'</main></html>')
print(f"Rendered {len(report)} images in {elapsed}s; total bytes {sum(r['bytes'] for r in report)}")
