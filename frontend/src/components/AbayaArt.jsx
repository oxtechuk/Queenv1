/**
 * رسم توضيحي للمنتج (SVG) يُستخدم كصورة تجريبية بألوان الهوية.
 * عند ربط الباك إند استبدله بـ <img src={product.images[i]} />
 * variant: 'front' | 'detail' | 'back'
 */
const BGS = {
  front: { bg: '#F3ECE2', arch: '#EADFCF' },
  detail: { bg: '#EFE5D7', arch: '#E3D4BF' },
  back: { bg: '#F6F0E8', arch: '#ECE2D3' },
};

export default function AbayaArt({ color = '#141414', trim = false, kind, variant = 'front', className = '', label }) {
  const { bg, arch } = BGS[variant] || BGS.front;
  const hijabColor = kind === 'hijab' ? color : '#141414';
  const gold = '#B8955A';
  const zoom = variant === 'detail' ? 'translate(-150 -150) scale(2)' : undefined;

  return (
    <svg viewBox="0 0 300 400" className={`abaya-art ${className}`} role="img" aria-label={label} preserveAspectRatio="xMidYMid slice">
      <rect width="300" height="400" fill={bg} />
      <path d="M50 400V160a100 100 0 0 1 200 0v240Z" fill={arch} />
      <path d="M50 400V160a100 100 0 0 1 200 0v240" fill="none" stroke={gold} strokeOpacity=".35" strokeWidth="1.5" />
      <ellipse cx="150" cy="386" rx="110" ry="10" fill="#000" opacity=".06" />
      <g transform={zoom}>
        {kind === 'hijab' ? (
          <>
            <path d="M150 70c-30 0-48 24-48 52 0 30-20 70-34 120 50 20 114 20 164 0-14-50-34-90-34-120 0-28-18-52-48-52Z" fill={color} />
            <path d="M150 70c-30 0-48 24-48 52 0 30-20 70-34 120 50 20 114 20 164 0" fill="#000" opacity=".12" />
            <ellipse cx="150" cy="118" rx="20" ry="25" fill="#E9D7C4" />
            <path d="M118 170q32 26 64 0" stroke="#000" strokeOpacity=".15" fill="none" strokeWidth="2" />
          </>
        ) : (
          <>
            {/* body */}
            <path d="M112 142Q150 130 188 142L214 252 242 374Q150 390 58 374L86 252Z" fill={color} />
            {/* sleeves */}
            <path d="M112 142 86 252 70 304l28 4 14-86Z" fill={color} />
            <path d="M188 142 214 252l16 52-28 4-14-86Z" fill={color} />
            <path d="M112 142 86 252 70 304l28 4 14-86Z M188 142 214 252l16 52-28 4-14-86Z" fill="#000" opacity=".14" />
            <path d="M150 142v240" stroke="#000" strokeOpacity=".12" strokeWidth="2" />
            {trim && (
              <g stroke={gold} strokeWidth="2.4" fill="none">
                <path d="M146 146l-6 236M154 146l6 236" />
                <path d="M70 304l28 4M230 304l-28 4" strokeWidth="3" />
                <path d="M84 276c6-4 10 2 14-4M82 288c6-4 10 2 14-4M216 276c-6-4-10 2-14-4M218 288c-6-4-10 2-14-4" strokeWidth="1.6" />
              </g>
            )}
            {/* hands */}
            <ellipse cx="84" cy="312" rx="7" ry="9" fill="#E9D7C4" />
            <ellipse cx="216" cy="312" rx="7" ry="9" fill="#E9D7C4" />
            {/* hijab */}
            <path d="M150 64c-24 0-38 18-38 42 0 16 4 28-8 42 30 10 62 10 92 0-12-14-8-26-8-42 0-24-14-42-38-42Z" fill={hijabColor} />
            <ellipse cx="150" cy="106" rx="15" ry="19" fill="#E9D7C4" />
            {/* shoes */}
            <ellipse cx="132" cy="384" rx="10" ry="4" fill="#D9C3A5" />
            <ellipse cx="168" cy="384" rx="10" ry="4" fill="#D9C3A5" />
          </>
        )}
      </g>
      {variant === 'back' && (
        <text x="150" y="40" textAnchor="middle" fontFamily="Cormorant Garamond, serif" fontSize="16" letterSpacing="4" fill={gold}>QUEEN SOUHAILA</text>
      )}
    </svg>
  );
}
