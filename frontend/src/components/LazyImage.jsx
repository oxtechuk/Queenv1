import { useEffect, useRef, useState } from 'react';

export default function LazyImage({
  src,
  alt = '',
  className = '',
  loading = 'lazy',
  onError,
  onLoaded,
  ...props
}) {
  const imgRef = useRef(null);
  const [loaded, setLoaded] = useState(false);

  useEffect(() => {
    const el = imgRef.current;
    if (el && el.complete && el.naturalWidth > 0) {
      setLoaded(true);
      onLoaded?.();
    } else {
      setLoaded(false);
    }
  }, [src, onLoaded]);

  return (
    <img
      ref={imgRef}
      src={src}
      alt={alt}
      loading={loading}
      decoding="async"
      onLoad={() => {
        setLoaded(true);
        onLoaded?.();
      }}
      onError={(e) => {
        if (onError) {
          onError(e);
        }
        setLoaded(true);
      }}
      className={`${className} qs-lazy-img ${loaded ? 'is-loaded' : ''}`.trim()}
      {...props}
    />
  );
}
