function copyFromInput(inputId){
  var input = document.getElementById(inputId);
  if(!input){ alert('Link input not found'); return; }
  var link = input.value;
  if(navigator.clipboard && window.isSecureContext){
    navigator.clipboard.writeText(link).then(function(){ alert('Link copied successfully!'); }).catch(function(){ fallbackCopy(input, link); });
  }else{
    fallbackCopy(input, link);
  }
}
function fallbackCopy(input, link){
  input.removeAttribute('readonly');
  input.select();
  input.setSelectionRange(0, 99999);
  try{ document.execCommand('copy'); alert('Link copied successfully!'); }
  catch(e){ prompt('Copy this link:', link); }
  input.setAttribute('readonly', 'readonly');
}
