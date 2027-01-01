const password = document.querySelector('#f-password');
const reveal = document.querySelector('.reveal');
reveal.hidden = false;
reveal.addEventListener('click', () => {
  const show = password.type === 'password';
  password.type = show ? 'text' : 'password';
  reveal.title = show ? 'Hide password' : 'Show password';
  reveal.setAttribute('aria-label', reveal.title);
  reveal.classList.toggle('visible', show);
  password.focus({preventScroll:true});
});
const caps = document.querySelector('#caps');
for(const event of ['keydown','keyup']){
  password.addEventListener(event, e=>{caps.hidden = !e.getModifierState('CapsLock')});
}
password.addEventListener('blur',()=>caps.hidden=true);
const basics = document.querySelector('#basics');
if(basics){
  const form = basics.closest('form');
  const next = document.querySelector('#next');
  const previous = document.querySelector('#previous');
  const delivery = document.querySelector('#address');
  const progress = document.querySelector('.progress');
  progress.hidden = next.hidden = previous.hidden = false;
  form.noValidate = true;
  function showStep(second,focus=true){
    basics.hidden = second;
    delivery.hidden = !second;
    progress.classList.toggle('second', second);
    document.querySelector('#step-count').textContent = second ? 'Step 2 of 2' : 'Step 1 of 2';
    if(focus){
      const target = document.querySelector(second?'#f-phone':'#f-name');
      target.focus({preventScroll:true});
      progress.scrollIntoView({block:'nearest'});
    }
  }
  function valid(part){
    const invalid = part.querySelector('input:invalid');
    if(invalid){
      if(part.hidden) showStep(part === delivery, false);
      invalid.reportValidity();
      return false;
    }
    return true;
  }
  next.addEventListener('click',()=>{if(valid(basics))showStep(true)});
  previous.addEventListener('click',()=>showStep(false));
  form.addEventListener('submit',e=>{
    if(!valid(basics)){ e.preventDefault();return; }
    if(delivery.hidden){e.preventDefault();showStep(true);return;}
    if(!valid(delivery))e.preventDefault();
  });
  showStep(false,false);
}
