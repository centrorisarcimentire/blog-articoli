"""Crea un video verticale Centro Risarcimenti da un file JSON.

Uso:  python3 video-kit/make.py spec.json video/<slug>.mp4

spec.json:
{"scenes": [
   {"chip": null,      "title": "Domanda d'apertura?", "sub": "Sottotitolo breve", "voice": "Testo letto dalla voce"},
   {"chip": "Passo 1", "title": "...", "sub": "...", "voice": "..."},
   ... (4-5 scene in tutto; la chiusura con telefono e sito viene aggiunta da sola)
]}

Serve: pip install piper-tts (la voce Serena viene scaricata da Hugging Face al primo uso), ffmpeg.
"""
import json, os, subprocess, sys, wave, urllib.request

KIT = os.path.dirname(os.path.abspath(__file__))
WORK = os.environ.setdefault('VIDEO_WORK', '/tmp/video-work')
os.makedirs(WORK, exist_ok=True)
sys.path.insert(0, KIT)
import render as R  # noqa: E402

VOICE_DIR = os.path.expanduser('~/.cache/cr-voice')
VOICE = os.path.join(VOICE_DIR, 'it_IT-serena-high.onnx')
VOICE_URL = 'https://huggingface.co/rhasspy/piper-voices/resolve/main/it/it_IT/serena/high/it_IT-serena-high.onnx'
CTA_VOICE = ("Centro Risarcimenti. Valutazione gratuita, dal duemilanove, in tutta Italia. "
             "Chiama il tre quattro sei, sette quattro due, sette nove nove zero.")
MUSIC = os.path.join(KIT, 'musica-fiducioso.mp3')


def ensure_voice():
    os.makedirs(VOICE_DIR, exist_ok=True)
    for ext in ('', '.json'):
        p = VOICE + ext
        if not os.path.exists(p) or os.path.getsize(p) < 1000:
            urllib.request.urlretrieve(VOICE_URL + ext, p)


def tts(text, path):
    subprocess.run([sys.executable, '-m', 'piper', '-m', VOICE, '-f', path], input=text.encode(),
                   check=True, capture_output=True)
    with wave.open(path) as w:
        return w.getnframes() / w.getframerate()


def build(spec_path, out_path):
    ensure_voice()
    scenes = json.load(open(spec_path))['scenes']
    if not 3 <= len(scenes) <= 6:
        raise SystemExit('servono da 3 a 6 scene')
    n = len(scenes) + 1
    names, durs = [], []
    for i, sc in enumerate(scenes):
        nm = f'sc{i + 1}'
        d = tts(sc['voice'], os.path.join(WORK, f'v_{nm}.wav')) + 0.9
        top = 720 if not sc.get('chip') else 680
        R.render_scene(nm, d, R.heading_block(sc['title'], sc.get('sub', ''), top, sc.get('chip')), i, n)
        names.append(nm); durs.append(d)
    nm = f'sc{n}'
    d = tts(CTA_VOICE, os.path.join(WORK, f'v_{nm}.wav')) + 1.2
    R.render_scene(nm, d, R.cta, n - 1, n, extra=R.cta_bg())
    names.append(nm); durs.append(d)
    for nm, d in zip(names, durs):
        subprocess.run(['ffmpeg', '-loglevel', 'error', '-y', '-i', os.path.join(WORK, f'v_{nm}.wav'), '-af',
                        f'adelay=350|350,apad,atrim=0:{d:.3f},aresample=44100', '-ac', '2',
                        os.path.join(WORK, f'a_{nm}.wav')], check=True)
    with open(os.path.join(WORK, 'v.txt'), 'w') as f:
        f.write(''.join(f"file '{x}.mp4'\n" for x in names))
    with open(os.path.join(WORK, 'a.txt'), 'w') as f:
        f.write(''.join(f"file 'a_{x}.wav'\n" for x in names))
    j, a = os.path.join(WORK, 'joined.mp4'), os.path.join(WORK, 'voce.wav')
    subprocess.run(['ffmpeg', '-loglevel', 'error', '-y', '-f', 'concat', '-safe', '0', '-i',
                    os.path.join(WORK, 'v.txt'), '-c', 'copy', j], check=True)
    subprocess.run(['ffmpeg', '-loglevel', 'error', '-y', '-f', 'concat', '-safe', '0', '-i',
                    os.path.join(WORK, 'a.txt'), '-c', 'copy', a], check=True)
    tmp = out_path + '.tmp.mp4'
    subprocess.run(['ffmpeg', '-loglevel', 'error', '-y', '-i', j, '-i', a, '-stream_loop', '-1', '-i', MUSIC,
                    '-filter_complex',
                    '[2:a]volume=0.22[m];[m][1:a]sidechaincompress=threshold=0.05:ratio=4:attack=20:release=400[md];'
                    '[1:a][md]amix=inputs=2:duration=first:normalize=0,alimiter=limit=0.95[out]',
                    '-map', '0:v', '-map', '[out]', '-c:v', 'copy', '-c:a', 'aac', '-b:a', '160k', '-shortest', tmp],
                   check=True)
    os.replace(tmp, out_path)
    print(out_path, round(sum(durs), 1), 's')


if __name__ == '__main__':
    build(sys.argv[1], sys.argv[2])
