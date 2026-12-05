const {test} = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const code = fs.readFileSync(__dirname + '/../../public/js/growya-business-setup.js','utf8');
function fixture(checked=false) {
  function el(extra={}) {return Object.assign({dataset:{},listeners:{},files:[],value:'',validity:'',addEventListener(name,cb){this.listeners[name]=cb;},setCustomValidity(msg){this.validity=msg;}},extra);}
  const toggle=el({checked}), fields=el(),skip=el(),legal=el(),entity=el(),declaration=el();
  const slots=['owner_identity','address_proof'].map(value=>{
    const type=el({value}),file=el();
    return el({type,file,querySelector:s=>s==='[data-kyc-type]'?type:file});
  });
  const required=[legal,entity,declaration,slots[0].file];
  const box=el({querySelector:s=>({'[data-kyc-toggle]':toggle,'[data-kyc-fields]':fields,'[data-kyc-skip]':skip}[s]),querySelectorAll:s=>s==='[data-kyc-slot]'?slots:required});
  const events={};
  const context={window:{},document:{querySelectorAll:s=>s==='[data-setup-kyc]'?[box]:[],addEventListener:(name,cb)=>events[name]=cb}};
  vm.runInNewContext(code,context);
  return {toggle,fields,skip,slots,required,events};
}
test('KYC defaults to skipped and is not required',()=>{
 const f=fixture();assert.equal(f.fields.disabled,true);for(const el of f.required)assert.equal(el.required,false);
});
test('upload toggle enables required legal/declaration/first file while second stays optional',()=>{
 const f=fixture();f.toggle.checked=true;f.toggle.listeners.change();assert.equal(f.fields.disabled,false);
 for(const el of f.required)assert.equal(el.required,true);assert.notEqual(f.slots[1].file.required,true);
});
test('document selectors map to the existing nested API file fields and reject duplicates',()=>{
 const f=fixture(true);f.slots[0].type.value='pan';f.slots[0].file.files=[{size:100}];f.slots[1].type.value='pan';f.slots[1].file.files=[{size:100}];
 f.slots[0].listeners.change();assert.equal(f.slots[0].file.name,'documents[pan]');assert.match(f.slots[1].type.validity,/different/);
 f.slots[1].type.value='address_proof';f.slots[1].listeners.change();assert.equal(f.slots[1].type.validity,'');
});
test('oversize file is refused and skip clears file selections and validation requirements',()=>{
 const f=fixture(true);f.slots[0].file.files=[{size:6*1024*1024}];f.slots[0].listeners.change();assert.match(f.slots[0].file.validity,/5 MB/);
 f.skip.listeners.click();assert.equal(f.fields.disabled,true);assert.equal(f.slots[0].file.value,'');assert.equal(f.required[0].required,false);
});
test('navigation does not bind duplicate handlers',()=>{
 const f=fixture();const callback=f.toggle.listeners.change;f.events['livewire:navigated']();assert.equal(f.toggle.listeners.change,callback);
});
