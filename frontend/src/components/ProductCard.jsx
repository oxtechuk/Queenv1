import { useState } from 'react';
import { Link } from 'react-router-dom';
import AbayaArt from './AbayaArt';
import LazyImage from './LazyImage';
import Stars from './Stars';
import { IconHeart, IconBag } from './Icons';
import { formatPrice, discountPercent } from '../config';
import { useShop } from '../context/ShopContext';

export default function ProductCard({ product, eager = false }) {
  const { addToCart, toggleWishlist, inWishlist, t, localize } = useShop();
  const [color, setColor] = useState(product.colors[0]);
  const [hovered, setHovered] = useState(false);
  const off = discountPercent(product.price, product.compareAt);
  const url = `/products/${product.slug}`;
  const liked = inWishlist(product.id);
  const name = localize(product);
  const frontImg = product.images?.find((img) => (!img.color || img.color === color?.key) && img.type === 'front')
    || product.images?.find((img) => !img.color || img.color === color?.key);
  const detailImg = product.images?.find((img) => (!img.color || img.color === color?.key) && img.type === 'detail') || frontImg;
  const showDetailHover = hovered && detailImg && detailImg.url !== frontImg?.url;

  return (
    <article
      className="card"
      onPointerEnter={(e) => {
        if (e.pointerType === 'mouse' && !hovered) setHovered(true);
      }}
    >
      <div className="card-media">
        <Link to={url} className="card-img" aria-label={name}>
          {frontImg ? (
            <>
              <LazyImage src={frontImg.url} alt={frontImg.alt || name} className="img-a" loading={eager ? 'eager' : 'lazy'} eager={eager} />
              {showDetailHover && <LazyImage src={detailImg.url} alt="" className="img-b" loading="eager" eager />}
            </>
          ) : (
            <>
              <AbayaArt color={color.hex} trim={product.trim} kind={product.kind} className="img-a" label={name} />
              <AbayaArt color={color.hex} trim={product.trim} kind={product.kind} variant="detail" className="img-b" />
            </>
          )}
        </Link>
        <div className="card-badges">
          {off > 0 && <span className="badge badge-sale">{t('discountOff', { pct: off })}</span>}
          {product.isNew && <span className="badge badge-new">{t('newBadge')}</span>}
          {product.stock <= 5 && <span className="badge badge-low">{t('lastPieces', { n: product.stock })}</span>}
        </div>
        <button
          className={`card-wish ${liked ? 'active' : ''}`}
          onClick={() => toggleWishlist(product.id)}
          aria-label={liked ? t('removeFromWishlist') : t('addToWishlist')}
        >
          <IconHeart filled={liked} width={18} height={18} />
        </button>
        <button className="card-quick" onClick={() => addToCart(product, { color })}>
          <IconBag width={16} height={16} /> {t('addToCart')}
        </button>
      </div>
      <div className="card-body">
        <Link to={url} className="card-title">
          {name} <span className="code">({product.code})</span>
        </Link>
        <div className="price">
          <span className="price-now">{formatPrice(product.price)}</span>
          {off > 0 && <s className="price-old">{formatPrice(product.compareAt)}</s>}
        </div>
        <div className="card-meta">
          <div className="swatches" role="radiogroup" aria-label={t('colorsLabel')}>
            {product.colors.slice(0, 5).map((c) => {
              const colorName = localize(c);
              return (
                <button
                  key={c.key}
                  className={`swatch ${c.key === color.key ? 'active' : ''}`}
                  style={{ background: c.hex }}
                  title={colorName}
                  aria-label={colorName}
                  onClick={() => setColor(c)}
                />
              );
            })}
            {product.colors.length > 5 && <span className="more">+{product.colors.length - 5}</span>}
          </div>
          <Stars value={product.rating} count={product.reviews} />
        </div>
        <p className="colors-count">{t('availableColors', { n: product.colors.length })}</p>
      </div>
    </article>
  );
}
