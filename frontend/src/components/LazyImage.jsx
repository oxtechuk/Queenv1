import { useEffect, useRef, useState } from 'react';

export default function LazyImage({
  src,
  alt = '',
  className = '',
  loading = 'lazy',
  eager = false,
  onError,
  onLoaded,
  ...props
}) {
  const isEager = eager || loading === 'eager';
  const imgRef = useRef(null);
  const [loaded, setLoaded] = useState(isEager);

  useEffect(() => {
    if (isEager) {
      setLoaded(true);
      return;
    }
    const el = imgRef.current;
    if (el && el.complete && el.naturalWidth > 0) {
      setLoaded(true);
      onLoaded?.();
    } else {
      setLoaded(false);
    }
  }, [src, onLoaded, isEager]);

  return (
    <img
      ref={imgRef}
      src={src}
      alt={alt}
      loading={isEager ? 'eager' : loading}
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
      className={isEager ? className : `${className} qs-lazy-img ${loaded ? 'is-loaded' : ''}`.trim()}
      {...props}
    />
  );
}
