import { Link } from 'react-router-dom';
import { useShop } from '../context/ShopContext';

export default function NotFound() {
  const { t } = useShop();
  return (
    <div className="page container narrow center">
      <h1 className="page-title">404</h1>
      <p>{t('notFoundDesc')}</p>
      <Link to="/" className="btn">{t('backHome')}</Link>
    </div>
  );
}
