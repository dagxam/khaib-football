'use strict';
// Exercise the production academy profile/confirmation logic without a live club or browser.
const a=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm');
const source=fs.readFileSync('public/assets/online.js','utf8');
const clip=(first,last)=>{const i=source.indexOf(first),j=source.indexOf(last,i+1);a.ok(i>=0&&j>i,first);return source.slice(i,j);};
const code=clip('function academyPlayerEntry(','function academyDashboard(');
class Element {
 constructor(tag,cls='',text=''){
  this.tag=tag;this.className=cls;this.textContent=String(text);this.children=[];this.dataset={};this.attributes={};this.events={};this.style={};
  this.classList={add:(...c)=>this.className+=' '+c.join(' ')};
 }
 append(...children){for(const c of children){c.parent=this;this.children.push(c);}}
 remove(){if(this.parent)this.parent.children=this.parent.children.filter(x=>x!==this);this.parent=null;}
 replaceChildren(...children){for(const c of this.children)c.parent=null;this.children=[];this.append(...children);}
 setAttribute(k,v){this.attributes[k]=v;}
 addEventListener(type,fn){this.events[type]=fn;}
 focus(){document.activeElement=this;}
 showModal(){this.open=true;this.focus();}
 close(){this.open=false;this.events.close?.();}
 click(){if(!this.disabled)return this.onclick?.();}
 closest(tag){return this.tag===tag?this:this.parent?.closest(tag);}
 querySelector(selector){return all(this).find(x=>x.tag===selector);}
 get isConnected(){return this===document.body||!!this.parent?.isConnected;}
 get childElementCount(){return this.children.length;}
}
const all=e=>[e,...e.children.flatMap(all)],has=(e,c)=>e.className.split(' ').includes(c),by=(e,c)=>all(e).find(x=>has(x,c));
const node=(...v)=>new Element(...v),button=(label,fn)=>{const b=node('button','button',label);b.onclick=fn;return b;};
const document={body:node('body'),activeElement:null,
 querySelector:q=>q==='.tactic-player-menu[open]'?all(document.body).find(x=>x.tag==='dialog'&&x.open):null};
const player=(id,age,allowed,reason)=>({id,name:'Игрок '+id,age,position:'НАП',potential:87,rating:58,country:'RU',
 skills:{attack:58,passing:41,keeping:0},...(allowed===undefined?{}:{promotion:{allowed,reason}})});
const child=player('child',12,false,'Перевод доступен с 15 лет.'),adult=player('graduate',15,true,null),full=player('full',15,false,'В молодёжке нет свободных мест.'),legacy=player('legacy',16);
const world={mine:'test-club',academy:{players:[child],graduates:[adult,full,legacy]},development:{youth:[]}};
let ask=false,dialogs=0,calls=[],flow='none',roster=null,duringConfirm=null;
const ctx={
 world,node,button,document,skillNames:{attack:'Атака',passing:'Пас',keeping:'Вратарские навыки',pace:'Скорость'},detailRoleName:()=> 'Нападающий',
 playerRole:p=>p.position,playerName:(p,tag='strong')=>node(tag,'person',p.name),
 quality:(tag,cls,x)=>node(tag,cls,x),ratingTier:()=> 'green',
 storeDialog:(title,fn)=>{roster=node('form');document.body.append(roster);roster.title=title;fn(roster);},
 showGameNotice:async()=>{dialogs++;duringConfirm?.();return ask;},
 act:async(action,data,options)=>{
  calls.push(JSON.parse(JSON.stringify({action,data,options})));
  if(flow==='move'){
   const p=world.academy.graduates.find(x=>x.id===data.player);
   world.academy.graduates=world.academy.graduates.filter(x=>x.id!==data.player);
   world.development.youth.push(p);return true;
  }
  if(flow==='fail')throw Error('Сначала заверши матч академии.');
  return true;
 },
 navigateClub(){},showClubTactics(){}
};
vm.runInNewContext(code+'\nthis.open=openAcademyPlayerMenu;this.roster=academyRosterDialog;',ctx);
const opener=node('button','origin');document.body.append(opener);opener.focus();
const opened=()=>document.querySelector('.tactic-player-menu[open]');
const open=p=>{ctx.open(p.id,{trigger:opener});const dialog=opened();a.ok(dialog,p.id);return dialog;};
const action=m=>by(m,'kf-academy-promote'),note=m=>by(m,'kf-academy-promotion-note');
const close=m=>m.close();
(async()=>{
 for(const [p,why] of [[child,/с 15 лет/],[full,/нет свободных мест/],[legacy,/пока не подтвердил/]]){
  const dialog=open(p);
  a.equal(action(dialog).disabled,true);
  a.match(note(dialog).textContent,why);
  a.equal(action(dialog).click(),undefined);
  close(dialog);a.equal(document.activeElement,opener);
 }
 a.equal(dialogs,0);a.equal(calls.length,0);
 let dialog=open(adult),skills=by(dialog,'kf-academy-skill-grid');
 const inspect=all(dialog).find(x=>x.tag==='button'&&x.textContent==='Характеристики');
 a.equal(skills.hidden,true);inspect.click();a.equal(skills.hidden,false);a.equal(inspect.attributes['aria-expanded'],'true');
 a.deepEqual(skills.children.map(x=>[x.children[0].children[0].textContent,x.children[0].children[1].textContent]),[['Атака','58'],['Пас','41'],['Вратарские навыки','0']]);
 a.ok(!all(dialog).some(x=>x.tag==='button'&&/Тренировать|аренду|Продать|основу/.test(x.textContent)));
 await action(dialog).click();a.equal(dialogs,1);a.equal(calls.length,0);
 ask=true;flow='fail';await action(dialog).click();a.match(note(dialog).textContent,/заверши матч/);
 a.equal(action(dialog).disabled,false);a.equal(dialog.open,true);
 flow='none';await action(dialog).click();a.match(note(dialog).textContent,/не подтвердил перевод/);
 flow='move';await action(dialog).click();
 a.equal(note(dialog).dataset.state,'success');a.equal(action(dialog).textContent,'Открыть молодёжку');
 a.deepEqual(calls.at(-1),{action:'academy',data:{op:'promote',club:'test-club',player:'graduate',confirm:true},options:{throwError:true}});
 a.equal(world.academy.graduates.some(x=>x.id===adult.id),false);a.equal(world.development.youth[0].id,adult.id);
 close(dialog);
 const auto=player('auto',15,true,null);world.academy.graduates.push(auto);dialog=open(auto);
 const beforeAuto=calls.length;
 duringConfirm=()=>{world.academy.graduates=world.academy.graduates.filter(p=>p.id!==auto.id);world.development.youth.push(auto);};
 await action(dialog).click();duringConfirm=null;
 a.equal(calls.length,beforeAuto);a.match(note(dialog).textContent,/уже в молодёжном/);
 a.equal(action(dialog).textContent,'Открыть молодёжку');a.equal(action(dialog).disabled,false);
 close(dialog);
 ctx.roster();a.equal(roster.title,'Воспитанники академии');
 const rosterChild=all(roster).find(e=>e.dataset.academyPlayer===child.id);
 a.ok(rosterChild);rosterChild.click();dialog=opened();
 a.equal(action(dialog).disabled,true);close(dialog);
 a.match(source,/openAcademyPlayerMenu\(p.id,\{trigger:locate\(\),parent:dialog/);
 a.match(source,/Перевести в основу':'Перевести в U19/);
 console.log('PASS academy profile, real skills, blocked reasons, cancellation, server outcome, and scoped youth promotion');
})().catch(err=>{console.error(err);process.exitCode=1;});
