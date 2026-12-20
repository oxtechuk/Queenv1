export function PaymentBadge({ method }) {
  switch (method) {
    case 'tabby':
      return (
        <span className="pay-badge pay-tabby" aria-hidden="true">
          <svg viewBox="0 0 72 26" width="58" height="22">
            <rect width="72" height="26" rx="6" fill="#3BFF9C" />
            <text x="36" y="17.5" textAnchor="middle" fontFamily="system-ui, sans-serif" fontSize="13" fontWeight="800" fill="#141414" letterSpacing="-0.3">
              tabby
            </text>
          </svg>
        </span>
      );
    case 'tamara':
      return (
        <span className="pay-badge pay-tamara" aria-hidden="true">
          <svg viewBox="0 0 80 26" width="64" height="22">
            <defs>
              <linearGradient id="tamaraGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stopColor="#F9D5B8" />
                <stop offset="50%" stopColor="#F4A9C8" />
                <stop offset="100%" stopColor="#B896F2" />
              </linearGradient>
            </defs>
            <rect width="80" height="26" rx="6" fill="url(#tamaraGrad)" />
            <text x="40" y="17" textAnchor="middle" fontFamily="system-ui, sans-serif" fontSize="12.5" fontWeight="800" fill="#1B1328">
              tamara
            </text>
          </svg>
        </span>
      );
    case 'card':
      return (
        <span className="pay-badge pay-cards" aria-hidden="true">
          <svg viewBox="0 0 44 26" width="38" height="22">
            <rect width="44" height="26" rx="5" fill="#1A1F71" />
            <text x="22" y="17" textAnchor="middle" fontFamily="system-ui, sans-serif" fontSize="11.5" fontWeight="800" fontStyle="italic" fill="#FFFFFF" letterSpacing="0.6">
              VISA
            </text>
          </svg>
          <svg viewBox="0 0 42 26" width="36" height="22">
            <rect width="42" height="26" rx="5" fill="#1F2623" />
            <circle cx="16.5" cy="13" r="7" fill="#EB001B" />
            <circle cx="25.5" cy="13" r="7" fill="#F79E1B" fillOpacity="0.9" />
          </svg>
        </span>
      );
    case 'visa':
      return (
        <span className="pay-badge" aria-hidden="true">
          <svg viewBox="0 0 44 26" width="38" height="22">
            <rect width="44" height="26" rx="5" fill="#1A1F71" />
            <text x="22" y="17" textAnchor="middle" fontFamily="system-ui, sans-serif" fontSize="11.5" fontWeight="800" fontStyle="italic" fill="#FFFFFF" letterSpacing="0.6">
              VISA
            </text>
          </svg>
        </span>
      );
    case 'mastercard':
      return (
        <span className="pay-badge" aria-hidden="true">
          <svg viewBox="0 0 42 26" width="36" height="22">
            <rect width="42" height="26" rx="5" fill="#1F2623" />
            <circle cx="16.5" cy="13" r="7" fill="#EB001B" />
            <circle cx="25.5" cy="13" r="7" fill="#F79E1B" fillOpacity="0.9" />
          </svg>
        </span>
      );
    case 'apple':
      return (
        <span className="pay-badge pay-apple" aria-hidden="true">
          <svg viewBox="0 0 56 26" width="48" height="22">
            <rect width="56" height="26" rx="5" fill="#111111" />
            <path d="M16.2 10.6c.5-.6.9-1.4.8-2.2-.8 0-1.7.5-2.2 1.1-.5.5-.9 1.4-.8 2.2.9.1 1.7-.4 2.2-1.1Zm.8 1.3c-1.2-.1-2.2.7-2.8.7-.6 0-1.5-.6-2.4-.6-1.2 0-2.4.7-3 1.8-1.3 2.2-.3 5.5.9 7.3.6.9 1.3 1.8 2.3 1.8.9 0 1.3-.6 2.4-.6 1.1 0 1.4.6 2.4.6 1 0 1.6-.9 2.2-1.8.7-1 1-2 1-2-.1 0-1.9-.7-1.9-2.8 0-1.7 1.4-2.6 1.5-2.7-.8-1.2-2.1-1.6-2.6-1.7Z" fill="#FFFFFF" transform="translate(3 -1.5) scale(0.82)" />
            <text x="35" y="17" textAnchor="middle" fontFamily="system-ui, sans-serif" fontSize="11.5" fontWeight="600" fill="#FFFFFF">
              Pay
            </text>
          </svg>
        </span>
      );
    case 'google':
      return (
        <span className="pay-badge pay-google" aria-hidden="true">
          <svg viewBox="0 0 56 26" width="48" height="22">
            <rect width="56" height="26" rx="5" fill="#FFFFFF" stroke="#DADCE0" strokeWidth="1" />
            <text x="15" y="17.5" textAnchor="middle" fontFamily="system-ui, sans-serif" fontSize="13" fontWeight="700">
              <tspan fill="#4285F4">G</tspan>
            </text>
            <text x="35" y="17" textAnchor="middle" fontFamily="system-ui, sans-serif" fontSize="11.5" fontWeight="600" fill="#3C4043">
              Pay
            </text>
          </svg>
        </span>
      );
    case 'cod':
      return (
        <span className="pay-badge pay-cod" aria-hidden="true">
          <svg viewBox="0 0 40 26" width="36" height="22">
            <rect width="40" height="26" rx="5" fill="#EFE6D8" stroke="#B99A60" strokeWidth="1" />
            <rect x="8" y="7" width="24" height="12" rx="2" fill="none" stroke="#173D35" strokeWidth="1.5" />
            <circle cx="20" cy="13" r="2.6" fill="#173D35" />
          </svg>
        </span>
      );
    default:
      return null;
  }
}
