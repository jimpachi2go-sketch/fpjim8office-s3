(() => {
  'use strict';
  const toggle=document.querySelector('.menu-toggle');
  const nav=document.querySelector('#primary-nav');
  if(toggle&&nav) toggle.addEventListener('click',()=>{
    const open=toggle.getAttribute('aria-expanded')==='true';
    toggle.setAttribute('aria-expanded',String(!open)); nav.classList.toggle('is-open',!open);
  });
  document.querySelectorAll('[data-year]').forEach(el=>el.textContent=String(new Date().getFullYear()));
})();
