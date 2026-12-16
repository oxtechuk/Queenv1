import { useState } from 'react';
import { Link } from 'react-router-dom';
import AbayaArt from './AbayaArt';
import LazyImage from './LazyImage';
import Stars from './Stars';
import { IconHeart, IconBag } from './Icons';
import { formatPrice, discountPercent } from '../config';
import { useShop } from '../context/ShopContext';

export default function ProductCard({ product }) {
  const { addToCart, toggleWishlist, inWishlist } = useShop();
  const [color, setColor] = useState(product.colors[0]);
  const off = discountPercent(product.price, product.compareAt);
  const url = `/products/${product.slug}`;
  const liked = inWishlist(product.id);
  const frontImg = product.images?.find((img) => (!img.color || img.color === color?.key) && img.type === 'front')
    || product.images?.find((img) => !img.color || img.color === color?.key);
  const detailImg = product.images?.find((img) => (!img.color || img.color === color?.key) && img.type === 'detail') || frontImg;

  return (
    <article className="card">
      <div className="card-media">
        <Link to={url} className="card-img" aria-label={product.name}>
          {frontImg ? (
            <>
              <LazyImage src={frontImg.url} alt={frontImg.alt || product.name} className="img-a" loading="lazy" />
              <LazyImage src={detailImg.url} alt="" className="img-b" loading="lazy" />
            </>
          ) : (
            <>
              <AbayaArt color={color.hex} trim={product.trim} kind={product.kind} className="img-a" label={product.name} />
              <AbayaArt color={color.hex} trim={product.trim} kind={product.kind} variant="detail" className="img-b" />
            </>
          )}
        </Link>
        <div className="card-badges">
          {off > 0 && <span className="badge badge-sale">خصم {off}%</span>}
          {product.isNew && <span className="badge badge-new">جديد</span>}
          {product.stock <= 5 && <span className="badge badge-low">آخر {product.stock} قطع!</span>}
        </div>
        <button
          className={`card-wish ${liked ? 'active' : ''}`}
          onClick={() => toggleWishlist(product.id)}
          aria-label={liked ? 'إزالة من المفضلة' : 'إضافة إلى المفضلة'}
        >
          <IconHeart filled={liked} width={18} height={18} />
        </button>
        <button className="card-quick" onClick={() => addToCart(product, { color })}>
          <IconBag width={16} height={16} /> أضيفي إلى السلة
        </button>
      </div>
      <div className="card-body">
        <Link to={url} className="card-title">
          {product.name} <span className="code">({product.code})</span>
        </Link>
        <div className="price">
          <span className="price-now">{formatPrice(product.price)}</span>
          {off > 0 && <s className="price-old">{formatPrice(product.compareAt)}</s>}
        </div>
        <div className="card-meta">
          <div className="swatches" role="radiogroup" aria-label="الألوان">
            {product.colors.slice(0, 5).map((c) => (
              <button
                key={c.key}
                className={`swatch ${c.key === color.key ? 'active' : ''}`}
                style={{ background: c.hex }}
                title={c.name}
                aria-label={c.name}
                onClick={() => setColor(c)}
              />
            ))}
            {product.colors.length > 5 && <span className="more">+{product.colors.length - 5}</span>}
          </div>
          <Stars value={product.rating} count={product.reviews} />
        </div>
        <p className="colors-count">الألوان المتاحة {product.colors.length}</p>
      </div>
    </article>
  );
}
