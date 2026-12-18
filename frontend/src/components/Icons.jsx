const base = (props) => ({
  width: 22, height: 22, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor',
  strokeWidth: 1.6, strokeLinecap: 'round', strokeLinejoin: 'round', 'aria-hidden': true, ...props,
});

export const IconSearch = (p) => (<svg {...base(p)}><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>);
export const IconBag = (p) => (<svg {...base(p)}><path d="M5 8h14l-1 12H6L5 8Z" /><path d="M9 8V6a3 3 0 0 1 6 0v2" /></svg>);
export const IconHeart = ({ filled, ...p }) => (<svg {...base(p)} fill={filled ? 'currentColor' : 'none'}><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z" /></svg>);
export const IconUser = (p) => (<svg {...base(p)}><circle cx="12" cy="8" r="4" /><path d="M4 21a8 8 0 0 1 16 0" /></svg>);
export const IconMenu = (p) => (<svg {...base(p)}><path d="M4 7h16M4 12h16M4 17h16" /></svg>);
export const IconClose = (p) => (<svg {...base(p)}><path d="M6 6l12 12M18 6 6 18" /></svg>);
export const IconChevron = ({ dir = 'left', ...p }) => (
  <svg {...base(p)}><path d={dir === 'left' ? 'm15 6-6 6 6 6' : dir === 'right' ? 'm9 6 6 6-6 6' : 'm6 9 6 6 6-6'} /></svg>
);
export const IconTruck = (p) => (<svg {...base(p)}><path d="M3 6h11v10H3zM14 10h4l3 3v3h-7" /><circle cx="7" cy="17.5" r="1.8" /><circle cx="17" cy="17.5" r="1.8" /></svg>);
export const IconShield = (p) => (<svg {...base(p)}><path d="M12 3 5 6v6c0 4.5 3 7.5 7 9 4-1.5 7-4.5 7-9V6l-7-3Z" /><path d="m9 12 2 2 4-4" /></svg>);
export const IconReturn = (p) => (<svg {...base(p)}><path d="M4 9h11a5 5 0 0 1 0 10H8" /><path d="m8 5-4 4 4 4" /></svg>);
export const IconStar = ({ filled = true, ...p }) => (
  <svg {...base({ width: 14, height: 14, ...p })} fill={filled ? 'currentColor' : 'none'}><path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9L12 3Z" /></svg>
);
export const IconWhatsapp = (p) => (
  <svg {...base(p)}><path d="M4 20l1.3-3.8A8 8 0 1 1 8 19l-4 1Z" /><path d="M9 9.5c0 3 2.5 5.5 5.5 5.5l1-1.5-2-1-1 .8a4 4 0 0 1-1.8-1.8l.8-1-1-2L9 9.5Z" /></svg>
);
export const IconInstagram = (p) => (<svg {...base(p)}><rect x="4" y="4" width="16" height="16" rx="4.5" /><circle cx="12" cy="12" r="3.6" /><circle cx="17" cy="7" r=".6" fill="currentColor" /></svg>);
export const IconTiktok = (p) => (<svg {...base(p)}><path d="M14 4v10.5a3.5 3.5 0 1 1-3.5-3.5" /><path d="M14 4c.5 2.5 2.3 4 5 4" /></svg>);
export const IconSnap = (p) => (<svg {...base(p)}><path d="M12 4c3 0 4.5 2.2 4.5 4.8v2.2l1.8-.5-.6 1.7c-.4 1-1.6 1.3-1.6 1.3.6 1.5 2 2.5 3.4 2.8-.6 1-2 .9-2.5 1.2-.3.7-.2 1.2-1 1.2-1.2 0-1.8-.9-4-.9s-2.8.9-4 .9c-.8 0-.7-.5-1-1.2-.5-.3-1.9-.2-2.5-1.2 1.4-.3 2.8-1.3 3.4-2.8 0 0-1.2-.3-1.6-1.3l-.6-1.7 1.8.5V8.8C7.5 6.2 9 4 12 4Z" /></svg>);
export const IconMinus = (p) => (<svg {...base(p)}><path d="M6 12h12" /></svg>);
export const IconPlus = (p) => (<svg {...base(p)}><path d="M12 6v12M6 12h12" /></svg>);
export const IconFilter = (p) => (<svg {...base(p)}><path d="M4 6h16M7 12h10M10 18h4" /></svg>);
export const IconHome = (p) => (<svg {...base(p)}><path d="M4 11 12 4l8 7" /><path d="M6 10v10h12V10" /><path d="M10 20v-5h4v5" /></svg>);
export const IconGrid = (p) => (<svg {...base(p)}><rect x="4" y="4" width="7" height="7" rx="1.5" /><rect x="13" y="4" width="7" height="7" rx="1.5" /><rect x="4" y="13" width="7" height="7" rx="1.5" /><rect x="13" y="13" width="7" height="7" rx="1.5" /></svg>);
export const IconBolt = (p) => (<svg {...base(p)}><path d="M13 3 5 14h6l-1 7 8-11h-6l1-7Z" /></svg>);
export const IconGlobe = (p) => (<svg {...base(p)}><circle cx="12" cy="12" r="9" /><path d="M3 12h18" /><path d="M12 3a13.5 13.5 0 0 1 0 18 13.5 13.5 0 0 1 0-18Z" /></svg>);
