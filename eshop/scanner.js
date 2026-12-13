(() => {
  const scan = document.getElementById('scan');
  const camera = document.getElementById('camera');
  const preview = document.getElementById('preview');
  const guide = document.getElementById('scanGuide');
  const frame = document.getElementById('scanFrame');
  const status = document.getElementById('scanStatus');
  const form = document.getElementById('lookup');
  const input = document.getElementById('pickupCode');
  const canvas = document.createElement('canvas');
  const ctx = canvas.getContext('2d', {willReadFrequently: true});
  let generation = 0;
  let timer;

  function stop(message = '') {
    generation++;
    clearTimeout(timer);
    preview.srcObject?.getTracks().forEach(track => track.stop());
    preview.srcObject = null;
    canvas.width = 0;
    if (camera.open) camera.close();
    document.documentElement.classList.remove('scanning');
    scan.hidden = false;
    status.textContent = message;
  }

  function readFrame(run) {
    if (run !== generation) return;
    try {
      if (preview.readyState >= 2 && preview.videoWidth && preview.videoHeight) {
        const w = preview.videoWidth;
        const h = preview.videoHeight;
        // Map the centered guide back through the video's object-fit: cover crop.
        const scale = Math.max(preview.clientWidth / w, preview.clientHeight / h);
        const side = scale ? Math.min(w, h, Math.ceil(frame.offsetWidth / scale)) : Math.min(w, h);
        const size = Math.min(side, 640);
        if (canvas.width !== size) canvas.width = canvas.height = size;
        ctx.drawImage(preview, (w-side)/2, (h-side)/2, side, side, 0, 0, size, size);
        const pixels = ctx.getImageData(0, 0, size, size);
        const result = window.jsQR(pixels.data, size, size, {inversionAttempts:'dontInvert'});
        if (result) {
          const code = result.data.trim().toUpperCase();
          if (/^[A-F0-9]{16}$/.test(code)) {
            stop('Overujem kód…');
            scan.hidden = true;
            input.value = code;
            const source = document.createElement('input');
            source.type = 'hidden';
            source.name = 'camera';
            source.value = '1';
            form.append(source);
            form.requestSubmit();
            navigator.vibrate?.(80);
            return;
          }
          guide.textContent = 'Neplatný QR kód. Skúste iný kód.';
        }
      }
      timer = setTimeout(() => readFrame(run), 125);
    } catch {
      stop('Kód sa nepodarilo načítať. Skúste znova alebo zadajte kód ručne.');
    }
  }

  async function start() {
    const run = ++generation;
    status.textContent = '';
    guide.textContent = 'Povoľte prístup ku kamere.';
    try {
      camera.showModal();
      document.documentElement.classList.add('scanning');
      const stream = await navigator.mediaDevices.getUserMedia({
        video: {facingMode: {ideal:'environment'}, width:{ideal:1280}, height:{ideal:720}},
        audio: false
      });
      // Permission may arrive after the volunteer has already stopped scanning.
      if (run !== generation) {
        stream.getTracks().forEach(track => track.stop());
        return;
      }
      preview.srcObject = stream;
      stream.getVideoTracks()[0].addEventListener('ended', () => {
        if (run === generation) stop('Kamera sa odpojila. Spustite ju znova.');
      });
      await preview.play();
      if (run !== generation) return;
      guide.textContent = 'Umiestnite celý QR kód do rámčeka.';
      readFrame(run);
    } catch (error) {
      if (run !== generation) return;
      stop(error.name === 'NotAllowedError'
        ? 'Povoľte kameru v nastaveniach prehliadača alebo zadajte kód ručne.'
        : 'Kamera nie je dostupná. Skúste znova alebo zadajte kód ručne.');
    }
  }

  if (!camera.showModal || !window.isSecureContext || !navigator.mediaDevices?.getUserMedia || !ctx || !window.jsQR) {
    status.textContent = 'Skenovanie vyžaduje HTTPS a podporovaný prehliadač. Zadajte kód ručne.';
    return;
  }
  scan.hidden = false;
  scan.addEventListener('click', start);
  camera.addEventListener('cancel', event => {
    event.preventDefault();
    stop();
  });
  document.getElementById('stop').addEventListener('click', () => stop());
  input.addEventListener('focus', () => stop());
  form.addEventListener('submit', () => {
    stop('Overujem kód…');
    scan.hidden = true;
  });
  window.addEventListener('pagehide', () => stop());
  window.addEventListener('pageshow', event => {
    if (event.persisted) {
      form.querySelector('[name=camera]')?.remove();
      input.value = '';
      stop();
    }
  });
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) stop();
  });
  if (scan.dataset.restart === '1') start();
})();
