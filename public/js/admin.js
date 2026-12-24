(() => {
  const csrf = document.querySelector('meta[name=csrf]').content;

  // Two-step delete: the first click arms the button, the second one submits.
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    const button = form.querySelector('button');
    const original = [...button.childNodes];
    let armed = false;
    form.addEventListener('submit', (e) => {
      if (armed) return;
      e.preventDefault();
      armed = true;
      button.textContent = 'Pakka? Dobara click karein';
      setTimeout(() => { armed = false; button.replaceChildren(...original); }, 4000);
    });
  });

  async function upload(file) {
    const body = new FormData();
    body.append('photo', file);
    const response = await fetch('/admin/media', { method: 'POST', headers: { 'X-CSRF-Token': csrf }, body });
    const data = await response.json().catch(() => ({ error: 'Upload nahi hua.' }));
    if (!response.ok) throw new Error(data.error || 'Upload nahi hua.');
    return data;
  }

  async function uploadAll(input, message, onPhoto) {
    const files = [...input.files];
    const errors = [];
    let done = 0;
    for (const file of files) {
      message.textContent = `Upload ho raha hai ${done + 1}/${files.length}`;
      try { onPhoto((await upload(file)).url); } catch (error) { errors.push(`${file.name}: ${error.message}`); }
      done += 1;
    }
    input.value = '';
    message.textContent = errors.join(' ');
    return errors.length;
  }

  const galleryUpload = document.querySelector('[data-gallery-upload]');
  if (galleryUpload) {
    const input = galleryUpload.querySelector('input');
    input.addEventListener('change', async () => {
      if (!await uploadAll(input, galleryUpload.querySelector('[data-msg]'), () => {})) window.location.reload();
    });
  }

  document.querySelectorAll('[data-picker]').forEach((picker) => {
    const list = picker.querySelector('.picker-list');
    const library = picker.querySelector('.library');
    const message = picker.querySelector('[data-msg]');
    const max = Number(picker.dataset.max);

    const add = (url) => {
      if (max === 1) list.replaceChildren();
      if ([...list.querySelectorAll('input')].some((i) => i.value === url)) return;
      if (list.children.length >= max) { message.textContent = `Zyada se zyada ${max} photos.`; return; }
      const figure = document.createElement('figure');
      const img = Object.assign(document.createElement('img'), { src: url, alt: '' });
      const input = Object.assign(document.createElement('input'), { type: 'hidden', name: picker.dataset.picker, value: url });
      const remove = Object.assign(document.createElement('button'), { type: 'button', textContent: '×' });
      remove.dataset.remove = '';
      remove.setAttribute('aria-label', 'Photo hatayein');
      figure.append(img, input, remove);
      if (max > 1) {
        const first = Object.assign(document.createElement('button'), { type: 'button', textContent: 'Pehle lagayein' });
        first.dataset.first = '';
        figure.append(first);
      }
      list.append(figure);
    };

    list.addEventListener('click', (e) => {
      const figure = e.target.closest('figure');
      if (e.target.closest('[data-remove]')) figure.remove();
      else if (e.target.closest('[data-first]')) list.prepend(figure);
    });

    const fileInput = picker.querySelector('input[type=file]');
    fileInput.addEventListener('change', () => uploadAll(fileInput, message, add));

    picker.querySelector('[data-library]').addEventListener('click', async () => {
      if (!library.hidden) { library.hidden = true; return; }
      const response = await fetch('/admin/media.json');
      if (!response.ok || response.redirected) { message.textContent = 'Gallery nahi khuli. Page refresh karein.'; return; }
      library.replaceChildren(...(await response.json()).map((item) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.setAttribute('aria-label', 'Ye photo chunein');
        button.append(Object.assign(document.createElement('img'), { src: item.url, alt: '', loading: 'lazy' }));
        button.addEventListener('click', () => { add(item.url); if (max === 1) library.hidden = true; });
        return button;
      }));
      library.hidden = false;
    });
  });
})();
