"""Publish only KHAIB FOOTBALL public files. Plain FTP by explicit choice."""
import ftplib, io, json, os, pathlib, secrets, time, urllib.request, urllib.parse, urllib.error, hashlib
BASE = 'https://football.khaib.ru'
BUILD = os.environ['GITHUB_SHA']
# Display number only; the immutable SHA remains the release/cache identity.
RELEASE = '1.0.' + str(int(os.environ.get('GITHUB_RUN_NUMBER', '0')))
BUILD_META = 'content="'+BUILD+'"><meta name="khaib-release" content="'+RELEASE+'"'
ROOT = pathlib.Path('public')
REQUIRED = ('FTP_SERVER','FTP_USERNAME','FTP_PASSWORD','FTP_SERVER_DIR')
if any(not os.environ.get(k) for k in REQUIRED):
    raise SystemExit('Missing FTP configuration')
def get(path, retries=4, timeout=25):
    for attempt in range(retries):
        url = BASE + '/' + path + ('&' if '?' in path else '?') + 'release=' + BUILD + '&t=' + secrets.token_hex(6)
        request = urllib.request.Request(url, headers={'Cache-Control':'no-cache, no-store','User-Agent':'KhaibFootball-Deploy'})
        try:
            with urllib.request.urlopen(request, timeout=timeout) as response:
                target = urllib.parse.urlparse(response.geturl())
                if target.scheme != 'https' or target.hostname != 'football.khaib.ru':
                    raise RuntimeError('Unexpected HTTP destination')
                return response.read()
        except urllib.error.HTTPError as exc:
            if exc.code not in (408, 429, 500, 502, 503, 504) or attempt == retries-1:
                raise
            print('HTTP retry '+str(attempt+1)+' for '+path.split('?')[0]+': '+str(exc.code), flush=True)
        except (urllib.error.URLError, TimeoutError, ConnectionError) as exc:
            if attempt == retries-1:
                raise
            print('Network retry '+str(attempt+1)+' for '+path.split('?')[0]+': '+type(exc).__name__, flush=True)
        time.sleep(min(2**attempt, 8))
def verify(path, expected, retries=8):
    for i in range(retries):
        try:
            if get(path, retries=1) == expected:
                return
        except Exception as exc:
            if i == retries-1:
                print('HTTPS check error: ' + type(exc).__name__)
                if isinstance(exc, urllib.error.HTTPError): print('HTTP status: ' + str(exc.code))
                if isinstance(exc, urllib.error.URLError): print('Network reason: ' + type(exc.reason).__name__ + ' ' + str(exc.reason)[:200])
        else:
            if i == retries-1: print('HTTPS response body differs from uploaded file.')
        if i < retries-1: time.sleep(min(2 + i, 8))
    raise RuntimeError('HTTPS verification failed: ' + path)
def upload(ftp, path, data):
    ftp.storbinary('STOR ' + path, io.BytesIO(data))
def publish(ftp, path, data):
    temporary = path + '.release-' + BUILD[:12] + '.tmp'
    upload(ftp, temporary, data)
    try:
        ftp.rename(temporary, path)
    except Exception:
        try: ftp.delete(temporary)
        except ftplib.error_perm: pass
        raise
def sync_asset(ftp, path, data):
    before = io.BytesIO()
    try:
        ftp.retrbinary('RETR ' + path, before.write)
        if before.getvalue() == data: return False
    except ftplib.error_perm:
        pass
    upload(ftp, path, data)
    after = io.BytesIO()
    ftp.retrbinary('RETR ' + path, after.write)
    if after.getvalue() != data: raise RuntimeError('FTP readback mismatch: ' + path)
    return True
def ensure_dir(ftp, path):
    current = ftp.pwd()
    try:
        ftp.cwd(path)
    except ftplib.error_perm:
        ftp.mkd(path)
        ftp.cwd(path)
    finally:
        ftp.cwd(current)
def connect_ftp():
    for attempt in range(1, 5):
        ftp = ftplib.FTP(timeout=40)
        try:
            print('FTP connection attempt ' + str(attempt), flush=True)
            phase = 'TCP connection / FTP greeting'
            ftp.connect(os.environ['FTP_SERVER'], int(os.environ.get('FTP_PORT') or 21))
            print('PASS: FTP greeting received.', flush=True)
            phase = 'FTP authentication'
            ftp.login(os.environ['FTP_USERNAME'], os.environ['FTP_PASSWORD'])
            print('PASS: FTP authenticated.', flush=True)
            phase = 'FTP target directory'
            ftp.cwd(os.environ['FTP_SERVER_DIR'])
            print('PASS: FTP connected and target directory selected.', flush=True)
            return ftp
        except (OSError, EOFError, ftplib.error_temp) as exc:
            print('FTP retry: '+phase+' / '+type(exc).__name__, flush=True)
            ftp.close()
            if attempt == 4: raise
            time.sleep(attempt * 4)
        except Exception as exc:
            print('FTP failure: '+phase+' / '+type(exc).__name__, flush=True)
            ftp.close()
            raise

def prepare_scout_flags():
    # Pin the MIT-licensed flag-icons package. No third-party requests from players' browsers.
    import subprocess, tempfile, tarfile, re, xml.etree.ElementTree as ET
    source = (ROOT/'api/world.php').read_text(encoding='utf-8')
    region_source = source.split('function kf_scout_regions()', 1)[1].split('function kf_scout_tiers()', 1)[0]
    codes = sorted(set(code.lower() for group in re.findall(r"explode\(' ','([A-Z ]+)'\)", region_source) for code in group.split()))
    if len(codes) < 190: raise RuntimeError('Incomplete scout country list')
    with tempfile.TemporaryDirectory() as folder:
        subprocess.run(['npm','pack','flag-icons@7.3.2','--ignore-scripts','--silent','--pack-destination',folder],check=True,timeout=90)
        archive = pathlib.Path(folder)/'flag-icons-7.3.2.tgz'
        with tarfile.open(archive,'r:gz') as package:
            ns='http://www.w3.org/2000/svg'
            ET.register_namespace('',ns)
            ET.register_namespace('xlink','http://www.w3.org/1999/xlink')
            cols=14
            rows=(len(codes)+cols-1)//cols
            sheet=ET.Element('{'+ns+'}svg',{'viewBox':f'0 0 {cols*4} {rows*3}','width':str(cols*400),'height':str(rows*300)})
            rules=[]
            name='scout-flags.'+BUILD[:12]+'.svg'
            for i,code in enumerate(codes):
                raw=package.extractfile('package/flags/4x3/'+code+'.svg').read()
                flag=ET.fromstring(raw)
                # Prefix internal IDs to prevent collisions between independent flags.
                ids={el.attrib['id']:code+'-'+el.attrib['id'] for el in flag.iter() if 'id' in el.attrib}
                for el in flag.iter():
                    for key,val in list(el.attrib.items()):
                        if key=='id': el.set(key,ids[val])
                        else:
                            for old,new in ids.items():
                                val=val.replace('url(#'+old+')','url(#'+new+')')
                                if val=='#'+old and key.endswith('href'): val='#'+new
                            el.set(key,val)
                col,row=i%cols,i//cols
                flag.attrib.update({'x':str(col*4),'y':str(row*3),'width':'4','height':'3','preserveAspectRatio':'none'})
                sheet.append(flag)
                rules.append(f'.scout-flag[data-country="{code.upper()}"]{{background-image:url("{name}");background-size:{cols*100}% {rows*100}%;background-position:{100*col/(cols-1):.8f}% {100*row/max(1,rows-1):.8f}%;color:transparent}}')
            license_name=next(n for n in package.getnames() if n.lower() in ('package/license','package/license.txt','package/license.md'))
            license_data=package.extractfile(license_name).read()
            return name,ET.tostring(sheet,encoding='utf-8',xml_declaration=True),('\n'+'\n'.join(rules)+'\n').encode(),license_data

def main():
    flag_name,flag_sprite,flag_css,flag_license=prepare_scout_flags()
    ftp = connect_ftp()
    probe = 'khaib-football-probe-' + secrets.token_hex(18) + '.txt'
    payload = secrets.token_hex(32).encode()
    try:
        # A unique non-secret probe is the only file written before verifying domain ownership.
        try:
            upload(ftp, probe, payload)
            print('PASS: FTP upload accepted.')
            data = io.BytesIO()
            ftp.retrbinary('RETR ' + probe, data.write)
            if data.getvalue() != payload: raise RuntimeError('FTP readback mismatch')
            print('PASS: FTP readback matches.')
            try:
                verify(probe, payload)
            except RuntimeError:
                try:
                    with urllib.request.urlopen('http://football.khaib.ru/' + probe, timeout=12) as response:
                        print('HTTP check status: ' + str(response.status) + '; final host: ' + str(urllib.parse.urlparse(response.geturl()).hostname) + '; body match: ' + str(response.read() == payload))
                except Exception as exc:
                    print('HTTP check: ' + type(exc).__name__ + (' status ' + str(exc.code) if isinstance(exc, urllib.error.HTTPError) else ''))
                raise
            print('PASS: FTP write access and exact HTTPS domain mapping.')
        finally:
            try: ftp.delete(probe)
            except ftplib.error_perm: pass
        # Close both legacy views before refreshing any player-facing assets.
        for endpoint in ('requisites.php','api/requisites.php'):
            publish(ftp,endpoint,(ROOT/endpoint).read_bytes())
            try:
                get(endpoint)
            except urllib.error.HTTPError as exc:
                if exc.code!=410 or 'no-store' not in exc.headers.get('Cache-Control','') or b'data-field=' in exc.read():
                    raise RuntimeError('Unexpected response for retired page: '+endpoint)
            else:
                raise RuntimeError('Private seller data page is accessible: '+endpoint)
        print('PASS both public seller pages retired')
        ensure_dir(ftp, 'assets')
        upload(ftp,'assets/'+flag_name,flag_sprite)
        verify('assets/'+flag_name,flag_sprite)
        upload(ftp,'assets/scout-flags-license.txt',flag_license)
        verify('assets/scout-flags-license.txt',flag_license)
        print('PASS local scouting flag sprite')
        # Immutable assets first, then HTML. Never recursively delete hosting files.
        for name in ('logo.svg','khaib-logo-2026.png','style.css','app.js','update.js','online.js','admin.js','desktop-sync.js'):
            data = (ROOT/'assets'/name).read_bytes()
            if name=='style.css': data+=flag_css
            dest = 'assets/' + (name if name in ('logo.svg','khaib-logo-2026.png') else name.rsplit('.',1)[0]+'.'+BUILD[:12]+'.'+name.rsplit('.',1)[1])
            upload(ftp, dest, data)
            verify(dest, data)
            print('PASS asset: ' + dest)
        # Landing artwork is content-addressed and verified before publishing index.html.
        coach_path = 'assets/career-coach-2118d54c.webp'
        coach_data = (ROOT/coach_path).read_bytes()
        if sync_asset(ftp, coach_path, coach_data): verify(coach_path, coach_data)
        coin = (ROOT/'assets/khaib-coin-2026.webp').read_bytes()
        upload(ftp, 'assets/khaib-coin-2026.webp', coin)
        verify('assets/khaib-coin-2026.webp', coin)
        print('PASS currency artwork')
        ensure_dir(ftp, 'assets/icons')
        for icon in sorted((ROOT/'assets/icons').iterdir()):
            if icon.suffix not in ('.svg','.txt'): continue
            data = icon.read_bytes()
            dest = 'assets/icons/' + icon.name
            if sync_asset(ftp, dest, data): verify(dest, data)
            print('PASS icon FTP bytes: ' + dest)
        ensure_dir(ftp, 'assets/fonts')
        for font in sorted((ROOT/'assets/fonts').iterdir()):
            if font.suffix not in ('.woff2','.txt'): continue
            data = font.read_bytes()
            dest = 'assets/fonts/' + font.name
            if sync_asset(ftp, dest, data): verify(dest, data)
            print('PASS font FTP bytes: ' + dest)
        # Retire only explicitly supplied old starter crests; never delete user uploads.
        ensure_dir(ftp, 'api')
        # Detect and safely relocate only the exact configuration filename, without reading or logging credentials.
        def exists(name):
            try:
                ftp.size(name)
                return True
            except ftplib.error_perm as exc:
                if str(exc).startswith('550'): return False
                raise
        ftp.voidcmd('TYPE I')
        private_config = '../khaib-football-db.php'
        public_config = 'khaib-football-db.php'
        if exists(public_config) and not exists(private_config):
            try:
                ftp.rename(public_config, private_config)
                print('PASS misplaced configuration moved outside document root')
            except ftplib.error_perm:
                print('::warning::Configuration file appears in public root; move it to parent folder in hosting file manager')
        if exists(public_config): print('::warning::A configuration filename remains in public root; remove or move the public copy manually')
        print('Private configuration visible via FTP: '+str(exists(private_config)))
        sync_asset(ftp,'api/db-bootstrap.php',(ROOT/'api/db-bootstrap.php').read_bytes())
        sync_asset(ftp,'api/account.php',(ROOT/'api/account.php').read_bytes())
        sync_asset(ftp,'api/world-store.php',(ROOT/'api/world-store.php').read_bytes())
        sync_asset(ftp,'api/payment-lib.php',(ROOT/'api/payment-lib.php').read_bytes())
        sync_asset(ftp,'api/payments.php',(ROOT/'api/payments.php').read_bytes())
        sync_asset(ftp,'api/requisites-lib.php',(ROOT/'api/requisites-lib.php').read_bytes())
        sync_asset(ftp,'api/admin.php',(ROOT/'api/admin.php').read_bytes())
        sync_asset(ftp,'api/world.php',(ROOT/'api/world.php').read_bytes())
        for attempt in range(6):
            try:
                health=json.loads(get('api/account.php'))
                if health.get('protocol')==1 and health.get('mode') in ('setup','ready','unavailable'): break
            except Exception: pass
            if attempt==5: raise RuntimeError('PHP account health check failed; no release marker published')
            time.sleep(3)
        print('PASS account PHP endpoint; database mode: '+health['mode'])
        if health['mode']!='ready':
            print('::warning::MySQL is NOT ready: '+str(health.get('reason','unknown'))+'; publishing frontend and update marker only, server gameplay not verified')
        admin_health=json.loads(get('api/admin.php?action=health'))
        if admin_health.get('mode')!=health['mode'] and health['mode']=='ready': raise RuntimeError('Admin database readiness check failed')
        print('Admin database mode: '+str(admin_health.get('mode','unknown'))+'; reason: '+str(admin_health.get('reason','none'))+'; mysql_code: '+str(admin_health.get('mysql_code','none'))+'; configured target matches: '+str(admin_health.get('configuration_target_matches','not reported')))
        if health['mode']=='ready':
            world=json.loads(get('api/world.php?action=release-check', retries=3, timeout=60))
            if world.get('protocol')!=1 or len(world.get('world',{}).get('clubs',[]))!=80: raise RuntimeError('Shared world verification failed')
            print('PASS read-only shared MySQL world verification: 80 clubs')
        online=(ROOT/'online.html').read_text(encoding='utf-8').replace('content="development"',BUILD_META).replace('assets/style.css?v=development','assets/style.'+BUILD[:12]+'.css').replace('assets/online.js?v=development','assets/online.'+BUILD[:12]+'.js').replace('assets/update.js?v=development','assets/update.'+BUILD[:12]+'.js').encode()
        admin=(ROOT/'admin.html').read_text(encoding='utf-8').replace('content="development"',BUILD_META).replace('assets/style.css?v=development','assets/style.'+BUILD[:12]+'.css').replace('assets/admin.js?v=development','assets/admin.'+BUILD[:12]+'.js').replace('assets/update.js?v=development','assets/update.'+BUILD[:12]+'.js').encode()
        publish(ftp,'admin.html',admin)
        verify('admin.html',admin)
        try:
            get('api/admin.php')
        except urllib.error.HTTPError as exc:
            if exc.code!=401: raise
        else:
            raise RuntimeError('Admin endpoint permits unauthenticated access')
        print('PASS admin anonymous access rejected')
        try:
            get('api/admin.php?action=me')
        except urllib.error.HTTPError as exc:
            if exc.code!=401: raise
            body=json.loads(exc.read())
            if body.get('ok') is not False: raise RuntimeError('Invalid anonymous admin JSON response')
        else:
            raise RuntimeError('Admin session check permits anonymous access')
        print('PASS admin session endpoint returns structured authorization error')
        try:
            get('api/admin.php?action=requisites')
        except urllib.error.HTTPError as exc:
            if exc.code!=401: raise
        else:
            raise RuntimeError('Anonymous access to private seller details')
        print('PASS seller details require admin session')
        for entry_page in ('create-club.html','manager-register.html','club-catalog.html'):
            entry=(ROOT/entry_page).read_text(encoding='utf-8').replace('content="development"',BUILD_META).replace('assets/style.css?v=development','assets/style.'+BUILD[:12]+'.css').replace('assets/online.js?v=development','assets/online.'+BUILD[:12]+'.js').replace('assets/update.js?v=development','assets/update.'+BUILD[:12]+'.js').encode()
            publish(ftp,entry_page,entry)
            verify(entry_page,entry)
        online=online.replace(b'assets/desktop-sync.js?v=development',('assets/desktop-sync.'+BUILD[:12]+'.js').encode())
        publish(ftp,'online.html',online)
        verify('online.html',online)
        html = (ROOT/'index.html').read_text(encoding='utf-8').replace('content="development"',BUILD_META).replace('assets/style.css?v=development','assets/style.'+BUILD[:12]+'.css').replace('assets/app.js?v=development','assets/app.'+BUILD[:12]+'.js').replace('assets/update.js?v=development','assets/update.'+BUILD[:12]+'.js').encode()
        html=html.replace(b'assets/desktop-sync.js?v=development',('assets/desktop-sync.'+BUILD[:12]+'.js').encode())
        # Preserve existing server configuration; do not overwrite arbitrary .htaccess.
        # Publish the new index only after the exact domain has been proven.
        career = (ROOT/'career.html').read_text(encoding='utf-8').replace('content="development"',BUILD_META).replace('assets/style.css?v=development','assets/style.'+BUILD[:12]+'.css').replace('assets/app.js?v=development','assets/app.'+BUILD[:12]+'.js').replace('assets/update.js?v=development','assets/update.'+BUILD[:12]+'.js').encode()
        publish(ftp,'career.html',career)
        verify('career.html',career)
        publish(ftp,'index.html',html)
        verify('index.html',html)
        verify('',html)
        retired = ["arena","sasitli","tyube-bazgain","sana","bombey","kaspi-elsam","bahru-kada-2","birlik","buglen","tsumada","verdicta","nomad","sari-hum","gakvari","dorgeli","pyat-zvezd"]
        for club_id in retired:
            path = 'assets/clubs/' + club_id + '.webp'
            try:
                ftp.delete(path)
            except ftplib.error_perm as exc:
                if not str(exc).startswith('550'): raise
            try:
                ftp.retrbinary('RETR ' + path, lambda chunk: None)
            except ftplib.error_perm as exc:
                if not str(exc).startswith('550'): raise
            else:
                raise RuntimeError('Retired crest still present: ' + path)
            try:
                get(path)
            except urllib.error.HTTPError as exc:
                if exc.code not in (403, 404, 410): raise
            else:
                raise RuntimeError('Retired crest still publicly served: ' + path)
        print('PASS 16 retired starter crest files absent from FTP and HTTPS')
        version = (json.dumps({'version':BUILD,'release':RELEASE})+'\n').encode()
        publish(ftp,'version.json',version)
        verify('version.json',version)
        for page in ('index.html','career.html','online.html','admin.html','create-club.html','manager-register.html','club-catalog.html'):
            body=get(page)
            if ('assets/update.'+BUILD[:12]+'.js').encode() not in body or ('content="'+BUILD+'"').encode() not in body or ('name="khaib-release" content="'+RELEASE+'"').encode() not in body or b'id="update"' not in body: raise RuntimeError('Update notification missing: '+page)
        print('PASS all seven pages and update marker match this commit.')
        # Short-lived, write-once provisioning over authenticated HTTPS. No credentials in Git, FTP, logs or URLs.
        # The owner sends the live key directly to the target. An existing configuration cannot be overwritten.
        if not exists('../khaib-football-payments.php') and int(os.environ.get('GITHUB_RUN_NUMBER','0'))==217:
            receiver = 'api/shop-setup-'+BUILD[:16]+'.php'
            setup = b"""<?php
ini_set('display_errors','0');
header('Content-Type: application/json');header('Cache-Control: no-store');
if(time()>__UNTIL__){http_response_code(410);exit;}
if(($_SERVER['REQUEST_METHOD']??'')==='GET'){echo '{"provision":"ready"}';exit;}
if(($_SERVER['REQUEST_METHOD']??'')!=='POST'||($_SERVER['CONTENT_TYPE']??'')!=='application/json'||empty($_SERVER['HTTPS'])||$_SERVER['HTTPS']==='off'){http_response_code(403);exit;}
$input=json_decode(file_get_contents('php://input',false,null,0,512),true);
if(!is_string($input['proof']??null)||!hash_equals('02bd739129948795a0c0fb40797024bc385827146e3db5e512e4cdea24b98cb6',hash('sha256',$input['proof']))){http_response_code(403);exit;}
require_once __DIR__.'/payment-lib.php';
try{kf_payment_connect((string)($input['secret']??''));echo '{"ok":true}';}
catch(Throwable $e){http_response_code(409);echo json_encode(['ok'=>false,'reason'=>$e instanceof DomainException?$e->getMessage():'private_config']);}
"""
            try:
                publish(ftp,receiver,setup.replace(b'__UNTIL__',str(int(time.time())+180).encode()))
                for i in range(34):
                    if json.loads(get('api/payments.php?action=availability',retries=2)).get('enabled'):
                        print('PASS private payment profile activated')
                        break
                    time.sleep(5)
            finally:
                try: ftp.delete(receiver)
                except ftplib.error_perm: pass

    finally:
        ftp.close()
if __name__ == '__main__':
    try:
        for attempt in range(1, 3):
            try:
                main()
                break
            except (OSError, EOFError, ftplib.error_temp) as exc:
                if attempt == 2: raise
                print('Transient deployment error: '+type(exc).__name__+'; retrying release.', flush=True)
                time.sleep(5)
    except Exception as exc:
        # Do not expose credentials or server responses.
        if isinstance(exc, RuntimeError): print(str(exc))
        else: print('Deployment failed: '+type(exc).__name__)
        raise SystemExit(1)
