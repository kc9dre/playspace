// Live-camera-only verification (works seamlessly on mobile dual cameras AND PC webcams).
// Strictly zero <input type="file"> anywhere in this app.
function stopAllStreams(){
  document.querySelectorAll('video').forEach(function(v){
    if(v.srcObject && v.srcObject.getTracks){
      v.srcObject.getTracks().forEach(function(t){ t.stop(); });
      v.srcObject = null;
    }
  });
}

async function startCamera(video, facing, statusEl){
  if(!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia){
    if(statusEl) statusEl.textContent = 'Live camera requires HTTPS in a modern browser. No file uploads allowed.';
    return null;
  }
  stopAllStreams();
  try {
    let stream;
    try {
      stream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: { ideal: facing }, width: { ideal: 1280 }, height: { ideal: 720 } },
        audio: false
      });
    } catch (innerErr) {
      // Fallback for single-webcam PCs/laptops that reject facingMode constraints
      stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
    }
    video.srcObject = stream;
    await video.play();
    if(statusEl) statusEl.textContent = 'Camera ready — frame clearly and tap Capture.';
    return stream;
  } catch (err) {
    if(statusEl) statusEl.textContent = 'Camera blocked or unavailable. Live camera only — no file uploads are accepted.';
    return null;
  }
}

function captureBlob(video){
  if(!video.videoWidth || !video.videoHeight) return Promise.resolve(null);
  const c = document.createElement('canvas');
  c.width = video.videoWidth;
  c.height = video.videoHeight;
  c.getContext('2d').drawImage(video, 0, 0);
  return new Promise(res => c.toBlob(res, 'image/jpeg', 0.86));
}

async function submitCapture(video, field, statusEl){
  const blob = await captureBlob(video);
  if(!blob){
    statusEl.textContent = 'Start the camera first, then tap Capture.';
    return false;
  }
  statusEl.textContent = 'Saving capture…';
  const fd = new FormData();
  fd.append(field, blob, field + '.jpg');
  fd.append('csrf', document.querySelector('[name=csrf]').value);
  try {
    const r = await fetch('/verify.php?action=upload', { method: 'POST', body: fd, credentials: 'same-origin' });
    const j = await r.json();
    statusEl.textContent = j.ok ? 'Captured ✓' : ('Error: ' + (j.error || r.status));
    return !!j.ok;
  } catch (e) {
    statusEl.textContent = 'Network error — please try again.';
    return false;
  }
}
