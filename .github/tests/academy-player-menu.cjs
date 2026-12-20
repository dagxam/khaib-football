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
 replaceWith(other){if(this.parent){other.parent=this.parent;this.parent.children=this.parent.children.map(x=>x===this?other:x);this.parent=null;}}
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
 querySelector:q=>q==='.tactic-player-menu[open]'?all(document.body).find(x=>x.tag==='dialog'&&x.open):null,querySelectorAll:()=>[]};
const player=(id,age,allowed,reason)=>({id,name:'Игрок '+id,age,position:'НАП',potential:87,rating:58,country:'RU',
 skills:{attack:58,passing:41,keeping:0},...(allowed===undefined?{}:{promotion:{allowed,reason}})});
const child=player('child',12,false,'Перевод доступен с 15 лет.'),adult=player('graduate',15,true,null),full=player('full',15,false,'В молодёжке нет свободных мест.'),legacy=player('legacy',16);
Object.assign(child,{position:'ПЗ',positionDetail:'ЦП',training:{allowed:true,skills:['passing','nonsense']},positionChange:{allowed:true,positions:{'НАП':['ЦН'],'ПЗ':['ЦП'],'ВРТ':['nonsense']}}});
const world={mine:'test-club',academy:{players:[child],graduates:[adult,full,legacy]},development:{youth:[]}};
let ask=false,dialogs=0,calls=[],routes=[],flow='none',roster=null,duringConfirm=null,lastNotice,clubRole='president';
const roles={'ЦП':['ПЗ','Центральный полузащитник'],'ЦН':['НАП','Центральный нападающий']};
const ctx={
 world,node,button,document,careerRole:()=>clubRole,DETAIL_ROLES:roles,skillNames:{attack:'Атака',passing:'Пас',keeping:'Вратарские навыки',pace:'Скорость'},detailRoleName:p=>roles[p.positionDetail]?.[1]||p.position,
 playerRole:p=>p.positionDetail||p.position,playerName:(p,tag='strong')=>node(tag,'person',p.name),
 quality:(tag,cls,x)=>node(tag,cls,x),ratingTier:()=> 'green',
 storeDialog:(title,fn)=>{roster=node('form');document.body.append(roster);roster.title=title;fn(roster);},
 showGameNotice:async(text,options)=>{dialogs++;lastNotice={text,options};duringConfirm?.();return ask;},
 act:async(action,data,options)=>{
  calls.push(JSON.parse(JSON.stringify({action,data,options})));
  if(flow==='move'){
   const p=world.academy.graduates.find(x=>x.id===data.player);
   world.academy.graduates=world.academy.graduates.filter(x=>x.id!==data.player);
   world.development.youth.push(p);return true;
  }
  if(flow==='edit'){
   world.academy.players=world.academy.players.map(p=>{
    if(p.id!==data.player)return p;
    if(data.op==='train-player')return {...p,skills:{...p.skills,[data.skill]:p.skills[data.skill]+1},training:{allowed:false,reason:'Сегодня занятие уже проведено.',skills:[]}};
    return {...p,rating:62,position:data.position,positionDetail:data.positionDetail};
   });
   return true;
  }
  if(flow==='fail')throw Error('Сначала заверши матч академии.');
  return true;
 },
 navigateClub(...args){routes.push(['tab',...args]);},showClubTactics(...args){routes.push(['tactics',...args]);}
};
vm.runInNewContext(code+'\nthis.open=openAcademyPlayerMenu;this.roster=academyRosterDialog;',ctx);
const opener=node('button','origin');document.body.append(opener);opener.focus();
const opened=()=>document.querySelector('.tactic-player-menu[open]');
const open=p=>{ctx.open(p.id,{trigger:opener});const dialog=opened();a.ok(dialog,p.id);return dialog;};
const action=m=>by(m,'kf-academy-promote'),note=m=>by(m,'kf-academy-promotion-note');
const close=m=>m.close(),cmd=(m,key)=>all(m).find(b=>b.dataset.academyAction===key),word=(m,text)=>all(m).find(b=>b.tag==='button'&&b.textContent===text);
(async()=>{
 for(const [p,why] of [[child,/с 15 лет/],[full,/нет свободных мест/],[legacy,/пока не подтвердил/]]){
  const dialog=open(p);
  a.equal(action(dialog).disabled,true);
  a.match(note(dialog).textContent,why);
  a.equal(action(dialog).click(),undefined);
  for(const mode of ['loan','sale']){a.equal(cmd(dialog,mode).disabled,true);a.equal(cmd(dialog,mode).click(),undefined);}
  close(dialog);a.equal(document.activeElement,opener);
 }
 a.equal(dialogs,0);a.equal(calls.length,0);
 let dialog=open(adult),skills=by(dialog,'kf-academy-skill-grid');
 const inspect=all(dialog).find(x=>x.tag==='button'&&x.textContent==='Характеристики');
 a.equal(skills.hidden,true);inspect.click();a.equal(skills.hidden,false);a.equal(inspect.attributes['aria-expanded'],'true');
 a.deepEqual(skills.children.map(x=>[x.children[0].children[0].textContent,x.children[0].children[1].textContent]),[['Атака','58'],['Пас','41'],['Вратарские навыки','0']]);
 a.deepEqual(['train-player','position','loan','sale'].map(k=>cmd(dialog,k).textContent),['Тренировать','Поменять амплуа','Отдать в аренду','Продать']);
 a.equal(cmd(dialog,'loan').disabled,false);a.equal(cmd(dialog,'train-player').disabled,true);
 a.ok(!all(dialog).some(x=>x.tag==='button'&&/в основу/.test(x.textContent)));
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
 dialog=open(child);
 a.equal(cmd(dialog,'train-player').disabled,false);
 flow='edit';const beforeEdit=calls.length;
 cmd(dialog,'train-player').click();
 const list=()=>all(dialog).find(b=>b.tag==='select');
 a.deepEqual(list().children.map(x=>x.value),['','passing']);
 a.equal(word(dialog,'Провести занятие').disabled,true);
 word(dialog,'← Назад').click();a.equal(calls.length,beforeEdit);
 cmd(dialog,'train-player').click();list().value='passing';list().onchange();
 await word(dialog,'Провести занятие').click();
 a.deepEqual(calls.at(-1),{action:'academy',data:{op:'train-player',club:'test-club',player:child.id,skill:'passing'},options:{throwError:true}});
 a.match(note(dialog).textContent,/Пас \+1/);a.equal(cmd(dialog,'train-player').disabled,true);
 a.match(by(dialog,'kf-academy-action-hints').children[1].textContent,/с 15 лет/);
 a.ok(by(dialog,'kf-academy-action-hints').children[0].textContent.includes('Сегодня занятие уже проведено.'));
 cmd(dialog,'position').click();
 a.deepEqual(list().children.map(x=>x.value),['','ЦН']);
 list().value='ЦН';list().onchange();await word(dialog,'Сохранить амплуа').click();
 a.deepEqual(calls.at(-1),{action:'academy',data:{op:'position',club:'test-club',player:child.id,position:'НАП',positionDetail:'ЦН'},options:{throwError:true}});
 a.match(note(dialog).textContent,/Амплуа изменено/);a.equal(by(dialog,'kf-academy-player-rating').textContent,62);
 a.match(by(dialog,'kf-academy-player-heading').children[2].textContent,/Центральный нападающий/);
 close(dialog);
 for(const market of ['loan','sale']){
  const p=player(market,15,true,null);world.academy.graduates.push(p);dialog=open(p);
  const old=calls.length;ask=false;
  await cmd(dialog,market).click();a.equal(calls.length,old);a.match(lastNotice.text,/не будет выставлен автоматически/);
  ask=true;flow='move';await cmd(dialog,market).click();
  a.equal(calls.length,old+1);a.equal(calls.at(-1).data.op,'promote');a.equal(calls.at(-1).data.player,p.id);
  a.deepEqual(routes.slice(-2),[['tab','home',true],['tactics',true,p.id,false,market]]);
  a.equal(opened(),undefined);
 }
 clubRole='coach';const coachTarget=player('coach-target',15,true,null);world.academy.graduates.push(coachTarget);dialog=open(coachTarget);
 a.equal(action(dialog).disabled,false);a.equal(cmd(dialog,'loan').disabled,true);a.equal(cmd(dialog,'sale').disabled,true);
 a.match(by(dialog,'kf-academy-action-hints').children[1].textContent,/менеджер или президент/);close(dialog);
 a.match(source,/openAcademyPlayerMenu\(p.id,\{trigger:locate\(\),parent:dialog/);
 a.match(source,/Перевести в основу':'Перевести в U19/);
 console.log('PASS academy training and position effects, permissions, confirmed U19 promotion, and loan/sale routing without listing');
})().catch(err=>{console.error(err);process.exitCode=1;});
