// Landing page (P01): the Pause motion button (UI upgrade, Phase 1).
// People must be able to stop any movement that goes on by itself. The choice is written on <html> as
// data-motion="on" or "off": the CSS animations follow it, and the 3D plant (Phase 3) will read the same attribute.

const MOTION_KEY = 'plantfolio.motion';
const root = document.documentElement;
const motionButton = document.querySelector('[data-motion-toggle]');
const lessMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

// Private windows and blocked storage throw an error, so reading and writing are wrapped: the button still works then,
// the choice is just not remembered.
function savedMotion() {
  try {
    return localStorage.getItem(MOTION_KEY);
  } catch (error) {
    return null;
  }
}

function setMotion(paused) {
  root.dataset.motion = paused ? 'off' : 'on';
  motionButton.textContent = paused ? 'Play motion' : 'Pause motion';
}

if (motionButton) {
  if (savedMotion() === 'off') {
    setMotion(true);
  } else {
    // Loading comes first: the plant starts to sway 1.5 seconds after everything has arrived,
    // unless the visitor pressed Pause before that
    const start = () => setTimeout(() => {
      if (!root.dataset.motion) {
        setMotion(false);
      }
    }, 1500);

    if (document.readyState === 'complete') {
      start();
    } else {
      window.addEventListener('load', start, { once: true });
    }
  }

  // With "reduce motion" switched on in the system nothing moves, so there is nothing to pause
  const update = () => {
    motionButton.hidden = lessMotion.matches;
  };
  lessMotion.addEventListener('change', update);
  update();

  motionButton.addEventListener('click', () => {
    const paused = root.dataset.motion !== 'off';
    setMotion(paused);
    try {
      localStorage.setItem(MOTION_KEY, paused ? 'off' : 'on');
    } catch (error) {
      // Not remembered, but still applied on this page
    }
  });
}
