import cv2
import numpy as np
from PIL import Image
from rembg import remove

def product_mask(rgb, session):
    work = rgb.copy()
    work.thumbnail((1024, 1024))
    a = np.asarray(work)
    neural = np.asarray(remove(work, session=session, only_mask=True).convert("L"))
    # On white studio backgrounds, detect the largest contiguous non-white object.
    # Preserve its original silhouette; only use this branch for box-like products.
    white = (a.min(axis=2) >= 235) & (a.max(axis=2)-a.min(axis=2) <= 18)
    border = np.concatenate([white[0], white[-1], white[:,0], white[:,-1]])
    if border.mean() < .85:
        return Image.fromarray(neural)
    ink = (~white).astype(np.uint8)
    joined = cv2.morphologyEx(ink, cv2.MORPH_CLOSE, np.ones((5,5),np.uint8))
    n, labels, stats, _ = cv2.connectedComponentsWithStats(joined, 8)
    if n < 2:
        return Image.fromarray(neural)
    i = 1 + int(np.argmax(stats[1:,cv2.CC_STAT_AREA]))
    x,y,w,h,area = stats[i]
    if area < .12 * ink.size or area/(w*h) < .65:
        return Image.fromarray(neural)
    component = (labels == i).astype(np.uint8)
    contours,_ = cv2.findContours(component, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)
    contour = max(contours,key=cv2.contourArea)
    if cv2.contourArea(contour)/(w*h) < .85:
        return Image.fromarray(neural)
    solid = np.zeros_like(ink)
    cv2.drawContours(solid,[contour],-1,1,cv2.FILLED)
    if np.mean(neural[solid>0] > 128) < .35:
        return Image.fromarray(neural)
    # Enclosed near-white regions near the top may be hanging slots.
    holes = (white & (solid>0)).astype(np.uint8)
    count, ids, hs, _ = cv2.connectedComponentsWithStats(holes,8)
    for j in range(1,count):
        hx,hy,hw,hh,ha = hs[j]
        if (hy >= y+2 and hy+hh < y+.18*h and hx>x+2 and hx+hw<x+w-2
                and .002*w*h < ha < .06*w*h and hw/hh > 1.5
                and ha/(hw*hh) > .55):
            solid[ids==j]=0
    return Image.fromarray(solid*255)
