// Live-camera-only verification. No file input anywhere in this build.
async function startCamera(video, facing){
  const stream = await navigator.mediaDevices.getUserMedia({video:{facingMode:facing}, audio:false});
  video.srcObject = stream; await video.play(); return stream;
}
function captureBlob(video){
  const c=document.createElement('canvas'); c.width=video.videoWidth; c.height=video.videoHeight;
  c.getContext('2d').drawImage(video,0,0);
  return new Promise(res=>c.toBlob(res,'image/jpeg',0.85));
}
async function submitCapture(video, field, statusEl){
  const blob = await captureBlob(video);
  const fd = new FormData(); fd.append(field, blob, field+'.jpg');
  fd.append('csrf', document.querySelector('[name=csrf]').value);
  const r = await fetch('/verify.php?action=upload', {method:'POST', body:fd});
  const j = await r.json(); statusEl.textContent = j.ok ? 'Captured — saved for review.' : ('Error: '+(j.error||r.status));
  return j.ok;
}
