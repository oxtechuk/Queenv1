import { IconStar } from './Icons';

export default function Stars({ value = 5, count }) {
  return (
    <span className="stars" aria-label={`التقييم ${value} من 5`}>
      {[1, 2, 3, 4, 5].map((i) => (
        <IconStar key={i} filled={i <= Math.round(value)} />
      ))}
      {count !== undefined && <span className="stars-count">({count})</span>}
    </span>
  );
}
