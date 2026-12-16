import { Link } from 'react-router-dom';
import { getProducts, getReviews } from '../api';
import { useAsync } from '../api/useAsync';
import {
  HeroSlider, CategoryCircles, SectionTitle, ProductRow, PromoCard,
  TrustStrip, VideoReels, CollectionTiles, Testimonials,
} from '../components/HomeSections';
import { Newsletter } from '../components/Footer';

/** Undefined while loading (placeholders), otherwise the loaded list (empty on error). */
const rowItems = (state) => (state.loading ? undefined : state.data?.items || []);

export default function Home() {
  const newArrivals = useAsync(() => getProducts({ category: 'new', perPage: 7 }), []);
  const best = useAsync(() => getProducts({ category: 'best-sellers', sort: 'best', perPage: 8 }), []);
  const hijab = useAsync(() => getProducts({ category: 'hijab', perPage: 4 }), []);
  const sale = useAsync(() => getProducts({ category: 'sale', perPage: 4 }), []);
  const reviews = useAsync(getReviews, []);

  const hasSale = sale.loading || (sale.data?.items?.length ?? 0) > 0;
  const fallbackProducts = newArrivals.data?.items?.length ? newArrivals.data.items : (best.data?.items || []);

  return (
    <>
      <HeroSlider />
      <CategoryCircles fallbackProducts={fallbackProducts} />

      <section className="section">
        <SectionTitle eyebrow="وصل حديثاً" title="تصاميم جديدة، صُنعت بحب" />
        <ProductRow products={rowItems(newArrivals)} promo={<PromoCard />} />
        <div className="center"><Link to="/collections/new" className="btn btn-outline">اكتشفي الجديد</Link></div>
      </section>

      <TrustStrip />

      <section className="section">
        <SectionTitle eyebrow="الأكثر مبيعاً" title="القطع المفضلة لدى عميلاتنا" link="/collections/best-sellers" linkText="عرض الكل" />
        <ProductRow products={rowItems(best)} />
      </section>

      <VideoReels fallbackProducts={fallbackProducts} />

      <section className="section">
        <SectionTitle eyebrow="تسوقي حسب المجموعة" title="استكشفي مجموعاتنا" />
        <CollectionTiles fallbackProducts={fallbackProducts} />
      </section>

      <section className="section alt">
        <SectionTitle eyebrow="أكملي إطلالتك" title="الطرح والشيلات" link="/collections/hijab" linkText="عرض الكل" />
        <ProductRow products={rowItems(hijab)} />
      </section>

      {hasSale && (
        <section className="section">
          <SectionTitle eyebrow="لفترة محدودة" title="تخفيضات مختارة" link="/collections/sale" linkText="كل التخفيضات" />
          <ProductRow products={rowItems(sale)} />
        </section>
      )}

      <Testimonials reviews={reviews.loading ? undefined : (reviews.data || [])} />
      <Newsletter />
    </>
  );
}
