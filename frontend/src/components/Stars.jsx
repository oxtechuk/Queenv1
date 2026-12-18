import { IconStar } from './Icons';
import { useShop } from '../context/ShopContext';

export default function Stars({ value = 5, count }) {
  const { t } = useShop();
  return (
    <span className="stars" role="img" aria-label={t('reviewsRatingLabel', { value })}>
      {[1, 2, 3, 4, 5].map((i) => (
        <IconStar key={i} filled={i <= Math.round(value)} />
      ))}
      {count !== undefined && <span className="stars-count">({count})</span>}
    </span>
  );
}
