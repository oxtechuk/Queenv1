import { Link } from 'react-router-dom';
import { getProducts, getReviews } from '../api';
import { useAsync } from '../api/useAsync';
import {
  HeroSlider, CategoryCircles, SectionTitle, ProductRow, PromoCard,
  TrustStrip, VideoReels, CollectionTiles, Testimonials,
} from '../components/HomeSections';
import { Newsletter } from '../components/Footer';
import { useShop } from '../context/ShopContext';

/** Undefined while loading (placeholders), otherwise the loaded list (empty on error). */
const rowItems = (state) => (state.loading ? undefined : state.data?.items || []);

export default function Home() {
  const { t } = useShop();
  const boot = typeof window !== 'undefined' ? window.__BOOTSTRAP__ || null : null;
  const newArrivals = useAsync(() => getProducts({ category: 'new', perPage: 7 }), [], boot?.homeNew);
  const best = useAsync(() => getProducts({ category: 'best-sellers', sort: 'best', perPage: 8 }), [], boot?.homeBest);
  const hijab = useAsync(() => getProducts({ category: 'hijab', perPage: 4 }), [], boot?.homeHijab);
  const sale = useAsync(() => getProducts({ category: 'sale', perPage: 4 }), [], boot?.homeSale);
  const reviews = useAsync(getReviews, [], boot?.reviews);

  const hasSale = sale.loading || (sale.data?.items?.length ?? 0) > 0;
  const fallbackProducts = newArrivals.data?.items?.length ? newArrivals.data.items : (best.data?.items || []);

  return (
    <>
      <HeroSlider />
      <CategoryCircles fallbackProducts={fallbackProducts} />

      <section className="section">
        <SectionTitle eyebrow={t('newEyebrow')} title={t('newTitle')} />
        <ProductRow products={rowItems(newArrivals)} promo={<PromoCard />} />
        <div className="center"><Link to="/collections/new" className="btn btn-outline">{t('discoverNew')}</Link></div>
      </section>

      <TrustStrip />

      <section className="section">
        <SectionTitle eyebrow={t('bestEyebrow')} title={t('bestTitle')} link="/collections/best-sellers" linkText={t('viewAll')} />
        <ProductRow products={rowItems(best)} />
      </section>

      <VideoReels fallbackProducts={fallbackProducts} />

      <section className="section">
        <SectionTitle eyebrow={t('shopByCollection')} title={t('exploreCollections')} />
        <CollectionTiles fallbackProducts={fallbackProducts} />
      </section>

      <section className="section alt">
        <SectionTitle eyebrow={t('completeLook')} title={t('hijabSectionTitle')} link="/collections/hijab" linkText={t('viewAll')} />
        <ProductRow products={rowItems(hijab)} />
      </section>

      {hasSale && (
        <section className="section">
          <SectionTitle eyebrow={t('limitedTime')} title={t('selectedSale')} link="/collections/sale" linkText={t('allSale')} />
          <ProductRow products={rowItems(sale)} />
        </section>
      )}

      <Testimonials reviews={reviews.loading ? undefined : (reviews.data || [])} />
      <Newsletter />
    </>
  );
}
