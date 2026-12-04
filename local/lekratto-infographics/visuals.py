import base64, io, colorsys, re
from pathlib import Path
from PIL import Image, ImageOps, ImageDraw
_session=None
def cutout(im, test=False):
    global _session
    im=ImageOps.exif_transpose(im).convert('RGBA')
    im.thumbnail((1100,1100))
    if test: return im,'test'
    if im.getchannel('A').getextrema()[0]<10:
        result=im
        mode='original-alpha'
    else:
        from rembg import remove,new_session
        if _session is None: _session=new_session('u2netp',providers=['CPUExecutionProvider'])
        result=remove(im,session=_session).convert('RGBA')
        mode='rembg-u2netp'
    mask=result.getchannel('A').point(lambda v:255 if v>=128 else 0)
    bbox=mask.getbbox()
    coverage=mask.histogram()[255]/(im.width*im.height)
    if not bbox or coverage<.08 or coverage>.98:
        return im,'fallback-original'
    x,y,r,b=bbox
    pad=12
    return result.crop((max(0,x-pad),max(0,y-pad),min(im.width,r+pad),min(im.height,b+pad))),mode
def palette(im):
    sample=im.copy();sample.thumbnail((96,96))
    bins={}
    for r,g,b,a in sample.convert('RGBA').getdata():
        h,s,v=colorsys.rgb_to_hsv(r/255,g/255,b/255)
        if a<220 or s<.22 or v<.16 or v>.99: continue
        k=int(h*24)%24
        bins[k]=bins.get(k,0)+s
    h=(max(bins,key=bins.get)+.5)/24 if bins else .53
    def color(s,v):
        return '#%02x%02x%02x'%tuple(round(x*255) for x in colorsys.hsv_to_rgb(h,s,v))
    return {'accent':color(.28,.97),'accent_dark':color(.78,.32)}
def uri(im,fmt='PNG'):
    b=io.BytesIO();im.save(b,format=fmt)
    return 'data:image/'+fmt.lower()+';base64,'+base64.b64encode(b.getvalue()).decode()
def scene(folder,variant):
    for name in (variant,'standard'):
        p=Path(folder)/(name+'.webp')
        if p.is_file():
            with Image.open(p) as im:
                return uri(ImageOps.fit(im.convert('RGB'),(1200,1600)),'WEBP'),p.name
    return '', 'svg-fallback'
def icon(label,value):
    t=(label+' '+value).lower()
    paths=[
      (r'молоч|молок', '<path d="M9 3h6v4l3 5v9H6v-9l3-5zM9 7h6M6 13h12"/>'),
      (r'накип|декальц|объ[её]м|жидк', '<path d="M12 2C9 7 5 11 5 15a7 7 0 0 0 14 0c0-4-4-8-7-13zM8 16c0 2 2 3 4 3"/>'),
      (r'фильтр|вод[аы]', '<path d="M3 4h18l-7 9v7l-4-2v-5z"/>'),
      (r'совмест|кофемашин', '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M6 7h12M8 11h8v5H8zM9 19h6"/>'),
      (r'вес|масса|количество|комплект', '<rect x="4" y="7" width="16" height="14" rx="2"/><path d="M4 11h16M9 7V4h6v3M12 11v10"/>'),
      (r'очист|масл|загряз', '<path d="m12 2 2 6 6 2-6 2-2 6-2-6-6-2 6-2zM19 15v6M16 18h6"/>')]
    shape=next((s for pattern,s in paths if re.search(pattern,t)), '<path d="M12 3l8 3v6c0 5-8 9-8 9s-8-4-8-9V6zM8 12l3 3 5-6"/>')
    return '<svg class="fact-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'+shape+'</svg>'
