"""Local authenticated background removal API. No paid inference calls."""
import os, io, hashlib, hmac, threading, tempfile, zipfile, time
from pathlib import Path
from functools import lru_cache
from PIL import Image, ImageOps, ImageFilter
from fastapi import FastAPI, UploadFile, File, Header, HTTPException
from fastapi.responses import Response
from rembg import new_session, remove

VERSION = "1.1-birefnet-general-lite"
LIMIT = 20 * 1024 * 1024
Image.MAX_IMAGE_PIXELS = 25_000_000
CACHE = Path(os.environ.get("BACKGROUND_CACHE", "/tmp/lekratto-background"))
LOCK = threading.Lock()
app = FastAPI(title="Lekratto Background API", version="1.1")

@lru_cache(maxsize=1)
def session():
    return new_session("birefnet-general-lite", providers=["CPUExecutionProvider"])

def process(raw):
    if len(raw) > LIMIT:
        raise ValueError("File too large")
    key = hashlib.sha256(VERSION.encode() + raw).hexdigest()
    with LOCK:
        CACHE.mkdir(mode=0o700, parents=True, exist_ok=True)
        path = CACHE / (key + ".png")
        if path.exists():
            return path.read_bytes(), True
        with Image.open(io.BytesIO(raw)) as source:
            if source.format not in ("JPEG", "PNG", "WEBP") or getattr(source, "n_frames", 1) != 1:
                raise ValueError("Unsupported image")
            if source.width * source.height > Image.MAX_IMAGE_PIXELS:
                raise ValueError("Image too large")
            original = ImageOps.exif_transpose(source).convert("RGBA")
        rgb = original.convert("RGB")
        if original.getchannel("A").getextrema()[0] < 255:
            mask = original.getchannel("A")
        else:
            from refine import product_mask
            mask = product_mask(rgb, session())
            mask = mask.resize(original.size, Image.Resampling.LANCZOS)
            # Refine confidence extremes without filling interior holes or altering RGB.
            mask = mask.point(lambda x: 0 if x < 12 else 255 if x > 243 else x)
        hist = mask.histogram()
        coverage = sum(hist[128:]) / (original.width * original.height)
        if not 0.001 < coverage < 0.995:
            raise ValueError("Mask requires review")
        original.putalpha(mask)
        buf = io.BytesIO()
        original.save(buf, format="PNG")
        data = buf.getvalue()
        # Bound persistent cache; expire oldest entries first.
        entries = sorted(CACHE.glob("*.png"), key=lambda p: p.stat().st_mtime)
        total = sum(p.stat().st_size for p in entries)
        for p in entries:
            if total + len(data) <= 512 * 1024 * 1024:
                break
            total -= p.stat().st_size
            p.unlink()
        if len(data) <= 512 * 1024 * 1024:
            with tempfile.NamedTemporaryFile(dir=CACHE, delete=False) as f:
                f.write(data)
                tmp = f.name
            os.replace(tmp, path)
        return data, False

def auth(key):
    expected = os.environ.get("BACKGROUND_API_KEY", "")
    if not expected or not hmac.compare_digest(key or "", expected):
        raise HTTPException(401, "Unauthorized")

def read(upload):
    raw = upload.file.read(LIMIT + 1)
    if len(raw) > LIMIT:
        raise HTTPException(413, "File too large")
    return raw

@app.get("/health")
def health():
    return {"status": "alive", "version": VERSION}

@app.post("/v1/remove")
def single(file: UploadFile = File(...), x_api_key: str = Header(default="")):
    auth(x_api_key)
    try:
        data, hit = process(read(file))
    except (ValueError, OSError, Image.DecompressionBombError):
        raise HTTPException(422, "Invalid image or mask requires review")
    return Response(data, media_type="image/png", headers={"X-Cache": "HIT" if hit else "MISS"})

@app.post("/v1/batch")
def batch(files: list[UploadFile] = File(...), x_api_key: str = Header(default="")):
    auth(x_api_key)
    if not 1 <= len(files) <= 5:
        raise HTTPException(400, "Batch limit: 5")
    import json
    out = io.BytesIO()
    report = []
    with zipfile.ZipFile(out, "w", compression=zipfile.ZIP_STORED) as archive:
        for i, file in enumerate(files):
            try:
                data, hit = process(read(file))
                name = f"{i+1}.png"
                archive.writestr(name, data)
                report.append({"index": i, "file": name, "cached": hit})
            except (ValueError, OSError, Image.DecompressionBombError, HTTPException):
                report.append({"index": i, "status": "review_required"})
        archive.writestr("report.json", json.dumps(report))
    return Response(out.getvalue(), media_type="application/zip")
