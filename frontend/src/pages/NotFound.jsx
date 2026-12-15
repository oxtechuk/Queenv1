import { Link } from 'react-router-dom';

export default function NotFound() {
  return (
    <div className="page container narrow center">
      <h1 className="page-title">404</h1>
      <p>عذراً، الصفحة غير موجودة.</p>
      <Link to="/" className="btn">العودة للرئيسية</Link>
    </div>
  );
}
