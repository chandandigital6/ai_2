const {test} = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const code = fs.readFileSync(__dirname + '/../../public/js/growya-places.js', 'utf8');
function harness(responses, names = ['name','address','pincode','phone','website','google_place_id','latitude','longitude','country_id','state_id','city_id']) {
  class Element {
    constructor() { this.dataset={}; this.listeners={}; this.children=[]; this.value=''; this.textContent=''; }
    addEventListener(event, cb) { (this.listeners[event] ||= []).push(cb); }
    async fire(event, payload={}) { for(const cb of this.listeners[event] || []) await cb(payload); }
    dispatchEvent(event) { for(const cb of this.listeners[event.type] || []) cb(event); }
    replaceChildren() { this.children=[]; }
    append(e) { this.children.push(e); }
  }
  const fields = Object.fromEntries(names.map(name=>[name,new Element()]));
  const query=new Element(), status=new Element(), results=new Element(), find=new Element(), box=new Element();
  const selector={'[data-place-query]':query,'[data-place-status]':status,'[data-place-results]':results,'[data-place-find]':find};
  box.dataset={searchUrl:'/business-places/search',detailsUrl:'/business-places/details'};
  box.closest=()=>({elements:{namedItem:name=>fields[name]}});box.querySelector=s=>selector[s];
  const events={}, requests=[];
  const document={querySelectorAll:()=>[box], createElement:()=>new Element(), addEventListener:(name, cb)=>{events[name]=cb;}};
  const context={window:{},document,URLSearchParams,Event:class {constructor(type){this.type=type;}},fetch:async(url,options)=>{
    requests.push({url,options}); const next=responses.shift(); if(!next) throw Error('Unexpected request');
    return {ok:next.ok ?? true,json:async()=>next.body};
  }};
  vm.runInNewContext(code,context);
  return {query,status,results,find,fields,requests,events,context};
}
const search={body:{data:[{place_id:'ChIJ_123',name:'<img src=x onerror=alert(1)>',address:'Kanpur'}]}};
test('short search never calls the server, and repeated navigation does not double-bind',async()=>{
 const h=harness([]);h.events['livewire:navigated']();h.query.value='ab';await h.find.fire('click');
 assert.equal(h.requests.length,0);assert.equal(h.find.listeners.click.length,1);assert.match(h.status.textContent,/3 characters/);
});
test('search encodes query and uses text-only result buttons',async()=>{
 const h=harness([search]);h.query.value='Demo & Shop Kanpur';await h.find.fire('click');
 assert.match(h.requests[0].url,/q=Demo\+%26\+Shop\+Kanpur/);
 assert.equal(h.results.children[0].textContent,'<img src=x onerror=alert(1)> — Kanpur');
 assert.equal(h.requests[0].options.credentials,'same-origin');
});
test('selection fills location hierarchy in order, clears missing values, and preserves unrelated inputs',async()=>{
 const h=harness([search,{body:{data:{name:'Demo',address:'Kanpur',state_id:26,city_id:3763,country_id:1,latitude:26.4,longitude:80.3,location_match_complete:true}}}]);
 h.fields.phone.value='old number';h.query.value='Demo Kanpur';await h.find.fire('click');
 // A state change resets city options/value, matching the real business form.
 h.fields.state_id.addEventListener('change',()=>{h.fields.city_id.value='';});
 await h.results.children[0].fire('click');
 // click listener launches the async action; drain its promises.
 await new Promise(resolve=>setImmediate(resolve));
 assert.equal(h.fields.city_id.value,3763);assert.equal(h.fields.phone.value,'');assert.equal(h.fields.name.value,'Demo');
 assert.equal(h.results.children.length,0);assert.match(h.status.textContent,/Check them/);
});
test('server failure unlocks the search button and shows the message',async()=>{
 const h=harness([{ok:false,body:{message:'Google search quota is unavailable.'}}]);h.query.value='Demo Shop';await h.find.fire('click');
 assert.equal(h.find.disabled,false);assert.match(h.status.textContent,/quota/);
});
test('map-location form can fill coordinates without business text fields',async()=>{
 const h=harness([search,{body:{data:{latitude:26,longitude:80,location_match_complete:false}}}],['latitude','longitude']);
 h.query.value='Demo Kanpur';await h.find.fire('click');await h.results.children[0].fire('click');await new Promise(resolve=>setImmediate(resolve));
 assert.equal(h.fields.latitude.value,26);assert.match(h.status.textContent,/manually/);
});
