// Messages (COM-20): small helps while writing. Everything on the page works without this file.

const chatForm = document.querySelector('.chat-form');

if (chatForm) {
  const textarea = chatForm.querySelector('textarea');
  const button   = chatForm.querySelector('button');
  const left     = document.getElementById('chat-body-left');
  const verb     = button.textContent;   // "Send", or "Reply" for a request

  // The box grows with the text. Newer browsers do this in CSS (field-sizing in messages.css).
  const grow = () => {
    textarea.style.height = 'auto';
    textarea.style.height = `${textarea.scrollHeight + 2}px`;   // + 2: the border is not in scrollHeight
  };

  // How much still fits, said only when it starts to matter
  const count = () => {
    const rest = textarea.maxLength - textarea.value.length;
    left.textContent = rest <= 200 ? `${rest} ${rest === 1 ? 'character' : 'characters'} left` : '';
  };

  const update = () => {
    count();
    if (!CSS.supports('field-sizing', 'content')) {
      grow();
    }
  };
  textarea.addEventListener('input', update);
  update();   // the text may be there already: an error to fix, or the browser's Back button

  // The button answers at once, and a second click cannot send the message twice
  chatForm.addEventListener('submit', (event) => {
    if (button.getAttribute('aria-busy') === 'true') {
      event.preventDefault();
      return;
    }
    button.setAttribute('aria-busy', 'true');
    button.textContent = 'Sending…';
  });

  // Back to a page the browser kept in memory: the button must not still say "Sending…"
  window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
      button.removeAttribute('aria-busy');
      button.textContent = verb;
    }
  });

  // After sending (#write), keep writing. Not on a touch screen: the keyboard would cover the chat unasked.
  // On "load", because the browser itself goes to #write a moment before and takes the focus away.
  if (window.location.hash === '#write' && window.matchMedia('(min-width: 768px) and (pointer: fine)').matches) {
    window.addEventListener('load', () => textarea.focus({ preventScroll: true }));
  }
}

// Block and Report open from the ⋯ menu. When their popup closes, the menu closes too and its button has the focus again.
document.querySelectorAll('.chat-head .menu [data-dialog]').forEach((link) => {
  const menu = link.closest('.menu');
  document.getElementById(link.dataset.dialog)?.addEventListener('close', () => {
    if (menu.open) {
      menu.open = false;
      menu.querySelector('summary').focus();
    }
  });
});

// A long list: bring the open conversation into view. Only the list scrolls, never the page.
const chatList   = document.querySelector('.chat-list');
const currentRow = chatList?.querySelector('[aria-current="page"]');

if (currentRow) {
  chatList.scrollTop = currentRow.offsetTop - chatList.offsetTop - chatList.clientHeight / 2 + currentRow.offsetHeight / 2;
}
