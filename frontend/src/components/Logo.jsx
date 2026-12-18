import { Link } from 'react-router-dom';

export function Monogram({ size = 44, color = 'var(--maroon)' }) {
  return (
    <svg width={size} height={size * 1.15} viewBox="0 0 80 92" aria-hidden="true">
      <text x="40" y="52" textAnchor="middle" fontFamily="Cormorant Garamond, serif" fontSize="58" fontWeight="600" fill={color}>S</text>
      <text x="40" y="74" textAnchor="middle" fontFamily="Cormorant Garamond, serif" fontSize="46" fontWeight="500" fill="none" stroke={color} strokeWidth="2">Q</text>
    </svg>
  );
}

export default function Logo({ compact = false, light = false, src = null, alt = 'كوين سهيلة' }) {
  const color = light ? 'var(--cream)' : 'var(--maroon)';
  if (src) {
    return (
      <Link to="/" className={`logo ${compact ? 'compact' : ''}`} aria-label={`${alt} - الصفحة الرئيسية`}>
        <img src={src} alt={alt} className="logo-img" width={compact ? 135 : 168} height={compact ? 32 : 40} />
      </Link>
    );
  }
  return (
    <Link to="/" className="logo" aria-label={`${alt} - الصفحة الرئيسية`} style={{ color }}>
      <Monogram size={compact ? 30 : 38} color={color} />
      <span className="logo-text">
        <span className="logo-name">QUEEN SOUHAILA</span>
        <span className="logo-sub">A B A Y A</span>
      </span>
    </Link>
  );
}
