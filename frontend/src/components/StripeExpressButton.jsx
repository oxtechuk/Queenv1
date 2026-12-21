import { useEffect, useRef, useState } from 'react';
import { loadStripe } from '@stripe/stripe-js';

let cachedKey = null;
let cachedPromise = null;

function getStripe(publishableKey) {
  if (!publishableKey) return null;
  if (cachedKey !== publishableKey) {
    cachedKey = publishableKey;
    cachedPromise = loadStripe(publishableKey);
  }
  return cachedPromise;
}

export default function StripeExpressButton({
  publishableKey,
  amount,
  currency = 'aed',
  method,
  lang = 'ar',
  validateForm,
  onCreateOrder,
  onComplete,
  onError,
  onAvailability,
}) {
  const containerRef = useRef(null);
  const elementsRef = useRef(null);
  const latestRef = useRef({ validateForm, onCreateOrder, onComplete, onError, onAvailability, method });
  const [status, setStatus] = useState('loading');

  latestRef.current = { validateForm, onCreateOrder, onComplete, onError, onAvailability, method };

  const amountMinor = Math.max(200, Math.round((Number(amount) || 0) * 100));

  useEffect(() => {
    const stripePromise = getStripe(publishableKey);
    if (!stripePromise || !containerRef.current) {
      setStatus('unavailable');
      latestRef.current.onAvailability?.(false);
      return undefined;
    }

    let cancelled = false;
    let expressElement = null;
    setStatus('loading');
    latestRef.current.onAvailability?.(null);

    stripePromise.then((stripe) => {
      if (cancelled || !stripe || !containerRef.current) {
        if (!cancelled) {
          setStatus('unavailable');
          latestRef.current.onAvailability?.(false);
        }
        return;
      }

      const elements = stripe.elements({
        mode: 'payment',
        amount: amountMinor,
        currency: String(currency || 'aed').toLowerCase(),
        locale: lang === 'en' ? 'en' : 'ar',
        appearance: {
          theme: 'stripe',
          variables: { borderRadius: '999px' },
        },
      });
      elementsRef.current = elements;

      expressElement = elements.create('expressCheckout', {
        buttonHeight: 48,
        buttonTheme: {
          applePay: 'black',
          googlePay: 'black',
        },
        paymentMethods: {
          applePay: method === 'apple' ? 'always' : 'never',
          googlePay: method === 'google' ? 'always' : 'never',
          link: 'never',
          amazonPay: 'never',
          paypal: 'never',
          klarna: 'never',
        },
        layout: {
          maxColumns: 1,
          maxRows: 1,
          overflow: 'never',
        },
      });

      expressElement.on('ready', ({ availablePaymentMethods }) => {
        if (cancelled) return;
        const available = Boolean(
          availablePaymentMethods
          && (latestRef.current.method === 'apple'
            ? availablePaymentMethods.applePay
            : availablePaymentMethods.googlePay)
        );
        setStatus(available ? 'ready' : 'unavailable');
        latestRef.current.onAvailability?.(available);
      });

      expressElement.on('click', (event) => {
        if (latestRef.current.validateForm && !latestRef.current.validateForm()) {
          event.reject();
          return;
        }
        latestRef.current.onError?.('');
        event.resolve();
      });

      expressElement.on('confirm', async () => {
        try {
          const { error: submitError } = await elements.submit();
          if (submitError) {
            latestRef.current.onError?.(submitError.message || 'Payment validation failed');
            return;
          }

          const orderRes = await latestRef.current.onCreateOrder();
          if (!orderRes?.clientSecret) {
            latestRef.current.onError?.('Could not start express payment session');
            return;
          }

          const returnUrl = `${window.location.origin}/checkout?order=${encodeURIComponent(orderRes.id)}&status=success`;
          const { error: confirmError, paymentIntent } = await stripe.confirmPayment({
            elements,
            clientSecret: orderRes.clientSecret,
            confirmParams: { return_url: returnUrl },
            redirect: 'if_required',
          });

          if (confirmError) {
            latestRef.current.onError?.(confirmError.message || 'Payment failed');
            return;
          }

          const paid = paymentIntent?.status === 'succeeded';
          latestRef.current.onComplete?.(orderRes.id, paid ? 'success' : 'pending');
        } catch (err) {
          latestRef.current.onError?.(err?.message || 'Payment failed');
        }
      });

      expressElement.mount(containerRef.current);
    }).catch(() => {
      if (!cancelled) {
        setStatus('unavailable');
        latestRef.current.onAvailability?.(false);
      }
    });

    return () => {
      cancelled = true;
      elementsRef.current = null;
      if (expressElement) {
        try {
          expressElement.unmount();
          expressElement.destroy();
        } catch {
          /* ignore */
        }
      }
    };
  }, [publishableKey, currency, method, lang]);

  useEffect(() => {
    if (elementsRef.current) {
      try {
        elementsRef.current.update({ amount: amountMinor });
      } catch {
        /* ignore */
      }
    }
  }, [amountMinor]);

  if (status === 'unavailable') {
    return null;
  }

  return (
    <div className="express-checkout-wrap">
      {status === 'loading' && <div className="skeleton express-checkout-skeleton" aria-hidden="true" />}
      <div ref={containerRef} className="express-checkout-mount" />
    </div>
  );
}
