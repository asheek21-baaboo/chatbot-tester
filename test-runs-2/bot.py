"""Drives the chatbot as Aline. One JSON state file and transcript per test id."""
import json, os, subprocess, ssl, sys, time, urllib.request, urllib.error, uuid, struct, zlib
HERE = os.path.dirname(os.path.abspath(__file__))
CTX = ssl._create_unverified_context()  # local self-signed .test certificates only
API = 'https://chatbot-backend.test/api'
EMAIL = 'aline.schierig@web.de'

def http(url, data=None, headers=None, raw=None):
    headers = {'Accept': 'application/json', **(headers or {})}
    if data is not None:
        raw = json.dumps(data).encode(); headers['Content-Type'] = 'application/json'
    req = urllib.request.Request(url, data=raw, headers=headers)
    try:
        with urllib.request.urlopen(req, context=CTX, timeout=150) as r:
            return r.status, json.loads(r.read() or b'{}')
    except urllib.error.HTTPError as e:
        body = e.read()
        try: return e.code, json.loads(body)
        except ValueError: return e.code, {'message': body[:300].decode('utf-8', 'replace')}

def token():
    path = os.path.join(HERE, 'token.json')
    if os.path.exists(path) and time.time() - os.path.getmtime(path) < 5400:
        return json.load(open(path))['token']
    out = subprocess.run(['php', 'artisan', 'tinker', '--execute', 'echo app(App\\Services\\ChatVisitorToken::class)->issue("tester-aline", "%s", "Aline Schierig");' % EMAIL],
                         cwd='C:/laragon/www/customer-baaboo', capture_output=True, text=True, timeout=120).stdout.strip().splitlines()[-1]
    if out.count('.') != 1: sys.exit('no token')
    json.dump({'token': out}, open(path, 'w')); return out

def png():
    row = b'\x00' + b'\x80\x40\x20' * 64
    chunk = lambda t, d: struct.pack('>I', len(d)) + t + d + struct.pack('>I', zlib.crc32(t + d))
    return b'\x89PNG\r\n\x1a\n' + chunk(b'IHDR', struct.pack('>IIBBBBB', 64, 64, 8, 2, 0, 0, 0)) + chunk(b'IDAT', zlib.compress(row * 64)) + chunk(b'IEND', b'')

def show(tid, status, b):
    print(f'[{tid}] HTTP {status}', end='')
    s = b.get('support') or (b if 'session_id' in b else None)
    if b.get('reply'): print('\n  BOT:', b['reply'].replace('\n', ' / '))
    elif status >= 300: print('\n  ERR:', b.get('message'), json.dumps(b.get('errors', ''))[:200])
    else: print()
    if b.get('notice'): print('  NOTICE:', b['notice'].get('title'))
    for a in b.get('approvals') or []: print('  APPROVAL:', a.get('tool'), a.get('id'), '|', a.get('reason'))
    if b.get('support_picker'):
        p = b['support_picker']; print('  PICKER', p['flow'], len(p['orders']), 'orders:', [o['order_number'] for o in p['orders'][:6]])
    if s:
        n = s.get('node') or {}
        print(f"  STEP {s.get('flow_key')}/{s.get('current_node')} [{n.get('type')}] end={s.get('end_state')}")
        for k in ('notice', 'lead', 'text'):
            if n.get(k): print(f'    {k}:', str(n[k]).replace('\n', ' / '))
        if n.get('choices'): print('    choices:', [f"{c['id']}={c['label']}" for c in n['choices']], 'preselected=' + str(n.get('preselected')) if n.get('preselected') else '')
        if n.get('items'): print('    items:', [{k: i.get(k) for k in ('id', 'name', 'quantity', 'locked', 'needs') if i.get(k) is not None} for i in n['items']])
        if n.get('fields'): print('    fields:', [f.get('name') for f in n['fields']])

def run(tid, cmd, arg):
    path = os.path.join(HERE, 'runs', tid + '.json')
    st = json.load(open(path, encoding='utf-8')) if os.path.exists(path) else {'conv': None, 'session': None, 'log': [], **({'lang': os.environ['BOTLANG']} if os.environ.get('BOTLANG') else {})}
    auth = {'Authorization': 'Bearer ' + token()}
    sess = st['session']
    if cmd in ('say', 'approve', 'reject'):
        payload = {'message': arg} if cmd == 'say' else {'decisions': {arg: {'action': cmd}}}
        if cmd == 'say' and sess and not st.get('ended'): payload['support_session_id'] = sess
        if st['conv']: payload['conversation_id'] = st['conv']
        if st.get('lang'): payload['lang'] = st['lang']
        status, b = http(API + '/chat', payload, auth)
        if status < 300 and cmd == 'say' and not b.get('support'): st['session'] = None
    elif cmd == 'pick':
        flow, order = arg.split(':')
        status, b = http(API + '/support/sessions', {'flow': flow, 'order_number': order, 'entry_point': 'chat', **({'lang': st['lang']} if st.get('lang') else {}), **({'conversation_id': st['conv']} if st['conv'] else {})}, auth)
    elif cmd == 'menu':
        flow, order, item = arg.split(':')
        status, b = http(API + '/support/sessions', {'flow': flow, 'order_number': order, 'menu_item': item, 'entry_point': 'help_menu', **({'lang': st['lang']} if st.get('lang') else {})}, auth)
    elif cmd == 'photo':  # arg: item ids, comma separated; empty for a plain list
        boundary = uuid.uuid4().hex; parts = b''
        arg, _, sealed = arg.partition('|')
        for i in filter(None, sealed.split(',')):
            k, v = i.split('=')
            parts += f'--{boundary}\r\nContent-Disposition: form-data; name="sealed[{k}]"\r\n\r\n{v}\r\n'.encode()
        names = [f'photos[{i}][]' for i in arg.split(',')] if arg else ['photos[]']
        for n in names:
            parts += f'--{boundary}\r\nContent-Disposition: form-data; name="{n}"; filename="damage.png"\r\nContent-Type: image/png\r\n\r\n'.encode() + png() + b'\r\n'
        status, b = http(f'{API}/support/sessions/{sess}/advance', headers={**auth, 'Content-Type': 'multipart/form-data; boundary=' + boundary}, raw=parts + f'--{boundary}--\r\n'.encode())
    elif cmd in ('choice', 'adv'):
        data = {'choice': arg} if cmd == 'choice' else json.loads(arg)
        status, b = http(f'{API}/support/sessions/{sess}/advance', data, auth)
    elif cmd == 'get':
        status, b = http(f'{API}/support/sessions/{sess}', headers=auth)
    else:
        sys.exit('unknown ' + cmd)
    s = b.get('support') or (b if 'session_id' in b else None)
    if b.get('conversation_id'): st['conv'] = b['conversation_id']
    if s:
        st['session'] = s['session_id']; st['ended'] = bool(s.get('end_state')); st['conv'] = st['conv'] or s.get('conversation_id')
    st['log'].append({'cmd': cmd, 'arg': arg, 'status': status, 'body': b})
    json.dump(st, open(path, 'w', encoding='utf-8'), indent=1)
    show(tid, status, b)

if __name__ == '__main__':
    sys.stdout.reconfigure(encoding='utf-8')
    a = sys.argv[1:]
    # triples: id command argument
    for i in range(0, len(a), 3):
        run(a[i], a[i + 1], a[i + 2]); time.sleep(1.2)
