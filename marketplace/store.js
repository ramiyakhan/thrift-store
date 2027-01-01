document.querySelectorAll('[data-photo]').forEach(button => {
  button.addEventListener('click', () => {
    const gallery = document.querySelector('.gallery');
    gallery.scrollTo({left: gallery.clientWidth * Number(button.dataset.photo), behavior:'smooth'});
  });
});
const listing = document.querySelector('.editor input[type=file]');
if(listing) listing.addEventListener('change', () => {
  const box = document.getElementById('preview');
  box.replaceChildren();
  for(const file of [...listing.files].slice(0,5)){
    const img = new Image();
    img.className='thumb';
    img.src=URL.createObjectURL(file);
    img.onload=()=>URL.revokeObjectURL(img.src);
    box.append(img);
  }
});
const offer = document.querySelector('[name=give]');
if(offer) {
  const toggle = () => document.querySelector('.swapFields').hidden=!!offer.value;
  offer.addEventListener('change',toggle);
  toggle();
}
const billing=document.querySelector('[name=separate]');
if(billing){
  const toggle=()=>{
    const field=document.querySelector('[name=billing]');
    field.parentElement.hidden=!billing.checked;
    field.required=billing.checked;
  };
  billing.addEventListener('change',toggle);toggle();
}
for(const button of document.querySelectorAll('button.heart, a.heart')){
  button.setAttribute('aria-label',button.textContent==='♥'?'Remove from wishlist':'Save to wishlist');
}
document.addEventListener('submit', e => {
  const btn=e.submitter;
  if(!btn) return;
  if(['Banned','Suspended','Cancelled','Removed','Returned','Refunded'].includes(btn.value) ||
     ['Banned','Suspended'].includes(e.target.querySelector('select[name=decision]')?.value)){
    if(!confirm('Confirm this action?'))e.preventDefault();
  }
});
