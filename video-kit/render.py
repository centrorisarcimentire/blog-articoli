import subprocess, os, math
from PIL import Image, ImageDraw, ImageFont, ImageFilter

W, H, FPS = 1080, 1920, 30
NAVY = (16, 38, 62)
NAVY2 = (26, 58, 92)
WHITE = (255, 255, 255)
SOFT = (200, 214, 228)
ACC = (232, 176, 75)  # oro caldo
F = '/usr/share/fonts/opentype/inter/'
_FALLBACK = {'InterDisplay-Bold.otf': 'DejaVuSans-Bold.ttf', 'Inter-SemiBold.otf': 'DejaVuSans-Bold.ttf', 'Inter-Medium.otf': 'DejaVuSans.ttf'}
def font(name, size):
    try:
        return ImageFont.truetype(F + name, size)
    except OSError:
        return ImageFont.truetype('/usr/share/fonts/truetype/dejavu/' + _FALLBACK[name], int(size * 0.92))
BOLD = lambda s: font('InterDisplay-Bold.otf', s)
SEMI = lambda s: font('Inter-SemiBold.otf', s)
MED = lambda s: font('Inter-Medium.otf', s)

KIT = os.path.dirname(os.path.abspath(__file__))
OUT = os.environ.get('VIDEO_WORK', '/tmp/video-work')
os.makedirs(OUT, exist_ok=True)
scudo = Image.open(os.path.join(KIT, 'scudo-trasp.png')).convert('RGBA')
office = Image.open(os.path.join(KIT, 'ufficio-1620.jpg')).convert('RGB')

def base_bg():
    bg = Image.new('RGB', (W, H), NAVY)
    d = ImageDraw.Draw(bg)
    for y in range(H):
        t = y / H
        c = tuple(int(NAVY[i] * (1 - t) + NAVY2[i] * t) for i in range(3))
        d.line([(0, y), (W, y)], fill=c)
    # cerchi decorativi tenui
    ov = Image.new('RGBA', (W, H), (0, 0, 0, 0))
    od = ImageDraw.Draw(ov)
    for i in range(10):
        r = 520 - i * 38
        od.ellipse([W - 120 - r, 260 - r, W - 120 + r, 260 + r], outline=(255, 255, 255, 10 + i * 2), width=3)
    bg = Image.alpha_composite(bg.convert('RGBA'), ov)
    # logo in alto
    sc = scudo.copy(); sc.thumbnail((110, 140))
    bg.alpha_composite(sc, (80, 96))
    d = ImageDraw.Draw(bg)
    d.text((80 + sc.width + 26, 110), 'CENTRO', font=BOLD(50), fill=WHITE)
    d.text((80 + sc.width + 28, 168), 'RISARCIMENTI', font=SEMI(34), fill=SOFT)
    return bg

BG = base_bg()

def wrap(text, f, maxw, d):
    words, lines, cur = text.split(), [], ''
    for w in words:
        t = (cur + ' ' + w).strip()
        if d.textlength(t, font=f) > maxw and cur:
            lines.append(cur); cur = w
        else:
            cur = t
    lines.append(cur)
    return lines

def text_layer(lines_spec):
    """lines_spec: list of (text, font, color, y) -> list of (Image RGBA, (x,y))"""
    out = []
    for text, f, color, x, y in lines_spec:
        tmp = ImageDraw.Draw(Image.new('RGBA', (1, 1)))
        bbox = tmp.textbbox((0, 0), text, font=f)
        im = Image.new('RGBA', (bbox[2] + 10, bbox[3] + 20), (0, 0, 0, 0))
        ImageDraw.Draw(im).text((0, 0), text, font=f, fill=color)
        out.append((im, (x, y)))
    return out

def ease(t):
    t = max(0.0, min(1.0, t))
    return 1 - (1 - t) ** 3

def progress(img, idx, n):
    d = ImageDraw.Draw(img)
    gap, bw = 14, (W - 160 - 14 * (n - 1)) // n
    for i in range(n):
        x = 80 + i * (bw + gap)
        d.rounded_rectangle([x, H - 110, x + bw, H - 100], 5, fill=ACC if i <= idx else (255, 255, 255, 60))

def render_scene(name, dur, items, idx, n, extra=None):
    """items: list of (layer, (x,y), start_time)"""
    frames = int(dur * FPS)
    tmp = os.path.join(OUT, name + '.tmp.mp4')
    p = subprocess.Popen(['ffmpeg', '-y', '-loglevel', 'error', '-f', 'rawvideo', '-pix_fmt', 'rgb24',
                          '-s', f'{W}x{H}', '-r', str(FPS), '-i', '-', '-c:v', 'libx264', '-preset', 'veryfast',
                          '-crf', '18', '-pix_fmt', 'yuv420p', tmp], stdin=subprocess.PIPE)
    base = BG.copy() if extra is None else extra.copy()
    progress(base, idx, n)
    for fi in range(frames):
        t = fi / FPS
        fr = base.copy()
        for layer, (x, y), st in items:
            a = ease((t - st) / 0.55)
            if a <= 0: continue
            dy = int((1 - a) * 46)
            if a < 1:
                l = layer.copy()
                l.putalpha(l.getchannel('A').point(lambda v: int(v * a)))
            else:
                l = layer
            fr.alpha_composite(l, (x, y + dy))
        # fade in/out della scena
        fade = min(1.0, t / 0.25, (dur - t) / 0.25)
        rgb = fr.convert('RGB')
        if fade < 1:
            rgb = Image.blend(Image.new('RGB', (W, H), NAVY), rgb, max(0.0, fade))
        p.stdin.write(rgb.tobytes())
    p.stdin.close(); p.wait()
    assert p.returncode == 0
    os.replace(tmp, os.path.join(OUT, name + '.mp4'))

def heading_block(title, sub, top, chip=None):
    d = ImageDraw.Draw(Image.new('RGBA', (1, 1)))
    items, y, st = [], top, 0.15
    if chip:
        cf = SEMI(44)
        cw = int(d.textlength(chip, font=cf)) + 64
        c = Image.new('RGBA', (cw, 84), (0, 0, 0, 0))
        cd = ImageDraw.Draw(c)
        cd.rounded_rectangle([0, 0, cw - 1, 83], 42, fill=ACC)
        cd.text((32, 14), chip, font=cf, fill=NAVY)
        items.append((c, (80, y), st)); y += 130; st += 0.2
    tf = BOLD(96)
    for ln in wrap(title, tf, W - 160, d):
        (im, pos), = text_layer([(ln, tf, WHITE, 80, y)])
        items.append((im, pos, st)); y += 112; st += 0.12
    if sub:
        y += 30; sf = MED(52)
        for ln in wrap(sub, sf, W - 160, d):
            (im, pos), = text_layer([(ln, sf, SOFT, 80, y)])
            items.append((im, pos, st + 0.25)); y += 72
    return items

# scena finale: foto ufficio scurita + CTA
def cta_bg():
    ph = office.copy()
    s = max(W / ph.width, H / ph.height)
    ph = ph.resize((int(ph.width * s) + 1, int(ph.height * s) + 1))
    x = (ph.width - W) // 2
    ph = ph.crop((x, 0, x + W, H)).filter(ImageFilter.GaussianBlur(3))
    dark = Image.new('RGB', (W, H), NAVY)
    ph = Image.blend(ph, dark, 0.72).convert('RGBA')
    sc = scudo.copy(); sc.thumbnail((260, 330))
    ph.alpha_composite(sc, ((W - sc.width) // 2, 290))
    return ph

d0 = ImageDraw.Draw(Image.new('RGBA', (1, 1)))
def centered(text, f, color, y):
    w = d0.textlength(text, font=f)
    (im, pos), = text_layer([(text, f, color, int((W - w) / 2), y)])
    return im, pos
cta = []
for i, (txt, f, col, y) in enumerate([
    ('Centro Risarcimenti', BOLD(88), WHITE, 680),
    ('Valutazione gratuita', SEMI(60), ACC, 830),
    ('Seguiamo clienti in tutta Italia', MED(50), SOFT, 930),
    ('dal 2009, oltre 2.000 pratiche', MED(50), SOFT, 1000),
    ('346 742 7990', BOLD(110), WHITE, 1170),
    ('centrorisarcimenti.com', SEMI(58), WHITE, 1330),
]):
    im, pos = centered(txt, f, col, y)
    cta.append((im, pos, 0.15 + i * 0.18))

