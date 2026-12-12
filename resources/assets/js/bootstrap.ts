// Import dependencies
import _ from 'lodash';
import axios from 'axios';
import jQuery from 'jquery';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import smartcrop from 'smartcrop';
import { Chart, registerables } from 'chart.js';
import ChartDataLabels from 'chartjs-plugin-datalabels';
import tippy, { roundArrow } from 'tippy.js';
import 'tippy.js/dist/tippy.css';
import 'tippy.js/dist/svg-arrow.css';
import 'tippy.js/themes/material.css';

// Type declarations
declare global {
  interface Window {
    $: typeof jQuery;
    jQuery: typeof jQuery;
    axios: typeof axios;
    Echo: Echo<'reverb'>;
    smartcrop: typeof smartcrop;
    Chart: typeof Chart;
    _: typeof _;
  }
}

// Initialize libraries
window._ = _;
window.$ = window.jQuery = jQuery;
window.axios = axios;
window.smartcrop = smartcrop;

// Configure Axios
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
window.axios.defaults.withCredentials = true;

// Set CSRF token
const token = document.head.querySelector('meta[name="csrf-token"]');
if (token) {
  window.axios.defaults.headers.common['X-CSRF-TOKEN'] = token.getAttribute('content');
}

// Initialize Chart.js
Chart.register(...registerables, ChartDataLabels);
window.Chart = Chart;

// Realtime — только Reverb (WebSocket на /app/ через nginx). Ключ и адрес
// вшиваются на этапе сборки из .env.production (VITE_REVERB_*).
//
// Раньше здесь был фолбэк на broadcaster 'socket.io' для «существующих
// Redis-развёртываний»: он выбирался на сборке, когда VITE_REVERB_APP_KEY не
// задан, — а он не задавался ни в CI, ни где-либо ещё, поэтому в прод-бандл
// уходила именно ветка socket.io. Сервера socket.io в стеке нет (только Reverb),
// то есть realtime у всех посетителей молча не работал, а зависимость
// socket.io-client тянула parseuri с неисправляемой ReDoS (GHSA-6fx8-h7jm-663j).
const reverbKey = import.meta.env.VITE_REVERB_APP_KEY;
const reverbUsesTls = (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https';
const reverbPort = Number(import.meta.env.VITE_REVERB_PORT ?? (reverbUsesTls ? 443 : 80));

if (!reverbKey) {
  // Не бросаем исключение: страницы, которые не используют realtime, должны
  // продолжать работать. Ключ-заглушка непустой — pusher-js отвергает пустой.
  console.warn('VITE_REVERB_APP_KEY не задан на этапе сборки — realtime работать не будет (см. .env.production).');
}

window.Echo = new Echo({
  broadcaster: 'reverb',
  Pusher,
  key: reverbKey ?? 'missing-reverb-key',
  wsHost: import.meta.env.VITE_REVERB_HOST ?? window.location.hostname,
  wsPort: reverbPort,
  wssPort: reverbPort,
  forceTLS: reverbUsesTls,
  enabledTransports: ['ws', 'wss']
});

// Configure Tippy.js
tippy('.tippy', {
  theme: 'material',
  arrow: roundArrow,
  duration: 500,
  placement: 'right'
});
