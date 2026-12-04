import base64, html, io, json, re, sys, time
from pathlib import Path
from PIL import Image, ImageOps
from playwright.sync_api import sync_playwright
from collections import Counter
from visuals import cutout, palette, uri, scene, icon
import os

root=Path(__file__).parent
template=(root/'template.html').read_text()
out=Path(sys.argv[2]); out.mkdir(parents=True,exist_ok=True)
rows=json.loads(Path(sys.argv[1]).read_text())
test_mode='--self-test' in sys.argv[3:]
coffee_mode='--coffee' in sys.argv[3:]
expected=3 if test_mode else len(rows) if coffee_mode else 20
assert expected>0
if coffee_mode: template=(root/'coffee.html').read_text()
assert len(rows)==expected and len({p['id'] for p in rows})==expected
esc=lambda s:html.escape(str(s),quote=True)
priority=['объем','объём','количество','вес','масса','назначение','совместимость','материал','размер','тип','форма','ресурс','комплектация']
def facts(p):
    candidates=[]
    for name, vals in p['attributes'].items():
        n=name.lower()
        if coffee_mode and (re.search(r'упаков|завод|транспорт|логист|брутто|габарит|срок годности',n) and not re.fullmatch(r'количество (?:таблеток|саше|пакетиков) в упаковке(?:, шт\.?)?',n)): continue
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
    if coffee_mode:
        candidates=[c for c in candidates if not re.search(r'упаков|завод|брутто|транспорт|логист',c[1].lower()) or re.search(r'количество (таблеток|саше|пакетиков)',c[1].lower())]
        candidates=[c for c in candidates if c[1].lower() not in ('тип','форма')]
        unique={}
        for c in sorted(candidates,key=lambda x:x[0]): unique.setdefault(c[2].casefold(),c)
        return list(unique.values())[:4]
    return sorted(candidates,key=lambda x:x[0])[:4]
def variant(p):
    n=(p['category']+' '+p['name']).lower()
    if any(x in n for x in ['набор','комплект']): return 'kit'
    if any(x in n for x in ['фильтр','щетк','щёт','запчаст']): return 'parts'
    if any(x in n for x in ['жидк','декальц','молоч']): return 'liquid'
    return 'standard'
report=[]; failures=[]; start=time.monotonic()
with sync_playwright() as pw:
    browser=pw.chromium.launch(headless=True)
    page=browser.new_page(viewport={'width':1200,'height':1600},device_scale_factor=1)
    page.route('**/*',lambda route:route.abort())
    for p in rows:
        try:
            t=time.monotonic(); f=facts(p)
            with Image.open(io.BytesIO(base64.b64decode(p['image'],validate=True))) as im:
                obj,cutout_mode=cutout(im,test_mode)
            colors=palette(obj)
            data=uri(obj)
            if coffee_mode:
                (out/'originals').mkdir(exist_ok=True)
                (out/'originals'/f"{p['id']}.img").write_bytes(base64.b64decode(p['image'],validate=True))
                (out/'originals'/f"{p['id']}.json").write_text(json.dumps({k:v for k,v in p.items() if k!='image'},ensure_ascii=False,indent=2))
            background,scene_name=('', 'coffee-clean-neutral') if coffee_mode else scene(os.environ.get('LEKRATTO_SCENES',str(root/'assets'/'backgrounds')),variant(p))
            hero=next((x for x in f if re.search(r'\d',x[2]) and any(k in x[1].lower() for k in ['вес','масса','объем','объём','количество'])),None)
            side=[x for x in f if x!=hero][:3]
            f=side+([hero] if hero else [])
            markup=''.join('<div class="fact">'+icon(n,v)+'<div class="label">'+esc(n)+'</div><div class="value">'+esc(v)+'</div></div>' for _,n,v,_ in side)
            hero_markup=('<div class="value">'+esc(hero[2])+'</div><div class="label">'+esc(hero[1])+'</div>') if hero else ''
            values={'variant':variant(p),'category':esc('Уход за кофемашинами' if coffee_mode else p['category']),'name':esc(p['name']),'image':data,'facts':markup,'hero':hero_markup,'article':esc(p['article']),'background':background,'scene_class':'has-photo' if background else '',**colors}
            doc=re.sub(r'\{\{(\w+)\}\}',lambda m:values[m[1]],template)
            page.set_content(doc,wait_until='load'); page.evaluate('document.fonts.ready')
            layout=page.evaluate("""() => {
              const $=s=>document.querySelector(s), r=e=>e.getBoundingClientRect();
              const canvas=$('.canvas'), name=$('.name'), cat=$('.category'), photo=$('.photo'), facts=$('.facts'), hero=$('.hero-fact'), footer=$('.footer');
              const fit=(el,start,min,ok)=>{for(let size=start;size>=min;size-=2){el.style.fontSize=size+'px';if(ok())return true;}return false;};
              name.style.maxHeight='none';
              name.style.lineHeight='1.24';
              name.style.padding='4px 0';
              fit(cat,30,18,()=>r(cat).height<=100);
              fit(name,68,26,()=>r(name).bottom<=465);
              fit(footer,24,16,()=>r(footer).height<=90);
              if(hero.textContent.trim()){
                fit(hero.querySelector('.value'),52,26,()=>r(hero).height<=210);
                fit(hero.querySelector('.label'),28,18,()=>r(hero).height<=210);
                photo.style.height=Math.max(250,r(hero).top-r(photo).top-28)+'px';
              }
              for(let size=34;size>=20;size-=2){
                for(const el of facts.querySelectorAll('.value'))el.style.fontSize=size+'px';
                for(const el of facts.querySelectorAll('.label'))el.style.fontSize=Math.max(16,size-8)+'px';
                if(r(facts).bottom<=r(footer).top-24)break;
              }
              const issues=[];
              if(r(name).bottom>465)issues.push('title');
              if(r(facts).bottom>r(footer).top-24)issues.push('facts');
              if(hero.textContent.trim()&&r(hero).top<r(photo).bottom)issues.push('hero');
              if(photo.clientHeight<250)issues.push('photo');
              // Check actual foreground boxes, not decorative SVG scroll overflow.
              const cr=r(canvas);
              const foreground=[...canvas.querySelectorAll('.brand,.category,.name,.photo,.photo img,.facts,.fact,.label,.value,.hero-fact,.footer')].filter(e=>e.getClientRects().length);
              const boxes=[];
              for(const e of foreground){
                const b=r(e);
                if(b.left<cr.left-0.5||b.top<cr.top-0.5||b.right>cr.right+0.5||b.bottom>cr.bottom+0.5)boxes.push({element:e.className||e.tagName,x:b.x,y:b.y,w:b.width,h:b.height});
                if(e.matches('.brand,.label,.value,.name,.category,.footer')&&e.textContent.trim()){
                  const range=document.createRange();range.selectNodeContents(e);
                  const rects=[...range.getClientRects()];
                  const limit=e===name?Math.min(465,r(photo).top-20):e===cat?r(name).top:e.matches('.label,.value')?r(e.closest('.fact,.hero-fact')).bottom:cr.bottom;
                  for(const t of rects){
                    if(t.left<b.left-2||t.right>b.right+2||t.top<cr.top||t.bottom>limit+1){
                      issues.push('text:'+e.className);boxes.push({element:e.className,text:[t.x,t.y,t.width,t.height],box:[b.x,b.y,b.width,b.height],limit});break;
                    }
                  }
                }
              }
              if(boxes.some(b=>!b.text))issues.push('foreground');
              if(Math.abs(cr.width-1200)>0.5||Math.abs(cr.height-1600)>0.5)issues.push('canvas-size');
              return {overflow:issues.length>0,issues,boxes,scroll:[canvas.scrollWidth,canvas.scrollHeight],loaded:document.querySelector('img').naturalWidth>0};
            }""")
            if layout['overflow'] or not layout['loaded']:
                raise RuntimeError('Layout failure '+str(p['id'])+': '+json.dumps(layout))
            png=page.screenshot()
            target=out/f"{p['id']}.webp"
            with Image.open(io.BytesIO(png)) as im:
                assert im.size==(1200,1600)
                im.save(target,'WEBP',quality=88,method=4)
            report.append({'id':p['id'],'name':p['name'],'article':p['article'],'category':p['category'],'template':variant(p),'facts':[{'label':n,'value':v,'source':s} for _,n,v,s in f],'file':target.name,'bytes':target.stat().st_size,'seconds':round(time.monotonic()-t,2),'cutout':cutout_mode,'palette':colors,'scene':scene_name,'review_required':True,'source_name':p.get('source_name',p['name'])})
            print(f"Rendered {p['id']} in {report[-1]['seconds']}s",flush=True)
        except Exception as exc:
            failures.append({'id':p['id'],'error':str(exc)})
            print(f"Failed {p['id']}: {exc}",flush=True)
    browser.close()
elapsed=round(time.monotonic()-start,2)
(out/'report.json').write_text(json.dumps({'count':len(report),'failures':failures,'seconds':elapsed,'templates':dict(Counter(r['template'] for r in report)),'cutouts':dict(Counter(r['cutout'] for r in report)),'scenes':dict(Counter(r['scene'] for r in report)),'products':report},ensure_ascii=False,indent=2))
cards=''.join('<article><img loading="lazy" src="'+r['file']+'"><p>'+esc(r['name'])+'</p><small>'+esc(r['article'])+' · '+str(len(r['facts']))+' характеристик</small></article>' for r in report)
(out/'index.html').write_text('<!doctype html><html lang="ru"><meta charset="utf-8"><title>Lekratto Studio — пилот</title><style>body{font:16px system-ui;background:#fff4dc;color:#301710;padding:24px}main{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:20px}article{background:white;padding:12px;border-radius:12px}img{width:100%}</style><h1>Lekratto Studio — каталог</h1><p>Требуется проверка. Оригиналы не изменены.</p><main>'+cards+'</main></html>')
print(f"Rendered {len(report)} images in {elapsed}s; total bytes {sum(r['bytes'] for r in report)}")

if failures: sys.exit(1)
