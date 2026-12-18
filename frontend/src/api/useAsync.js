import { useEffect, useState } from 'react';

export function useAsync(fn, deps = [], initialData = undefined) {
  const hasInitial = initialData !== undefined && initialData !== null;
  const [state, setState] = useState({ data: hasInitial ? initialData : null, loading: !hasInitial, error: null });
  useEffect(() => {
    if (hasInitial) return undefined;
    let alive = true;
    setState((s) => ({ ...s, loading: true, error: null }));
    fn()
      .then((data) => alive && setState({ data, loading: false, error: null }))
      .catch((error) => alive && setState({ data: null, loading: false, error }));
    return () => {
      alive = false;
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, deps);
  return state;
}
