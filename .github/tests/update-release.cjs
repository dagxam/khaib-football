const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm');const source=fs.readFileSync('public/assets/update.js','utf8'),old='a'.repeat(40),next='b'.repeat(40);
async function scenario({page,manifest=next,click=false,modal=false,ack=old,failOnClick=false,duplicate=false,release='1.0.123',nextRelease='1.0.124'}){let destination=null,stored=ack,failed=false,navigations=0;const body={append(el){el.parentNode=this;}},dialog={append(el){el.parentNode=this;}},p={},box={hidden:true,parentNode:body,querySelector:()=>p},btn={textContent:'Обновить',disabled:false},label={};const doc={body,hidden:false,querySelector:sel=>({content:sel.includes('khaib-release')?release:old}),querySelectorAll:()=>modal?[dialog]:[],getElementById:k=>({update:box,reload:btn,'build-label':label})[k],addEventListener(){}};const ctx={document:doc,location:{href:'https://football.khaib.ru/online.html?tab=squad&team=youth',pathname:'/online.html',replace(u){destination=u;navigations++;}},history:{replaceState(){}},localStorage:{getItem:()=>stored,setItem:(k,v)=>stored=v},URL,AbortController,setTimeout,clearTimeout,DOMParser:class{parseFromString(){return {querySelector:()=>({content:page})}}},MutationObserver:class{observe(){}},window:{addEventListener(){}},setInterval(){},fetch:async u=>{if(failed)throw Error('network unavailable');return {ok:true,json:async()=>({version:manifest,release:nextRelease}),text:async()=>String(u).includes('/version.json')?JSON.stringify({version:manifest,release:nextRelease}):''};},Date};vm.runInNewContext(source,ctx);// Drain the event loop, including Promise jobs originating in the VM context.
await new Promise(resolve=>setImmediate(resolve));
if(click){assert.equal(box.hidden,false,'update notification must be visible before clicking');failed=failOnClick;if(duplicate)await Promise.all([btn.onclick(),btn.onclick()]);else await btn.onclick();}return {box,btn,p,destination,stored,dialog,navigations,label};}
(async()=>{let a=await scenario({page:old,click:true});assert.equal(a.label.textContent,'1.0.123');assert.match(a.p.textContent,/публикац/i);assert.equal(a.box.hidden,false);assert.equal(a.destination,null);assert.equal(a.stored,old);assert.match(a.p.textContent,/публикац/i);a=await scenario({page:next});assert.match(a.p.textContent,/1\.0\.124/);a=await scenario({page:next,click:true,modal:true});assert.equal(a.box.parentNode,a.dialog);assert.equal(typeof a.destination,'string','click must navigate to the verified release');const url=new URL(a.destination);assert.equal(url.searchParams.get('tab'),'squad');assert.equal(url.searchParams.get('team'),'youth');assert.equal(url.searchParams.get('release'),next);assert.equal(a.stored,old);a=await scenario({page:next,click:true,duplicate:true});assert.equal(a.navigations,1,'repeated clicks must cause exactly one navigation');a=await scenario({page:next,click:true,failOnClick:true});assert.equal(a.box.hidden,false);assert.equal(a.destination,null);assert.equal(a.btn.disabled,false);assert.match(a.p.textContent,/недоступен/i);a=await scenario({page:old,manifest:old});assert.equal(a.box.hidden,true);console.log('PASS update retry, modal visibility, release URL, duplicate clicks, network failure and acknowledgement');})().catch(e=>{console.error(e);process.exitCode=1;});
assert.match(source,/key='khaib-football-ack-build',valid=/,'all routes share release acknowledgement');

const desktopSource=fs.readFileSync('public/assets/desktop-sync.js','utf8');
function startup({hasHost=true,interaction=false,delay=0,openDialog=false}={}){
 const settings=new Map(),requests=[],listeners={},dialogs=[];
 let message,now=1000;
 const host={addEventListener:(_name,fn)=>message=fn,postMessage:command=>requests.push(command)};
 const win={chrome:hasHost?{webview:host}:{},addEventListener:(name,fn)=>listeners[name]=fn};
 win.top=win;
 const element=()=>({append(){},setAttribute(){},addEventListener(){},showModal(){this.open=true;},close(){this.open=false;},remove(){this.removed=true;}});
 const doc={createElement:element,querySelector:()=>openDialog?{}:null,body:{append:dialog=>dialogs.push(dialog)}};
 vm.runInNewContext(desktopSource,{window:win,document:doc,Date:{now:()=>now},sessionStorage:{
  getItem:key=>settings.get(key)??null,setItem:(key,value)=>settings.set(key,value)
 }});
 now+=delay;
 if(interaction)listeners.pointerdown();
 const available={channel:'khaib-desktop-update',available:true,release:'1.0.200'};
 message?.({data:available});
 message?.({data:available});
 message?.({data:{...available,installing:true}});
 message?.({data:{...available,error:'Retry available'}});
 return {requests,dialogs};
}
const installed=startup();
assert.deepEqual(installed.requests,['khaib-update-install']);
assert.equal(installed.dialogs[0].removed,true);
for(const options of [{hasHost:false},{interaction:true},{delay:8000},{openDialog:true}])
 assert.deepEqual(startup(options).requests,[]);
console.log('PASS Windows startup update, interaction guard, failure recovery and one request per launch');
