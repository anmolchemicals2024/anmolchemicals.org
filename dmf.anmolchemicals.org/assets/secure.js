document.addEventListener('contextmenu', function(e){ e.preventDefault(); return false; });
document.addEventListener('selectstart', function(e){ e.preventDefault(); return false; });
document.addEventListener('copy', function(e){ e.preventDefault(); return false; });
document.addEventListener('cut', function(e){ e.preventDefault(); return false; });
document.addEventListener('paste', function(e){ e.preventDefault(); return false; });
document.addEventListener('keydown', function(e){
  const k = e.key.toLowerCase();
  if ((e.ctrlKey || e.metaKey) && ['p','s','c','a','u','x'].includes(k)) { e.preventDefault(); alert('This action is disabled.'); return false; }
  if (k === 'f12' || (e.ctrlKey && e.shiftKey && ['i','j','c'].includes(k))) { e.preventDefault(); return false; }
});
window.addEventListener('beforeprint', function(){ document.body.style.display='none'; });
window.addEventListener('afterprint', function(){ document.body.style.display=''; });
